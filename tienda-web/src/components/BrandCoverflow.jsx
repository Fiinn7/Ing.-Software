import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { motion, AnimatePresence } from 'framer-motion';
import { MARCAS } from '../data/marcas';

const TOTAL = MARCAS.length;
const SEPARACION = 340;

export default function BrandCoverflow() {
  const [activo, setActivo] = useState(0);
  const [pausado, setPausado] = useState(false);
  const navigate = useNavigate();

  useEffect(() => {
    if (pausado) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const id = setInterval(() => setActivo((a) => (a + 1) % TOTAL), 3500);
    return () => clearInterval(id);
  }, [pausado]);

  const prev = () => setActivo((a) => (a - 1 + TOTAL) % TOTAL);
  const next = () => setActivo((a) => (a + 1) % TOTAL);

  function offsetDe(i) {
    let off = i - activo;
    if (off > TOTAL / 2) off -= TOTAL;
    if (off < -TOTAL / 2) off += TOTAL;
    return off;
  }

  function clickItem(i) {
    if (i === activo) navigate(`/coleccion/${MARCAS[i].slug}`);
    else setActivo(i);
  }

  const marcaActiva = MARCAS[activo];

  return (
    <div
      className="coverflow-wrap"
      onMouseEnter={() => setPausado(true)}
      onMouseLeave={() => setPausado(false)}
    >
      <button className="coverflow-arrow izq" onClick={prev} aria-label="Marca anterior">
        <i className="fas fa-chevron-left"></i>
      </button>

      <div className="coverflow-stage">
        {MARCAS.map((m, i) => {
          const off = offsetDe(i);
          const esActivo = off === 0;
          return (
            <motion.button
              key={m.slug}
              className="coverflow-item"
              onClick={() => clickItem(i)}
              aria-label={esActivo ? `Ver coleccion de ${m.nombre}` : `Enfocar ${m.nombre}`}
              initial={false}
              animate={{
                x: off * SEPARACION,
                rotateY: off * -50,
                scale: esActivo ? 1 : 0.68,
                filter: esActivo ? 'blur(0px)' : 'blur(7px)',
                opacity: esActivo ? 1 : 0.4,
                zIndex: esActivo ? 3 : 2 - Math.abs(off),
              }}
              transition={{ type: 'spring', stiffness: 130, damping: 22 }}
            >
              <img src={m.logo} alt={m.nombre} className="coverflow-logo" draggable="false" />
            </motion.button>
          );
        })}
      </div>

      <button className="coverflow-arrow der" onClick={next} aria-label="Marca siguiente">
        <i className="fas fa-chevron-right"></i>
      </button>

      <AnimatePresence mode="wait">
        <motion.div
          key={activo}
          className="coverflow-caption"
          initial={{ opacity: 0, y: 10 }}
          animate={{ opacity: 1, y: 0 }}
          exit={{ opacity: 0, y: -10 }}
          transition={{ duration: 0.3 }}
        >
          <span className="coverflow-marca">{marcaActiva.nombre}</span>
          <span className="coverflow-frase">{marcaActiva.frase}</span>
        </motion.div>
      </AnimatePresence>

      <div className="coverflow-dots">
        {MARCAS.map((m, i) => (
          <button
            key={m.slug}
            className={`coverflow-dot ${i === activo ? 'activo' : ''}`}
            onClick={() => setActivo(i)}
            aria-label={`Ir a ${m.nombre}`}
          />
        ))}
      </div>
    </div>
  );
}
