import { useState, useEffect } from 'react';
import { motion } from 'framer-motion';
import Reveal from './Reveal';
import { staggerContainer, fadeItem, viewportOnce } from '../motion';

const DIA_MS = 24 * 60 * 60 * 1000;

const DROPS = [
  {
    id: 1,
    nombre: 'Jordan 1 Retro High',
    marca: 'Nike',
    imagen: 'images/nike/nikejordans1.webp',
    lanzaEn: 2 * DIA_MS + 14 * 60 * 60 * 1000,
  },
  {
    id: 2,
    nombre: 'Ultraboost Light',
    marca: 'Adidas',
    imagen: 'images/adidas/adidasultraboost.jpg',
    lanzaEn: 5 * DIA_MS + 6 * 60 * 60 * 1000,
  },
  {
    id: 3,
    nombre: 'Speedcat OG',
    marca: 'Puma',
    imagen: 'images/puma/speedcatog.webp',
    lanzaEn: 9 * DIA_MS + 3 * 60 * 60 * 1000,
  },
];

function dosDigitos(n) {
  return String(n).padStart(2, '0');
}

function Countdown({ objetivo }) {
  const [restante, setRestante] = useState(() => objetivo - Date.now());

  useEffect(() => {
    const id = setInterval(() => setRestante(objetivo - Date.now()), 1000);
    return () => clearInterval(id);
  }, [objetivo]);

  if (restante <= 0) {
    return <span className="drop-countdown drop-live">Disponible ahora</span>;
  }

  const dias = Math.floor(restante / DIA_MS);
  const horas = Math.floor((restante % DIA_MS) / (60 * 60 * 1000));
  const minutos = Math.floor((restante % (60 * 60 * 1000)) / (60 * 1000));
  const segundos = Math.floor((restante % (60 * 1000)) / 1000);

  return (
    <span className="drop-countdown">
      <span className="drop-unit"><b>{dosDigitos(dias)}</b>d</span>
      <span className="drop-unit"><b>{dosDigitos(horas)}</b>h</span>
      <span className="drop-unit"><b>{dosDigitos(minutos)}</b>m</span>
      <span className="drop-unit"><b>{dosDigitos(segundos)}</b>s</span>
    </span>
  );
}

export default function DropZone() {
  const [objetivos] = useState(() => DROPS.map((d) => Date.now() + d.lanzaEn));

  return (
    <section className="drops-section">
      <Reveal as="span" className="tech-tag">PROXIMOS DROPS</Reveal>
      <Reveal as="h2" className="section-title" delay={0.05}>LANZAMIENTOS <span>EXCLUSIVOS</span></Reveal>
      <Reveal as="p" className="section-subtitle" delay={0.1}>
        Ediciones limitadas que aterrizan pronto. No te quedes fuera.
      </Reveal>

      <motion.div
        className="drops-grid"
        variants={staggerContainer}
        initial="hidden"
        whileInView="visible"
        viewport={viewportOnce}
      >
        {DROPS.map((d, i) => (
          <motion.article className="drop-card" key={d.id} variants={fadeItem}>
            <div className="drop-media">
              <span className="drop-badge">Proximamente</span>
              <img src={d.imagen} alt={d.nombre} />
            </div>
            <div className="drop-body">
              <span className="drop-brand">{d.marca}</span>
              <h3>{d.nombre}</h3>
              <div className="drop-timer">
                <span className="drop-timer-label">Lanza en</span>
                <Countdown objetivo={objetivos[i]} />
              </div>
              <button className="btn-outline" type="button">Notificarme</button>
            </div>
          </motion.article>
        ))}
      </motion.div>
    </section>
  );
}
