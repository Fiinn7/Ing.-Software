import api from './api';

export function verCarrito() {
  return api.get('/carrito').then((res) => res.data);
}

export function agregarItem(idStock, cantidad) {
  return api.post('/carrito/items', { idStock, cantidad }).then((res) => res.data);
}

export function eliminarItem(idDetalle) {
  return api.delete(`/carrito/items/${idDetalle}`).then((res) => res.data);
}
