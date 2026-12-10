(function () {
    'use strict';

    // ---- Auto-submitting filter forms ----
    function submitForm(form) {
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    }

    function presetRange(preset) {
        var now = new Date();
        var pad = function (n) { return String(n).padStart(2, '0'); };
        var iso = function (d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); };

        if (preset === 'today') return { from: iso(now), to: iso(now) };
        if (preset === '7d') { var d7 = new Date(now); d7.setDate(d7.getDate() - 6); return { from: iso(d7), to: iso(now) }; }
        if (preset === '30d') { var d30 = new Date(now); d30.setDate(d30.getDate() - 29); return { from: iso(d30), to: iso(now) }; }
        if (preset === 'month') return { from: iso(new Date(now.getFullYear(), now.getMonth(), 1)), to: iso(now) };

        return null;
    }

    function initAutoFilters() {
        document.querySelectorAll('form[data-auto-filter]').forEach(function (form) {
            var debounceTimer = null;

            form.querySelectorAll('select, input[type="date"]').forEach(function (field) {
                field.addEventListener('change', function () { submitForm(form); });
            });

            form.querySelectorAll('input[type="search"], input[type="text"]').forEach(function (field) {
                field.addEventListener('input', function () {
                    clearTimeout(debounceTimer);
                    debounceTimer = setTimeout(function () { submitForm(form); }, 400);
                });
            });

            form.querySelectorAll('[data-preset]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var range = presetRange(button.getAttribute('data-preset'));
                    var from = form.querySelector('input[name="date_from"]');
                    var to = form.querySelector('input[name="date_to"]');
                    if (from && to && range) {
                        from.value = range.from;
                        to.value = range.to;
                        submitForm(form);
                    }
                });
            });
        });
    }

    // ---- Email fields: only allow letters, numbers and @ . _ - ----
    function initEmailFields() {
        var disallowed = /[^A-Za-z0-9@._\-]/g;

        document.querySelectorAll('input[type="email"][data-email-charset]').forEach(function (input) {
            input.addEventListener('input', function () {
                var value = input.value;
                var cleaned = value.replace(disallowed, '');

                if (cleaned === value) return;

                var caret = input.selectionStart;
                var caretAfterClean = caret === null
                    ? cleaned.length
                    : value.slice(0, caret).replace(disallowed, '').length;

                input.value = cleaned;

                if (caret !== null) {
                    input.setSelectionRange(caretAfterClean, caretAfterClean);
                }
            });
        });
    }

    // ---- Confirm before destructive submits ----
    function initConfirms() {
        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!window.confirm(form.getAttribute('data-confirm'))) {
                    event.preventDefault();
                }
            });
        });
    }

    // ---- Flash messages: dismissable and auto-hiding ----
    function initFlashes() {
        document.querySelectorAll('.flash').forEach(function (flash) {
            var close = document.createElement('button');
            close.className = 'flash-close';
            close.type = 'button';
            close.setAttribute('aria-label', 'Dismiss');
            close.innerHTML = '&times;';
            close.addEventListener('click', function () { flash.remove(); });
            flash.appendChild(close);

            setTimeout(function () {
                flash.classList.add('flash-hidden');
                setTimeout(function () { flash.remove(); }, 400);
            }, 6000);
        });
    }

    // ---- Photo lightbox ----
    function initLightbox() {
        var links = document.querySelectorAll('[data-lightbox]');
        if (!links.length) return;

        var overlay = document.createElement('div');
        overlay.className = 'lightbox';
        overlay.hidden = true;
        overlay.innerHTML = '<button class="lightbox-close" type="button" aria-label="Close">&times;</button><img alt="">';
        document.body.appendChild(overlay);

        var img = overlay.querySelector('img');
        var close = function () { overlay.hidden = true; img.removeAttribute('src'); };

        links.forEach(function (link) {
            link.addEventListener('click', function (event) {
                event.preventDefault();
                img.src = link.getAttribute('href');
                overlay.hidden = false;
            });
        });

        overlay.addEventListener('click', function (event) {
            if (event.target === overlay || event.target.classList.contains('lightbox-close')) close();
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') close();
        });
    }

    // ---- Notification bell ----
    function initBell() {
        var bell = document.querySelector('[data-bell]');
        if (!bell) return;

        document.addEventListener('click', function (event) {
            if (bell.open && !bell.contains(event.target)) bell.open = false;
        });

        var badge = bell.querySelector('[data-bell-badge]');
        var endpoint = bell.getAttribute('data-unread-url');
        if (!badge || !endpoint) return;

        setInterval(function () {
            if (document.hidden) return;
            fetch(endpoint, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (response) { return response.ok ? response.json() : null; })
                .then(function (data) {
                    if (!data || typeof data.count !== 'number') return;
                    badge.textContent = data.count > 9 ? '9+' : String(data.count);
                    badge.hidden = data.count === 0;
                    bell.classList.toggle('has-unread', data.count > 0);
                })
                .catch(function () {});
        }, 30000);
    }

    // ---- Admin bulk selection ----
    function initBulk() {
        var form = document.getElementById('bulkForm');
        if (!form) return;

        var countLabel = document.querySelector('[data-bulk-count]');
        var boxes = Array.prototype.slice.call(document.querySelectorAll('input[data-bulk-item]'));
        var all = document.querySelector('[data-bulk-all]');

        function refresh() {
            var checked = boxes.filter(function (box) { return box.checked; }).length;
            if (countLabel) countLabel.textContent = checked + ' selected';
            if (all) all.checked = checked === boxes.length && checked > 0;
        }

        boxes.forEach(function (box) { box.addEventListener('change', refresh); });
        if (all) {
            all.addEventListener('change', function () {
                boxes.forEach(function (box) { box.checked = all.checked; });
                refresh();
            });
        }
        refresh();

        form.addEventListener('submit', function (event) {
            var selected = boxes.filter(function (box) { return box.checked; }).length;

            if (!selected) {
                event.preventDefault();
                window.alert('Select at least one report first.');
                return;
            }

            var action = form.querySelector('[data-bulk-action]');
            var label = action && action.selectedOptions[0] ? action.selectedOptions[0].text.toLowerCase() : 'this action';
            var message = action && action.value === 'delete'
                ? 'Delete ' + selected + ' selected report(s)? They move to the deleted archive and can be restored.'
                : 'Apply "' + label + '" to ' + selected + ' selected report(s)?';

            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    }

    // ---- Back/forward cache: never restore a stale page ----
    function initBackNavigation() {
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });
    }

    // ---- Mobile sidebar drawer ----
    function initSidebar() {
        var toggle = document.querySelector('[data-sidebar-toggle]');
        var sidebar = document.getElementById('appSidebar');
        var backdrop = document.querySelector('[data-sidebar-backdrop]');
        if (!toggle || !sidebar || !backdrop) return;

        var mobile = window.matchMedia('(max-width: 900px)');

        function isOpen() { return sidebar.classList.contains('sidebar-open'); }

        function setOpen(open) {
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            sidebar.classList.toggle('sidebar-open', open);
            backdrop.hidden = !open;
            document.body.classList.toggle('nav-open', open);

            if (mobile.matches) {
                sidebar.inert = !open;
                sidebar.setAttribute('aria-hidden', open ? 'false' : 'true');
            }

            if (open) {
                var first = sidebar.querySelector('a[href], button');
                if (first) first.focus();
            } else {
                toggle.focus();
            }
        }

        function sync() {
            if (mobile.matches) {
                if (!isOpen()) {
                    sidebar.inert = true;
                    sidebar.setAttribute('aria-hidden', 'true');
                }
            } else {
                sidebar.inert = false;
                sidebar.removeAttribute('aria-hidden');
                sidebar.classList.remove('sidebar-open');
                backdrop.hidden = true;
                document.body.classList.remove('nav-open');
                toggle.setAttribute('aria-expanded', 'false');
            }
        }

        toggle.addEventListener('click', function () { setOpen(!isOpen()); });
        backdrop.addEventListener('click', function () { setOpen(false); });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && isOpen()) setOpen(false);
        });
        sidebar.addEventListener('keydown', function (event) {
            if (event.key !== 'Tab' || !mobile.matches || !isOpen()) return;
            var focusables = sidebar.querySelectorAll('a[href], button:not([disabled])');
            if (!focusables.length) return;
            var first = focusables[0];
            var last = focusables[focusables.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        });
        mobile.addEventListener('change', sync);
        sync();
    }

    // ---- Popup modals (e.g. account pending approval) ----
    function initModals() {
        document.querySelectorAll('[data-modal]').forEach(function (modal) {
            function close() { modal.remove(); }

            modal.querySelectorAll('[data-modal-close]').forEach(function (button) {
                button.addEventListener('click', close);
            });
            modal.addEventListener('click', function (event) {
                if (event.target === modal) close();
            });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') close();
            });

            var focusTarget = modal.querySelector('[data-modal-close]');
            if (focusTarget) focusTarget.focus();
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initAutoFilters();
        initEmailFields();
        initBackNavigation();
        initSidebar();
        initConfirms();
        initFlashes();
        initLightbox();
        initBell();
        initBulk();
        initModals();
    });
})();
