import { useEffect, useState } from 'react';
import { useParams, useNavigate, Link } from 'react-router-dom';
import { motion, AnimatePresence } from 'framer-motion';
import * as catalogoService from '../services/catalogoService';
import { useAuth } from '../context/AuthContext';
import { useCart } from '../context/CartContext';
import Reveal from '../components/Reveal';
import { PdpSkeleton } from '../components/Skeleton';

const PLACEHOLDER = 'images/placeholder.svg';

export default function ProductoDetalle() {
  const { id } = useParams();
  const { usuario } = useAuth();
  const { agregarItem } = useCart();
  const navigate = useNavigate();

  const [producto, setProducto] = useState(null);
  const [stockSeleccionado, setStockSeleccionado] = useState(null);
  const [error, setError] = useState('');

  useEffect(() => {
    setProducto(null);
    setStockSeleccionado(null);
    setError('');
    catalogoService.obtenerProducto(id).then(setProducto).catch(() => setError('Producto no encontrado'));
  }, [id]);

  async function handleAgregar() {
    setError('');
    if (!usuario) {
      navigate('/login');
      return;
    }
    if (!stockSeleccionado) {
      setError('Selecciona una talla');
      return;
    }
    try {
      await agregarItem(stockSeleccionado.id_stock, 1);
    } catch (err) {
      setError(err.response?.data?.error || 'No se pudo agregar al carrito');
    }
  }

  if (error && !producto) return <p className="mensaje-error">{error}</p>;
  if (!producto) {
    return (
      <div className="pdp-section">
        <div className="btn-back-container">
          <Link to="/coleccion" className="btn-back"><i className="fas fa-arrow-left"></i> Volver a la coleccion</Link>
        </div>
        <PdpSkeleton />
      </div>
    );
  }

  const imagen = producto.imagenes?.find((i) => i.es_principal)?.url_imagen || producto.imagenes?.[0]?.url_imagen;
  const marca = producto.tallas_stock?.[0]?.nombre_marca;

  return (
    <div className="pdp-section">
      <div className="btn-back-container">
        <Link to="/coleccion" className="btn-back"><i className="fas fa-arrow-left"></i> Volver a la coleccion</Link>
      </div>

      <div className="pdp-grid">
        <Reveal className="pdp-gallery">
          <img
            src={imagen || PLACEHOLDER}
            alt={producto.nombre_producto}
            className="pdp-main-image"
            onError={(e) => { e.currentTarget.src = PLACEHOLDER; }}
          />
        </Reveal>

        <Reveal className="pdp-details" delay={0.1}>
          <span className="pdp-brand">{marca}</span>
          <h1 className="pdp-title">{producto.nombre_producto}</h1>
          <div className="pdp-price">C$ {Number(producto.precio).toFixed(2)}</div>
          <p className="pdp-description">{producto.descripcion}</p>

          <div className="pdp-sizes">
            <div className="pdp-sizes-header">
              <span>Selecciona talla</span>
            </div>
            <div className="size-grid">
              {producto.tallas_stock?.map((s) => (
                <motion.button
                  key={s.id_stock}
                  className={`size-btn ${stockSeleccionado?.id_stock === s.id_stock ? 'active' : ''}`}
                  disabled={s.stock === 0}
                  onClick={() => setStockSeleccionado(s)}
                  whileHover={s.stock > 0 ? { scale: 1.06 } : {}}
                  whileTap={s.stock > 0 ? { scale: 0.94 } : {}}
                >
                  {s.num_talla}
                </motion.button>
              ))}
            </div>
            {stockSeleccionado && (
              <p className="pdp-stock-info">
                {stockSeleccionado.stock > 0 ? `${stockSeleccionado.stock} disponibles` : 'Agotado'}
              </p>
            )}
          </div>

          <div className="pdp-actions">
            <motion.button
              className="btn-add-cart"
              onClick={handleAgregar}
              whileHover={{ scale: 1.02 }}
              whileTap={{ scale: 0.97 }}
            >
              Agregar al carrito
            </motion.button>
          </div>

          <AnimatePresence mode="wait">
            {error && (
              <motion.p
                key="error"
                className="mensaje-error"
                initial={{ opacity: 0, y: -6 }}
                animate={{ opacity: 1, y: 0 }}
                exit={{ opacity: 0 }}
              >
                {error}
              </motion.p>
            )}
          </AnimatePresence>
        </Reveal>
      </div>
    </div>
  );
}
