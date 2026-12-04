const photoDialog = document.getElementById('photo-dialog');
if (typeof photoDialog.showModal === 'function') {
    const fallback = document.getElementById('photo-search-fallback');
    const trigger = document.getElementById('open-photo-search');
    const input = document.getElementById('search-photo');
    const form = document.getElementById('photo-search-form');
    const preview = document.getElementById('search-photo-preview');
    const error = document.getElementById('search-photo-error');
    const submit = document.getElementById('submit-photo-search');
    const cancel = document.getElementById('close-photo-search');
    const progress = document.getElementById('photo-search-progress');
    const image = preview.querySelector('img');
    const acceptedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    let previewUrl;

    photoDialog.append(form);
    fallback.hidden = true;
    trigger.hidden = false;
    cancel.hidden = false;

    function clearPreview() {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = undefined;
        }
        image.removeAttribute('src');
        preview.hidden = true;
    }

    function setProgress(busy) {
        submit.disabled = busy;
        cancel.disabled = busy;
        submit.textContent = busy ? 'Mencari…' : 'Cari';
        progress.hidden = !busy;
    }

    trigger.addEventListener('click', () => photoDialog.showModal());
    cancel.addEventListener('click', () => photoDialog.close());
    photoDialog.addEventListener('cancel', event => {
        if (submit.disabled) event.preventDefault();
    });
    photoDialog.addEventListener('close', () => {
        form.reset();
        clearPreview();
        input.removeAttribute('aria-invalid');
        error.textContent = '';
        trigger.focus();
    });

    input.addEventListener('change', () => {
        clearPreview();
        error.textContent = '';
        input.removeAttribute('aria-invalid');
        const file = input.files[0];
        if (!file) return;

        const accepted = file.type ? acceptedTypes.includes(file.type) : /\.(jpe?g|png|webp)$/i.test(file.name);
        if (!accepted || file.size > 5 * 1024 * 1024) {
            input.value = '';
            input.setAttribute('aria-invalid', 'true');
            error.textContent = 'Pilih JPG, PNG, atau WebP maksimal 5 MB.';
            return;
        }

        previewUrl = URL.createObjectURL(file);
        image.src = previewUrl;
        preview.querySelector('span').textContent = file.name;
        preview.hidden = false;
    });

    form.addEventListener('submit', () => {
        const textQuery = document.getElementById('q');
        if (textQuery) {
            const action = new URL(form.action);
            const keyword = textQuery.value.trim();
            if (keyword) action.searchParams.set('q', keyword);
            else action.searchParams.delete('q');
            form.action = action.href;
        }
        setProgress(true);
    });
    window.addEventListener('pageshow', () => setProgress(false));

    if (fallback.hasAttribute('data-reopen')) {
        photoDialog.showModal();
    }
}
