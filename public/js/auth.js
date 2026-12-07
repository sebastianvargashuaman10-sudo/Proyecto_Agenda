/* auth.js · botón de "mostrar / ocultar contraseña" en las pantallas de acceso */
document.querySelectorAll('[data-ver-clave]').forEach((boton) => {
  boton.addEventListener('click', () => {
    const campo = document.getElementById(boton.dataset.verClave);
    const estabaVisible = campo.type === 'text';

    campo.type = estabaVisible ? 'password' : 'text';
    boton.setAttribute('aria-label', estabaVisible ? 'Mostrar contraseña' : 'Ocultar contraseña');
    boton.firstElementChild.className = estabaVisible ? 'fa-solid fa-eye' : 'fa-solid fa-eye-slash';
  });
});
