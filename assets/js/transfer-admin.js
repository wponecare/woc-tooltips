(function () {
    'use strict';
    var form = document.getElementById('woc-tip-import-form');
    if (!form) return;
    var button = form.querySelector('input[type="submit"]');
    var status = document.getElementById('woc-tip-import-status');
    if (!button || !status) return;
    var original = button.value;
    var busy = false;
    form.addEventListener('submit', function (event) {
        if (busy) { event.preventDefault(); return; }
        busy = true;
        button.disabled = true;
        button.value = form.dataset.importing;
        status.textContent = form.dataset.importing;
        form.setAttribute('aria-busy', 'true');
    });
    window.addEventListener('pageshow', function () {
        busy = false;
        button.disabled = false;
        button.value = original;
        status.textContent = '';
        form.removeAttribute('aria-busy');
    });
}());
