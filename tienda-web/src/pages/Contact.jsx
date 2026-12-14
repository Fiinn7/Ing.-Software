import { useState } from 'react';
import { motion, AnimatePresence } from 'framer-motion';
import Reveal from '../components/Reveal';
import { staggerContainer, fadeItem, viewportOnce } from '../motion';

export default function Contact() {
  const [datos, setDatos] = useState({ nombre: '', email: '', asunto: '', mensaje: '' });
  const [enviado, setEnviado] = useState(false);

  function actualizar(campo, valor) {
    setDatos((prev) => ({ ...prev, [campo]: valor }));
  }

  function handleSubmit(e) {
    e.preventDefault();
    setEnviado(true);
    setDatos({ nombre: '', email: '', asunto: '', mensaje: '' });
  }

  return (
    <section className="contact-section">
      <div className="contact-header">
        <h1 className="brand-title">Contactanos</h1>
        <p className="sub-title">Tienes una pregunta? Escribenos.</p>
      </div>

      <Reveal className="contact-container">
        <form onSubmit={handleSubmit} className="form-auth">
          <label>Nombre completo
            <input value={datos.nombre} onChange={(e) => actualizar('nombre', e.target.value)} placeholder="Ej. Juan Perez" required />
          </label>
          <label>Correo electronico
            <input type="email" value={datos.email} onChange={(e) => actualizar('email', e.target.value)} placeholder="tu@correo.com" required />
          </label>
          <label>Asunto
            <input value={datos.asunto} onChange={(e) => actualizar('asunto', e.target.value)} placeholder="En que podemos ayudarte?" required />
          </label>
          <label>Mensaje
            <textarea rows={5} value={datos.mensaje} onChange={(e) => actualizar('mensaje', e.target.value)} placeholder="Escribe tu mensaje aqui..." required />
          </label>
          <motion.button type="submit" className="btn-primary" whileTap={{ scale: 0.97 }}>
            Enviar mensaje
          </motion.button>
          <AnimatePresence>
            {enviado && (
              <motion.p
                className="mensaje-exito"
                initial={{ opacity: 0, y: -6 }}
                animate={{ opacity: 1, y: 0 }}
                exit={{ opacity: 0 }}
              >
                Gracias por escribirnos! Te responderemos pronto.
              </motion.p>
            )}
          </AnimatePresence>
        </form>
      </Reveal>

      <motion.div
        className="contact-info-grid"
        variants={staggerContainer}
        initial="hidden"
        whileInView="visible"
        viewport={viewportOnce}
      >
        <motion.div className="info-item" variants={fadeItem}>
          <h4>📍 Direccion</h4>
          <p>Managua, Nicaragua</p>
        </motion.div>
        <motion.div className="info-item" variants={fadeItem}>
          <h4>📞 Telefono</h4>
          <p>+505 8888-0000</p>
        </motion.div>
        <motion.div className="info-item" variants={fadeItem}>
          <h4>📧 Correo</h4>
          <p>hola@kineticstore.com</p>
        </motion.div>
      </motion.div>
    </section>
  );
}
