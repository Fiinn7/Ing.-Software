import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { motion, AnimatePresence } from 'framer-motion';
import { useCart } from '../context/CartContext';
import { useAuth } from '../context/AuthContext';
import Factura from '../components/Factura';
import * as pedidosService from '../services/pedidosService';
import { obtenerConfig } from '../services/catalogoService';

export default function Carrito() {
  const { carrito, refrescar, eliminarItem } = useCart();
  const { usuario } = useAuth();
  const navigate = useNavigate();
  const [metodoPago, setMetodoPago] = useState('Tarjeta');
  const [error, setError] = useState('');
  const [procesando, setProcesando] = useState(false);
  const [facturaGenerada, setFacturaGenerada] = useState(null);
  const [iva, setIva] = useState(15);

  useEffect(() => {
    refrescar();
    obtenerConfig().then((c) => setIva(c.iva)).catch(() => {});
  }, [refrescar]);

  const subtotal = carrito.items.reduce((acc, item) => acc + item.precio * item.cantidad, 0);
  const impuesto = Number((subtotal * iva / 100).toFixed(2));
  const total = Number((subtotal + impuesto).toFixed(2));

  async function handleEliminar(idDetalle) {
    await eliminarItem(idDetalle);
  }

  async function handleComprar() {
    setError('');
    setProcesando(true);

    const itemsFactura = carrito.items.map((it) => ({
      nombre_producto: it.nombre_producto,
      nombre_marca: it.nombre_marca,
      num_talla: it.num_talla,
      cantidad: it.cantidad,
      precio_unitario: it.precio,
      subtotal: Number((it.precio * it.cantidad).toFixed(2)),
    }));

    try {
      const factura = await pedidosService.crearPedido(metodoPago);
      setFacturaGenerada({
        numero: factura.numero,
        tasaIva: factura.tasa_iva,
        fecha: new Date(),
        estado: 'Pagado',
        metodoPago,
        cliente: usuario ? { nombre: usuario.nombre_usuario, email: usuario.email } : undefined,
        items: itemsFactura,
        subtotal: factura.subtotal,
        impuesto: factura.impuesto,
        total: factura.total,
      });
      await refrescar();
    } catch (err) {
      setError(err.response?.data?.error || 'No se pudo completar la compra');
    } finally {
      setProcesando(false);
    }
  }

  if (facturaGenerada) {
    return (
      <div className="page-carrito compra-exito">
        <motion.div
          className="exito-check"
          initial={{ scale: 0, rotate: -30 }}
          animate={{ scale: 1, rotate: 0 }}
          transition={{ type: 'spring', stiffness: 260, damping: 16 }}
        >
          <i className="fa-solid fa-check" />
        </motion.div>

        <motion.div
          initial={{ opacity: 0, y: 12 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ delay: 0.15 }}
        >
          <h1 className="brand-title">Compra confirmada</h1>
          <p className="exito-sub">Tu pedido fue procesado con exito. Aqui esta tu comprobante.</p>
        </motion.div>

        <motion.div
          initial={{ opacity: 0, y: 24 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ delay: 0.28, duration: 0.4 }}
        >
          <Factura factura={facturaGenerada} />
        </motion.div>

        <div className="exito-acciones">
          <button className="btn-primary" onClick={() => navigate('/pedidos')}>Ver mis pedidos</button>
          <button className="btn-link" onClick={() => navigate('/coleccion')}>Seguir comprando</button>
        </div>
      </div>
    );
  }

  return (
    <div className="page-carrito">
      <h1 className="brand-title">Tu carrito</h1>

      {carrito.items.length === 0 && <p>Tu carrito esta vacio.</p>}

      <AnimatePresence>
        {carrito.items.map((item) => (
          <motion.div
            key={item.id_detalle_carrito}
            className="carrito-item"
            initial={{ opacity: 0, y: 12 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, x: -24 }}
            transition={{ duration: 0.25 }}
          >
            <div>
              <strong>{item.nombre_producto}</strong> - {item.nombre_marca} - Talla {item.num_talla}
              <p>Cantidad: {item.cantidad} x C$ {Number(item.precio).toFixed(2)}</p>
            </div>
            <button className="btn-link" onClick={() => handleEliminar(item.id_detalle_carrito)}>Quitar</button>
          </motion.div>
        ))}
      </AnimatePresence>

      {carrito.items.length > 0 && (
        <div className="carrito-resumen">
          <p>Subtotal: C$ {subtotal.toFixed(2)}</p>
          <p>IVA ({iva}%): C$ {impuesto.toFixed(2)}</p>
          <p><strong>Total: C$ {total.toFixed(2)}</strong></p>

          <label>Metodo de pago
            <select value={metodoPago} onChange={(e) => setMetodoPago(e.target.value)}>
              <option value="Tarjeta">Tarjeta</option>
              <option value="Efectivo">Efectivo</option>
              <option value="Transferencia">Transferencia</option>
            </select>
          </label>

          <p>Pago simulado: es un proyecto académico y no se cobra dinero.</p>

          <motion.button
            className="btn-primary"
            onClick={handleComprar}
            disabled={procesando}
            whileHover={{ scale: 1.02 }}
            whileTap={{ scale: 0.97 }}
          >
            {procesando ? 'Procesando...' : 'Confirmar compra'}
          </motion.button>
        </div>
      )}

      {error && <p className="mensaje-error">{error}</p>}
    </div>
  );
}
