import { useState } from 'react';
import { motion, AnimatePresence } from 'framer-motion';
import Reveal from './Reveal';

const PASOS = [
  {
    n: '01',
    titulo: 'Origen Global',
    texto: 'Trabajamos con boutiques y coleccionistas de primer nivel en todo el mundo para asegurar las siluetas mas raras.',
    img: 'images/about/about-collection.jpg',
  },
  {
    n: '02',
    titulo: 'Autenticacion Rigurosa',
    texto: 'Verificacion multipunto de materiales, costuras, etiquetas y empaque bajo lupa antes de aprobar cada par.',
    img: 'images/about/about-stitch.jpg',
  },
  {
    n: '03',
    titulo: 'Entrega Premium',
    texto: 'Empacado con cuidado y enviado con seguimiento y seguro directamente hasta tu puerta.',
    img: 'images/about/about-hero.jpg',
  },
];

export default function ProcesoKinetic() {
  const [activo, setActivo] = useState(0);

  return (
    <section className="process-section">
      <Reveal as="h2" className="section-title">EL PROCESO <span>KINETIC</span></Reveal>
      <Reveal as="p" className="section-subtitle" delay={0.1}>
        Enfoca cada paso para descubrir como llevamos lo mejor hasta tu puerta.
      </Reveal>

      <Reveal className="proceso-interactivo">
        <div className="proceso-lista">
          {PASOS.map((p, i) => (
            <button
              key={p.n}
              className={`proceso-paso ${i === activo ? 'activo' : ''}`}
              onClick={() => setActivo(i)}
              onMouseEnter={() => setActivo(i)}
            >
              <span className="proceso-num">{p.n}</span>
              <div className="proceso-paso-texto">
                <h3>{p.titulo}</h3>
                <p>{p.texto}</p>
              </div>
            </button>
          ))}
        </div>

        <div className="proceso-visual">
          <AnimatePresence mode="wait">
            <motion.img
              key={activo}
              src={PASOS[activo].img}
              alt={PASOS[activo].titulo}
              initial={{ opacity: 0, scale: 1.06 }}
              animate={{ opacity: 1, scale: 1 }}
              exit={{ opacity: 0 }}
              transition={{ duration: 0.45, ease: [0.22, 1, 0.36, 1] }}
            />
          </AnimatePresence>
          <span className="proceso-visual-tag">{PASOS[activo].n} — {PASOS[activo].titulo}</span>
        </div>
      </Reveal>
    </section>
  );
}
