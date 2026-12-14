async function request(path, method = 'GET', body) {
  const response = await fetch(`/api${path}`, {
    method,
    headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
    body: body && JSON.stringify(body),
  })
  const data = await response.json().catch(() => ({}))

  if (!response.ok) {
    // Show every validation message, not only the first one.
    const messages = data.errors ? Object.values(data.errors).flat().join(' ') : data.message
    throw new Error(messages || `Request failed (${response.status}). Is the backend running?`)
  }
  return data
}

export const getQueue = (at) =>
  request(at ? `/queue?at=${encodeURIComponent(new Date(at).toISOString())}` : '/queue')

export const addCustomer = (customer) => request('/customers', 'POST', customer)

export const setStatus = (id, status) => request(`/customers/${id}/status`, 'PATCH', { status })
