import { useRef } from 'react';
import { motion, useScroll, useTransform } from 'framer-motion';
import Reveal from './Reveal';

export default function AboutHero() {
  const ref = useRef(null);
  const { scrollYProgress } = useScroll({
    target: ref,
    offset: ['start start', 'end start'],
  });
  const y = useTransform(scrollYProgress, [0, 1], ['-8%', '10%']);

  return (
    <section className="about-hero" ref={ref}>
      <motion.img
        src="images/about/about-hero.jpg"
        alt="Almacen de sneakers de Kinetic"
        className="about-hero-bg"
        style={{ y }}
      />
      <span className="about-hero-veil"></span>

      <div className="about-hero-content">
        <Reveal as="span" className="tech-tag">QUIENES SOMOS</Reveal>
        <Reveal as="h1" className="about-hero-title" delay={0.05}>
          CURADURIA <span>PREMIUM</span>
        </Reveal>
        <Reveal as="p" className="about-hero-text" delay={0.12}>
          En Kinetic vemos el calzado como una extension de tu identidad. Fundada en 2022,
          somos el destino preferido para zapatillas exclusivas y streetwear de edicion
          limitada de las marcas mas codiciadas del mundo.
        </Reveal>
      </div>
    </section>
  );
}
