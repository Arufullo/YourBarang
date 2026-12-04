const photoDialog = document.getElementById('photo-dialog');
const photoTrigger = document.getElementById('open-photo-search');
const photoInput = document.getElementById('search-photo');
const photoForm = document.getElementById('photo-search-form');
const photoPreview = document.getElementById('search-photo-preview');
const photoError = document.getElementById('search-photo-error');
const photoSubmit = document.getElementById('submit-photo-search');
const photoProgress = document.getElementById('photo-search-progress');
const previewImage = photoPreview.querySelector('img');
const allowedPhotoTypes = ['image/jpeg', 'image/png', 'image/webp'];
let previewUrl;

function releasePhotoPreview() {
    if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
        previewUrl = undefined;
    }
    previewImage.removeAttribute('src');
    photoPreview.hidden = true;
}

function resetPhotoProgress() {
    photoSubmit.disabled = false;
    photoSubmit.textContent = 'Cari';
    photoProgress.hidden = true;
}

photoTrigger.addEventListener('click', () => photoDialog.showModal());
document.getElementById('close-photo-search').addEventListener('click', () => photoDialog.close());
photoDialog.addEventListener('close', () => {
    if (photoSubmit.disabled) return;
    photoForm.reset();
    releasePhotoPreview();
    photoInput.removeAttribute('aria-invalid');
    photoError.textContent = '';
    photoTrigger.focus();
});

photoInput.addEventListener('change', () => {
    releasePhotoPreview();
    photoError.textContent = '';
    photoInput.removeAttribute('aria-invalid');
    const file = photoInput.files[0];
    if (!file) return;

    const supported = file.type ? allowedPhotoTypes.includes(file.type) : /\.(jpe?g|png|webp)$/i.test(file.name);
    if (!supported || file.size > 5 * 1024 * 1024) {
        photoInput.value = '';
        photoInput.setAttribute('aria-invalid', 'true');
        photoError.textContent = 'Pilih JPG, PNG, atau WebP maksimal 5 MB.';
        return;
    }

    previewUrl = URL.createObjectURL(file);
    previewImage.src = previewUrl;
    photoPreview.querySelector('span').textContent = file.name;
    photoPreview.hidden = false;
});

photoForm.addEventListener('submit', () => {
    photoSubmit.disabled = true;
    photoSubmit.textContent = 'Mencari…';
    photoProgress.hidden = false;
});
window.addEventListener('pageshow', resetPhotoProgress);

if (photoDialog.hasAttribute('data-reopen')) {
    photoDialog.showModal();
}
