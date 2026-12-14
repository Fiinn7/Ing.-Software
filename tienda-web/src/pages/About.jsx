import { motion } from 'framer-motion';
import Reveal from '../components/Reveal';
import AboutHero from '../components/AboutHero';
import ProcesoKinetic from '../components/ProcesoKinetic';
import EquipoExperto from '../components/EquipoExperto';
import GrailsSection from '../components/GrailsSection';
import { staggerContainer, fadeItem, viewportOnce } from '../motion';

const VALORES = [
  {
    slug: 'autenticidad',
    clase: 'bento-lg',
    titulo: 'Autenticidad Garantizada',
    texto: 'Cada par es inspeccionado por expertos para asegurar 100% legitimidad.',
    img: 'images/about/about-detail.jpg',
  },
  {
    slug: 'entrega',
    clase: 'bento-sm',
    titulo: 'Entrega Premium',
    texto: 'Envio rapido, seguro e impecable en cada pedido.',
    img: 'images/about/about-boxes.jpg',
  },
  {
    slug: 'cultura',
    clase: 'bento-sm',
    titulo: 'Cultura Sneaker',
    texto: 'Celebramos activamente a las comunidades sneakerhead globales.',
    img: 'images/about/about-collection.jpg',
  },
];

export default function About() {
  return (
    <>
      <AboutHero />

      <section className="about-section">
        <motion.div
          className="about-stats"
          variants={staggerContainer}
          initial="hidden"
          whileInView="visible"
          viewport={viewportOnce}
        >
          <motion.div className="stat-item" variants={fadeItem}>
            <div className="stat-number">150K+</div>
            <div className="stat-label">Pasos recorridos</div>
          </motion.div>
          <motion.div className="stat-item" variants={fadeItem}>
            <div className="stat-number">18+</div>
            <div className="stat-label">Modelos exclusivos</div>
          </motion.div>
          <motion.div className="stat-item" variants={fadeItem}>
            <div className="stat-number">99%</div>
            <div className="stat-label">Satisfaccion</div>
          </motion.div>
        </motion.div>
      </section>

      <section className="values-section">
        <Reveal as="h2" className="section-title">NUESTROS <span>VALORES</span></Reveal>
        <Reveal as="p" className="section-subtitle" delay={0.1}>Lo que nos impulsa.</Reveal>
        <motion.div
          className="bento-grid"
          variants={staggerContainer}
          initial="hidden"
          whileInView="visible"
          viewport={viewportOnce}
        >
          {VALORES.map((v) => (
            <motion.div key={v.slug} className={`bento-item ${v.clase}`} variants={fadeItem}>
              <div className="bento-link bento-valor">
                <img src={v.img} alt={v.titulo} className="bento-img" loading="lazy" />
                <div className="bento-overlay">
                  <h3>{v.titulo}</h3>
                  <p>{v.texto}</p>
                </div>
              </div>
            </motion.div>
          ))}
        </motion.div>
      </section>

      <ProcesoKinetic />

      <EquipoExperto />

      <GrailsSection />
    </>
  );
}
