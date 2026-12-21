import { calcularPrecioYDescuento } from "./main.js";

const peliculaNombre = document.getElementById("pelicula-nombre");
const sesionFecha = document.getElementById("sesion-fecha");
const sesionHoraInicio = document.getElementById("sesion-horaInicio");
const sesionHoraFinal = document.getElementById("sesion-horaFinal");
const sesionSala = document.getElementById("sesion-sala");
const precioUnitario = document.getElementById("precioUnitario");
const cantidadEntradas = document.getElementById("cantidadEntradas");
const descuentoAplicado = document.getElementById("descuentoAplicado");
const precioTotal = document.getElementById("precioTotal");

const inputPago = document.getElementById("importe");
const btnPagar = document.getElementById("btnPagar");
const mensajeCompra = document.getElementById("mensajeCompra");
const formPago = document.getElementById("form-pago");

const params = new URLSearchParams(window.location.search);
const sesionSeleccionadaId = Number(params.get("sesion"));
const cantidad = parseInt(params.get("cantidad"), 10);

if (!sesionSeleccionadaId || !cantidad || cantidad <= 0) {
  window.location.href = "moviePoster.html";
}

let precioTotalValue = 0;
let descuento = 0;

inputPago.addEventListener("keydown", (e) => {
  if (e.code === "Enter") {
    e.preventDefault();
    const valor = parseFloat(inputPago.value);
    if (!isNaN(valor) && valor >= 0) {
      inputPago.blur();
    }
  }
});

formPago?.addEventListener("submit", (e) => {
  e.preventDefault();
});

function verificarDinero() {
  const dinero = parseFloat(inputPago.value);
  const cambio = dinero - precioTotalValue;

  if (dinero <= 0 || isNaN(dinero)) {
    mensajeCompra.textContent = "Amount must be greater than 0";
    mensajeCompra.style.color = "var(--red-color)";
    btnPagar.disabled = true;
  } else if (dinero + 0.001 < precioTotalValue) {
    mensajeCompra.textContent = `You are short by ${(-cambio).toFixed(2)} euros`;
    mensajeCompra.style.color = "var(--red-color)";
    btnPagar.disabled = true;
  } else {
    mensajeCompra.textContent = `Your change is ${Math.max(0, cambio).toFixed(2)} euros`;
    mensajeCompra.style.color = "var(--green-color)";
    btnPagar.disabled = false;
  }
}

inputPago.addEventListener("change", verificarDinero);
inputPago.addEventListener("input", verificarDinero);

async function initCompra() {
  try {
    const res = await fetch(
      `BD-MySql/session_detail.php?sesion=${encodeURIComponent(sesionSeleccionadaId)}`,
    );

    if (res.status === 401) {
      window.location.href = "index.html";
      return;
    }

    const data = await res.json();
    if (!res.ok || !data.ok) {
      window.location.href = "moviePoster.html";
      return;
    }

    const sesion = data.sesion;
    const disponibles =
      Number(sesion.numero_sillas) - Number(sesion.espectadores);
    if (cantidad > disponibles) {
      window.location.href = `pelicula.html?id=${sesion.id_pelicula}`;
      return;
    }

    const precioSesion = Number(sesion.precio);

    peliculaNombre.textContent = sesion.pelicula_titulo;
    sesionFecha.textContent = sesion.fecha;
    sesionHoraInicio.textContent = sesion.hora_inicio;
    sesionHoraFinal.textContent = sesion.hora_fin;
    sesionSala.textContent = sesion.sala_nombre;
    precioUnitario.textContent = `${precioSesion.toFixed(2)}€`;
    cantidadEntradas.textContent = cantidad;

    const resultado = calcularPrecioYDescuento(cantidad, precioSesion);
    precioTotalValue = resultado.precio;
    descuento = resultado.descuentoCalculado;

    descuentoAplicado.textContent = `${(descuento * 100).toFixed(0)}%`;
    precioTotal.textContent = `${precioTotalValue.toFixed(2)}€`;
  } catch {
    mensajeCompra.textContent = "Server connection error";
    mensajeCompra.style.color = "var(--red-color)";
  }
}

btnPagar.addEventListener("click", async () => {
  const importePagado = parseFloat(inputPago.value);
  if (isNaN(importePagado) || importePagado + 0.001 < precioTotalValue) return;

  btnPagar.disabled = true;

  try {
    const res = await fetch("BD-MySql/purchase.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        id_sesion: sesionSeleccionadaId,
        cantidad,
        importe_pagado: importePagado,
        descuento_aplicado: descuento,
      }),
    });

    const data = await res.json();
    if (!res.ok || !data.ok) {
      mensajeCompra.textContent = data.error || "Purchase failed";
      mensajeCompra.style.color = "var(--red-color)";
      btnPagar.disabled = false;
      return;
    }

    window.location.href = `factura.html?idCompra=${encodeURIComponent(data.id_compra)}`;
  } catch {
    mensajeCompra.textContent = "Server connection error";
    mensajeCompra.style.color = "var(--red-color)";
    btnPagar.disabled = false;
  }
});

initCompra();
