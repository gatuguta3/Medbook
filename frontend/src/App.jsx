import { useState } from 'react';

function RegistrationForm() {
  const [activeTab, setActiveTab] = useState('queue');
  const [isModalOpen, setIsModalOpen] = useState(false);
  const [formData, setFormData] = useState({
    name: '',
    priority: 0
  });

  // Static data for display
  const queueCustomers = [
    { id: 1, name: 'John Doe', arrival_time: new Date().toISOString(), effective_priority: 2, status: 'waiting' },
    { id: 2, name: 'Jane Smith', arrival_time: new Date().toISOString(), effective_priority: 1, status: 'waiting' },
    { id: 3, name: 'Bob Johnson', arrival_time: new Date().toISOString(), effective_priority: 3, status: 'called' },
  ];

  const allCustomers = [
    { id: 1, name: 'John Doe', arrival_time: new Date().toISOString(), effective_priority: 2, status: 'waiting' },
    { id: 2, name: 'Jane Smith', arrival_time: new Date().toISOString(), effective_priority: 1, status: 'waiting' },
    { id: 3, name: 'Bob Johnson', arrival_time: new Date().toISOString(), effective_priority: 3, status: 'called' },
    { id: 4, name: 'Alice Brown', arrival_time: new Date().toISOString(), effective_priority: 0, status: 'completed' },
    { id: 5, name: 'Charlie Wilson', arrival_time: new Date().toISOString(), effective_priority: 4, status: 'serving' },
  ];

  const getStatusBadge = (status) => {
    const statusStyles = {
      waiting: 'bg-yellow-100 text-yellow-800',
      called: 'bg-orange-100 text-orange-800',
      serving: 'bg-blue-100 text-blue-800',
      completed: 'bg-green-100 text-green-800',
      cancelled: 'bg-red-100 text-red-800',
      no_show: 'bg-gray-100 text-gray-800',
    };
    
    return statusStyles[status] || statusStyles.waiting;
  };

  const formatTime = (dateString) => {
    return new Date(dateString).toLocaleTimeString([], { 
      hour: '2-digit', 
      minute: '2-digit' 
    });
  };

  const formatDateTime = (dateString) => {
    return new Date(dateString).toLocaleString([], { 
      month: 'short', 
      day: 'numeric',
      hour: '2-digit', 
      minute: '2-digit' 
    });
  };

  const handleSubmit = (e) => {
    e.preventDefault();
    console.log('Form submitted:', formData);
    setIsModalOpen(false);
    setFormData({ name: '', priority: 0 });
  };

  const AddCustomerModal = ({ isModalOpen, setIsModalOpen, onCustomerAdded }) => {
  const [formData, setFormData] = useState({
    name: '',
    priority: 'normal' // Changed to match backend expectations
  });
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState(null);

  const handleSubmit = async (e) => {
    e.preventDefault();
    setIsLoading(true);
    setError(null);

    // Map priority numbers to strings
    const priorityMap = {
      1: 'normal',
      2: 'priority',
      3: 'emergency'
    };

    // Prepare the data to send to backend
    const customerData = {
      name: formData.name,
      original_priority: priorityMap[formData.priority] || 'normal',
      effective_priority: priorityMap[formData.priority] || 'normal',
      arrival_time: new Date().toISOString(), // Current time
      status: 'waiting'
      // Don't send original_priority and effective_priority - let backend handle these
      // Don't send status - backend will set it to 'waiting'
    };

    console.log('Sending data to backend:', customerData);

    try {
      const response = await axios.post('http://localhost:8000/api/customers', customerData, {
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        }
      });

      console.log('Response:', response.data);

      if (response.data.success) {
        // Reset form
        setFormData({ name: '', priority: 'normal' });
        // Close modal
        setIsModalOpen(false);
        // Callback to parent component to refresh queue
        if (onCustomerAdded) {
          onCustomerAdded(response.data.data);
        }
      }
    } catch (error) {
      console.error('Error adding customer:', error);
      
      if (error.response) {
        // The request was made and the server responded with a status code
        // that falls out of the range of 2xx
        setError(error.response.data.message || 'Failed to add customer');
        console.error('Error response:', error.response.data);
      } else if (error.request) {
        // The request was made but no response was received
        setError('No response from server. Please check your connection.');
      } else {
        // Something happened in setting up the request that triggered an Error
        setError('Error setting up request: ' + error.message);
      }
    } finally {
      setIsLoading(false);
    }
  };

  return (
    <div className="w-full min-h-screen bg-[#FDFDFC] dark:bg-[#0a0a0a]">
      <div className="min-h-full">
        {/* Navigation */}
        <nav className="bg-gray-800/50 border-b border-gray-700">
          <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div className="flex h-16 items-center justify-between">
              <div className="flex items-center">
                <div className="shrink-0">
                  <h1 className="text-white text-lg font-semibold">Service Delivery</h1>
                </div>
              </div>
              <button 
                onClick={() => setIsModalOpen(true)}
                className="rounded-md bg-white/10 px-2.5 py-1.5 text-sm font-semibold text-white ring-1 ring-inset ring-white/5 hover:bg-white/20"
              >
                Add Customer
              </button>
            </div>
          </div>
        </nav>

        {/* Main Content */}
        <main>
          <div className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
            <div className="text-[#1b1b18] dark:text-[#EDEDEC]">
              <div className="mx-auto max-w-7xl">
                {/* Status and Tabs Row */}
                <div className="mb-6 flex items-center justify-between">
                  <div className="flex items-center gap-2">
                    {queueCustomers.some(c => c.status === 'serving') ? (
                      <span className="inline-flex items-center rounded-full bg-green-100 px-3 py-1 text-sm font-medium text-green-800 dark:bg-green-900 dark:text-green-100">
                        <span className="mr-1.5 h-2 w-2 rounded-full bg-green-500"></span>
                        {queueCustomers.find(c => c.status === 'serving')?.name} is being served
                      </span>
                    ) : (
                      <span className="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-sm font-medium text-gray-800 dark:bg-gray-900 dark:text-gray-100">
                        <span className="mr-1.5 h-2 w-2 rounded-full bg-gray-500"></span>
                        No one is being served
                      </span>
                    )}
                  </div>
                  
                  {/* Tab Bar */}
                  <div className="flex rounded-lg border border-[#19140035] dark:border-[#3E3E3A]">
                    <button
                      onClick={() => setActiveTab('queue')}
                      className={`rounded-l-lg px-4 py-2 text-sm font-medium transition-colors ${
                        activeTab === 'queue'
                          ? 'bg-[#1b1b18] text-white dark:bg-[#EDEDEC] dark:text-[#1b1b18]'
                          : 'text-[#1b1b18] hover:bg-[#1914000a] dark:text-[#EDEDEC] dark:hover:bg-[#EDEDEC0a]'
                      }`}
                    >
                      Queue ({queueCustomers.length})
                    </button>
                    <button
                      onClick={() => setActiveTab('all')}
                      className={`rounded-r-lg px-4 py-2 text-sm font-medium transition-colors ${
                        activeTab === 'all'
                          ? 'bg-[#1b1b18] text-white dark:bg-[#EDEDEC] dark:text-[#1b1b18]'
                          : 'text-[#1b1b18] hover:bg-[#1914000a] dark:text-[#EDEDEC] dark:hover:bg-[#EDEDEC0a]'
                      }`}
                    >
                      All Customers ({allCustomers.length})
                    </button>
                  </div>
                </div>

                {/* Table Container */}
                <div className="overflow-hidden rounded-lg border border-[#19140035] dark:border-[#3E3E3A]">
                  <table className="w-full text-left text-sm">
                    <thead className="bg-[#1914000a] dark:bg-[#EDEDEC0a]">
                      <tr>
                        <th className="w-1/4 px-4 py-3 font-medium">Name</th>
                        <th className="w-1/4 px-4 py-3 font-medium">Arrival Time</th>
                        <th className="w-1/4 px-4 py-3 font-medium">Priority</th>
                        <th className="w-1/4 px-4 py-3 font-medium">Status</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-[#19140035] dark:divide-[#3E3E3A]">
                      {(activeTab === 'queue' ? queueCustomers : allCustomers).map((customer) => (
                        <tr key={customer.id} className="hover:bg-[#19140005] dark:hover:bg-[#EDEDEC05]">
                          <td className="px-4 py-3 font-medium text-[#1b1b18] dark:text-[#EDEDEC]">
                            {customer.name}
                          </td>
                          <td className="px-4 py-3 text-[#1b1b18] dark:text-[#EDEDEC]">
                            {activeTab === 'queue' 
                              ? formatTime(customer.arrival_time)
                              : formatDateTime(customer.arrival_time)
                            }
                          </td>
                          <td className="px-4 py-3">
                            <span className="inline-flex items-center justify-center w-8 h-8 rounded-full bg-[#1914000a] dark:bg-[#EDEDEC0a] text-sm font-semibold">
                              {customer.effective_priority}
                            </span>
                          </td>
                          <td className="px-4 py-3">
                            <span className={`inline-flex rounded-full px-2 py-1 text-xs font-medium ${getStatusBadge(customer.status)}`}>
                              {customer.status.charAt(0).toUpperCase() + customer.status.slice(1)}
                            </span>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </main>
      </div>

      {/* Modal */}
      {isModalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center">
          {/* Backdrop */}
          <div 
            className="absolute inset-0 bg-black bg-opacity-50"
            onClick={() => setIsModalOpen(false)}
          ></div>
          
          {/* Modal Content */}
          <div className="relative w-full max-w-md rounded-lg bg-white p-6 shadow-xl dark:bg-[#1a1a1a]">
            <div className="mb-4 flex items-center justify-between">
              <h2 className="text-lg font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">
                Add Customer
              </h2>
              <button
                onClick={() => setIsModalOpen(false)}
                className="text-[#1b1b18] hover:text-[#62605b] dark:text-[#EDEDEC] dark:hover:text-[#a1a09a]"
              >
                <svg className="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M6 18L18 6M6 6l12 12" />
                </svg>
              </button>
            </div>
            
            <form onSubmit={handleSubmit} className="space-y-4">
              <div>
                <label className="mb-1 block text-sm font-medium text-[#1b1b18] dark:text-[#EDEDEC]">
                  Customer Name
                </label>
                <input
                  type="text"
                  value={formData.name}
                  onChange={(e) => setFormData({...formData, name: e.target.value})}
                  required
                  className="w-full rounded-md border border-[#19140035] px-3 py-2 text-sm text-[#1b1b18] focus:border-[#1915014a] focus:outline-none dark:border-[#3E3E3A] dark:bg-[#0a0a0a] dark:text-[#EDEDEC] dark:focus:border-[#62605b]"
                  placeholder="Enter customer name"
                  autoFocus
                />
              </div>
              
              <div>
                <label className="mb-1 block text-sm font-medium text-[#1b1b18] dark:text-[#EDEDEC]">
                  Priority Level
                </label>
                <select
                  value={formData.priority}
                  onChange={(e) => setFormData({...formData, priority: parseInt(e.target.value)})}
                  className="w-full rounded-md border border-[#19140035] px-3 py-2 text-sm text-[#1b1b18] focus:border-[#1915014a] focus:outline-none dark:border-[#3E3E3A] dark:bg-[#0a0a0a] dark:text-[#EDEDEC] dark:focus:border-[#62605b]"
                >
                  <option value="1">Normal </option>
                  <option value="2">Priority </option>
                  <option value="3">Emergency </option>
                  
                  
                </select>
                <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                  Higher priority customers will be served first
                </p>
              </div>
              
              <div className="flex justify-end gap-3 pt-4">
                <button
                  type="button"
                  onClick={() => setIsModalOpen(false)}
                  className="rounded-md border border-[#19140035] px-4 py-2 text-sm text-[#1b1b18] hover:border-[#1915014a] dark:border-[#3E3E3A] dark:text-[#EDEDEC] dark:hover:border-[#62605b]"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  className="rounded-md bg-[#1b1b18] px-4 py-2 text-sm font-medium text-white hover:bg-[#2a2a25] dark:bg-[#EDEDEC] dark:text-[#1b1b18] dark:hover:bg-[#d4d4d0]"
                >
                  Add to Queue
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}

  return (
    <AddCustomerModal
      isModalOpen={isModalOpen}
      setIsModalOpen={setIsModalOpen}
    />
  );
}

export default RegistrationForm;