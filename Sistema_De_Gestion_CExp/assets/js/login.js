document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    if (!toggleBtn || !passwordInput) return;

    toggleBtn.addEventListener('click', () => {
        const icono = toggleBtn.querySelector('i');
        const mostrar = passwordInput.type === 'password';
        passwordInput.type = mostrar ? 'text' : 'password';
        icono?.classList.toggle('bi-eye', !mostrar);
        icono?.classList.toggle('bi-eye-slash', mostrar);
    });
});
