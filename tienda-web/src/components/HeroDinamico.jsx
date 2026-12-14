import { useRef, useEffect } from 'react';
import { Link } from 'react-router-dom';
import { motion } from 'framer-motion';

const VIDEO_URL = 'videos/hero.mp4';
const POSTER = 'https://images.unsplash.com/photo-1600185365483-26d7a4cc7519?auto=format&fit=crop&w=1920&q=80';

export default function HeroDinamico() {
  const videoRef = useRef(null);

  useEffect(() => {
    if (videoRef.current) videoRef.current.playbackRate = 0.6;
  }, []);

  return (
    <section className="hero-section hero-video">
      <video
        ref={videoRef}
        className="hero-bg"
        autoPlay
        muted
        loop
        playsInline
        poster={POSTER}
      >
        <source src={VIDEO_URL} type="video/mp4" />
      </video>
      <span className="hero-veil"></span>

      <div className="hero-content">
        <motion.h1
          className="main-title hero-title-3d"
          initial={{ opacity: 0, y: 24 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: 0.6, ease: [0.22, 1, 0.36, 1] }}
        >
          CONNECT YOUR ENERGY
        </motion.h1>
        <motion.p
          className="sub-title"
          initial={{ opacity: 0, y: 20 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: 0.6, delay: 0.1, ease: [0.22, 1, 0.36, 1] }}
        >
          Descubre los lanzamientos de zapatillas mas exclusivos de las mejores marcas del mundo.
        </motion.p>
        <motion.div
          className="hero-cta"
          initial={{ opacity: 0, y: 16 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: 0.6, delay: 0.2, ease: [0.22, 1, 0.36, 1] }}
        >
          <Link to="/coleccion" className="btn-primary hero-btn">EXPLORAR COLECCION</Link>
        </motion.div>
      </div>
    </section>
  );
}
