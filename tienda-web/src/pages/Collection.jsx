import { Link } from 'react-router-dom';
import { motion } from 'framer-motion';
import Reveal from '../components/Reveal';
import BrandCoverflow from '../components/BrandCoverflow';
import useMediaQuery from '../hooks/useMediaQuery';
import { MARCAS } from '../data/marcas';
import { staggerContainer, fadeItem, viewportOnce } from '../motion';

export default function Collection() {
  const esDesktop = useMediaQuery('(min-width: 1024px)');

  return (
    <section className="collection-section">
      <h1 className="brand-title">Elige tu marca</h1>
      <p className="sub-title">Explora nuestro catalogo exclusivo de zapatillas deportivas.</p>

      {esDesktop ? (
        <BrandCoverflow />
      ) : (
        <motion.div
          className="brand-selector-grid"
          variants={staggerContainer}
          initial="hidden"
          whileInView="visible"
          viewport={viewportOnce}
        >
          {MARCAS.map((m) => (
            <motion.div key={m.slug} variants={fadeItem}>
              <Link to={`/coleccion/${m.slug}`} className="brand-card">
                <img src={m.logo} alt={m.nombre} className="brand-card-logo" />
                <p className="brand-card-text">{m.frase}</p>
              </Link>
            </motion.div>
          ))}
        </motion.div>
      )}

      <Reveal as="p" className="collection-all-link" delay={0.2}>
        <Link to="/coleccion/todos">Ver todo el catalogo <i className="fas fa-arrow-right"></i></Link>
      </Reveal>
    </section>
  );
}
