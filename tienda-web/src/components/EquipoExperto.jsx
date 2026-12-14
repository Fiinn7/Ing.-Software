import { useState, useEffect } from 'react';
import { motion, AnimatePresence } from 'framer-motion';
import Reveal from './Reveal';
import { staggerContainer, fadeItem, viewportOnce } from '../motion';

const MIEMBROS = [
  {
    id: 'jade',
    nombre: 'Jade Silva',
    rol: 'Directora Creativa',
    img: 'images/equipo/jade.jpg',
    desc: 'Responsable de la identidad visual de Kinetic. Dirige las campanas, el arte y la estetica de cada lanzamiento, cuidando que cada pieza cuente una historia coherente con el ADN de la marca.',
  },
  {
    id: 'john',
    nombre: 'John Barahona',
    rol: 'Gerente de Compras',
    img: 'images/equipo/john.jpg',
    desc: 'Selecciona y negocia todo el catalogo. Su ojo para las piezas correctas mantiene el inventario fresco, exclusivo y siempre un paso adelante de las tendencias.',
  },
  {
    id: 'osmar',
    nombre: 'Osmar Castro',
    rol: 'CEO & Fundador',
    img: 'images/equipo/osmar.jpg',
    desc: 'Fundador y director ejecutivo de Kinetic. Define la vision de la marca y lidera al equipo con una obsesion por el detalle y la cultura sneaker. Bajo su direccion, Kinetic paso de una idea a una curaduria reconocida.',
  },
  {
    id: 'antonio',
    nombre: 'Antonio Montiel',
    rol: 'Modelo de Marca',
    img: 'images/equipo/antonio.jpg',
    desc: 'El rostro (y las patas) de Kinetic. Protagoniza las campanas con un estilo inconfundible que define la actitud rebelde y autentica de la marca.',
  },
  {
    id: 'maikel',
    nombre: 'Maikel Martinez',
    rol: 'CTE',
    img: 'images/equipo/maikel.jpg',
    desc: 'Lidera la tecnologia detras de Kinetic. Construye y mantiene la plataforma para que la experiencia de compra sea rapida, segura y sin friccion en cada dispositivo.',
  },
];

const fullSrc = (id) => `images/equipo/${id}-full.jpg`;

export default function EquipoExperto() {
  const [activo, setActivo] = useState(null);
  const idx = activo ? MIEMBROS.findIndex((m) => m.id === activo.id) : -1;

  const navegar = (dir) => {
    if (idx < 0) return;
    setActivo(MIEMBROS[(idx + dir + MIEMBROS.length) % MIEMBROS.length]);
  };

  useEffect(() => {
    MIEMBROS.forEach((m) => {
      const i = new Image();
      i.src = fullSrc(m.id);
    });
  }, []);

  useEffect(() => {
    if (!activo) return;
    const onKey = (e) => {
      if (e.key === 'Escape') setActivo(null);
      else if (e.key === 'ArrowLeft') navegar(-1);
      else if (e.key === 'ArrowRight') navegar(1);
    };
    window.addEventListener('keydown', onKey);
    document.body.style.overflow = 'hidden';
    return () => {
      window.removeEventListener('keydown', onKey);
      document.body.style.overflow = '';
    };
  }, [activo]);

  return (
    <section className="equipo-section">
      <Reveal as="h2" className="section-title">EQUIPO <span>EXPERTO</span></Reveal>
      <Reveal as="p" className="section-subtitle" delay={0.1}>Los curadores detras de Kinetic.</Reveal>

      <motion.div
        className="equipo-fila"
        variants={staggerContainer}
        initial="hidden"
        whileInView="visible"
        viewport={viewportOnce}
      >
        {MIEMBROS.map((m) => (
          <motion.button
            type="button"
            key={m.id}
            className="equipo-card"
            variants={fadeItem}
            onClick={() => setActivo(m)}
            aria-label={`Ver perfil de ${m.nombre}`}
          >
            <div className="equipo-foto">
              <img src={m.img} alt={m.nombre} loading="lazy" />
            </div>
            <div className="equipo-overlay">
              <h3 className="equipo-nombre">{m.nombre}</h3>
              <span className="equipo-rol">{m.rol}</span>
            </div>
          </motion.button>
        ))}
      </motion.div>

      <AnimatePresence>
        {activo && (
          <motion.div
            className="equipo-modal-backdrop"
            onClick={() => setActivo(null)}
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            transition={{ duration: 0.25 }}
          >
            <button
              type="button"
              className="equipo-nav equipo-nav-prev"
              onClick={(e) => { e.stopPropagation(); navegar(-1); }}
              aria-label="Anterior"
            >
              <i className="fa-solid fa-chevron-left" />
            </button>

            <motion.div
              className="equipo-modal"
              onClick={(e) => e.stopPropagation()}
              role="dialog"
              aria-modal="true"
              aria-label={`Perfil de ${activo.nombre}`}
              initial={{ opacity: 0, y: 24, scale: 0.96 }}
              animate={{ opacity: 1, y: 0, scale: 1 }}
              exit={{ opacity: 0, y: 24, scale: 0.96 }}
              transition={{ duration: 0.35, ease: [0.22, 1, 0.36, 1] }}
            >
              <AnimatePresence mode="wait">
                <motion.img
                  key={activo.id}
                  className="equipo-modal-img"
                  src={fullSrc(activo.id)}
                  alt={activo.nombre}
                  initial={{ opacity: 0 }}
                  animate={{ opacity: 1 }}
                  exit={{ opacity: 0 }}
                  transition={{ duration: 0.2 }}
                />
              </AnimatePresence>

              <button
                type="button"
                className="equipo-modal-cerrar"
                onClick={() => setActivo(null)}
                aria-label="Cerrar"
              >
                <i className="fa-solid fa-xmark" />
              </button>

              <div className="equipo-modal-info">
                <span className="equipo-modal-rol">{activo.rol}</span>
                <h3 className="equipo-modal-nombre">{activo.nombre}</h3>
                <p className="equipo-modal-desc">{activo.desc}</p>
              </div>
            </motion.div>

            <button
              type="button"
              className="equipo-nav equipo-nav-next"
              onClick={(e) => { e.stopPropagation(); navegar(1); }}
              aria-label="Siguiente"
            >
              <i className="fa-solid fa-chevron-right" />
            </button>
          </motion.div>
        )}
      </AnimatePresence>
    </section>
  );
}
