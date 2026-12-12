/*
 * Upload bertahap SIPADU: file besar dipecah menjadi potongan kecil agar lolos
 * batas request Vercel (±4,5 MB). Batas tiap file tetap 5 MB.
 */
(function () {
    if (window.SipaduUpload) return;

    const MAX_FILE = 5 * 1024 * 1024;
    const CHUNK = 1536 * 1024;
    const MAX_TOTAL_DIRECT = 3 * 1024 * 1024;
    const chunkUrl = document.currentScript.dataset.chunkUrl;

    const newId = () => '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, c =>
        (+c ^ (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (+c / 4)))).toString(16));

    async function uploadInChunks(file, csrf) {
        const id = newId();
        for (let index = 0; index * CHUNK < file.size; index++) {
            const body = new FormData();
            body.append('upload_id', id);
            body.append('index', index);
            body.append('chunk', file.slice(index * CHUNK, (index + 1) * CHUNK), 'chunk');
            const res = await fetch(chunkUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body,
                credentials: 'same-origin',
            });
            if (!res.ok) throw new Error('Gagal mengunggah berkas. Silakan coba lagi.');
        }
        return id;
    }

    // Ganti file besar di dalam FormData dengan referensi potongan.
    async function prepare(formData, csrf) {
        const entries = Array.from(formData.entries());
        const isFile = v => v instanceof File && v.size > 0;
        const total = entries.reduce((sum, [, v]) => sum + (isFile(v) ? v.size : 0), 0);
        const needsChunk = v => isFile(v) && v.size <= MAX_FILE && (v.size > CHUNK || total > MAX_TOTAL_DIRECT);
        if (!entries.some(([, v]) => needsChunk(v))) return formData;

        const result = new FormData();
        let n = 0;
        for (const [field, value] of entries) {
            if (!needsChunk(value)) {
                result.append(field, value);
                continue;
            }
            const id = await uploadInChunks(value, csrf);
            result.append(`_chunked[${n}][field]`, field);
            result.append(`_chunked[${n}][id]`, id);
            result.append(`_chunked[${n}][name]`, value.name);
            n++;
        }
        return result;
    }

    // Form biasa (bukan AJAX): dijalankan setelah validasi milik form.
    window.addEventListener('submit', async event => {
        const form = event.target;
        if (event.defaultPrevented || !(form instanceof HTMLFormElement)) return;

        const inputs = Array.from(form.querySelectorAll('input[type="file"][name]:not(:disabled)'));
        const files = inputs.flatMap(input => Array.from(input.files || []));
        const total = files.reduce((sum, f) => sum + f.size, 0);
        if (!files.some(f => f.size > CHUNK) && total <= MAX_TOTAL_DIRECT) return;

        event.preventDefault();
        if (form.dataset.uploading) return;
        form.dataset.uploading = '1';

        const buttons = Array.from(form.querySelectorAll('button[type="submit"]'));
        buttons.forEach(b => { b.disabled = true; });

        try {
            const csrf = form.querySelector('input[name="_token"]')?.value || '';
            const source = new FormData();
            inputs.forEach(input => Array.from(input.files).forEach(f => source.append(input.name, f, f.name)));
            const prepared = await prepare(source, csrf);

            inputs.forEach(input => { input.disabled = true; });
            const direct = new Map();
            for (const [field, value] of prepared.entries()) {
                if (value instanceof File) {
                    if (!direct.has(field)) direct.set(field, new DataTransfer());
                    direct.get(field).items.add(value);
                    continue;
                }
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = field;
                hidden.value = value;
                form.appendChild(hidden);
            }
            inputs.forEach(input => {
                if (!direct.has(input.name)) return;
                input.files = direct.get(input.name).files;
                input.disabled = false;
                direct.delete(input.name);
            });

            HTMLFormElement.prototype.submit.call(form);
        } catch (error) {
            delete form.dataset.uploading;
            buttons.forEach(b => { b.disabled = false; });
            let note = form.querySelector('.sipadu-upload-error');
            if (!note) {
                note = document.createElement('p');
                note.className = 'sipadu-upload-error';
                note.setAttribute('role', 'alert');
                note.style.cssText = 'color:#b32e2e;font-size:12px;font-weight:600;margin:8px 0 0';
                inputs[0].parentElement.appendChild(note);
            }
            note.textContent = error.message;
        }
    });

    window.SipaduUpload = { prepare, MAX_FILE };
})();
