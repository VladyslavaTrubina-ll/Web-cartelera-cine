const form = document.getElementById("formRegistroCliente");
const mensaje = document.getElementById("mensaje");

form?.addEventListener("submit", async (e) => {
  e.preventDefault();

  const dni = document.getElementById("dni").value.trim().toUpperCase();
  const nombre = document.getElementById("nombre").value.trim();
  const apellidos = document.getElementById("apellidos").value.trim();
  const email = document.getElementById("email").value.trim();
  const password = document.getElementById("password").value.trim();

  if (mensaje) {
    mensaje.textContent = "";
    mensaje.style.color = "var(--red-color)";
  }

  // Клиентская валидация (для курсовой)
  if (!/^[0-9]{8}[A-Z]$/.test(dni)) {
    if (mensaje)
      mensaje.textContent =
        "DNI must have 8 digits and 1 letter (e.g. 12345678A)";
    return;
  }

  if (nombre.length < 2 || apellidos.length < 2) {
    if (mensaje) mensaje.textContent = "Enter valid first and last name";
    return;
  }

  if (password.length < 4) {
    if (mensaje) mensaje.textContent = "Password must be at least 4 characters";
    return;
  }

  try {
    const res = await fetch("BD-MySql/register.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ dni, nombre, apellidos, email, password }),
    });

    const data = await res.json();

    if (!res.ok || !data.ok) {
      if (mensaje) mensaje.textContent = data.error || "Registration failed";
      return;
    }

    if (mensaje) {
      mensaje.style.color = "var(--green-color)";
      mensaje.textContent = "Registration successful! Redirecting to login...";
    }

    form.reset();
    setTimeout(() => {
      window.location.href = "index.html";
    }, 1000);
  } catch {
    if (mensaje) mensaje.textContent = "Server connection error";
  }
});
