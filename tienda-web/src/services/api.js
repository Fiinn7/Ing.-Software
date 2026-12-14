import axios from 'axios';

const api = axios.create({ baseURL: '../api.php' });

api.interceptors.response.use(undefined, (error) => {
  if (error.response?.status === 401 && localStorage.getItem('usuario')) {
    localStorage.removeItem('usuario');
    window.location.hash = '#/login';
    window.location.reload();
  }
  return Promise.reject(error);
});

export default api;
