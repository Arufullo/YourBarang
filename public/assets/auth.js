document.querySelectorAll('.toggle-password').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.target);
        if (!input) return;

        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';

        const eyeIcon = button.querySelector('.icon-eye');
        const eyeOffIcon = button.querySelector('.icon-eye-off');
        eyeIcon.classList.toggle('d-none', isPassword);
        eyeOffIcon.classList.toggle('d-none', !isPassword);
        button.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    });
});