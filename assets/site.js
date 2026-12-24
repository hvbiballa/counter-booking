// Customer pages: live price in the trip form and on the home page. The server always works the price out again.
(function () {
    const rm = function (v) { return 'RM' + v.toLocaleString('en-MY', { minimumFractionDigits: v % 1 ? 2 : 0, maximumFractionDigits: 2 }); };
    const span = function (h) {
        if (h < 24) return h + ' hour' + (h === 1 ? '' : 's');
        const d = Math.floor(h / 24);
        return d + ' day' + (d === 1 ? '' : 's') + (h % 24 ? ' ' + (h % 24) + ' h' : '');
    };

    document.querySelectorAll('[data-trip]').forEach(function (form) {
        const prices = JSON.parse(form.dataset.prices), extra = JSON.parse(form.dataset.surcharge);
        const date = form.elements.date, time = form.elements.time, hours = form.elements.hours;
        const out = form.querySelector('[data-trip-out]');
        const show = function () {
            const h = parseInt(hours.value, 10), p = prices[h];
            out.hidden = !p;
            if (!p) return;
            const from = 'from' in form.dataset; // cars have different prices: this is the cheapest
            let price = p[0], note = from ? 'depends on the car' : p[1].toLocaleString('en-MY') + ' km included';
            if (date.value) {
                const t = time.value.split('.');
                const d = new Date(date.value + 'T00:00');
                price += Math.round(price * (extra[(d.getDay() + 6) % 7] || 0)) / 100;
                d.setHours(+t[0], +(t[1] || 0));
                d.setHours(d.getHours() + h);
                note += ', back by ' + d.toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' }) + ' '
                    + d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' }).replace(/\s/, '\u00a0');
            }
            out.querySelector('[data-out-price]').textContent = (from ? 'from ' : '') + rm(price);
            out.querySelector('[data-out-note]').textContent = note;
        };
        form.addEventListener('click', function (ev) {
            const b = ev.target.closest('[data-step]');
            if (!b) return;
            const now = parseInt(hours.value, 10) || +hours.min;
            hours.value = Math.min(+hours.max, Math.max(+hours.min, now + (+b.dataset.step)));
            hours.dispatchEvent(new Event('input', { bubbles: true }));
        });
        form.addEventListener('input', show);
        form.addEventListener('change', show);
        show();
    });

    document.querySelectorAll('[data-price-slider]').forEach(function (box) {
        const groups = JSON.parse(box.dataset.prices), pick = box.querySelector('#p_group'), range = box.querySelector('input[type=range]');
        const label = box.querySelector('#p_label'), price = box.querySelector('#p_price'), km = box.querySelector('#p_km'), book = box.querySelector('#p_book');
        const show = function () {
            const group = pick ? pick.value : Object.keys(groups)[0], h = +range.value, p = groups[group][h];
            document.querySelectorAll('[data-price-group]').forEach(function (el) { el.hidden = el.dataset.priceGroup !== group; });
            range.style.setProperty('--at', ((h - range.min) / (range.max - range.min) * 100) + '%');
            range.setAttribute('aria-valuetext', span(h));
            label.textContent = span(h);
            if (!p) { // shorter than this car's shortest rental
                price.textContent = '–';
                km.textContent = 'from ' + span(+Object.keys(groups[group])[0]);
                return;
            }
            price.textContent = rm(p[0]);
            km.textContent = p[1].toLocaleString('en-MY') + ' km included';
            if (book) book.href = box.dataset.book + '?hours=' + h;
        };
        range.addEventListener('input', show);
        if (pick) pick.addEventListener('change', show);
        show();
    });

    // The chosen file's name inside the upload box.
    document.addEventListener('change', function (ev) {
        const box = ev.target.closest ? ev.target.closest('.upload') : null;
        if (box) box.classList.toggle('has-file', !!(ev.target.files && ev.target.files.length));
    });
})();
