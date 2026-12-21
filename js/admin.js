// Client-side validation for the Category form
const formCategory = document.getElementById("formCategory");
const categoryError = document.getElementById("categoryError");

formCategory?.addEventListener("submit", (e) => {
  const nameInput = document.getElementById("cat_nombre");
  const name = nameInput?.value.trim() || "";

  if (categoryError) categoryError.textContent = "";

  if (name.length < 2) {
    e.preventDefault();
    if (categoryError) {
      categoryError.textContent =
        "Category name must be at least 2 characters.";
    }
  }
});

// Client-side validation for the Movie form
const formMovie = document.getElementById("formMovie");
const movieError = document.getElementById("movieError");

formMovie?.addEventListener("submit", (e) => {
  const titulo = document.getElementById("mov_titulo")?.value.trim() || "";
  const categoria = document.getElementById("mov_categoria")?.value || "";
  const duracion = Number(document.getElementById("mov_duracion")?.value || 0);
  const precio = Number(document.getElementById("mov_precio")?.value || 0);
  const fotoPath = document.getElementById("mov_foto")?.value.trim() || "";
  const fotoFile = document.getElementById("mov_foto_file")?.files?.length || 0;
  const sinopsis = document.getElementById("mov_sinopsis")?.value.trim() || "";

  if (movieError) movieError.textContent = "";

  if (titulo.length < 2) {
    e.preventDefault();
    if (movieError)
      movieError.textContent = "Movie title must be at least 2 characters.";
    return;
  }

  if (!categoria) {
    e.preventDefault();
    if (movieError) movieError.textContent = "Please select a category.";
    return;
  }

  if (duracion <= 0 || precio <= 0) {
    e.preventDefault();
    if (movieError)
      movieError.textContent = "Duration and price must be greater than 0.";
    return;
  }

  if (!fotoPath && fotoFile === 0) {
    e.preventDefault();
    if (movieError)
      movieError.textContent = "Provide a poster path or upload an image file.";
    return;
  }

  if (sinopsis.length < 10) {
    e.preventDefault();
    if (movieError)
      movieError.textContent = "Synopsis must be at least 10 characters.";
  }
});

// Sync available seats limit when hall changes and validate Session form
const formSession = document.getElementById("formSession");
const sessionError = document.getElementById("sessionError");
const hallSelect = document.getElementById("ses_sala");
const availableInput = document.getElementById("ses_available");
const capacityHint = document.getElementById("hallCapacityHint");

function getSelectedHallCapacity() {
  const selectedOption = hallSelect?.options[hallSelect.selectedIndex];
  return Number(selectedOption?.dataset?.seats || 0);
}

function syncHallCapacity(autoFillValue = false) {
  if (!hallSelect || !availableInput) return;
  const capacity = getSelectedHallCapacity();

  if (capacity > 0) {
    availableInput.max = String(capacity);
    if (capacityHint) capacityHint.textContent = `(0 – ${capacity})`;

    if (
      autoFillValue ||
      availableInput.value === "" ||
      Number(availableInput.value) > capacity
    ) {
      availableInput.value = String(capacity);
    }
  } else {
    if (capacityHint) capacityHint.textContent = "";
  }
}

hallSelect?.addEventListener("change", () => {
  const isAddMode = formSession?.dataset?.mode === "add";
  syncHallCapacity(isAddMode);
});

syncHallCapacity(false);

formSession?.addEventListener("submit", (e) => {
  const movie = document.getElementById("ses_pelicula")?.value || "";
  const hall = hallSelect?.value || "";
  const date = document.getElementById("ses_fecha")?.value || "";
  const start = document.getElementById("ses_inicio")?.value || "";
  const end = document.getElementById("ses_fin")?.value || "";
  const price = Number(document.getElementById("ses_precio")?.value || 0);
  const availableRaw = availableInput?.value.trim() ?? "";
  const available = Number(availableRaw);
  const capacity = getSelectedHallCapacity();

  if (sessionError) sessionError.textContent = "";

  if (
    !movie ||
    !hall ||
    !date ||
    !start ||
    !end ||
    price <= 0 ||
    availableRaw === ""
  ) {
    e.preventDefault();
    if (sessionError) {
      sessionError.textContent =
        "Please fill in all session fields with valid values.";
    }
    return;
  }

  if (available < 0 || (capacity > 0 && available > capacity)) {
    e.preventDefault();
    if (sessionError) {
      sessionError.textContent = `Available seats must be between 0 and ${capacity}.`;
    }
  }
});

// Confirm dialog before deleting records
document.querySelectorAll(".btn-delete").forEach((btn) => {
  btn.addEventListener("click", (e) => {
    const message =
      btn.getAttribute("data-confirm") ||
      "Are you sure you want to delete this item?";
    if (!window.confirm(message)) {
      e.preventDefault();
    }
  });
});
