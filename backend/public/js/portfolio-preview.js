document.addEventListener('DOMContentLoaded', () => {
    const mode = document.querySelector('[data-project-mode]');
    const newFields = document.querySelector('[data-new-project-fields]');
    const existingFields = document.querySelector('[data-existing-project-fields]');
    const projectSelect = document.querySelector('[data-project-select]');
    const projectSearch = document.querySelector('[data-project-search]');
    const syncMode = () => {
        if (!mode || !newFields || !existingFields) return;
        const existing = mode.value === 'existing';
        newFields.hidden = existing;
        existingFields.hidden = !existing;
        newFields.querySelectorAll('input,select,textarea').forEach((field) => { field.disabled = existing; });
        existingFields.querySelectorAll('input,select,textarea').forEach((field) => { field.disabled = !existing; });
    };
    mode?.addEventListener('change', syncMode);
    syncMode();
    projectSearch?.addEventListener('input', () => {
        const needle = projectSearch.value.trim().toLowerCase();
        Array.from(projectSelect?.options || []).forEach((option, index) => {
            if (index > 0) option.hidden = !option.dataset.search.includes(needle);
        });
    });

    const input = document.querySelector('[data-portfolio-media]');
    const target = document.querySelector('[data-media-preview]');
    if (!input || !target) return;

    input.addEventListener('change', () => {
        target.replaceChildren();
        Array.from(input.files || []).forEach((file) => {
            const card = document.createElement('figure');
            const url = URL.createObjectURL(file);
            let media;
            if (file.type.startsWith('video/')) {
                media = document.createElement('video');
                media.controls = true;
                media.preload = 'metadata';
            } else {
                media = document.createElement('img');
                media.alt = file.name;
            }
            media.src = url;
            media.addEventListener('load', () => URL.revokeObjectURL(url), { once: true });
            media.addEventListener('loadeddata', () => URL.revokeObjectURL(url), { once: true });
            const caption = document.createElement('figcaption');
            caption.textContent = `${file.name} · ${(file.size / 1048576).toFixed(1)} MB`;
            card.append(media, caption);
            target.append(card);
        });
    });
});
