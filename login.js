document.addEventListener("DOMContentLoaded", () => {
  const params = new URLSearchParams(window.location.search);
  const mensajeError = document.getElementById("mensaje-error");

  if (params.get("error") === "1" && mensajeError) {
    mensajeError.style.display = "block";
  }
});