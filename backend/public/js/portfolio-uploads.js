document.addEventListener('DOMContentLoaded', () => {
    const panel = document.querySelector('[data-upload-panel]');
    if (!panel) return;

    const picker = panel.querySelector('[data-portfolio-media]');
    const choose = panel.querySelector('[data-choose-photos]');
    const list = panel.querySelector('[data-upload-list]');
    const start = panel.querySelector('[data-start-uploads]');
    const total = panel.querySelector('[data-total-progress]');
    const totalLabel = panel.querySelector('[data-total-label]');
    const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const files = [];
    let isUploading = false;
    const allowed = new Set(['jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4', 'webm', 'ogv', 'mov']);
    const maxBytes = 35 * 1024 * 1024;

    function createUploadId() {
        if (window.crypto?.randomUUID) return window.crypto.randomUUID();
        const bytes = new Uint8Array(16);
        if (window.crypto?.getRandomValues) window.crypto.getRandomValues(bytes);
        else for (let index = 0; index < bytes.length; index++) bytes[index] = Math.floor(Math.random() * 256);
        bytes[6] = (bytes[6] & 0x0f) | 0x40;
        bytes[8] = (bytes[8] & 0x3f) | 0x80;
        const hex = Array.from(bytes, (value) => value.toString(16).padStart(2, '0')).join('');
        return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
    }

    function responsePayload(request) {
        try { return { payload: JSON.parse(request.responseText), prefix: '' }; } catch (_) {}
        const start = (request.responseText || '').indexOf('{');
        const end = (request.responseText || '').lastIndexOf('}');
        if (start >= 0 && end > start) {
            try {
                const prefix = request.responseText.slice(0, start).replace(/<script[\s\S]*?<\/script>/gi, ' ').replace(/<style[\s\S]*?<\/style>/gi, ' ').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
                return { payload: JSON.parse(request.responseText.slice(start, end + 1)), prefix };
            } catch (_) {}
        }
        return { payload: null, prefix: '' };
    }

    function responseError(request) {
        const { payload } = responsePayload(request);
        if (payload) {
            const details = Object.values(payload.errors || {}).flat().join(' ');
            return [payload.message, details].filter(Boolean).join(' — ') || `Upload failed (HTTP ${request.status}).`;
        }
        const body = (request.responseText || '').replace(/<script[\s\S]*?<\/script>/gi, ' ').replace(/<style[\s\S]*?<\/style>/gi, ' ').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
        return body ? `Unexpected server response (HTTP ${request.status}): ${body.slice(0, 320)}` : `Upload failed (HTTP ${request.status} ${request.statusText}).`;
    }

    function updateTotal() {
        const bytes = files.filter((file) => file.state !== 'invalid').reduce((sum, file) => sum + file.size, 0);
        const sent = files.filter((file) => file.state !== 'invalid').reduce((sum, file) => sum + Math.min(file.loaded, file.size), 0);
        total.value = bytes ? Math.round((sent / bytes) * 100) : 0;
        const finished = files.filter((file) => file.state === 'uploaded').length;
        const failed = files.filter((file) => file.state === 'failed' || file.state === 'invalid').length;
        totalLabel.textContent = `${finished} uploaded · ${failed} failed · ${files.length} selected`;
        start.disabled = isUploading || !files.some((file) => file.state === 'pending');
    }

    function renderFile(entry) {
        entry.row ||= document.createElement('article');
        entry.row.className = `admin-upload-row is-${entry.state}`;
        entry.row.replaceChildren();
        const preview = document.createElement('div');
        preview.className = 'admin-upload-thumb';
        if (entry.isImage && entry.previewUrl) {
            const image = document.createElement('img');
            image.alt = '';
            image.src = entry.previewUrl;
            preview.append(image);
        } else {
            preview.textContent = 'VIDEO';
        }
        const info = document.createElement('div');
        info.className = 'admin-upload-info';
        const name = document.createElement('strong');
        name.textContent = entry.file.name;
        const status = document.createElement('span');
        status.textContent = entry.message;
        const progress = document.createElement('progress');
        progress.max = 100;
        progress.value = entry.size ? Math.round((entry.loaded / entry.size) * 100) : 0;
        info.append(name, status, progress);
        entry.row.append(preview, info);
        if (entry.state === 'failed') {
            const retry = document.createElement('button');
            retry.type = 'button';
            retry.className = 'admin-secondary-button';
            retry.textContent = 'Retry';
            retry.addEventListener('click', () => {
                entry.state = 'pending';
                entry.loaded = 0;
                entry.message = 'Waiting to retry';
                renderFile(entry);
                uploadBatch();
            });
            entry.row.append(retry);
        }
        if (entry.row.parentElement !== list) list.append(entry.row);
    }

    picker.addEventListener('change', () => {
        Array.from(picker.files || []).forEach((file) => {
            if (files.some((entry) => entry.file.name === file.name && entry.size === file.size && entry.file.lastModified === file.lastModified)) return;
            const extension = file.name.split('.').pop().toLowerCase();
            const isImage = (file.type || '').startsWith('image/') || ['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(extension);
            const entry = { file, size: file.size, uploadId: createUploadId(), previewUrl: isImage && window.URL?.createObjectURL ? window.URL.createObjectURL(file) : null, isImage, loaded: 0, state: 'pending', message: 'Waiting to upload' };
            if (!allowed.has(extension)) {
                entry.state = 'invalid';
                entry.message = 'Unsupported file type. Choose JPG, PNG, WebP, GIF, MP4, WebM, OGV or MOV.';
            } else if (file.size > maxBytes) {
                entry.state = 'invalid';
                entry.message = 'File exceeds the 35 MB per-file limit.';
            }
            files.push(entry);
            renderFile(entry);
        });
        picker.value = '';
        updateTotal();
    });
    choose.addEventListener('click', () => picker.click());

    function send(entry) {
        return new Promise((resolve) => {
            const request = new XMLHttpRequest();
            const body = new FormData();
            body.append('file', entry.file);
            body.append('upload_id', entry.uploadId);
            entry.state = 'uploading';
            entry.loaded = 0;
            entry.message = 'Uploading…';
            renderFile(entry);
            request.open('POST', panel.dataset.uploadUrl);
            request.setRequestHeader('X-CSRF-TOKEN', token);
            request.setRequestHeader('Accept', 'application/json');
            request.upload.addEventListener('progress', (event) => {
                if (!event.lengthComputable) return;
                entry.loaded = event.loaded;
                renderFile(entry);
                updateTotal();
            });
            request.addEventListener('load', () => {
                if (request.status >= 200 && request.status < 300) {
                    const { payload, prefix } = responsePayload(request);
                    if ((payload?.status === 'uploaded' || payload?.status === 'already-uploaded') && payload.id) {
                        entry.state = 'uploaded';
                        entry.loaded = entry.size;
                        const notice = prefix.replace(/\s+/g, ' ').slice(0, 240);
                        const result = payload.status === 'already-uploaded' ? 'Already saved; skipped duplicate' : 'Uploaded successfully';
                        entry.message = notice ? `${result}. Server notice: ${notice}` : result;
                    } else {
                        entry.state = 'failed';
                        entry.message = responseError(request);
                    }
                } else {
                    entry.state = 'failed';
                    entry.message = responseError(request);
                }
                renderFile(entry);
                updateTotal();
                resolve();
            });
            request.addEventListener('error', () => {
                entry.state = 'failed';
                entry.message = 'Network error. Check your connection and retry.';
                renderFile(entry);
                updateTotal();
                resolve();
            });
            request.send(body);
        });
    }

    async function uploadBatch() {
        if (isUploading || !files.some((entry) => entry.state === 'pending')) return;
        isUploading = true;
        start.disabled = true;
        start.textContent = 'Uploading…';
        const worker = async () => {
            while (true) {
                const entry = files.find((file) => file.state === 'pending');
                if (!entry) return;
                await send(entry);
            }
        };
        await Promise.all([worker(), worker(), worker(), worker()]);
        isUploading = false;
        start.textContent = 'Upload selected files';
        updateTotal();
        if (files.some((entry) => entry.state === 'uploaded')) {
            totalLabel.textContent += ' · Refresh the page to manage new media';
        }
    }

    start.addEventListener('click', uploadBatch);
});
