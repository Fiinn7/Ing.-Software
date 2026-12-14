import { Link } from 'react-router-dom';
import Reveal from './Reveal';

const TRENDING = [
  { id: 2, nombre: 'Jordan 1 Retro High', img: 'images/nike/nikejordans1.webp' },
  { id: 4, nombre: 'Air Max 270', img: 'images/nike/nikeairmax270.webp' },
  { id: 3, nombre: 'Dunk Low Panda', img: 'images/nike/nikepandadunk.webp' },
  { id: 7, nombre: 'Samba OG', img: 'images/adidas/adidassamba.webp' },
  { id: 9, nombre: 'Ultraboost Light', img: 'images/adidas/adidasultraboost.jpg' },
  { id: 15, nombre: 'Suede Classic', img: 'images/puma/pumassuedeclassic.webp' },
  { id: 18, nombre: 'Speedcat OG', img: 'images/puma/speedcatog.webp' },
];

const PLACEHOLDER = 'images/placeholder.svg';
const CINTA = [...TRENDING, ...TRENDING];

export default function TrendingMarquee() {
  return (
    <section className="trending-section">
      <Reveal as="h2" className="section-title">TRENDING <span>RIGHT NOW</span></Reveal>
      <Reveal as="p" className="section-subtitle" delay={0.1}>
        Las siluetas mas calientes del momento, en movimiento.
      </Reveal>

      <div className="trending-marquee">
        <div className="trending-track">
          {CINTA.map((p, i) => (
            <Link key={i} to={`/productos/${p.id}`} className="trending-item">
              <div className="trending-img">
                <img
                  src={p.img}
                  alt={p.nombre}
                  onError={(e) => { e.currentTarget.src = PLACEHOLDER; }}
                />
              </div>
              <div className="trending-info">
                <span className="trending-name">{p.nombre}</span>
              </div>
            </Link>
          ))}
        </div>
      </div>
    </section>
  );
}
