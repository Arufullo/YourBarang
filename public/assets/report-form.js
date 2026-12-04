const reportInput = document.getElementById('photo');
const reportPreview = document.getElementById('report-photo-preview');

if (reportInput && reportPreview) {
    const original = reportPreview.getAttribute('src');
    let current;
    reportInput.addEventListener('change', () => {
        if (current) URL.revokeObjectURL(current);
        const file = reportInput.files[0];
        current = file && URL.createObjectURL(file);
        const source = current || original;
        reportPreview.hidden = !source;
        if (source) reportPreview.src = source;
        else reportPreview.removeAttribute('src');
    });
    reportPreview.addEventListener('error', () => { reportPreview.hidden = true; });
}

const filters = document.getElementById('report-filters');
const loading = document.getElementById('report-loading');
if (filters && loading) {
    filters.addEventListener('submit', () => { loading.hidden = false; });
    window.addEventListener('pageshow', () => { loading.hidden = true; });
}
