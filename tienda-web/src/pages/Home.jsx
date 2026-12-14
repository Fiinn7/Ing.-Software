import { Link } from 'react-router-dom';
import { motion } from 'framer-motion';
import Reveal from '../components/Reveal';
import HeroDinamico from '../components/HeroDinamico';
import ShopTheLook from '../components/ShopTheLook';
import FeaturedHotspots from '../components/FeaturedHotspots';
import DropZone from '../components/DropZone';
import TrendingMarquee from '../components/TrendingMarquee';
import { staggerContainer, fadeItem, viewportOnce } from '../motion';

const LOGOS_MARCA = {
  NIKE: 'images/brands/nike.svg',
  ADIDAS: 'images/brands/adidas.svg',
  PUMA: 'images/brands/puma.svg',
};

const GRUPO_MARCAS = Array.from({ length: 4 }).flatMap(() => ['NIKE', 'ADIDAS', 'PUMA']);
const MARQUEE_MARCAS = [...GRUPO_MARCAS, ...GRUPO_MARCAS];

const BENTO = [
  {
    slug: 'streetwear',
    clase: 'bento-lg',
    titulo: 'Lifestyle & Streetwear',
    texto: 'Siluetas contemporaneas y estilo urbano.',
    img: 'https://images.unsplash.com/photo-1520256862855-398228c41684?auto=format&fit=crop&w=1200&q=80',
  },
  {
    slug: 'running',
    clase: 'bento-sm',
    titulo: 'Running & Track',
    texto: 'Amortiguacion ultraligera para tu ritmo diario.',
    img: 'https://images.unsplash.com/photo-1552346154-21d32810aba3?auto=format&fit=crop&w=900&q=80',
  },
  {
    slug: 'training',
    clase: 'bento-sm',
    titulo: 'Training & Fitness',
    texto: 'Soporte reforzado para alta intensidad.',
    img: 'https://images.unsplash.com/photo-1571902943202-507ec2618e8f?auto=format&fit=crop&w=900&q=80',
  },
];

export default function Home() {
  return (
    <>
      <HeroDinamico />

      <ShopTheLook />

      <FeaturedHotspots />

      <DropZone />

      <section className="brands-section">
        <p className="highlighted-text">DISTRIBUIDOR AUTORIZADO DE MARCAS PREMIUM</p>
        <div className="brands-marquee">
          <div className="brands-track">
            {MARQUEE_MARCAS.map((marca, i) => (
              <img key={i} src={LOGOS_MARCA[marca]} alt={marca} className="brand-slide-logo" />
            ))}
          </div>
        </div>
      </section>

      <section className="categories-section">
        <Reveal as="h2" className="section-title">EQUIPATE PARA <span>MOVERTE</span></Reveal>
        <Reveal as="p" className="section-subtitle" delay={0.1}>
          Colecciones especializadas para cada actividad.
        </Reveal>
        <motion.div
          className="bento-grid"
          variants={staggerContainer}
          initial="hidden"
          whileInView="visible"
          viewport={viewportOnce}
        >
          {BENTO.map((b) => (
            <motion.div key={b.slug} className={`bento-item ${b.clase}`} variants={fadeItem}>
              <Link to="/coleccion" className="bento-link">
                <img
                  src={b.img}
                  alt={b.titulo}
                  className="bento-img"
                  loading="lazy"
                  onError={(e) => { e.currentTarget.style.display = 'none'; }}
                />
                <div className="bento-overlay">
                  <h3>{b.titulo}</h3>
                  <p>{b.texto}</p>
                  <span className="bento-cta">Ver Coleccion <i className="fas fa-arrow-right"></i></span>
                </div>
              </Link>
            </motion.div>
          ))}
        </motion.div>
      </section>

      <TrendingMarquee />
    </>
  );
}
