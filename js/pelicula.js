import { calcularPrecioYDescuento } from "./main.js";

const params = new URLSearchParams(window.location.search);
const id = params.get("id") || sessionStorage.getItem("peliculaSeleccionada");

if (!id) {
  window.location.href = "moviePoster.html";
}

const contenedor = document.getElementById("info-pelicula");
const selectFecha = document.getElementById("selectFecha");
const selectSesion = document.getElementById("selectSesion");
const inputCantidad = document.getElementById("cantidad");
const mensajeError = document.getElementById("mensaje-error");
const precioTotal = document.getElementById("precioTotal");
const btnPagar = document.getElementById("btnPagar");
const formSesion = document.getElementById("form-sesion");

let sesionesPelicula = [];
let sesionSeleccionadaId = 0;
let sesionSeleccionada = null;

// Prevent Enter from submitting the form prematurely
inputCantidad.addEventListener("keydown", (e) => {
  if (e.code === "Enter") {
    e.preventDefault();
    if (!isNaN(inputCantidad.value) && Number(inputCantidad.value) >= 0) {
      inputCantidad.blur();
    }
  }
});

// Reset session selection and ticket fields
function limpiar() {
  selectSesion.innerHTML = "<p>Select a date first</p>";
  inputCantidad.value = 0;
  inputCantidad.disabled = true;
  mensajeError.textContent = "";
  precioTotal.innerHTML = "";
  btnPagar.disabled = true;
  sesionSeleccionadaId = 0;
  sesionSeleccionada = null;
}

// Calculate remaining seats for a session
function sillasDisponibles(sesion) {
  return Math.max(
    0,
    Number(sesion.numero_sillas) - Number(sesion.espectadores),
  );
}

// Validate requested ticket quantity
function verificarCantidad(cantidad, maximo) {
  if (cantidad <= 0 || isNaN(cantidad)) {
    mensajeError.textContent = "Quantity must be greater than 0";
    return false;
  }
  if (cantidad > maximo) {
    mensajeError.textContent = `Only ${maximo} seats available`;
    return false;
  }
  mensajeError.textContent = "";
  return true;
}

// Recalculate total price and discount
function actualizarPrecio() {
  if (!sesionSeleccionada) return;

  const cantidad = parseInt(inputCantidad.value, 10);
  const maximo = parseInt(inputCantidad.max, 10);
  const cantidadValida = verificarCantidad(cantidad, maximo);
  const { precio, descuentoCalculado } = calcularPrecioYDescuento(
    cantidad,
    Number(sesionSeleccionada.precio),
  );

  if (cantidadValida) {
    precioTotal.innerHTML = `Total to pay: ${precio.toFixed(2)}€ <span id="descuento"></span>`;
    const descuento = document.getElementById("descuento");
    descuento.textContent =
      descuentoCalculado > 0
        ? `(${(descuentoCalculado * 100).toFixed(0)}% discount applied)`
        : "";
    btnPagar.disabled = false;
  } else {
    precioTotal.innerHTML = `Total to pay: 0.00€ <span id="descuento"></span>`;
    btnPagar.disabled = true;
  }
}

// Handle session radio selection
function setSesion(event) {
  sesionSeleccionadaId = Number(event.target.value);
  sesionSeleccionada = sesionesPelicula.find(
    (s) => Number(s.id_sesion) === sesionSeleccionadaId,
  );
  if (!sesionSeleccionada) return;

  inputCantidad.max = sillasDisponibles(sesionSeleccionada);
  inputCantidad.disabled = false;
  actualizarPrecio();
}

