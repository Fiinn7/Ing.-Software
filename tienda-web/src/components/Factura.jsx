const money = (n) =>
  `C$ ${Number(n).toLocaleString('es-NI', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

export default function Factura({ factura }) {
  const {
    numero,
    fecha,
    estado = 'Pagado',
    metodoPago,
    tasaIva = 15,
    cliente,
    items = [],
    subtotal,
    impuesto,
    total,
  } = factura;

  const f = fecha ? new Date(fecha) : new Date();
  const pagado = String(estado).toLowerCase() === 'pagado';

  return (
    <div className="factura-doc">
      <span className={`factura-sello ${pagado ? 'is-pagado' : 'is-pendiente'}`}>{estado}</span>

      <header className="factura-doc-top">
        <div className="factura-marca">
          <span className="factura-logo">KINE<span>TIC</span></span>
          <span className="factura-tipo">Comprobante de compra</span>
        </div>
        <div className="factura-meta">
          <span className="factura-num">{numero}</span>
          <span>{f.toLocaleDateString('es-NI', { day: '2-digit', month: 'long', year: 'numeric' })}</span>
          <span>{f.toLocaleTimeString('es-NI', { hour: '2-digit', minute: '2-digit' })}</span>
        </div>
      </header>

      <div className="factura-partes">
        <div>
          <span className="factura-label">Emisor</span>
          <strong>Kinetic S.A.</strong>
          <p>Curaduria de sneakers<br />Managua, Nicaragua<br />RUC J0310000000000<br />hola@kinetic.ni</p>
        </div>
        <div>
          <span className="factura-label">Cliente</span>
          <strong>{cliente?.nombre || 'Cliente Kinetic'}</strong>
          <p>{cliente?.email || ''}</p>
        </div>
      </div>

      <table className="factura-tabla">
        <thead>
          <tr>
            <th>Producto</th>
            <th>Talla</th>
            <th className="num">Cant.</th>
            <th className="num">P. Unit.</th>
            <th className="num">Subtotal</th>
          </tr>
        </thead>
        <tbody>
          {items.map((it, i) => (
            <tr key={i}>
              <td>
                <strong>{it.nombre_producto}</strong>
                <span className="factura-item-marca">{it.nombre_marca}</span>
              </td>
              <td>{it.num_talla}</td>
              <td className="num">{it.cantidad}</td>
              <td className="num">{money(it.precio_unitario)}</td>
              <td className="num">{money(it.subtotal)}</td>
            </tr>
          ))}
        </tbody>
      </table>

      <div className="factura-cierre">
        <div className="factura-pago">
          <span className="factura-label">Metodo de pago</span>
          <strong>{metodoPago || 'Pago simulado'}</strong>
        </div>
        <div className="factura-totales">
          <div>
            <span>Subtotal</span>
            <span className="num">{money(subtotal)}</span>
          </div>
          <div>
            <span>IVA ({Number(tasaIva)}%)</span>
            <span className="num">{money(impuesto)}</span>
          </div>
          <div className="factura-total">
            <span>Total</span>
            <span className="num">{money(total)}</span>
          </div>
        </div>
      </div>

      <p className="factura-footer">
        Gracias por tu compra. Documento generado electronicamente por Kinetic — no requiere firma.
      </p>
    </div>
  );
}
