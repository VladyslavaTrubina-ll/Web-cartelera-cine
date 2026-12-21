const MOON_ICON = `
  <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 17.316 21" aria-hidden="true">
    <path d="M-29.442 163.484c1.315-.202 3.045-.949 4.384-1.892.487-.343.658-.652.562-1.02-.119-.454-.36-.526-1.754-.526-3.05 0-6.269-2.21-7.593-5.213-.848-1.923-.792-4.766.13-6.679.67-1.39 2.375-3.248 3.867-4.214.568-.368.607-.481.297-.855-.868-1.046-5.447-.209-7.832 1.432-5.884 4.049-5.872 13.21.024 17.245 2.268 1.553 5.063 2.16 7.915 1.722m-5.33-1.902c-2.781-1.036-5.094-3.946-5.58-7.023-.266-1.68.07-3.968.79-5.38 1.195-2.34 3.936-4.514 6.385-5.063l.75-.168-1.05 1.263c-1.404 1.689-1.812 2.562-2.176 4.65-.752 4.317 1.306 8.551 5.07 10.432.888.444 1.826.807 2.084.807.259 0 .54.113.625.251.137.222-.306.389-2.364.892-.854.209-3.059-.113-4.533-.661" transform="translate(41.786 -142.623)" />
  </svg>
`;

const SUN_ICON = `
  <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 20.162 21" aria-hidden="true">
    <path d="M44.297 98.248c-.182-.182-.141-3.018.047-3.314.127-.198.232-.213.468-.067.256.16.304.442.304 1.796 0 1.486-.026 1.61-.35 1.656-.191.027-.403-.005-.47-.071m-5.99-2.013c-.13-.336 1.76-2.84 2.142-2.84.535 0 .345.637-.563 1.884-.846 1.163-1.377 1.485-1.58.956m11.186-.937c-.904-1.22-1.108-1.903-.568-1.903.348 0 2.09 2.315 2.09 2.78 0 .665-.663.283-1.522-.877m-5.94-1.731c-1.793-.373-3.302-1.597-4.114-3.335-.404-.864-.478-1.242-.47-2.394.007-1.124.091-1.54.47-2.325 1.743-3.617 6.166-4.514 9.089-1.843 1.351 1.235 1.884 2.412 1.887 4.167.003 1.627-.478 2.844-1.608 4.069-1.21 1.313-3.48 2.03-5.255 1.66m3.135-1.225c.916-.43 1.94-1.423 2.36-2.289.455-.941.54-2.732.181-3.812-.634-1.91-2.435-3.165-4.54-3.165-1.952 0-3.523.984-4.44 2.78-.537 1.054-.492 3.081.095 4.258.417.837 1.366 1.78 2.258 2.243 1.097.57 2.851.564 4.086-.015m-11.92-1c-.447-.276.009-.636 1.476-1.164 1.248-.45 1.547-.505 1.733-.318.392.391.054.754-.952 1.022-.535.143-1.212.335-1.505.428s-.632.106-.752.032m17.958-.33c-1.142-.366-1.465-.541-1.506-.815-.083-.56.335-.566 1.865-.025 1.652.583 1.833.711 1.528 1.079-.261.314-.1.335-1.887-.239M36.055 85.56c-.935-.314-1.384-.553-1.424-.758-.1-.518.42-.519 1.972-.001 1.192.397 1.502.568 1.502.828 0 .474-.48.457-2.05-.069zm15.197.234c-.157-.407.01-.512 1.634-1.031 1.15-.367 1.603-.446 1.745-.304.378.377-.016.685-1.445 1.13-1.681.525-1.806.538-1.934.205M40.143 82.32c-.101-.069-.584-.698-1.073-1.398-.782-1.12-.858-1.302-.636-1.524.333-.334.553-.147 1.642 1.399.647.919.8 1.252.655 1.426-.214.258-.324.276-.588.097m8.542-.122c-.144-.374.091-.828 1.046-2.024.793-.993 1.158-1.15 1.246-.531.048.343-1.593 2.65-1.97 2.769-.118.037-.263-.06-.322-.214m-4.304-1.32c-.215-.215-.294-2.786-.102-3.287.134-.35.684-.35.819 0 .057.149.103.903.103 1.676 0 1.272-.153 1.816-.513 1.816-.056 0-.195-.093-.307-.205" transform="translate(-34.604 -77.329)" />
  </svg>
`;

async function initHeader() {
  const header = document.getElementById("header");
  const rootEl = document.documentElement;

  let usuario = null;
  let tema = "dark";

  try {
    const res = await fetch("BD-MySql/me.php");
    const data = await res.json();
    if (data.ok) {
      usuario = data.user;
      tema = data.tema || "dark";
    }
  } catch {
    tema = "dark";
  }

  rootEl.dataset.theme = tema;

  // Защита страниц каталога и покупки от неавторизованных гостей
  const page = window.location.pathname.split("/").pop() || "index.html";
  const publicPages = ["index.html", "registration.html", ""];
  if (!usuario && !publicPages.includes(page)) {
    window.location.href = "index.html";
    return;
  }

  if (usuario) {
    sessionStorage.setItem(
      "usuarioLogueado",
      JSON.stringify({ ...usuario, idCliente: usuario.id_cliente }),
    );
  } else {
    sessionStorage.removeItem("usuarioLogueado");
  }

  if (!header) return;

  const adminLink =
    usuario && usuario.rol === "admin"
      ? `<a href="admin.php" class="admin-link">Admin</a>`
      : "";

  const userInfo = usuario
    ? `
      <p>Hello, <span id="username">${usuario.nombre} ${usuario.apellidos}</span>!</p>
      <button type="button" id="logout-button">Log out</button>
    `
    : "";

  header.innerHTML = `
    <div class="header-left">
      <button type="button" id="theme-toggle" aria-label="Toggle theme"></button>
    </div>
    <nav class="page-link" aria-label="Primary navigation">
      <a href="moviePoster.html">Movies</a>
      ${adminLink}
    </nav>
    <div class="user-info">
      ${userInfo}
    </div>
  `;

  const themeToggle = document.getElementById("theme-toggle");
  const syncThemeIcon = () => {
    if (!themeToggle) return;
    const isLight = rootEl.dataset.theme === "light";
    themeToggle.innerHTML = isLight ? SUN_ICON : MOON_ICON;
    themeToggle.title = isLight
      ? "Switch to dark theme"
      : "Switch to light theme";
  };

  syncThemeIcon();

  themeToggle?.addEventListener("click", async () => {
    const nextTheme = rootEl.dataset.theme === "light" ? "dark" : "light";
    rootEl.dataset.theme = nextTheme;
    syncThemeIcon();

    try {
      await fetch("BD-MySql/theme.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ tema: nextTheme }),
      });
    } catch {
      // Если сеть недоступна, тема останется на текущей странице
    }
  });

  if (usuario) {
    const logoutButton = document.getElementById("logout-button");
    logoutButton?.addEventListener("click", async () => {
      await fetch("BD-MySql/logout.php", { method: "POST" });
      sessionStorage.removeItem("usuarioLogueado");
      sessionStorage.removeItem("peliculaSeleccionada");
      window.location.href = "index.html";
    });
  }
}

initHeader();
