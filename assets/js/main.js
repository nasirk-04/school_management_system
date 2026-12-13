/* NAZ Public Model School — vanilla JS */
(function () {
    'use strict';
    document.documentElement.classList.remove('no-js');

    /* mobile navigation + dropdowns */
    var toggle = document.getElementById('navToggle');
    var nav = document.getElementById('mainNav');
    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            var open = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }
    document.querySelectorAll('.dd-toggle').forEach(function (a) {
        a.addEventListener('click', function (e) {
            e.preventDefault();
            var li = a.parentElement, was = li.classList.contains('open');
            document.querySelectorAll('.has-dropdown.open').forEach(function (o) { o.classList.remove('open'); });
            if (!was) li.classList.add('open');
        });
    });
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.has-dropdown')) {
            document.querySelectorAll('.has-dropdown.open').forEach(function (o) { o.classList.remove('open'); });
        }
    });

    /* admin sidebar */
    var mb = document.getElementById('adminMenuBtn'), sb = document.getElementById('adminSidebar');
    if (mb && sb) mb.addEventListener('click', function () { sb.classList.toggle('open'); });

    /* scroll reveal */
    var items = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) { en.target.classList.add('visible'); io.unobserve(en.target); }
            });
        }, { threshold: 0.12 });
        items.forEach(function (el, i) { el.style.transitionDelay = Math.min(i % 6, 5) * 60 + 'ms'; io.observe(el); });
    } else {
        items.forEach(function (el) { el.classList.add('visible'); });
    }

    /* animated counters */
    document.querySelectorAll('[data-count]').forEach(function (el) {
        var target = parseInt(el.getAttribute('data-count'), 10) || 0, done = false;
        function run() {
            if (done) return; done = true;
            var start = null, dur = 1200;
            function step(ts) {
                if (!start) start = ts;
                var p = Math.min((ts - start) / dur, 1);
                el.textContent = Math.floor(p * target);
                if (p < 1) requestAnimationFrame(step); else el.textContent = target;
            }
            requestAnimationFrame(step);
        }
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(function (es, o) { if (es[0].isIntersecting) { run(); o.disconnect(); } }).observe(el);
        } else { el.textContent = target; }
    });

    /* flash close */
    document.addEventListener('click', function (e) {
        if (e.target.classList && e.target.classList.contains('alert-close')) e.target.parentElement.remove();
    });

    /* confirm destructive forms */
    document.querySelectorAll('form[data-confirm]').forEach(function (f) {
        f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
    });

    /* auto-submit filter selects; class change resets subject */
    document.querySelectorAll('select[data-autosubmit]').forEach(function (s) {
        s.addEventListener('change', function () {
            var form = s.form;
            if (!form) return;
            if (s.name === 'class_id') { var sub = form.querySelector('[name=subject_id]'); if (sub) sub.value = ''; }
            form.submit();
        });
    });

    /* dependent class -> subject dropdown (admin forms) */
    var dataEl = document.getElementById('subjects-json');
    document.querySelectorAll('select[data-subject-target]').forEach(function (cls) {
        var sub = document.querySelector(cls.getAttribute('data-subject-target'));
        var map = {};
        try { map = dataEl ? JSON.parse(dataEl.textContent) : {}; } catch (e) { map = {}; }
        function fill(selected) {
            var list = map[cls.value] || [];
            sub.innerHTML = '';
            var first = document.createElement('option');
            first.value = ''; first.textContent = cls.value ? (list.length ? '— Select subject —' : '— No subjects for this class —') : '— Select class first —';
            sub.appendChild(first);
            list.forEach(function (s) {
                var o = document.createElement('option');
                o.value = s.id; o.textContent = s.name; if (String(s.id) === String(selected)) o.selected = true;
                sub.appendChild(o);
            });
        }
        cls.addEventListener('change', function () { fill(''); });
        fill(sub.getAttribute('data-selected'));
    });

    /* gallery lightbox */
    document.querySelectorAll('[data-lightbox]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            e.preventDefault();
            var box = document.createElement('div');
            box.className = 'lightbox'; box.setAttribute('role', 'dialog'); box.setAttribute('aria-modal', 'true');
            var fig = document.createElement('figure'), img = document.createElement('img'), cap = document.createElement('figcaption'), btn = document.createElement('button');
            img.src = a.href; img.alt = a.getAttribute('data-caption') || ''; cap.textContent = a.getAttribute('data-caption') || '';
            btn.type = 'button'; btn.setAttribute('aria-label', 'Close'); btn.innerHTML = '&times;';
            fig.appendChild(img); fig.appendChild(cap); box.appendChild(fig); box.appendChild(btn);
            function close() { box.remove(); document.removeEventListener('keydown', onKey); }
            function onKey(ev) { if (ev.key === 'Escape') close(); }
            box.addEventListener('click', function (ev) { if (ev.target !== img) close(); });
            document.addEventListener('keydown', onKey);
            document.body.appendChild(box); btn.focus();
        });
    });
})();
