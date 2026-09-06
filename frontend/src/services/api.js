import axios from 'axios';

const create_customer = axios.post({

    baseURL: 'http://localhost:8000/api/customers',
    headers: {
        'Content-Type': 'application/json',
    },


});
export default create_customer;


const get_all_customers = axios.get({
    baseURL: 'http://localhost:8000/api/customers',
    headers: {
        'Content-Type': 'application/json',
    },
});
export { get_all_customers };

// queue apis

const get_queue = axios.get({
    baseURL: 'http://localhost:8000/api/queue',
    headers: {
        'Content-Type': 'application/json',
    },
});
export { get_queue };

