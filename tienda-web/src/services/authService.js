import api from './api';

export function login(email, password) {
  return api.post('/auth/login', { email, password }).then((res) => res.data);
}

export function logout() {
  return api.post('/auth/logout', {}).then((res) => res.data);
}

export function registrar(datos) {
  return api.post('/auth/register', datos).then((res) => res.data);
}
