import { useState } from 'react';
import { useNavigate, Link } from 'react-router-dom';
import { motion, AnimatePresence } from 'framer-motion';
import { useAuth } from '../context/AuthContext';

const VACIO = {
  nombreUsuario: '',
  email: '',
  password: '',
  nombres: '',
  apellidos: '',
  direccion: '',
};

export default function Registro() {
  const { registrar } = useAuth();
  const navigate = useNavigate();
  const [datos, setDatos] = useState(VACIO);
  const [confirmar, setConfirmar] = useState('');
  const [verPass, setVerPass] = useState(false);
  const [paso, setPaso] = useState(1);
  const [exito, setExito] = useState(false);
  const [error, setError] = useState('');
  const [cargando, setCargando] = useState(false);

  function actualizar(campo, valor) {
    setDatos((prev) => ({ ...prev, [campo]: valor }));
  }

  function irAContrasena(e) {
    e.preventDefault();
    setError('');
    setPaso(2);
  }

  async function handleSubmit(e) {
    e.preventDefault();
    setError('');
    if (datos.password !== confirmar) {
      setError('Las contrasenas no coinciden.');
      return;
    }
    setCargando(true);
    try {
      await registrar(datos);
      setExito(true);
    } catch (err) {
      setError(err.response?.data?.error || 'No se pudo completar el registro');
    } finally {
      setCargando(false);
    }
  }

  return (
    <div className="auth-page">
      <div className="auth-page-image">
        <img
          src="https://images.unsplash.com/photo-1595950653106-6c9ebd614d3a?auto=format&fit=crop&w=800&q=80"
          alt="Sneaker Culture"
        />
      </div>
      <div className="auth-page-form-container">
        <motion.div
          className="auth-page-form-wrapper"
          initial={{ opacity: 0, y: 20 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: 0.4, ease: [0.22, 1, 0.36, 1] }}
        >
          <AnimatePresence mode="wait">
            {exito ? (
              <motion.div
                key="exito"
                className="registro-exito"
                initial={{ opacity: 0, y: 16 }}
                animate={{ opacity: 1, y: 0 }}
                exit={{ opacity: 0 }}
                transition={{ duration: 0.35 }}
              >
                <motion.div
                  className="exito-check"
                  initial={{ scale: 0, rotate: -30 }}
                  animate={{ scale: 1, rotate: 0 }}
                  transition={{ type: 'spring', stiffness: 260, damping: 16 }}
                >
                  <i className="fa-solid fa-check" />
                </motion.div>
                <h1>Registro exitoso</h1>
                <p className="auth-subtitle">
                  Tu cuenta fue creada con exito. Ya puedes iniciar sesion para empezar a comprar.
                </p>
                <motion.button
                  className="btn-primary"
                  onClick={() => navigate('/login')}
                  whileHover={{ scale: 1.02 }}
                  whileTap={{ scale: 0.97 }}
                >
                  Iniciar sesion
                </motion.button>
              </motion.div>
            ) : paso === 1 ? (
              <motion.div
                key="paso1"
                initial={{ opacity: 0, x: 20 }}
                animate={{ opacity: 1, x: 0 }}
                exit={{ opacity: 0, x: -20 }}
                transition={{ duration: 0.3 }}
              >
                <h1>Crear cuenta</h1>
                <p className="auth-subtitle">Registrate para guardar tu carrito, hacer checkout y revisar tu historial.</p>
                <span className="registro-pasos">Paso 1 de 2 · Tus datos</span>
                <form onSubmit={irAContrasena} className="form-auth">
                  <label>Nombre de usuario
                    <input value={datos.nombreUsuario} onChange={(e) => actualizar('nombreUsuario', e.target.value)} required />
                  </label>
                  <label>Email
                    <input type="email" value={datos.email} onChange={(e) => actualizar('email', e.target.value)} required />
                  </label>
                  <label>Nombres
                    <input value={datos.nombres} onChange={(e) => actualizar('nombres', e.target.value)} required />
                  </label>
                  <label>Apellidos
                    <input value={datos.apellidos} onChange={(e) => actualizar('apellidos', e.target.value)} required />
                  </label>
                  <label>Direccion
                    <input value={datos.direccion} onChange={(e) => actualizar('direccion', e.target.value)} />
                  </label>
                  <motion.button
                    className="btn-primary"
                    type="submit"
                    whileHover={{ scale: 1.02 }}
                    whileTap={{ scale: 0.97 }}
                  >
                    Continuar
                  </motion.button>
                </form>
                <p className="auth-switch">Ya tienes cuenta? <Link to="/login">Inicia sesion</Link></p>
              </motion.div>
            ) : (
              <motion.div
                key="paso2"
                initial={{ opacity: 0, x: 20 }}
                animate={{ opacity: 1, x: 0 }}
                exit={{ opacity: 0, x: -20 }}
                transition={{ duration: 0.3 }}
              >
                <h1>Crea tu contrasena</h1>
                <p className="auth-subtitle">Ultimo paso: elige una contrasena segura para proteger tu cuenta.</p>
                <span className="registro-pasos">Paso 2 de 2 · Seguridad</span>
                <form onSubmit={handleSubmit} className="form-auth">
                  <label>Contrasena
                    <div className="input-pass">
                      <input
                        type={verPass ? 'text' : 'password'}
                        value={datos.password}
                        onChange={(e) => actualizar('password', e.target.value)}
                        required
                        minLength={8}
                        autoFocus
                      />
                      <button
                        type="button"
                        className="input-pass-toggle"
                        onClick={() => setVerPass((v) => !v)}
                        aria-label={verPass ? 'Ocultar contrasena' : 'Mostrar contrasena'}
                      >
                        <i className={`fa-solid ${verPass ? 'fa-eye-slash' : 'fa-eye'}`} />
                      </button>
                    </div>
                  </label>
                  <label>Confirmar contrasena
                    <input
                      type={verPass ? 'text' : 'password'}
                      value={confirmar}
                      onChange={(e) => setConfirmar(e.target.value)}
                      required
                      minLength={8}
                    />
                  </label>

                  {error && <p className="mensaje-error">{error}</p>}

                  <motion.button
                    className="btn-primary"
                    type="submit"
                    disabled={cargando}
                    whileHover={{ scale: 1.02 }}
                    whileTap={{ scale: 0.97 }}
                  >
                    {cargando ? 'Creando cuenta...' : 'Crear cuenta'}
                  </motion.button>
                </form>
                <button className="auth-volver" onClick={() => { setError(''); setPaso(1); }}>
                  <i className="fa-solid fa-chevron-left" /> Volver a mis datos
                </button>
              </motion.div>
            )}
          </AnimatePresence>
        </motion.div>
      </div>
    </div>
  );
}
