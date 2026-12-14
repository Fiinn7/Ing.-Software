import { Link } from 'react-router-dom';
import { motion } from 'framer-motion';
import Reveal from './Reveal';
import { staggerContainer, fadeItem, viewportOnce } from '../motion';

const LOOKS = [
  {
    id: 1,
    productoId: 2,
    foto: 'images/looks/jordan1.jpg',
    thumb: 'images/nike/nikejordans1.webp',
    nombre: 'Jordan 1 Retro High',
    precio: '6480.00',
  },
  {
    id: 2,
    productoId: 7,
    foto: 'images/looks/samba.jpg',
    thumb: 'images/adidas/adidassamba.webp',
    nombre: 'Samba OG',
    precio: '3960.00',
  },
  {
    id: 3,
    productoId: 1,
    foto: 'images/looks/airforce1.jpg',
    thumb: 'images/nike/airforce1.jpg',
    nombre: "Air Force 1 '07",
    precio: '4140.00',
  },
];

const PLACEHOLDER = 'images/placeholder.svg';

export default function ShopTheLook() {
  return (
    <section className="stl-section">
      <Reveal as="h2" className="section-title">SHOP THE <span>LOOK</span></Reveal>
      <Reveal as="p" className="section-subtitle" delay={0.1}>
        Visto en las calles. Explora el estilo de nuestra comunidad y descubre sus pares favoritos.
      </Reveal>

      <motion.div
        className="stl-grid"
        variants={staggerContainer}
        initial="hidden"
        whileInView="visible"
        viewport={viewportOnce}
      >
        {LOOKS.map((look) => (
          <motion.div key={look.id} variants={fadeItem}>
            <Link to={`/productos/${look.productoId}`} className="stl-card">
              <img
                src={look.foto}
                alt={`Look con ${look.nombre}`}
                className="stl-photo"
                loading="lazy"
                onError={(e) => { e.currentTarget.src = PLACEHOLDER; }}
              />
              <span className="stl-overlay"></span>

              <div className="stl-tag">
                <img
                  src={look.thumb}
                  alt={look.nombre}
                  className="stl-tag-thumb"
                  onError={(e) => { e.currentTarget.src = PLACEHOLDER; }}
                />
                <div className="stl-tag-info">
                  <span className="stl-tag-name">{look.nombre}</span>
                  <span className="stl-tag-price">C$ {look.precio}</span>
                </div>
                <i className="fas fa-arrow-right stl-tag-arrow"></i>
              </div>
            </Link>
          </motion.div>
        ))}
      </motion.div>
    </section>
  );
}
