import api from './api';

export function listarProductos(filtros = {}) {
  const params = {};
  if (filtros.categoria) params.categoria = filtros.categoria;
  if (filtros.talla) params.talla = filtros.talla;
  if (filtros.marca) params.marca = filtros.marca;
  if (filtros.genero) params.genero = filtros.genero;
  if (filtros.precioMin) params.precioMin = filtros.precioMin;
  if (filtros.precioMax) params.precioMax = filtros.precioMax;
  return api.get('/productos', { params }).then((res) => res.data);
}

export function obtenerProducto(id) {
  return api.get(`/productos/${id}`).then((res) => res.data);
}

export function obtenerConfig() {
  return api.get('/config').then((res) => res.data);
}

export function listarCategorias() {
  return api.get('/categorias').then((res) => res.data);
}

export function listarMarcas() {
  return api.get('/marcas').then((res) => res.data);
}

export function listarTallas() {
  return api.get('/tallas').then((res) => res.data);
}
