// Handle login form submission via PHP MySQL backend
const formLogin = document.getElementById("formLogin");
const emailInput = document.getElementById("emailLogin");
const passwordInput = document.getElementById("passwordLogin");
const mensajeLogin = document.getElementById("mensajeLogin");

formLogin?.addEventListener("submit", async (e) => {
  e.preventDefault();
  if (mensajeLogin) mensajeLogin.textContent = "";

  const email = emailInput.value.trim();
  const password = passwordInput.value;

  try {
    const res = await fetch("BD-MySql/login.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ email, password }),
    });

    const data = await res.json();

    if (!res.ok || !data.ok) {
      if (mensajeLogin) {
        mensajeLogin.textContent = data.error || "Login error";
      }
      return;
    }

    sessionStorage.setItem(
      "usuarioLogueado",
      JSON.stringify({
        ...data.user,
        idCliente: data.user.id_cliente,
      }),
    );

    // Redirect admin directly to admin panel, regular users to catalog
    if (data.user.rol === "admin") {
      window.location.href = "admin.php";
    } else {
      window.location.href = "moviePoster.html";
    }
  } catch {
    if (mensajeLogin) {
      mensajeLogin.textContent = "Server connection error";
    }
  }
});
