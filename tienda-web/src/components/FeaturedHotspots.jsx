import { Link } from 'react-router-dom';
import Reveal from './Reveal';

const HOTSPOTS = [
  {
    id: 'upper',
    top: '34%',
    left: '52%',
    titulo: 'Upper Premium',
    texto: 'Tela tejida y sintetica que ofrece un ajuste ligero y transpirable.',
  },
  {
    id: 'air',
    top: '74%',
    left: '30%',
    titulo: 'Amortiguacion Max Air',
    texto: 'Unidad de aire visible que ofrece 270 grados de comodidad.',
  },
  {
    id: 'suela',
    top: '82%',
    left: '66%',
    titulo: 'Suela de Alta Traccion',
    texto: 'Goma resistente pensada para el uso diario en cualquier superficie.',
  },
];

export default function FeaturedHotspots() {
  return (
    <section className="featured-section">
      <Reveal as="span" className="tech-tag">LANZAMIENTO DESTACADO</Reveal>
      <Reveal as="h2" className="section-title" delay={0.05}>NIKE AIR MAX 270</Reveal>
      <Reveal as="p" className="section-subtitle" delay={0.1}>
        Pasa el cursor sobre los puntos para descubrir cada detalle.
      </Reveal>

      <Reveal className="featured-stage">
        <img
          src="images/nike/nikeairmax270.webp"
          alt="Nike Air Max 270"
          className="featured-image"
        />
        {HOTSPOTS.map((h) => (
          <div key={h.id} className="hotspot" style={{ top: h.top, left: h.left }}>
            <button className="hotspot-dot" aria-label={h.titulo}>
              <span className="hotspot-pulse"></span>
            </button>
            <div className="hotspot-tooltip">
              <h4>{h.titulo}</h4>
              <p>{h.texto}</p>
            </div>
          </div>
        ))}
      </Reveal>

      <Reveal delay={0.15} className="featured-cta">
        <Link to="/productos/4" className="btn-primary">Ver producto</Link>
      </Reveal>
    </section>
  );
}
