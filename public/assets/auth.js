const passwordVisibility = document.getElementById('password-visibility');

const passwordFields = passwordVisibility.getAttribute('aria-controls').split(' ')
    .map(id => document.getElementById(id));

passwordVisibility.hidden = false;
passwordVisibility.addEventListener('click', () => {
    const show = passwordFields[0].type === 'password';
    passwordFields.forEach(field => { field.type = show ? 'text' : 'password'; });
    passwordVisibility.setAttribute('aria-pressed', String(show));
    passwordVisibility.textContent = show ? 'Sembunyi' : 'Lihat';
});