// Render sessions available for the selected date
function actualizarSesiones(fechaSeleccionada) {
  selectSesion.innerHTML = "";

  const sesionesDeFecha = sesionesPelicula.filter(
    (s) => s.fecha === fechaSeleccionada,
  );

  sesionesDeFecha.forEach((sesion) => {
    const aforoDisponible = sillasDisponibles(sesion);
    const label = document.createElement("label");
    label.setAttribute("for", `sesion-${sesion.id_sesion}`);
    label.innerHTML = `
      <div class="inputAndLeftText">
        <input
          id="sesion-${sesion.id_sesion}"
          type="radio"
          name="sesion"
          value="${sesion.id_sesion}"
        />
        <div>
          <span class="hora-sesion">${sesion.hora_inicio}, ${sesion.sala_nombre}</span>
          <span class="num-sillas">${aforoDisponible} seats available</span>
        </div>
      </div>
      <span class="precio">${Number(sesion.precio).toFixed(2)} €</span>
    `;
    selectSesion.appendChild(label);
  });

  document.querySelectorAll("input[name='sesion']").forEach((input) => {
    input.addEventListener("change", setSesion);
  });
}

// Load movie details and sessions from MySQL without cache
async function initPelicula() {
  limpiar();

  try {
    const res = await fetch(
      `BD-MySql/movie_detail.php?id=${encodeURIComponent(id)}`,
      { cache: "no-store" },
    );
    const data = await res.json();

    if (!res.ok || !data.ok) {
      contenedor.innerHTML = "<p>Error: movie not found</p>";
      return;
    }

    const pelicula = data.pelicula;
    sesionesPelicula = data.sesiones || [];

    // Ensure poster path points to img/
    const rawFoto = (pelicula.foto || "").trim().replace(/\\/g, "/");
    const fotoSrc =
      rawFoto && !rawFoto.includes("/") && !rawFoto.startsWith("http")
        ? `img/${rawFoto}`
        : rawFoto;

    contenedor.innerHTML = `
      <h2>${pelicula.titulo}</h2>
      <img src="${fotoSrc}" alt="${pelicula.titulo}"/>
      <p><strong>Genre:</strong> ${pelicula.genero}</p>
      <p><strong>Duration:</strong> ${pelicula.duracion} min</p>
      <p><strong>Price:</strong> ${Number(pelicula.precio).toFixed(2)} €</p>
      <p><strong>Synopsis:</strong> ${pelicula.sinopsis}</p>
    `;

    const fechasUnicas = [...new Set(sesionesPelicula.map((s) => s.fecha))];
    const numSesionesPorFecha = {};
    fechasUnicas.forEach((fecha) => {
      numSesionesPorFecha[fecha] = sesionesPelicula.filter(
        (s) => s.fecha === fecha,
      ).length;
    });

    selectFecha.innerHTML = "";
    if (fechasUnicas.length === 0) {
      selectFecha.innerHTML =
        "<p>No sessions scheduled for this movie yet.</p>";
      return;
    }

    fechasUnicas.forEach((fecha) => {
      const label = document.createElement("label");
      label.setAttribute("for", fecha);
      label.innerHTML = `
        <div class="inputAndLeftText">
          <input id="${fecha}" type="radio" name="fecha" value="${fecha}" />
          <div>
            <span class="fecha-sesion">${fecha}</span>
            <span class="num-sesion">${numSesionesPorFecha[fecha]} sessions</span>
          </div>
        </div>
      `;
      selectFecha.appendChild(label);
    });

    document.querySelectorAll("input[name='fecha']").forEach((input) => {
      input.addEventListener("change", (event) => {
        limpiar();
        actualizarSesiones(event.target.value);
      });
    });
  } catch {
    contenedor.innerHTML = "<p>Server connection error</p>";
  }
}

inputCantidad.addEventListener("input", actualizarPrecio);

formSesion?.addEventListener("submit", (e) => {
  e.preventDefault();
  const cantidad = parseInt(inputCantidad.value, 10);
  if (!sesionSeleccionadaId || cantidad <= 0) return;

  window.location.href = `compra.html?sesion=${encodeURIComponent(sesionSeleccionadaId)}&cantidad=${encodeURIComponent(cantidad)}`;
});

initPelicula();
