import api from './api';

export function crearPedido(metodoPago) {
  return api.post('/pedidos', { metodoPago }).then((res) => res.data);
}

export function listarPedidos() {
  return api.get('/pedidos').then((res) => res.data);
}
