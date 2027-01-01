const photoDialog = document.getElementById('photo-dialog');

if (typeof photoDialog?.showModal === 'function') {
    const fallback = document.getElementById('photo-search-fallback');
    const trigger = document.getElementById('open-photo-search');
    const form = document.getElementById('photo-search-form');
    const picker = document.getElementById('photo-picker');
    const label = document.getElementById('search-photo-label');
    const serverError = document.getElementById('search-photo-error');
    const submit = document.getElementById('submit-photo-search');
    const cancel = document.getElementById('close-photo-search');
    const progress = document.getElementById('photo-search-progress');
    const extras = form.querySelector('.photo-extras');
    const acceptedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    const fields = [...form.querySelectorAll('[data-photo-field]')].map(field => ({
        input: field.querySelector('input'),
        preview: field.querySelector('figure'),
        image: field.querySelector('img'),
        fileName: field.querySelector('figcaption'),
        error: field.querySelector('.field-error'),
        remove: field.querySelector('button'),
        url: null,
        pending: false,
    }));
    const [primary] = fields;

    photoDialog.append(form);
    fallback.hidden = true;
    trigger.hidden = false;
    cancel.hidden = false;

    function openDialog() {
        photoDialog.showModal();
        primary.input.focus();
    }

    function clearPreview(field) {
        if (field.url) URL.revokeObjectURL(field.url);
        field.url = null;
        field.pending = false;
        field.image.removeAttribute('src');
        field.preview.hidden = true;
        field.fileName.textContent = '';
        field.input.removeAttribute('aria-invalid');
        field.error.hidden = true;
        field.error.textContent = '';
        if (field === primary) {
            picker.classList.remove('has-photo');
            label.textContent = 'Pilih Foto';
        }
    }

    function setProgress(busy) {
        submit.disabled = busy || primary.preview.hidden || fields.some(field => field.pending);
        cancel.disabled = busy;
        submit.textContent = busy ? 'Mencari…' : 'Cari';
        progress.textContent = busy ? 'Foto sedang diproses.' : '';
    }

    function rejectFile(field, message) {
        clearPreview(field);
        field.input.value = '';
        field.input.setAttribute('aria-invalid', 'true');
        field.error.hidden = false;
        field.error.textContent = message;
        setProgress(false);
    }

    trigger.addEventListener('click', openDialog);
    cancel.addEventListener('click', () => photoDialog.close());
    photoDialog.addEventListener('cancel', event => {
        if (cancel.disabled) event.preventDefault();
    });
    photoDialog.addEventListener('close', () => {
        form.reset();
        fields.forEach(clearPreview);
        extras.open = false;
        serverError.hidden = true;
        setProgress(false);
        trigger.focus();
    });

    for (const field of fields) {
        field.remove?.addEventListener('click', () => {
            field.input.value = '';
            clearPreview(field);
            setProgress(false);
            field.input.focus();
        });

        field.input.addEventListener('change', async () => {
            clearPreview(field);
            serverError.hidden = true;
            setProgress(false);

            const file = field.input.files[0];
            if (!file) return;

            const typeKnown = file.type && file.type !== 'application/octet-stream';
            const accepted = typeKnown ? acceptedTypes.includes(file.type) : /\.(jpe?g|png|webp)$/i.test(file.name);
            if (!accepted || !file.size || file.size > 5 * 1024 * 1024) {
                rejectFile(field, 'Pilih JPG, PNG, atau WebP maksimal 5 MB.');
                return;
            }

            const url = URL.createObjectURL(file);
            field.url = url;
            field.pending = true;
            setProgress(false);
            field.image.src = url;

            try {
                await field.image.decode();
            } catch {
                if (url === field.url) rejectFile(field, 'Foto tidak dapat dibuka. Coba pilih foto lain.');
                return;
            }

            if (url !== field.url) return;

            field.fileName.textContent = file.name;
            field.preview.hidden = false;
            field.pending = false;
            if (field === primary) {
                picker.classList.add('has-photo');
                label.textContent = 'Ganti pilihan';
            }
            setProgress(false);
        });
    }

    form.addEventListener('submit', event => {
        if (submit.disabled) {
            event.preventDefault();
            return;
        }

        carryFilters(form);
        setProgress(true);
    });
    window.addEventListener('pageshow', () => setProgress(false));

    setProgress(false);
    if (fallback.hasAttribute('data-reopen')) openDialog();
}

function carryFilters(form) {
    const filters = document.getElementById('report-filters');
    if (!filters) return;

    const target = new URL(form.action);
    const values = [...new FormData(filters)].filter(([, value]) => value.trim());
    target.search = new URLSearchParams(values).toString();
    form.action = target.href;
}

const clearPhoto = document.getElementById('clear-photo-search');
clearPhoto?.addEventListener('submit', () => carryFilters(clearPhoto));
