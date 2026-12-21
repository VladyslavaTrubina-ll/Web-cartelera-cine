const params = new URLSearchParams(window.location.search);
const idCompra = Number(params.get("idCompra"));

if (!idCompra) {
  window.location.href = "moviePoster.html";
}

const peliculaNombre = document.getElementById("factura-pelicula-nombre");
const sesionFecha = document.getElementById("factura-fecha");
const sesionHoraInicio = document.getElementById("factura-horaInicio");
const sesionHoraFinal = document.getElementById("factura-horaFinal");
const sesionSala = document.getElementById("factura-sala");
const precioUnitario = document.getElementById("factura-precioUnitario");
const cantidadEntradas = document.getElementById("factura-cantidadEntradas");
const descuentoAplicado = document.getElementById("factura-descuentoAplicado");
const precioTotal = document.getElementById("factura-precioTotal");
const nomApellidosCliente = document.getElementById("user-nomAp");
const ticketPeliculaQr = document.getElementById("ticket-pelicula-qr");
const entradasLista = document.getElementById("factura-entradas-lista");
const btnVolver = document.getElementById("btnVolver");

async function initFactura() {
  try {
    const res = await fetch(
      `BD-MySql/invoice.php?idCompra=${encodeURIComponent(idCompra)}`,
    );

    if (res.status === 401) {
      window.location.href = "index.html";
      return;
    }

    const data = await res.json();
    if (!res.ok || !data.ok || !data.entradas?.length) {
      window.location.href = "moviePoster.html";
      return;
    }

    const compra = data.compra;
    const entradas = data.entradas;
    const primera = entradas[0];
    const cantidad = entradas.length;
    const total = Number(compra.precio_total);
    const unitario = total / cantidad;

    nomApellidosCliente.textContent = `${compra.nombre} ${compra.apellidos}`;
    peliculaNombre.textContent = primera.pelicula_titulo;
    sesionFecha.textContent = primera.sesion_fecha;
    sesionHoraInicio.textContent = primera.hora_inicio;
    sesionHoraFinal.textContent = primera.hora_fin;
    sesionSala.textContent = primera.sala_nombre;
    precioUnitario.textContent = `${unitario.toFixed(2)}€`;
    cantidadEntradas.textContent = cantidad;
    descuentoAplicado.textContent = `${(Number(compra.descuento_aplicado) * 100).toFixed(0)}%`;
    precioTotal.textContent = `${total.toFixed(2)}€`;

    if (ticketPeliculaQr) {
      ticketPeliculaQr.textContent = primera.pelicula_titulo;
    }

    if (entradasLista) {
      entradasLista.innerHTML = "";
      entradas.forEach((entrada) => {
        const li = document.createElement("li");
        li.textContent = `Ticket #${entrada.id_entrada} — Price: ${Number(entrada.precio_entrada).toFixed(2)}€`;
        entradasLista.appendChild(li);
      });
    }
  } catch {
    window.location.href = "moviePoster.html";
  }
}

btnVolver?.addEventListener("click", () => {
  window.location.href = "moviePoster.html";
});

initFactura();
