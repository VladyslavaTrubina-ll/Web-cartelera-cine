const rawUser = sessionStorage.getItem("usuarioLogueado");
let usuario = null;

if (rawUser) {
  try {
    usuario = JSON.parse(rawUser);
  } catch {
    usuario = null;
  }
}

const header = document.getElementById("header");

if (header) {
  const userInfo = usuario
    ? `
      <p>Hello, <span id="username">${usuario.nombre} ${usuario.apellidos}</span>!</p>
      <button type="button" id="logout-button">Log out</button>
    `
    : "";

  header.innerHTML = `
    <div class="header-left">
      <button type="button" id="theme-toggle" aria-label="Toggle theme">Dark / Light</button>
    </div>
    <nav class="page-link" aria-label="Primary navigation">
      <a href="moviePoster.html">Movies</a>
    </nav>
    <div class="user-info">
      ${userInfo}
    </div>
  `;

  const themeToggle = document.getElementById("theme-toggle");
  const rootEl = document.documentElement;

  const syncThemeLabel = () => {
    if (!themeToggle) return;
    const isLight = rootEl.dataset.theme === "light";
    themeToggle.textContent = isLight ? "Dark" : "Light";
  };

  if (!rootEl.dataset.theme) {
    rootEl.dataset.theme = "dark";
  }
  syncThemeLabel();

  themeToggle?.addEventListener("click", () => {
    rootEl.dataset.theme = rootEl.dataset.theme === "light" ? "dark" : "light";
    syncThemeLabel();
  });

  if (usuario) {
    const logoutButton = document.getElementById("logout-button");
    logoutButton?.addEventListener("click", () => {
      sessionStorage.removeItem("usuarioLogueado");
      sessionStorage.removeItem("peliculaSeleccionada");
      window.location.href = "index.html";
    });
  }
}
