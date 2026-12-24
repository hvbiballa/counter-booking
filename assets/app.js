// Counter Booking - small shared behaviours.
(function () {
    // 1) Prevent double submits: after a POST form is sent, its buttons are locked.
    //    The clicked button's name/value is copied first so it still reaches the server.
    document.addEventListener('submit', function (ev) {
        const form = ev.target;
        if (ev.defaultPrevented || (form.getAttribute('method') || '').toLowerCase() !== 'post') return;
        if (form.dataset.sending) { ev.preventDefault(); return; }
        form.dataset.sending = '1';

        const submitter = ev.submitter;
        if (submitter && submitter.name) {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = submitter.name;
            hidden.value = submitter.value;
            form.appendChild(hidden);
        }
        setTimeout(function () {
            form.querySelectorAll('button[type=submit], button:not([type])').forEach(function (b) {
                b.classList.add('is-busy');
                b.setAttribute('aria-disabled', 'true');
                if (b === submitter || (!submitter && b.matches('.btn-primary, .btn-success'))) {
                    b.insertAdjacentHTML('afterbegin', '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>');
                }
            });
        }, 0);
    });

    // Re-enable forms when the page is restored from the back/forward cache.
    window.addEventListener('pageshow', function (ev) {
        if (!ev.persisted) return;
        document.querySelectorAll('form[data-sending]').forEach(function (f) {
            delete f.dataset.sending;
            f.querySelectorAll('.is-busy').forEach(function (b) {
                b.classList.remove('is-busy');
                b.removeAttribute('aria-disabled');
                const s = b.querySelector('.spinner-border');
                if (s) s.remove();
            });
        });
    });

    // 2) Success messages fade away after a few seconds; errors and warnings stay.
    document.querySelectorAll('.alert[data-autohide]').forEach(function (el) {
        setTimeout(function () {
            el.classList.add('fade-out');
            setTimeout(function () { el.remove(); }, 450);
        }, 4000);
    });

    // 3) Duration shortcut chips: fill the hours field and mark the active chip.
    document.querySelectorAll('[data-hours-for]').forEach(function (group) {
        const input = document.getElementById(group.dataset.hoursFor);
        if (!input) return;
        const paint = function () {
            group.querySelectorAll('[data-hours]').forEach(function (b) {
                b.classList.toggle('active', b.dataset.hours === input.value.trim());
            });
        };
        group.addEventListener('click', function (ev) {
            const b = ev.target.closest('[data-hours]');
            if (!b) return;
            input.value = b.dataset.hours;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            paint();
        });
        input.addEventListener('input', paint);
        paint();
    });

    // 4) Booking chips: picking one side of a pair (e.g. Late return) clears the other (On-time return).
    document.addEventListener('change', function (ev) {
        const box = ev.target;
        if (!box.matches || !box.matches('.tag-input input[data-opposite]') || !box.checked) return;
        const other = document.getElementById(box.dataset.opposite);
        if (other && other.checked) {
            other.checked = false;
            other.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });

    // 5) Photos: shrink big phone photos before upload (faster on mobile data, under the size limit)
    //    and show a small preview. PDFs and small images are sent as they are.
    const pending = new Set();
    const shrink = function (file) {
        return new Promise(function (resolve) {
            if (!/^image\/(jpeg|png|webp)$/.test(file.type) || file.size < 700 * 1024 || !window.DataTransfer) { resolve(file); return; }
            const img = new Image();
            const src = URL.createObjectURL(file);
            img.onload = function () {
                const max = 1800, scale = Math.min(1, max / Math.max(img.naturalWidth, img.naturalHeight));
                const c = document.createElement('canvas');
                c.width = Math.round(img.naturalWidth * scale); c.height = Math.round(img.naturalHeight * scale);
                c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
                URL.revokeObjectURL(src);
                c.toBlob(function (blob) {
                    if (!blob || blob.size >= file.size) { resolve(file); return; }
                    resolve(new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg', lastModified: Date.now() }));
                }, 'image/jpeg', 0.82);
            };
            img.onerror = function () { URL.revokeObjectURL(src); resolve(file); };
            img.src = src;
        });
    };
    const kb = function (n) { return n > 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB'; };
    document.addEventListener('change', function (ev) {
        const input = ev.target;
        if (!input.matches || !input.matches('input[type=file][data-compress]')) return;
        let box = input.parentNode.querySelector('.file-preview');
        if (!box) { box = document.createElement('div'); box.className = 'file-preview'; input.insertAdjacentElement('afterend', box); }
        box.textContent = '';
        const files = Array.from(input.files || []);
        if (!files.length) return;
        const job = Promise.all(files.map(shrink)).then(function (out) {
            if (window.DataTransfer && out.some(function (f, i) { return f !== files[i]; })) {
                const dt = new DataTransfer();
                out.forEach(function (f) { dt.items.add(f); });
                input.files = dt.files;
            }
            out.forEach(function (f) {
                const item = document.createElement('div');
                item.className = 'file-preview-item';
                if (f.type.indexOf('image/') === 0) {
                    const im = document.createElement('img');
                    im.alt = ''; im.src = URL.createObjectURL(f);
                    im.onload = function () { URL.revokeObjectURL(im.src); };
                    item.appendChild(im);
                } else {
                    item.insertAdjacentHTML('beforeend', '<i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>');
                }
                const t = document.createElement('small'); t.textContent = f.name + ' · ' + kb(f.size);
                item.appendChild(t);
                box.appendChild(item);
            });
        }).finally(function () { pending.delete(job); });
        pending.add(job);
    });
    // Wait for photos still being prepared before a form is sent.
    document.addEventListener('submit', function (ev) {
        if (!pending.size) return;
        ev.preventDefault();
        ev.stopImmediatePropagation();
        const form = ev.target, submitter = ev.submitter;
        Promise.all(Array.from(pending)).then(function () { form.requestSubmit ? form.requestSubmit(submitter || undefined) : form.submit(); });
    }, true);

    // 6) Show/hide password.
    document.addEventListener('click', function (ev) {
        const b = ev.target.closest('[data-pw-toggle]');
        if (!b) return;
        const input = document.getElementById(b.dataset.pwToggle);
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        b.setAttribute('aria-pressed', show ? 'true' : 'false');
        b.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        b.innerHTML = '<i class="bi bi-eye' + (show ? '-slash' : '') + '" aria-hidden="true"></i>';
    });

    // 7) Print buttons, copy-link buttons.
    document.addEventListener('click', function (ev) {
        if (ev.target.closest('[data-print]')) { window.print(); return; }
        const c = ev.target.closest('[data-copy]');
        if (!c) return;
        const done = function () {
            const old = c.innerHTML;
            c.innerHTML = '<i class="bi bi-check2" aria-hidden="true"></i>Copied';
            setTimeout(function () { c.innerHTML = old; }, 1800);
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(c.dataset.copy).then(done, function () { window.prompt('Copy this link:', c.dataset.copy); });
        } else {
            window.prompt('Copy this link:', c.dataset.copy);
        }
    });

    // 8) Pay now by QR: show the QR box only when chosen.
    const qrBox = document.getElementById('qrBox');
    if (qrBox) {
        const syncQr = function () { const r = document.getElementById('pay_qr'); qrBox.hidden = !(r && r.checked); };
        document.querySelectorAll('[data-qr-toggle]').forEach(function (r) { r.addEventListener('change', syncQr); });
        syncQr();
    }

    // Place fields: the address box shows only for "Other address".
    document.querySelectorAll('[data-place]').forEach(function (sel) {
        const other = document.getElementById(sel.dataset.place);
        const sync = function () { other.hidden = sel.value !== '__other'; };
        sel.addEventListener('change', sync);
        sync();
    });

    // 9) IC or passport: number keyboard for IC.
    document.querySelectorAll('[data-id-type]').forEach(function (sel) {
        const input = document.getElementById(sel.dataset.idType);
        if (!input) return;
        const sync = function () {
            const ic = sel.value === 'ic';
            if (ic) { input.setAttribute('inputmode', 'numeric'); input.placeholder = '990101015555'; }
            else { input.removeAttribute('inputmode'); input.placeholder = ''; }
        };
        sel.addEventListener('change', sync);
        sync();
    });

    // 10) After a failed submit, bring the first field to fix into view.
    const firstBad = document.querySelector('form .is-invalid');
    if (firstBad) {
        // After the page's own #anchor jump, so it isn't undone.
        window.addEventListener('load', function () {
            setTimeout(function () {
                firstBad.scrollIntoView({ block: 'center' });
                try { firstBad.focus({ preventScroll: true }); } catch (e) { /* older browsers */ }
            }, 0);
        });
    }

    // 12) Long forms: say when there are unsaved changes, and warn before leaving the page.
    document.querySelectorAll('form[data-guard]').forEach(function (form) {
        let dirty = false;
        form.addEventListener('input', function () { dirty = true; form.classList.add('is-dirty'); });
        form.addEventListener('submit', function () { dirty = false; });
        window.addEventListener('beforeunload', function (ev) { if (dirty) { ev.preventDefault(); ev.returnValue = ''; } });
    });

    // 13) Settings > Brand: colour pickers, and a preview of the real home page with the chosen look.
    const view = document.querySelector('[data-brand-view]');
    if (view) {
        const form = view.closest('form'), frame = view.querySelector('iframe'), box = view.querySelector('.brand-frame'), notes = document.querySelector('[data-brand-notes]');
        const isHex = function (v) { return /^#[0-9a-f]{6}$/i.test(v); };
        const lum = function (hex) {
            const c = [1, 3, 5].map(function (i) { const v = parseInt(hex.substr(i, 2), 16) / 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); });
            return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
        };
        const onWhite = function (hex) { return 1.05 / (lum(hex) + 0.05); };
        let width = 390, timer = null;
        const size = function () {
            const h = width === 390 ? 700 : 760, room = box.parentNode.clientWidth;
            const k = Math.min(1, room / width, width === 390 ? 0.8 : 1);
            frame.style.width = width + 'px'; frame.style.height = h + 'px'; frame.style.transform = 'scale(' + k + ')';
            box.style.width = Math.round(width * k) + 'px'; box.style.height = Math.round(h * k) + 'px';
        };
        const show = function () {
            const q = new URLSearchParams({ brand_preview: '1' });
            form.querySelectorAll('[data-look]').forEach(function (f) {
                if (f.type === 'radio' && !f.checked) return;
                if (/^brand_color/.test(f.name) && f.value && !isHex(f.value)) return;
                q.set(f.name, f.value);
            });
            const to = view.dataset.src + '?' + q;
            try { frame.contentWindow.location.replace(to); } catch (e) { frame.src = to; }
        };
        const note = function () {
            if (!form.elements.brand_color) return; // the home page form shows the preview without colours
            const c = form.elements.brand_color.value, out = [];
            if (!isHex(c)) out.push(['exclamation-circle', 'Enter the colour as # and 6 characters, like #0b6e4f.']);
            else if (onWhite(c) < 3) out.push(['info-circle', 'This colour is light. Buttons get dark text and a darker edge, and links use a darker shade, so everything stays readable.']);
            else if (onWhite(c) < 4.5 && (lum(c) + 0.05) / (lum('#15191d') + 0.05) < 4.5) out.push(['info-circle', 'Buttons use a slightly darker version of this colour, so white text stays readable.']);
            else if (onWhite(c) < 4.5) out.push(['info-circle', 'White text would be hard to read on this colour, so buttons use dark text.']);
            else out.push(['check-circle', 'White text is easy to read on this colour.']);
            notes.textContent = '';
            out.forEach(function (n) { const li = document.createElement('li'); li.innerHTML = '<i class="bi bi-' + n[0] + '" aria-hidden="true"></i>'; li.append(n[1]); notes.append(li); });
        };
        const later = function () { note(); clearTimeout(timer); timer = setTimeout(show, 450); };
        form.addEventListener('input', function (ev) {
            const f = ev.target;
            if (f.dataset.pick) form.elements[f.dataset.pick].value = f.value;
            else if (/^brand_color/.test(f.name) && isHex(f.value)) form.querySelector('[data-pick="' + f.name + '"]').value = f.value;
            if (f.dataset.pick || f.hasAttribute('data-look')) later();
        });
        form.addEventListener('click', function (ev) {
            const p = ev.target.closest('[data-preset]');
            if (p) { const f = form.elements.brand_color; f.value = p.dataset.preset; f.dispatchEvent(new Event('input', { bubbles: true })); }
            const v = ev.target.closest('[data-view]');
            if (v) {
                width = +v.dataset.view;
                view.querySelectorAll('[data-view]').forEach(function (b) { b.classList.toggle('active', b === v); b.setAttribute('aria-pressed', b === v ? 'true' : 'false'); });
                size();
            }
        });
        window.addEventListener('resize', size);
        size(); note(); show();
    }
})();
