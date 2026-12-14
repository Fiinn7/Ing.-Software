import { useEffect, useState } from 'react';
import * as pedidosService from '../services/pedidosService';
import { useAuth } from '../context/AuthContext';
import Factura from '../components/Factura';
import { FacturaSkeleton } from '../components/Skeleton';

export default function HistorialPedidos() {
  const { usuario } = useAuth();
  const [pedidos, setPedidos] = useState([]);
  const [cargando, setCargando] = useState(true);

  useEffect(() => {
    pedidosService.listarPedidos().then(setPedidos).finally(() => setCargando(false));
  }, []);

  const cliente = usuario
    ? { nombre: usuario.nombre_usuario, email: usuario.email }
    : undefined;

  return (
    <div className="page-pedidos">
      <h1 className="brand-title">Historial de pedidos</h1>

      {cargando && (
        <>
          <FacturaSkeleton />
          <FacturaSkeleton />
        </>
      )}

      {!cargando && pedidos.length === 0 && <p>Aun no tienes pedidos.</p>}

      <div className="pedidos-lista">
        {!cargando && pedidos.map((f) => (
          <Factura
            key={f.id_factura}
            factura={{
              numero: f.numero,
              tasaIva: f.tasa_iva,
              metodoPago: f.forma_pago,
              fecha: f.fecha_factura,
              estado: f.estado_pago,
              cliente,
              items: f.detalles,
              subtotal: f.subtotal,
              impuesto: f.impuesto,
              total: f.total,
            }}
          />
        ))}
      </div>
    </div>
  );
}
