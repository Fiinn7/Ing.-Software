import { Link } from 'react-router-dom';

export default function Footer() {
  return (
    <footer className="site-footer">
      <div className="footer-content">
        <div className="footer-col brand-col">
          <div className="footer-logo">Kine<span>tic</span></div>
          <p className="footer-motto">Elevando tu estilo en cada paso.</p>
          <div className="social-links">
            <a href="https://facebook.com" target="_blank" rel="noreferrer"><i className="fab fa-facebook-f"></i></a>
            <a href="https://instagram.com" target="_blank" rel="noreferrer"><i className="fab fa-instagram"></i></a>
            <a href="https://tiktok.com" target="_blank" rel="noreferrer"><i className="fab fa-tiktok"></i></a>
          </div>
        </div>

        <div className="footer-col links-col">
          <h4>Enlaces</h4>
          <ul>
            <li><Link to="/">Home</Link></li>
            <li><Link to="/coleccion">Collection</Link></li>
            <li><Link to="/about">About Us</Link></li>
            <li><Link to="/contacto">Contact</Link></li>
          </ul>
        </div>

        <div className="footer-col contact-col">
          <h4>Contacto</h4>
          <p><span>📍</span> Managua, Nicaragua</p>
          <p><span>📞</span> +505 8888-0000</p>
          <p><span>✉️</span> hola@kineticstore.com</p>
        </div>
      </div>
      <div className="footer-bottom">
        <p>&copy; 2026 Kinetic. Todos los derechos reservados.</p>
      </div>
    </footer>
  );
}
