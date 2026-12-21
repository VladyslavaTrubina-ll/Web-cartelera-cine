// Load movies catalog and categories from MySQL via PHP
const listaPeliculas = document.getElementById("listaPeliculas");
const formFilters = document.getElementById("catalogFilters");
const searchInput = document.getElementById("searchMovie");
const categorySelect = document.getElementById("filterCategory");
const resetBtn = document.getElementById("btnResetFilters");

let categoriesLoaded = false;

// Populate category filter select once
function renderCategories(categories) {
  if (!categorySelect || categoriesLoaded) return;

  categories.forEach((cat) => {
    const option = document.createElement("option");
    option.value = cat.id_categoria;
    option.textContent = cat.nombre;
    categorySelect.appendChild(option);
  });

  categoriesLoaded = true;
}

// Render all movies returned by the database
function renderMovies(movies) {
  if (!listaPeliculas) return;
  listaPeliculas.innerHTML = "";

  if (!movies.length) {
    listaPeliculas.innerHTML = `<p class="catalog-empty">No movies found</p>`;
    return;
  }

  movies.forEach((movie) => {
    const card = document.createElement("div");
    card.className = "pelicula-card";
    card.innerHTML = `
      <img class="poster" src="${movie.foto}" alt="${movie.titulo}" />
      <h3>${movie.titulo}</h3>
      <p>${movie.genero}</p>
    `;

    card.addEventListener("click", () => {
      sessionStorage.setItem("peliculaSeleccionada", String(movie.id_pelicula));
      window.location.href = `pelicula.html?id=${movie.id_pelicula}`;
    });

    listaPeliculas.appendChild(card);
  });
}

// Fetch filtered or full catalog from BD-MySql/movies.php
async function loadMovies() {
  const search = searchInput?.value.trim() || "";
  const category = categorySelect?.value || "0";

  const params = new URLSearchParams();
  if (search) params.set("search", search);
  if (category !== "0") params.set("category", category);

  try {
    const res = await fetch(`BD-MySql/movies.php?${params.toString()}`, {
      cache: "no-store",
    });
    const data = await res.json();

    if (!res.ok || !data.ok) {
      if (listaPeliculas) {
        listaPeliculas.innerHTML = `<p class="catalog-empty">Error loading catalog</p>`;
      }
      return;
    }

    renderCategories(data.categories || []);
    renderMovies(data.movies || []);
  } catch {
    if (listaPeliculas) {
      listaPeliculas.innerHTML = `<p class="catalog-empty">Server connection error</p>`;
    }
  }
}

formFilters?.addEventListener("submit", (e) => {
  e.preventDefault();
  loadMovies();
});

categorySelect?.addEventListener("change", loadMovies);

resetBtn?.addEventListener("click", () => {
  if (searchInput) searchInput.value = "";
  if (categorySelect) categorySelect.value = "0";
  loadMovies();
});

loadMovies();
