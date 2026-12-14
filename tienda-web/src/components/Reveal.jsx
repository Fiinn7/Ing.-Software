import { motion } from 'framer-motion';
import { fadeUp, viewportOnce } from '../motion';

export default function Reveal({ children, className, delay = 0, as = 'div' }) {
  const Component = motion[as] || motion.div;
  return (
    <Component
      className={className}
      variants={fadeUp}
      initial="hidden"
      whileInView="visible"
      viewport={viewportOnce}
      transition={{ delay }}
    >
      {children}
    </Component>
  );
}
