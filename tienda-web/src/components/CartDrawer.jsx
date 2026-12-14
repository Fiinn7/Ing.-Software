import { useEffect } from 'react';
import { Link, useLocation } from 'react-router-dom';
import { motion, AnimatePresence } from 'framer-motion';
import { useCart } from '../context/CartContext';

const PLACEHOLDER = 'images/placeholder.svg';

export default function CartDrawer() {
  const { carrito, drawerAbierto, cerrarDrawer } = useCart();
  const location = useLocation();
  const subtotal = carrito.items.reduce((acc, item) => acc + item.precio * item.cantidad, 0);

  useEffect(() => {
    cerrarDrawer();
  }, [location.pathname]);

  return (
    <AnimatePresence>
      {drawerAbierto && (
        <>
          <motion.div
            className="drawer-backdrop"
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            onClick={cerrarDrawer}
          />
          <motion.aside
            className="cart-drawer"
            initial={{ x: '100%' }}
            animate={{ x: 0 }}
            exit={{ x: '100%' }}
            transition={{ duration: 0.32, ease: [0.22, 1, 0.36, 1] }}
          >
            <div className="cart-drawer-header">
              <h3>Tu carrito</h3>
              <button className="btn-close" onClick={cerrarDrawer} aria-label="Cerrar">
                <i className="fas fa-times"></i>
              </button>
            </div>

            <div className="cart-drawer-items">
              {carrito.items.length === 0 && <p className="cart-drawer-vacio">Tu carrito esta vacio.</p>}
              {carrito.items.map((item) => (
                <div key={item.id_detalle_carrito} className="cart-drawer-item">
                  <img
                    src={item.imagen_principal || PLACEHOLDER}
                    alt={item.nombre_producto}
                    onError={(e) => { e.currentTarget.src = PLACEHOLDER; }}
                  />
                  <div className="cart-drawer-item-info">
                    <h4>{item.nombre_producto}</h4>
                    <p>{item.nombre_marca} - Talla {item.num_talla}</p>
                    <p className="cart-drawer-item-price">
                      {item.cantidad} x C$ {Number(item.precio).toFixed(2)}
                    </p>
                  </div>
                </div>
              ))}
            </div>

            {carrito.items.length > 0 && (
              <div className="cart-drawer-footer">
                <div className="cart-drawer-total">
                  <span>Subtotal</span>
                  <span>C$ {subtotal.toFixed(2)}</span>
                </div>
                <Link to="/carrito" className="btn-primary" onClick={cerrarDrawer}>
                  Ver carrito y finalizar compra
                </Link>
              </div>
            )}
          </motion.aside>
        </>
      )}
    </AnimatePresence>
  );
}
