import { useState } from 'react';
import { useNavigate, Link } from 'react-router-dom';
import { motion } from 'framer-motion';
import { useAuth } from '../context/AuthContext';
import { useCart } from '../context/CartContext';

export default function Login() {
  const { login } = useAuth();
  const { refrescar } = useCart();
  const navigate = useNavigate();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [cargando, setCargando] = useState(false);

  async function handleSubmit(e) {
    e.preventDefault();
    setError('');
    setCargando(true);
    try {
      await login(email, password);
      await refrescar();
      navigate('/');
    } catch (err) {
      setError(err.response?.data?.error || 'No se pudo iniciar sesion');
    } finally {
      setCargando(false);
    }
  }

  return (
    <div className="auth-page">
      <div className="auth-page-image">
        <img
          src="https://images.unsplash.com/photo-1515955656352-a1fa3ffcd111?auto=format&fit=crop&w=800&q=80"
          alt="Sneaker Culture"
        />
      </div>
      <div className="auth-page-form-container">
        <a className="auth-otro-panel" href="../index.php">Otro Panel</a>
        <motion.div
          className="auth-page-form-wrapper"
          initial={{ opacity: 0, y: 20 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: 0.4, ease: [0.22, 1, 0.36, 1] }}
        >
          <h1>Bienvenido de nuevo</h1>
          <p className="auth-subtitle">Inicia sesion para acceder a tu coleccion, checkout rapido e historial de pedidos.</p>
          <form onSubmit={handleSubmit} className="form-auth">
            <label>Email
              <input type="email" value={email} onChange={(e) => setEmail(e.target.value)} required />
            </label>
            <label>Contrasena
              <input type="password" value={password} onChange={(e) => setPassword(e.target.value)} required />
            </label>
            {error && <p className="mensaje-error">{error}</p>}
            <motion.button
              className="btn-primary"
              type="submit"
              disabled={cargando}
              whileHover={{ scale: 1.02 }}
              whileTap={{ scale: 0.97 }}
            >
              {cargando ? 'Ingresando...' : 'Ingresar'}
            </motion.button>
          </form>
          <p className="auth-switch">No tienes cuenta? <Link to="/registro">Registrate aqui</Link></p>
        </motion.div>
      </div>
    </div>
  );
}
