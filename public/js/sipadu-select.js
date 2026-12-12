/* SIPADU Select — mengubah <select> bawaan browser menjadi dropdown bergaya SIPADU.
 * - <select> asli tetap ada (tersembunyi) sehingga form, validasi, dan event 'change' tetap bekerja.
 * - Perubahan dari kode (select.value = ..., select.innerHTML = ...) otomatis disinkronkan.
 * - <select> yang dibuat dinamis juga otomatis ditangani.
 * - Nonaktifkan untuk satu elemen dengan atribut data-native-select.
 */
(function () {
    'use strict';
    if (window.SipaduSelect) return;

    var NS = 'http://www.w3.org/2000/svg';
    var instances = [];
    var openInstance = null;
    var uid = 0;

    function svg(pathD, cls) {
        var el = document.createElementNS(NS, 'svg');
        el.setAttribute('viewBox', '0 0 24 24');
        el.setAttribute('fill', 'none');
        el.setAttribute('stroke', 'currentColor');
        el.setAttribute('stroke-width', '2.5');
        el.setAttribute('stroke-linecap', 'round');
        el.setAttribute('stroke-linejoin', 'round');
        if (cls) el.setAttribute('class', cls);
        pathD.split('|').forEach(function (d) {
            var p = document.createElementNS(NS, d.indexOf('M') === 0 || d.indexOf('m') === 0 ? 'path' : 'circle');
            if (p.tagName === 'path') p.setAttribute('d', d);
            el.appendChild(p);
        });
        return el;
    }

    function isCompact(select) {
        if (select.dataset.selectSize) return select.dataset.selectSize === 'sm';
        var label = (select.getAttribute('aria-label') || '').toLowerCase();
        var id = (select.id || '').toLowerCase();
        return select.classList.contains('sipadu-pager-select') ||
            label.indexOf('per halaman') !== -1 || id.indexOf('perpage') !== -1;
    }

    function closeOpen(except) {
        if (openInstance && openInstance !== except) openInstance.close();
    }

    function enhance(select) {
        if (!select || select.dataset.sipaduSelect === '1' || select.hasAttribute('data-native-select')) return null;
        if (select.multiple || select.size > 1) return null;
        if (select.closest('.sipadu-select')) return null;

        select.dataset.sipaduSelect = '1';
        var id = ++uid;
        var compact = isCompact(select);

        var wrap = document.createElement('div');
        wrap.className = 'sipadu-select' + (compact ? ' is-compact' : '');

        var trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'sipadu-select-trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        var ariaLabel = select.getAttribute('aria-label');
        if (ariaLabel) trigger.setAttribute('aria-label', ariaLabel);

        var valueEl = document.createElement('span');
        valueEl.className = 'sipadu-select-value';
        trigger.appendChild(valueEl);
        trigger.appendChild(svg('m6 9 6 6 6-6', 'sipadu-select-chevron'));

        var menu = document.createElement('div');
        menu.className = 'sipadu-select-menu';
        menu.setAttribute('role', 'listbox');
        menu.id = 'sipaduSelectMenu' + id;
        trigger.setAttribute('aria-controls', menu.id);

        select.parentNode.insertBefore(wrap, select);
        wrap.appendChild(select);
        wrap.appendChild(trigger);
        document.body.appendChild(menu);
        select.classList.add('sipadu-select-native');
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');

        var optionEls = [];
        var searchInput = null;
        var emptyEl = null;
        var activeIdx = -1;

        function placeholderText() {
            var first = select.options[0];
            if (first && first.value === '' && first.textContent.trim() !== '') return first.textContent.trim();
            return select.dataset.placeholder || '-- Pilih opsi --';
        }

        function build() {
            menu.innerHTML = '';
            optionEls = [];
            searchInput = null;
            emptyEl = null;

            var opts = Array.prototype.slice.call(select.options);
            var selectable = opts.filter(function (o) { return !(o.value === '' && o.disabled); });
            var useSearch = selectable.length > 7;
            menu.classList.toggle('has-search', useSearch);

            if (useSearch) {
                var sw = document.createElement('div');
                sw.className = 'sipadu-select-search-wrap';
                var sb = document.createElement('div');
                sb.className = 'sipadu-select-search-box';
                var icon = svg('m21 21-4.3-4.3|c', 'sipadu-select-search-icon');
                var circle = icon.querySelector('circle');
                if (circle) { circle.setAttribute('cx', '11'); circle.setAttribute('cy', '11'); circle.setAttribute('r', '8'); }
                searchInput = document.createElement('input');
                searchInput.type = 'text';
                searchInput.className = 'sipadu-select-search-input';
                searchInput.placeholder = 'Cari...';
                searchInput.setAttribute('autocomplete', 'off');
                searchInput.addEventListener('input', applySearch);
                searchInput.addEventListener('click', function (e) { e.stopPropagation(); });
                sb.appendChild(icon);
                sb.appendChild(searchInput);
                sw.appendChild(sb);
                menu.appendChild(sw);
            }

            var lastGroup = null;
            selectable.forEach(function (o) {
                var grp = o.parentNode && o.parentNode.tagName === 'OPTGROUP' ? o.parentNode : null;
                if (grp && grp !== lastGroup) {
                    var gl = document.createElement('div');
                    gl.className = 'sipadu-select-group-label';
                    gl.textContent = grp.label;
                    gl.setAttribute('role', 'presentation');
                    menu.appendChild(gl);
                }
                lastGroup = grp;

                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'sipadu-select-option' + (o.disabled ? ' is-disabled' : '');
                b.setAttribute('role', 'option');
                b.dataset.value = o.value;
                var sp = document.createElement('span');
                sp.textContent = o.textContent.trim();
                b.appendChild(sp);
                b.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    choose(o.value);
                });
                menu.appendChild(b);
                optionEls.push(b);
            });

            emptyEl = document.createElement('div');
            emptyEl.className = 'sipadu-select-empty';
            emptyEl.textContent = 'Tidak ada hasil';
            emptyEl.style.display = 'none';
            menu.appendChild(emptyEl);

            refresh();
        }

        function applySearch() {
            if (!searchInput) return;
            var q = searchInput.value.trim().toLowerCase();
            var visible = 0;
            optionEls.forEach(function (b) {
                var match = q === '' || b.textContent.toLowerCase().indexOf(q) !== -1;
                b.style.display = match ? '' : 'none';
                if (match) visible++;
            });
            Array.prototype.forEach.call(menu.querySelectorAll('.sipadu-select-group-label'), function (gl) {
                var n = gl.nextElementSibling, any = false;
                while (n && !n.classList.contains('sipadu-select-group-label') && !n.classList.contains('sipadu-select-empty')) {
                    if (n.classList.contains('sipadu-select-option') && n.style.display !== 'none') { any = true; break; }
                    n = n.nextElementSibling;
                }
                gl.style.display = any ? '' : 'none';
            });
            emptyEl.style.display = visible === 0 ? '' : 'none';
            position();
        }

        function refresh() {
            var cur = select.options[select.selectedIndex];
            var txt = cur ? cur.textContent.trim() : '';
            // Opsi kosong yang bertindak sebagai placeholder (disabled / diawali "--") ditampilkan dengan gaya placeholder
            var isPlaceholder = !cur || (cur.value === '' && (cur.disabled || /^[-\u2013\u2014]/.test(txt) || txt === ''));
            var hasValue = !isPlaceholder;
            valueEl.textContent = isPlaceholder ? placeholderText() : txt;
            trigger.classList.toggle('is-placeholder', isPlaceholder);

            optionEls.forEach(function (b) {
                var sel = hasValue && b.dataset.value === select.value;
                b.classList.toggle('is-selected', sel);
                b.setAttribute('aria-selected', sel ? 'true' : 'false');
                var old = b.querySelector('svg');
                if (old) old.remove();
                if (sel) b.appendChild(svg('M20 6 9 17l-5-5', 'sipadu-select-check'));
            });

            var dis = select.disabled;
            wrap.classList.toggle('is-disabled', dis);
            trigger.disabled = dis;
        }

        function choose(val) {
            var changed = select.value !== val;
            valueSetter.call(select, val);
            refresh();
            close();
            trigger.focus();
            if (changed) {
                select.dispatchEvent(new Event('input', { bubbles: true }));
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        function position() {
            var r = trigger.getBoundingClientRect();
            var vw = window.innerWidth, vh = window.innerHeight;
            var minW = compact ? Math.max(r.width, 96) : r.width;
            menu.style.minWidth = minW + 'px';
            menu.style.width = compact ? 'auto' : r.width + 'px';
            menu.style.maxWidth = Math.min(vw - 16, 420) + 'px';

            var mh = Math.min(menu.scrollHeight, menu.classList.contains('has-search') ? 280 : 248);
            var below = vh - r.bottom - 12;
            var above = r.top - 12;
            var up = below < mh && above > below;
            menu.classList.toggle('is-upward', up);
            var maxH = Math.max(120, Math.min(up ? above : below, menu.classList.contains('has-search') ? 280 : 248));
            menu.style.maxHeight = maxH + 'px';

            var left = Math.min(Math.max(8, r.left), Math.max(8, vw - menu.offsetWidth - 8));
            menu.style.left = left + 'px';
            if (up) {
                menu.style.top = 'auto';
                menu.style.bottom = (vh - r.top + 6) + 'px';
            } else {
                menu.style.bottom = 'auto';
                menu.style.top = (r.bottom + 6) + 'px';
            }
        }

        function setActive(i, scroll) {
            var vis = optionEls.filter(function (b) { return b.style.display !== 'none'; });
            if (!vis.length) return;
            i = Math.max(0, Math.min(vis.length - 1, i));
            optionEls.forEach(function (b) { b.classList.remove('is-active'); });
            vis[i].classList.add('is-active');
            activeIdx = i;
            if (scroll !== false) vis[i].scrollIntoView({ block: 'nearest' });
        }

        function open() {
            if (select.disabled) return;
            closeOpen(inst);
            openInstance = inst;
            if (searchInput) { searchInput.value = ''; applySearch(); }
            wrap.classList.add('is-open');
            trigger.setAttribute('aria-expanded', 'true');
            menu.classList.add('is-open');
            position();
            var vis = optionEls.filter(function (b) { return b.style.display !== 'none'; });
            var selIdx = vis.findIndex(function (b) { return b.classList.contains('is-selected'); });
            setActive(selIdx >= 0 ? selIdx : 0);
            if (searchInput) setTimeout(function () { searchInput.focus(); }, 40);
        }

        function close() {
            wrap.classList.remove('is-open');
            trigger.setAttribute('aria-expanded', 'false');
            menu.classList.remove('is-open');
            if (openInstance === inst) openInstance = null;
        }

        trigger.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (menu.classList.contains('is-open')) close(); else open();
        });

        function onKey(e) {
            var isOpen = menu.classList.contains('is-open');
            var vis = optionEls.filter(function (b) { return b.style.display !== 'none'; });
            if (e.key === 'Escape') { if (isOpen) { e.preventDefault(); close(); trigger.focus(); } return; }
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (!isOpen) { open(); return; }
                setActive(activeIdx + (e.key === 'ArrowDown' ? 1 : -1));
                return;
            }
            if (e.key === 'Home' || e.key === 'End') {
                if (isOpen) { e.preventDefault(); setActive(e.key === 'Home' ? 0 : vis.length - 1); }
                return;
            }
            if ((e.key === 'Enter' || (e.key === ' ' && e.target === trigger)) && isOpen) {
                e.preventDefault();
                if (vis[activeIdx]) choose(vis[activeIdx].dataset.value);
                return;
            }
            if (e.key === 'Tab' && isOpen) close();
        }
        trigger.addEventListener('keydown', onKey);
        menu.addEventListener('keydown', onKey);
        menu.addEventListener('click', function (e) { e.stopPropagation(); });

        // <label for="..."> yang mengarah ke select asli akan memfokuskan tombol dropdown
        select.addEventListener('focus', function () { trigger.focus(); });
        select.addEventListener('change', refresh);
        select.addEventListener('invalid', function () { trigger.focus(); });

        // Sinkronisasi saat kode lain mengubah value / selectedIndex / disabled secara langsung
        var proto = HTMLSelectElement.prototype;
        var valueDesc = Object.getOwnPropertyDescriptor(proto, 'value');
        var idxDesc = Object.getOwnPropertyDescriptor(proto, 'selectedIndex');
        var valueSetter = valueDesc.set;
        Object.defineProperty(select, 'value', {
            configurable: true,
            get: function () { return valueDesc.get.call(this); },
            set: function (v) { valueDesc.set.call(this, v); refresh(); }
        });
        Object.defineProperty(select, 'selectedIndex', {
            configurable: true,
            get: function () { return idxDesc.get.call(this); },
            set: function (v) { idxDesc.set.call(this, v); refresh(); }
        });

        var mo = new MutationObserver(function (muts) {
            var structural = muts.some(function (m) { return m.type === 'childList' || (m.type === 'attributes' && m.target !== select && m.attributeName !== 'selected'); });
            if (structural) build(); else refresh();
        });
        mo.observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'label', 'selected'], characterData: true });

        // form.reset() mengembalikan nilai awal
        if (select.form) select.form.addEventListener('reset', function () { setTimeout(refresh, 0); });

        var inst = {
            select: select, wrap: wrap, menu: menu, trigger: trigger,
            close: close, position: position, refresh: refresh,
            isOpen: function () { return menu.classList.contains('is-open'); },
            destroy: function () { mo.disconnect(); menu.remove(); }
        };
        instances.push(inst);
        build();
        return inst;
    }

    function enhanceAll(root) {
        (root || document).querySelectorAll('select').forEach(enhance);
    }

    document.addEventListener('click', function () { closeOpen(null); });
    window.addEventListener('resize', function () { if (openInstance) openInstance.position(); });
    window.addEventListener('scroll', function (e) {
        if (!openInstance) return;
        if (openInstance.menu.contains(e.target)) return;
        openInstance.position();
        var r = openInstance.trigger.getBoundingClientRect();
        if (r.bottom < 0 || r.top > window.innerHeight) openInstance.close();
    }, true);

    function start() {
        enhanceAll(document);
        new MutationObserver(function (muts) {
            muts.forEach(function (m) {
                m.addedNodes.forEach(function (n) {
                    if (n.nodeType !== 1) return;
                    if (n.tagName === 'SELECT') enhance(n);
                    else if (n.querySelectorAll) enhanceAll(n);
                });
                m.removedNodes.forEach(function (n) {
                    if (n.nodeType !== 1) return;
                    instances = instances.filter(function (inst) {
                        if (!document.body.contains(inst.wrap) && (n === inst.wrap || n.contains(inst.wrap))) {
                            inst.destroy();
                            return false;
                        }
                        return true;
                    });
                });
            });
        }).observe(document.body, { childList: true, subtree: true });
    }

    window.SipaduSelect = { enhance: enhance, enhanceAll: enhanceAll };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
