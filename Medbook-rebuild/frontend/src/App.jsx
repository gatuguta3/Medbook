import { useCallback, useEffect, useState } from 'react'
import { addCustomer, getQueue, setStatus } from './api.js'

const EMPTY = { name: '', service: '', priority: 'Normal', arrived_at: '' }
const time = (iso) => new Date(iso).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' })
const initials = (name) => name.split(/\s+/).map((part) => part[0]).join('').slice(0, 2).toUpperCase()

function Icon({ name, size = 18 }) {
  const paths = {
    users: <><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" /></>,
    clock: <><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /></>,
    pulse: <path d="M3 12h4l2-5 4 10 2-5h6" />,
    plus: <><path d="M12 5v14M5 12h14" /></>,
    arrow: <><path d="M5 12h14M13 6l6 6-6 6" /></>,
    return: <><path d="M9 14 4 9l5-5" /><path d="M4 9h10a6 6 0 0 1 6 6v3" /></>,
    check: <path d="m5 12 4 4L19 6" />,
    x: <><path d="M18 6 6 18M6 6l12 12" /></>,
  }
  return (
    <svg aria-hidden="true" width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
      {paths[name]}
    </svg>
  )
}

export default function App() {
  const [data, setData] = useState({ serving: null, next: null, queue: [] })
  const [form, setForm] = useState(EMPTY)
  const [at, setAt] = useState('') // blank means "now"
  const [message, setMessage] = useState(null)
  const [busy, setBusy] = useState(false)

  const load = useCallback(
    () => getQueue(at).then(setData).catch((e) => setMessage({ text: e.message, error: true })),
    [at],
  )

  // Waiting times change, so reload every 30 seconds.
  useEffect(() => {
    load()
    const timer = setInterval(load, 30000)
    return () => clearInterval(timer)
  }, [load])

  // Every action goes through here: run it, report the result, reload.
  async function run(action, success) {
    setBusy(true)
    try {
      await action()
      setMessage({ text: success })
      return true
    } catch (e) {
      setMessage({ text: e.message, error: true })
      return false
    } finally {
      await load()
      setBusy(false)
    }
  }

  async function submit(event) {
    event.preventDefault()
    const customer = { ...form, arrived_at: form.arrived_at ? new Date(form.arrived_at).toISOString() : null }
    if (await run(() => addCustomer(customer), `${form.name} added.`)) setForm(EMPTY)
  }

  const field = (key) => ({ value: form[key], onChange: (e) => setForm({ ...form, [key]: e.target.value }) })

  const action = (customer, status, label, done) => (
    <button disabled={busy} onClick={() => run(() => setStatus(customer.id, status), `${customer.name} ${done}.`)}>
      {label}
    </button>
  )

  const { serving, next, queue } = data
  const waitingCount = queue.length
  const emergencyCount = queue.filter((customer) => customer.effective_priority === 'Emergency').length

  return (
    <main className="app-shell">
      <header className="topbar">
        <div className="brand">
          <div className="brand-mark"><Icon name="pulse" size={22} /></div>
          <div>
            <p className="eyebrow">Medbook</p>
            <h1>Service desk</h1>
          </div>
        </div>
        <label className="time-control">
          <span>Calculate queue as at</span>
          <input type="datetime-local" value={at} onChange={(e) => setAt(e.target.value)} />
          {at && <button type="button" onClick={() => setAt('')} title="Reset to now"><Icon name="x" size={14} /></button>}
        </label>
      </header>

      {message && (
        <div role="status" className={`toast ${message.error ? 'toast-error' : ''}`}>
          <span>{message.error ? '!' : '✓'}</span>{message.text}
          <button type="button" onClick={() => setMessage(null)} aria-label="Dismiss"><Icon name="x" size={14} /></button>
        </div>
      )}

      <section className="dashboard">
        <div className="left-column">
          <div className="stats-grid">
            <article className="stat-card">
              <div className="stat-icon blue"><Icon name="users" /></div>
              <div><p>Waiting</p><strong>{waitingCount}</strong></div>
            </article>
            <article className="stat-card">
              <div className="stat-icon amber"><Icon name="clock" /></div>
              <div><p>Emergency</p><strong>{emergencyCount}</strong></div>
            </article>
            <article className="stat-card">
              <div className="stat-icon green"><Icon name="pulse" /></div>
              <div><p>Desk status</p><strong>{serving ? 'Active' : 'Available'}</strong></div>
            </article>
          </div>

          <section className="panel queue-panel">
            <div className="panel-heading">
              <div>
                <p className="section-label">Live queue</p>
                <h2>{waitingCount === 1 ? '1 customer waiting' : `${waitingCount} customers waiting`}</h2>
              </div>
              <span className="live-badge"><i /> Live</span>
            </div>

            {queue.length ? (
              <div className="table-wrap">
                <table>
                  <thead>
                    <tr><th>Queue</th><th>Customer</th><th>Arrived</th><th>Priority</th><th aria-label="Actions" /></tr>
                  </thead>
                  <tbody>
                    {queue.map((c) => (
                      <tr key={c.id} className={c.position === 1 ? 'next-row' : ''}>
                        <td><span className="position">{String(c.position).padStart(2, '0')}</span></td>
                        <td>
                          <div className="customer">
                            <span className="avatar">{initials(c.name)}</span>
                            <div><strong>{c.name}</strong><small>{c.service}</small></div>
                          </div>
                        </td>
                        <td>
                          <span className="arrival">{time(c.arrived_at)}</span>
                          <small className="waiting-time">{c.waiting_minutes} min waiting</small>
                        </td>
                        <td><span className={`priority priority-${c.effective_priority.toLowerCase()}`}>{c.effective_priority}</span></td>
                        <td>
                          <div className="row-actions">
                            {c.position === 1 && !serving && (
                              <button className="button button-primary" disabled={busy} onClick={() => run(() => setStatus(c.id, 'being_served'), `${c.name} is now being served.`)}>
                                Serve <Icon name="arrow" size={15} />
                              </button>
                            )}
                            <button className="icon-button" disabled={busy} onClick={() => run(() => setStatus(c.id, 'cancelled'), `${c.name} cancelled.`)} title="Cancel customer" aria-label={`Cancel ${c.name}`}>
                              <Icon name="x" size={16} />
                            </button>
                          </div>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            ) : (
              <div className="empty-state">
                <div className="empty-icon"><Icon name="check" size={24} /></div>
                <h3>The queue is clear</h3>
                <p>New customers can be added from the panel.</p>
              </div>
            )}
          </section>
        </div>

        <aside className="right-column">
          <section className={`panel now-serving ${serving ? 'is-active' : ''}`}>
            <p className="section-label">Now serving</p>
            {serving ? (
              <>
                <div className="serving-person">
                  <span className="avatar avatar-large">{initials(serving.name)}</span>
                  <div><h2>{serving.name}</h2><p>{serving.service}</p></div>
                </div>
                <div className="serving-actions">
                  <button className="button button-primary" disabled={busy} onClick={() => run(() => setStatus(serving.id, 'completed'), `${serving.name} completed.`)}>
                    <Icon name="check" size={16} /> Complete
                  </button>
                  <button className="button button-secondary" disabled={busy} onClick={() => run(() => setStatus(serving.id, 'waiting'), `${serving.name} returned to the queue.`)}>
                    <Icon name="return" size={16} /> Return
                  </button>
                </div>
              </>
            ) : (
              <div className="idle-state">
                <div className="idle-icon"><Icon name="users" size={24} /></div>
                <h2>No active customer</h2>
                <p>{next ? `Next in line: ${next.name}` : 'The queue is empty'}</p>
              </div>
            )}
          </section>

          <section className="panel add-panel">
            <div className="panel-heading compact">
              <div>
                <p className="section-label">Registration</p>
                <h2>Add customer</h2>
              </div>
              <div className="heading-icon"><Icon name="plus" size={18} /></div>
            </div>
            <form onSubmit={submit}>
              <label>Full name
                <input {...field('name')} required maxLength={100} placeholder="Enter customer name" />
              </label>
              <label>Service
                <input {...field('service')} required maxLength={100} placeholder="e.g. General enquiry" />
              </label>
              <div className="form-row">
                <label>Priority
                  <select {...field('priority')}>
                    <option>Normal</option>
                    <option>Priority</option>
                    <option>Emergency</option>
                  </select>
                </label>
                <label>Arrival
                  <input type="datetime-local" {...field('arrived_at')} />
                </label>
              </div>
              <button className="button submit-button" disabled={busy}>
                <Icon name="plus" size={17} /> Add to queue
              </button>
            </form>
          </section>
        </aside>
      </section>
    </main>
  )
}
