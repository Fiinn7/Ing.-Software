import { Link } from 'react-router-dom';
import { motion } from 'framer-motion';
import { fadeItem } from '../motion';
import { esPocasUnidades } from '../utils/badges';

const PLACEHOLDER = 'images/placeholder.svg';

export default function ProductCard({ producto }) {
  const pocasUnidades = esPocasUnidades(producto.stock_total);

  return (
    <motion.div variants={fadeItem}>
      <Link to={`/productos/${producto.id_producto}`} className="product-card">
        <div className="product-card-img">
          {pocasUnidades && (
            <div className="product-badges">
              <span className="badge badge-stock">Pocas unidades</span>
            </div>
          )}
          <img
            src={producto.imagen_principal || PLACEHOLDER}
            alt={producto.nombre_producto}
            onError={(e) => { e.currentTarget.src = PLACEHOLDER; }}
          />
        </div>
        <div className="product-card-body">
          <span className="product-category">{producto.nombre_marca}</span>
          <h3>{producto.nombre_producto}</h3>
          <p className="product-description">{producto.descripcion}</p>
          <div className="product-card-footer">
            <span className="product-price">C$ {Number(producto.precio).toFixed(2)}</span>
            <span className="btn-buy">Ver mas</span>
          </div>
          <p className="product-sizes">
            Tallas: {producto.tallas_disponibles?.length ? producto.tallas_disponibles.join(', ') : 'Agotado'}
          </p>
        </div>
      </Link>
    </motion.div>
  );
}
