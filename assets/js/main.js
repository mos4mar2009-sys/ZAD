(function () {
    'use strict';

    /* ---------- قائمة الموبايل ---------- */
    var toggle = document.querySelector('.nav-toggle');
    var menu = document.getElementById('site-menu');

    function setMenu(open) {
        toggle.setAttribute('aria-expanded', String(open));
        menu.classList.toggle('is-open', open);
    }

    if (toggle && menu) {
        toggle.addEventListener('click', function () {
            setMenu(toggle.getAttribute('aria-expanded') !== 'true');
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && menu.classList.contains('is-open')) {
                setMenu(false);
                toggle.focus();
            }
        });
    }

    /* ---------- تصفية الملفات حسب النوع ---------- */
    var filter = document.querySelector('[data-filter]');
    var list = document.querySelector('[data-filter-list]');
    var status = document.querySelector('[data-filter-status]');

    if (filter && list) {
        var rows = Array.prototype.slice.call(list.children);
        var buttons = filter.querySelectorAll('button');

        filter.addEventListener('click', function (e) {
            var btn = e.target.closest('button');
            if (!btn) return;

            var type = btn.getAttribute('data-type');
            var shown = 0;

            buttons.forEach(function (b) {
                b.setAttribute('aria-pressed', String(b === btn));
            });

            rows.forEach(function (row) {
                var match = type === 'all' || row.getAttribute('data-type') === type;
                row.hidden = !match;
                if (match) shown++;
            });

            if (status) {
                status.textContent = type === 'all'
                    ? ''
                    : 'المعروض: ' + shown + ' من ' + rows.length;
            }
        });
    }
})();
