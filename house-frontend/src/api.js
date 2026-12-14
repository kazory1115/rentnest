import axios from 'axios';

const requestTimeout = 10000;
const uploadTimeout = 60000;

const apiClient = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL,
  timeout: requestTimeout,
  headers: {
    'Content-Type': 'application/json',
  },
});

// Include the Laravel Sanctum personal access token for authenticated requests.
apiClient.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem('jwt_token');
    if (token && !config.headers.has('Authorization')) {
      config.headers.set('Authorization', `Bearer ${token}`);
    }
    if (config.timeout === requestTimeout && config.data instanceof FormData) {
      config.timeout = uploadTimeout;
    }
    return config;
  },
  (error) => {
    return Promise.reject(error);
  }
);

export default apiClient;
