import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { motion, AnimatePresence } from 'framer-motion';
import { useAuth } from '../context/AuthContext';
import { useCart } from '../context/CartContext';

export default function Navbar() {
  const { usuario, logout } = useAuth();
  const { carrito } = useCart();
  const navigate = useNavigate();
  const [menuAbierto, setMenuAbierto] = useState(false);
  const [menuUsuarioAbierto, setMenuUsuarioAbierto] = useState(false);
  const totalItems = carrito.items.reduce((acc, item) => acc + item.cantidad, 0);

  function handleLogout() {
    logout();
    setMenuUsuarioAbierto(false);
    navigate('/');
  }

  function irBuscar() {
    navigate('/coleccion');
  }

  return (
    <motion.nav
      className="navbar"
      initial={{ y: -80, opacity: 0 }}
      animate={{ y: 0, opacity: 1 }}
      transition={{ duration: 0.45, ease: [0.22, 1, 0.36, 1] }}
    >
      <div className="nav-container">
        <Link to="/" className="logo">Kine<span>tic</span></Link>

        <button className="hamburger" onClick={() => setMenuAbierto((v) => !v)} aria-label="Menu">
          <span></span>
          <span></span>
          <span></span>
        </button>

        <ul className={`nav-links ${menuAbierto ? 'open' : ''}`}>
          <li><Link to="/" className="nav-item" onClick={() => setMenuAbierto(false)}>Home</Link></li>
          <li><Link to="/coleccion" className="nav-item" onClick={() => setMenuAbierto(false)}>Collection</Link></li>
          <li><Link to="/about" className="nav-item" onClick={() => setMenuAbierto(false)}>About Us</Link></li>
          <li><Link to="/contacto" className="nav-item" onClick={() => setMenuAbierto(false)}>Contact</Link></li>
        </ul>

        <div className="nav-icons">
          <button className="icon-btn" onClick={irBuscar} aria-label="Buscar">
            <i className="fas fa-search"></i>
          </button>

          <div className="user-menu">
            <button
              className="icon-btn"
              aria-label="Cuenta"
              onClick={() => (usuario ? setMenuUsuarioAbierto((v) => !v) : navigate('/login'))}
            >
              <i className="far fa-user"></i>
            </button>
            <AnimatePresence>
              {usuario && menuUsuarioAbierto && (
                <motion.div
                  className="user-dropdown"
                  initial={{ opacity: 0, y: -8, scale: 0.97 }}
                  animate={{ opacity: 1, y: 0, scale: 1 }}
                  exit={{ opacity: 0, y: -8, scale: 0.97 }}
                  transition={{ duration: 0.18 }}
                >
                  <span className="user-dropdown-name">Hola, {usuario.nombre_usuario}</span>
                  <Link to="/pedidos" onClick={() => setMenuUsuarioAbierto(false)}>Mis pedidos</Link>
                  <button onClick={handleLogout}>Salir</button>
                </motion.div>
              )}
            </AnimatePresence>
          </div>

          <Link to="/carrito" className="icon-btn" aria-label="Carrito">
            <i className="fas fa-shopping-bag"></i>
            {totalItems > 0 && <span className="cart-count">{totalItems}</span>}
          </Link>
        </div>
      </div>
    </motion.nav>
  );
}
