import { Link } from 'react-router-dom';
import { motion } from 'framer-motion';
import Reveal from './Reveal';
import { staggerContainer, fadeItem, viewportOnce } from '../motion';

const GRAILS = [
  { id: 2, nombre: 'Jordan 1 Retro High', precio: '6480.00', img: 'images/nike/nikejordans1.webp' },
  { id: 9, nombre: 'Ultraboost Light', precio: '6840.00', img: 'images/adidas/adidasultraboost.jpg' },
  { id: 4, nombre: 'Air Max 270', precio: '5400.00', img: 'images/nike/nikeairmax270.webp' },
  { id: 17, nombre: 'Puma x One Piece', precio: '4320.00', img: 'images/puma/pumasonepiece.webp' },
];

const PLACEHOLDER = 'images/placeholder.svg';

export default function GrailsSection() {
  return (
    <section className="grails-section">
      <Reveal as="span" className="tech-tag">NUESTRA CURADURIA ACTUAL</Reveal>
      <Reveal as="h2" className="section-title" delay={0.05}>LOS <span>GRAILS</span></Reveal>
      <Reveal as="p" className="section-subtitle" delay={0.1}>
        Las piezas mas codiciadas que han pasado por nuestras manos. Historia que puedes calzar.
      </Reveal>

      <motion.div
        className="grails-grid"
        variants={staggerContainer}
        initial="hidden"
        whileInView="visible"
        viewport={viewportOnce}
      >
        {GRAILS.map((g) => (
          <motion.div key={g.id} variants={fadeItem}>
            <Link to={`/productos/${g.id}`} className="grail-card">
              <div className="grail-img">
                <img
                  src={g.img}
                  alt={g.nombre}
                  onError={(e) => { e.currentTarget.src = PLACEHOLDER; }}
                />
              </div>
              <div className="grail-overlay">
                <h3>{g.nombre}</h3>
                <span className="grail-price">C$ {g.precio}</span>
              </div>
            </Link>
          </motion.div>
        ))}
      </motion.div>

      <Reveal className="grails-cta" delay={0.15}>
        <Link to="/coleccion" className="btn-primary">Explorar la coleccion</Link>
      </Reveal>
    </section>
  );
}
