import React, { useState, useEffect, useCallback } from 'react';
import axios from 'axios';
import toast, { Toaster } from 'react-hot-toast';

function RegistrationForm() {
  const [activeTab, setActiveTab] = useState('queue');
  const [isModalOpen, setIsModalOpen] = useState(false);
  const [queueCustomers, setQueueCustomers] = useState([]);
  const [allCustomers, setAllCustomers] = useState([]);
  const [initialLoading, setInitialLoading] = useState(true);
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [error, setError] = useState(null);
  const [servingCustomer, setServingCustomer] = useState(null);

  const API_BASE_URL = 'http://localhost:8000/api';

  // Fetch queue data
  const fetchQueueData = useCallback(async (showLoader = false) => {
    try {
      if (showLoader) {
        setIsRefreshing(true);
      }
      
      const response = await axios.get(`${API_BASE_URL}/queue`);
      
      console.log('Queue API Response:', response.data);
      
      if (response.data.success) {
        setQueueCustomers(response.data.data.queue || []);
        setServingCustomer(response.data.data.currently_serving || null);
      }
    } catch (error) {
      console.error('Error fetching queue:', error);
      if (showLoader) {
        toast.error('Failed to load queue');
      }
    } finally {
      setIsRefreshing(false);
      setInitialLoading(false);
    }
  }, [API_BASE_URL]);

  // Fetch all customers
  const fetchAllCustomers = useCallback(async () => {
    try {
      const response = await axios.get(`${API_BASE_URL}/customers`);
      
      console.log('All Customers Response:', response.data);
      
      if (response.data.success) {
        setAllCustomers(response.data.data || []);
      }
    } catch (error) {
      console.error('Error fetching customers:', error);
    }
  }, [API_BASE_URL]);

  // Load data on component mount
  useEffect(() => {
    fetchQueueData(true);
    fetchAllCustomers();
    
    const interval = setInterval(() => {
      fetchQueueData(false);
      fetchAllCustomers();
    }, 30000);
    
    return () => clearInterval(interval);
  }, [fetchQueueData, fetchAllCustomers]);

  // Handle adding customer
  const handleAddCustomer = async (customerData) => {
    try {
      const response = await axios.post(`${API_BASE_URL}/customers`, customerData, {
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        }
      });

      if (response.data.success) {
        setIsModalOpen(false);
        toast.success('Customer added successfully!');
        await fetchQueueData(false);
        await fetchAllCustomers();
      }
    } catch (error) {
      console.error('Error adding customer:', error);
      toast.error('Failed to add customer');
      throw error;
    }
  };

  // Handle serving a specific customer (PATCH to update status)
  const handleServeCustomer = async (customerId) => {
      try {
        const response = await axios.patch(
          `${API_BASE_URL}/queue/${customerId}`,
          { status: STATUS.BEING_SERVED },  // Send integer instead of string
          {
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            }
          }
        );
      
      console.log('Serve response:', response.data);
      
      if (response.data.success) {
        toast.success(`Now serving: ${response.data.data.name}`);
        await fetchQueueData(false);
        await fetchAllCustomers();
      }
    } catch (error) {
      console.error('Error serving customer:', error);
      
      if (error.response) {
        toast.error(error.response.data.message || 'Failed to serve customer');
      } else if (error.request) {
        toast.error('No response from server. Check if backend is running.');
      } else {
        toast.error('Error making request');
      }
    }
  };

  // Handle completing current service
  const handleCompleteServing = async () => {
    try {
      console.log('Completing current service...');
      
      const response = await axios.patch(`${API_BASE_URL}/queue/${servingCustomer.id}`, {
        status: STATUS.COMPLETED
      }, {
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        }
      });
      
      console.log('Complete response:', response.data);
      
      if (response.data.success) {
        toast.success('Service completed!');
        await fetchQueueData(false);
        await fetchAllCustomers();
      }
    } catch (error) {
      console.error('Error completing service:', error);
      
      if (error.response) {
        toast.error(error.response.data.message || 'Failed to complete service');
      } else {
        toast.error('Error completing service');
      }
    }
  };

  // Handle returning customer to queue
  const handleReturnToQueue = async (customerId) => {
    try {
      const response = await axios.patch(`${API_BASE_URL}/queue/${customerId}`, {
        status: 0
      }, {
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        }
      });

      if (response.data.success) {
        toast.success('Customer returned to queue');
        await fetchQueueData(false);
        await fetchAllCustomers();
      }
    } catch (error) {
      console.error('Error returning to queue:', error);
      toast.error('Failed to return customer to queue');
    }
  };

  // Handle cancelling customer
  const handleCancelCustomer = async (customerId) => {
    if (!window.confirm('Are you sure you want to cancel this customer?')) {
      return;
    }

    try {
      const response = await axios.delete(`${API_BASE_URL}/queue/${customerId}`);
      
      if (response.data.success) {
        toast.success('Customer cancelled');
        await fetchQueueData(false);
        await fetchAllCustomers();
      }
    } catch (error) {
      console.error('Error cancelling customer:', error);
      toast.error('Failed to cancel customer');
    }
  };

  // Get status badge
  const getStatusBadge = (status) => {
    const statusStyles = {
      0: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300',
      1: 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300',
      2: 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
      3: 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
    };
    
    return statusStyles[status] || statusStyles.waiting;
  };

    const STATUS = {
    WAITING: 0,
    BEING_SERVED: 1,
    COMPLETED: 2,
    CANCELLED: 3,
  };
  
  const getStatusLabel = (status) => {
  const labels = {
    [STATUS.WAITING]: 'Waiting',
    [STATUS.BEING_SERVED]: 'Being Served',
    [STATUS.COMPLETED]: 'Completed',
    [STATUS.CANCELLED]: 'Cancelled',
  };
  return labels[status] || 'Unknown';
};

 

  // Format time
  const formatTime = (dateString) => {
    if (!dateString) return '—';
    return new Date(dateString).toLocaleTimeString([], { 
      hour: '2-digit', 
      minute: '2-digit' 
    });
  };

  // Format date time
  const formatDateTime = (dateString) => {
    if (!dateString) return '—';
    return new Date(dateString).toLocaleString([], { 
      month: 'short', 
      day: 'numeric',
      hour: '2-digit', 
      minute: '2-digit' 
    });
  };

  // Get priority badge
  const getPriorityBadge = (priority) => {
    const priorityStyles = {
      1: 'bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300',
      2: 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300',
      3: 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
    };
    
    const priorityLabels = {
      1: 'Normal',
      2: 'Priority',
      3: 'Emergency',
    };
    
    return (
      <span className={`inline-flex items-center justify-center rounded-full px-3 py-1 text-xs font-medium ${priorityStyles[priority] || priorityStyles[1]}`}>
        {priorityLabels[priority] || priority}
      </span>
    );
  };

  const formatWaitingTime = (waitingTime) => {
    if (!waitingTime) return '—';
    
    if (waitingTime.human_readable) {
      return waitingTime.human_readable;
    }
    
    if (waitingTime.minutes !== undefined) {
      const totalMinutes = Math.floor(waitingTime.minutes);
      
      if (totalMinutes < 1) return 'Just arrived';
      if (totalMinutes < 60) return `${totalMinutes} min`;
      
      const hours = Math.floor(totalMinutes / 60);
      const minutes = totalMinutes % 60;
      
      if (minutes > 0) return `${hours} hr ${minutes} min`;
      return `${hours} hr`;
    }
    
    return '—';
  };

  // Show loading
  if (initialLoading) {
    return (
      <div className="flex items-center justify-center min-h-screen bg-[#FDFDFC] dark:bg-[#0a0a0a]">
        <div className="text-center">
          <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-gray-900 dark:border-white mx-auto"></div>
          <p className="mt-4 text-lg text-[#1b1b18] dark:text-[#EDEDEC]">Loading queue...</p>
        </div>
      </div>
    );
  }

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
              <div className="flex items-center gap-3">
                <button
                  onClick={() => fetchQueueData(true)}
                  disabled={isRefreshing}
                  className="rounded-md bg-white/10 px-2.5 py-1.5 text-sm font-semibold text-white ring-1 ring-inset ring-white/5 hover:bg-white/20 disabled:opacity-50"
                >
                  {isRefreshing ? 'Refreshing...' : 'Refresh'}
                </button>
                
                <button 
                  onClick={() => setIsModalOpen(true)}
                  className="rounded-md bg-white/10 px-2.5 py-1.5 text-sm font-semibold text-white ring-1 ring-inset ring-white/5 hover:bg-white/20"
                >
                  Add Customer
                </button>
              </div>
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
                    {servingCustomer ? (
                      <div className="flex flex-col items-center gap-2">
                        <span className="inline-flex items-center rounded-full bg-green-100 px-3 py-1 text-sm font-medium text-green-800 dark:bg-green-900 dark:text-green-100">
                          <span className="mr-1.5 h-2 w-2 rounded-full bg-green-500"></span>
                          {servingCustomer.name} is being served
                        </span>
                        <div className="flex gap-2">
                          <button
                            onClick={handleCompleteServing}
                            className="p-2 rounded-full bg-green-600 text-white hover:bg-green-700"
                            title="Complete service"
                          >
                            <svg className="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" />
                            </svg>
                          </button>

                          <button
                            onClick={() => handleReturnToQueue(servingCustomer.id)}
                            className="p-2 rounded-full bg-yellow-600 text-white hover:bg-yellow-700"
                            title="Return to queue"
                          >
                            <svg className="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M11 15l-3-3m0 0l3-3m-3 3h8M3 12a9 9 0 1118 0 9 9 0 01-18 0z" />
                            </svg>
                          </button>
                        </div>
                      </div>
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
                <div className="relative overflow-hidden rounded-lg border border-[#19140035] dark:border-[#3E3E3A]">
                  {isRefreshing && (
                    <div className="absolute top-0 left-0 right-0 h-0.5 bg-blue-500 animate-pulse"></div>
                  )}
                  
                  <table className="w-full text-left text-sm">
                    <thead className="bg-[#1914000a] dark:bg-[#EDEDEC0a]">
                      <tr>
                        <th className="w-1/4 px-4 py-3 font-medium">Name</th>
                        <th className="w-1/4 px-4 py-3 font-medium">Service Type</th>
                        <th className="w-1/4 px-4 py-3 font-medium">Arrival Time</th>                        
                        {activeTab === 'queue' && (
                          <th className="w-1/4 px-4 py-3 font-medium">Waiting Time</th>
                        )}
                        <th className="w-1/4 px-4 py-3 font-medium">Original Priority</th>
                        <th className="w-1/4 px-4 py-3 font-medium">Effective Priority</th>
                        <th className="w-1/4 px-4 py-3 font-medium">Status</th>
                        <th className="w-1/4 px-4 py-3 font-medium">Actions</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-[#19140035] dark:divide-[#3E3E3A]">
                      {(activeTab === 'queue' ? queueCustomers : allCustomers).length === 0 ? (
                        <tr>
                          <td colSpan={activeTab === 'queue' ? 8 : 7} className="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                            {activeTab === 'queue' ? 'No customers in queue' : 'No customers found'}
                          </td>
                        </tr>
                      ) : (
                        (activeTab === 'queue' ? queueCustomers : allCustomers).map((customer, index) => (
                          <tr key={customer.id} className={`hover:bg-[#19140005] dark:hover:bg-[#EDEDEC05] ${index === 0 && activeTab === 'queue' && !servingCustomer ? 'bg-blue-50 dark:bg-blue-900/10' : ''}`}>
                            <td className="px-4 py-3 font-medium text-[#1b1b18] dark:text-[#EDEDEC]">
                              {index === 0 && activeTab === 'queue' && !servingCustomer && (
                                <span className="mr-2 inline-flex items-center rounded-full bg-blue-100 px-2 py-0.5 text-xs font-medium text-blue-800 dark:bg-blue-900 dark:text-blue-100">
                                  Next
                                </span>
                              )}
                              {customer.name}
                            </td>
                            <td className="px-4 py-3 text-[#1b1b18] dark:text-[#EDEDEC]">
                              {customer.service_type}
                            </td>
                            <td className="px-4 py-3 text-[#1b1b18] dark:text-[#EDEDEC]">
                              {activeTab === 'queue' 
                                ? formatTime(customer.arrival_time)
                                : formatDateTime(customer.arrival_time)
                              }
                            </td>
                            {activeTab === 'queue' && (
                              <td className="px-4 py-3">
                                <span className="inline-flex items-center gap-1 text-[#1b1b18] dark:text-[#EDEDEC]">
                                  <svg className="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                  </svg>
                                  {formatWaitingTime(customer.waiting_time)}
                                </span>
                              </td>
                            )}
                            <td className="px-4 py-3">
                              {getPriorityBadge(customer.original_priority)}
                            </td>
                            <td className="px-4 py-3">
                              {getPriorityBadge(customer.effective_priority)}
                            </td>
                            <td className="px-4 py-3">
                              <span className={`inline-flex rounded-full px-2 py-1 text-xs font-medium ${getStatusBadge(customer.status)}`}>
                                {getStatusLabel(customer.status)}
                              </span>
                            </td>
                            <td className="px-4 py-3">
                              {activeTab === 'queue' && (
                                <div className="flex items-center gap-2">
                                  {/* Serve button - only on first customer and only if no one is being served */}
                                  {index === 0 && !servingCustomer && (
                                    <button
                                      onClick={() => handleServeCustomer(customer.id)}
                                      className="p-1.5 rounded-md bg-green-600 text-white hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition-colors duration-200"
                                      title="Serve this customer"
                                    >
                                      <svg className="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M13 10V3L4 14h7v7l9-11h-7z" />
                                      </svg>
                                    </button>
                                  )}
                                  
                                  {/* Cancel button */}
                                  <button
                                    onClick={() => handleCancelCustomer(customer.id)}
                                    className="p-1.5 rounded-md bg-red-600 text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition-colors duration-200"
                                    title="Cancel this customer"
                                  >
                                    <svg className="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                  </button>
                                </div>
                              )}
                            </td>
                          </tr>
                        ))
                      )}
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </main>
      </div>

      {/* Modal - Add Customer */}
      {isModalOpen && <AddCustomerModal 
        isModalOpen={isModalOpen}
        setIsModalOpen={setIsModalOpen}
        onCustomerAdded={handleAddCustomer}
      />}

      {/* Toast Container */}
      <Toaster 
        position="bottom-right"
        toastOptions={{
          duration: 4000,
          style: {
            background: '#363636',
            color: '#fff',
            padding: '16px',
            borderRadius: '8px',
          },
        }}
      />
    </div>
  );
}

// Separate Modal Component (unchanged)
function AddCustomerModal({ isModalOpen, setIsModalOpen, onCustomerAdded }) {
  const [formData, setFormData] = useState({
    name: '',
    service_type: 'general',  // Default service type
    priority: 1
  });
  const [isLoading, setIsLoading] = useState(false);

  const handleSubmit = async (e) => {
    e.preventDefault();
    setIsLoading(true);

    const customerData = {
      name: formData.name,
      arrival_time: new Date().toISOString(),
      original_priority: parseInt(formData.priority),
      effective_priority: parseInt(formData.priority),
      status: 0,
      service_type: formData.service_type
    };

    try {
      const response = await axios.post('http://localhost:8000/api/customers', customerData, {
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        }
      });

      if (response.data.success) {
        setFormData({ name: '', priority: 1 });
        setIsModalOpen(false);
        
        if (onCustomerAdded) {
          await onCustomerAdded(response.data.data);
        }
      }
    } catch (error) {
      console.error('Error adding customer:', error);
      
      let errorMessage = 'Failed to add customer';
      
      if (error.response) {
        if (error.response.data.errors) {
          const errors = error.response.data.errors;
          errorMessage = Object.values(errors)[0][0];
        } else {
          errorMessage = error.response.data.message || 'Server error occurred';
        }
      } else if (error.request) {
        errorMessage = 'No response from server. Please check your connection.';
      }
      
      toast.error(errorMessage);
    } finally {
      setIsLoading(false);
    }
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center">
      <div 
        className="absolute inset-0 bg-black bg-opacity-50"
        onClick={() => setIsModalOpen(false)}
      ></div>
      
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
              Service Type
            </label>
            <select
              value={formData.service_type}
              onChange={(e) => setFormData({...formData, service_type: e.target.value})}
              className="w-full rounded-md border border-[#19140035] px-3 py-2 text-sm text-[#1b1b18] focus:border-[#1915014a] focus:outline-none dark:border-[#3E3E3A] dark:bg-[#0a0a0a] dark:text-[#EDEDEC] dark:focus:border-[#62605b]"
              required
            >
              <option value="general">General Consultation</option>
              <option value="follow_up">Follow-up Visit</option>
              <option value="prescription">Prescription Refill</option>
              <option value="lab_test">Lab Test</option>
              <option value="emergency">Emergency</option>
              <option value="vaccination">Vaccination</option>
              <option value="checkup">Regular Check-up</option>
            </select>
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
              <option value={1}>Normal</option>
              <option value={2}>Priority</option>
              <option value={3}>Emergency</option>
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
              disabled={isLoading}
              className="rounded-md bg-[#1b1b18] px-4 py-2 text-sm font-medium text-white hover:bg-[#2a2a25] dark:bg-[#EDEDEC] dark:text-[#1b1b18] dark:hover:bg-[#d4d4d0] disabled:opacity-50 disabled:cursor-not-allowed"
            >
              {isLoading ? 'Adding...' : 'Add to Queue'}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
}

export default RegistrationForm;