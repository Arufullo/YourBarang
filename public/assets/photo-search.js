const photoDialog = document.getElementById('photo-dialog');

if (typeof photoDialog?.showModal === 'function') {
    const fallback = document.getElementById('photo-search-fallback');
    const trigger = document.getElementById('open-photo-search');
    const input = document.getElementById('search-photo');
    const form = document.getElementById('photo-search-form');
    const picker = document.getElementById('photo-picker');
    const label = document.getElementById('search-photo-label');
    const preview = document.getElementById('search-photo-preview');
    const fileName = document.getElementById('search-photo-name');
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

    function openDialog() {
        photoDialog.showModal();
        input.focus();
    }

    function clearPreview() {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = undefined;
        }
        image.removeAttribute('src');
        preview.hidden = true;
        picker.classList.remove('has-photo');
        label.textContent = 'Pilih Foto';
        fileName.textContent = '';
    }

    function setProgress(busy) {
        submit.disabled = busy || preview.hidden;
        cancel.disabled = busy;
        submit.textContent = busy ? 'Mencari…' : 'Cari';
        progress.textContent = busy ? 'Foto sedang diproses.' : '';
    }

    function rejectFile(message) {
        input.value = '';
        input.setAttribute('aria-invalid', 'true');
        error.textContent = message;
        setProgress(false);
    }

    trigger.addEventListener('click', openDialog);
    cancel.addEventListener('click', () => photoDialog.close());
    photoDialog.addEventListener('cancel', event => {
        if (cancel.disabled) event.preventDefault();
    });
    photoDialog.addEventListener('close', () => {
        form.reset();
        clearPreview();
        input.removeAttribute('aria-invalid');
        error.textContent = '';
        setProgress(false);
        trigger.focus();
    });

    input.addEventListener('change', async () => {
        clearPreview();
        error.textContent = '';
        input.removeAttribute('aria-invalid');
        setProgress(false);

        const file = input.files[0];
        if (!file) return;

        const typeKnown = file.type && file.type !== 'application/octet-stream';
        const accepted = typeKnown ? acceptedTypes.includes(file.type) : /\.(jpe?g|png|webp)$/i.test(file.name);
        if (!accepted || !file.size || file.size > 5 * 1024 * 1024) {
            rejectFile('Pilih JPG, PNG, atau WebP maksimal 5 MB.');
            return;
        }

        const url = URL.createObjectURL(file);
        previewUrl = url;
        image.src = url;

        try {
            await image.decode();
        } catch {
            if (url === previewUrl) {
                clearPreview();
                rejectFile('Foto tidak dapat dibuka. Coba pilih foto lain.');
            }
            return;
        }

        if (url !== previewUrl) return;

        fileName.textContent = file.name;
        preview.hidden = false;
        picker.classList.add('has-photo');
        label.textContent = 'Ganti pilihan';
        setProgress(false);
    });

    form.addEventListener('submit', event => {
        if (submit.disabled) {
            event.preventDefault();
            return;
        }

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

    setProgress(false);
    if (fallback.hasAttribute('data-reopen')) openDialog();
}
