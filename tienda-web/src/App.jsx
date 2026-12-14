import { useEffect } from 'react';
import { Routes, Route, useLocation } from 'react-router-dom';
import { AnimatePresence, motion } from 'framer-motion';
import Navbar from './components/Navbar';
import Footer from './components/Footer';
import CartDrawer from './components/CartDrawer';
import ProtectedRoute from './components/ProtectedRoute';
import Home from './pages/Home';
import Collection from './pages/Collection';
import CollectionMarca from './pages/CollectionMarca';
import About from './pages/About';
import Contact from './pages/Contact';
import ProductoDetalle from './pages/ProductoDetalle';
import Login from './pages/Login';
import Registro from './pages/Registro';
import Carrito from './pages/Carrito';
import HistorialPedidos from './pages/HistorialPedidos';

const RUTAS_SIN_NAVBAR = ['/login', '/registro'];

export default function App() {
  const location = useLocation();
  const ocultarNavbar = RUTAS_SIN_NAVBAR.includes(location.pathname);

  useEffect(() => {
    document.body.classList.toggle('sin-navbar', ocultarNavbar);
  }, [ocultarNavbar]);

  return (
    <>
      {!ocultarNavbar && <Navbar />}
      <main className="main-container">
        <AnimatePresence mode="wait">
          <motion.div
            key={location.pathname}
            initial={{ opacity: 0, y: 14 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, y: -14 }}
            transition={{ duration: 0.28, ease: 'easeInOut' }}
          >
            <Routes location={location}>
              <Route path="/" element={<Home />} />
              <Route path="/coleccion" element={<Collection />} />
              <Route path="/coleccion/:marca" element={<CollectionMarca />} />
              <Route path="/about" element={<About />} />
              <Route path="/contacto" element={<Contact />} />
              <Route path="/productos/:id" element={<ProductoDetalle />} />
              <Route path="/login" element={<Login />} />
              <Route path="/registro" element={<Registro />} />
              <Route path="/carrito" element={<ProtectedRoute><Carrito /></ProtectedRoute>} />
              <Route path="/pedidos" element={<ProtectedRoute><HistorialPedidos /></ProtectedRoute>} />
            </Routes>
          </motion.div>
        </AnimatePresence>
      </main>
      <Footer />
      <CartDrawer />
    </>
  );
}
