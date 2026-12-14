import { useEffect, useState } from 'react';
import { useParams, Link } from 'react-router-dom';
import { motion } from 'framer-motion';
import ProductCard from '../components/ProductCard';
import { ProductGridSkeleton } from '../components/Skeleton';
import * as catalogoService from '../services/catalogoService';
import { staggerContainer } from '../motion';

export default function CollectionMarca() {
  const { marca } = useParams();
  const esTodos = marca === 'todos';

  const [productos, setProductos] = useState([]);
  const [tallas, setTallas] = useState([]);
  const [filtros, setFiltros] = useState({ talla: '', precioMin: '', precioMax: '' });
  const [cargando, setCargando] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    catalogoService.listarTallas().then(setTallas).catch(() => {});
  }, []);

  useEffect(() => {
    setCargando(true);
    setError('');
    catalogoService.listarProductos({ ...filtros, marca: esTodos ? undefined : marca })
      .then(setProductos)
      .catch(() => setError('No se pudo cargar el catalogo. Verifica que el backend este corriendo.'))
      .finally(() => setCargando(false));
  }, [filtros, marca, esTodos]);

  function actualizarFiltro(campo, valor) {
    setFiltros((prev) => ({ ...prev, [campo]: valor }));
  }

  return (
    <section className="collection-section">
      <div className="btn-back-container">
        <Link to="/coleccion" className="btn-back"><i className="fas fa-arrow-left"></i> Volver a marcas</Link>
      </div>

      <h1 className="brand-title">{esTodos ? 'Todo el catalogo' : `${marca} Collection`}</h1>

      <div className="filters-bar">
        <select value={filtros.talla} onChange={(e) => actualizarFiltro('talla', e.target.value)}>
          <option value="">Talla</option>
          {tallas.map((t) => (
            <option key={t.id_talla} value={t.num_talla}>{t.num_talla}</option>
          ))}
        </select>
        <input
          type="number"
          placeholder="Precio min"
          value={filtros.precioMin}
          onChange={(e) => actualizarFiltro('precioMin', e.target.value)}
        />
        <input
          type="number"
          placeholder="Precio max"
          value={filtros.precioMax}
          onChange={(e) => actualizarFiltro('precioMax', e.target.value)}
        />
      </div>

      {error && <p className="mensaje-error">{error}</p>}
      {!cargando && !error && productos.length === 0 && <p>No hay productos con esos filtros.</p>}

      {cargando ? (
        <ProductGridSkeleton />
      ) : (
        <motion.div
          className="product-grid"
          key={`${marca}-${filtros.talla}-${filtros.precioMin}-${filtros.precioMax}`}
          variants={staggerContainer}
          initial="hidden"
          animate="visible"
        >
          {productos.map((p) => (
            <ProductCard key={p.id_producto} producto={p} />
          ))}
        </motion.div>
      )}
    </section>
  );
}
