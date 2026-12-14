document.querySelectorAll('form[data-confirmar]').forEach(f => f.addEventListener('submit', ev => {
  if (!confirm(f.dataset.confirmar)) ev.preventDefault();
}));

const imprimir = document.getElementById('imprimir');
if (imprimir) {
  imprimir.addEventListener('click', async () => {
    window.print();
    if (!confirm('¿El comprobante se imprimió? Acepte solo si salió impreso; si canceló o falló la impresora, pulse Cancelar.')) return;
    const form = document.getElementById('form-impresion');
    await fetch(location.href, { method: 'POST', body: new FormData(form) });
    document.getElementById('sello-copia').hidden = false;
    imprimir.textContent = 'Reimprimir';
  });
}
document.querySelectorAll('form[data-recargar]').forEach(f => f.addEventListener('submit', () => {
  setTimeout(() => location.reload(), 1500);
}));

const lineas = document.getElementById('lineas');
if (lineas) {
  let siguiente = lineas.children.length;
  document.getElementById('agregar-linea').addEventListener('click', () => {
    const copia = lineas.firstElementChild.cloneNode(true);
    copia.querySelectorAll('input, select').forEach(c => {
      c.name = c.name.replace(/lineas\[\d+\]/, `lineas[${siguiente}]`);
      c.value = '';
    });
    siguiente++;
    lineas.appendChild(copia);
  });
  lineas.addEventListener('click', ev => {
    if (ev.target.classList.contains('quitar-linea') && lineas.children.length > 1) {
      ev.target.closest('.linea-entrada').remove();
    }
  });
}

const periodo = document.getElementById('periodo');
if (periodo) {
  const alternar = () => document.querySelectorAll('.de-rango').forEach(el => el.hidden = periodo.value !== 'rango');
  periodo.addEventListener('change', alternar);
  alternar();
}

const datosVenta = document.getElementById('datos-venta');
if (datosVenta) {
  const { catalogo, iva, maxPct, esAdmin, items } = JSON.parse(datosVenta.textContent);
  const porId = new Map(catalogo.map(v => [v.id, v]));
  const carrito = new Map(Object.entries(items)
    .filter(([id]) => porId.has(Number(id)))
    .map(([id, c]) => [Number(id), Number(c)]));
  const $ = id => document.getElementById(id);
  const dinero = c => 'C$ ' + (c / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const normal = t => t.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
  const crear = (etiqueta, texto, clase) => {
    const el = document.createElement(etiqueta);
    if (texto !== undefined) el.textContent = texto;
    if (clase) el.className = clase;
    return el;
  };

  function buscar() {
    const palabras = normal($('buscar').value).split(/\s+/).filter(Boolean);
    const hallados = catalogo.filter(v => palabras.every(p => normal(v.texto).includes(p)));
    const caja = $('resultados');
    caja.replaceChildren();
    if (!hallados.length) caja.append(crear('p', 'No se encontraron productos.'));
    hallados.slice(0, 30).forEach(v => {
      const boton = crear('button', undefined, 'resultado');
      boton.type = 'button';
      boton.disabled = v.existencia === 0 || (carrito.get(v.id) || 0) >= v.existencia;
      boton.append(
        crear('strong', `${v.nombre} · talla ${v.talla} · ${v.color}`),
        crear('span', `${v.codigo} · ${dinero(Math.round(v.precio * 100))} · ${v.existencia ? 'hay ' + v.existencia : 'agotado'}`));
      boton.addEventListener('click', () => { carrito.set(v.id, (carrito.get(v.id) || 0) + 1); pintar(); });
      caja.append(boton);
    });
  }

  function pintar() {
    const cuerpo = $('carrito');
    cuerpo.replaceChildren();
    carrito.forEach((cantidad, id) => {
      const v = porId.get(id);
      const fila = crear('tr');
      const entrada = crear('input');
      Object.assign(entrada, { type: 'number', min: 1, max: v.existencia, step: 1, value: cantidad, name: `items[${id}]`, required: true });
      entrada.setAttribute('aria-label', 'Cantidad');
      entrada.addEventListener('change', () => {
        const n = Math.floor(Number(entrada.value)) || 1;
        if (n > v.existencia) alert(`Solo hay ${v.existencia} unidades disponibles.`);
        carrito.set(id, Math.min(Math.max(n, 1), v.existencia));
        pintar();
      });
      const quitar = crear('button', 'Quitar', 'claro');
      quitar.type = 'button';
      quitar.addEventListener('click', () => { carrito.delete(id); pintar(); });
      const celda = (hijo, clase) => { const td = crear('td', undefined, clase); td.append(hijo); return td; };
      fila.append(celda(`${v.nombre} · ${v.talla} · ${v.color}`), celda(entrada),
        celda(dinero(Math.round(v.precio * 100) * cantidad), 'num'), celda(quitar));
      cuerpo.append(fila);
    });
    if (!carrito.size) {
      const td = crear('td', 'Busque y agregue productos.');
      td.colSpan = 4;
      const fila = crear('tr');
      fila.append(td);
      cuerpo.append(fila);
    }
    totales();
    buscar();
  }

  function totales() {
    let subtotal = 0;
    carrito.forEach((c, id) => subtotal += Math.round(porId.get(id).precio * 100) * c);
    const desc = Math.max(0, Math.round((Number($('descuento').value) || 0) * 100));
    const aplicado = Math.min(desc, subtotal);
    const impuesto = Math.round((subtotal - aplicado) * iva / 100);
    $('subtotal').textContent = dinero(subtotal);
    $('t-descuento').textContent = dinero(aplicado);
    $('iva').textContent = dinero(impuesto);
    $('total').textContent = dinero(subtotal - aplicado + impuesto);
    const excede = !esAdmin && desc > Math.round(subtotal * maxPct / 100);
    $('autorizacion').hidden = $('autorizacion').disabled = !excede;
    $('confirmar').disabled = !carrito.size || desc > subtotal;
  }

  $('buscar').addEventListener('input', buscar);
  $('buscar').addEventListener('keydown', ev => { if (ev.key === 'Enter') ev.preventDefault(); });
  $('descuento').addEventListener('input', totales);
  $('form-venta').addEventListener('submit', ev => {
    if (!confirm(`¿Confirmar la venta por ${$('total').textContent}?`)) ev.preventDefault();
  });
  pintar();
}
