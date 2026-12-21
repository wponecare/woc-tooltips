(function () {
    'use strict';
    function init(root) {
        const controls = root.querySelector('.woc-g-controls');
        if (!controls || root.dataset.wocReady) return;
        root.dataset.wocReady = '1';
        const search = root.querySelector('.woc-g-search');
        const buttons = [...root.querySelectorAll('button[data-letter]')];
        const groups = [...root.querySelectorAll('.woc-g-group')].map(group => ({
            group, cards: [...group.querySelectorAll('.woc-g-card')]
        }));
        const count = root.querySelector('.woc-g-count');
        const empty = root.querySelector('.woc-g-empty');
        const pagination = root.querySelector('.woc-g-pagination');
        const more = root.querySelector('.woc-g-load-more');
        const enabled = root.dataset.pagination === '1' && !!more;
        const mobile = window.matchMedia('(max-width: 782px)');
        const size = (value, fallback) => Math.max(1, Math.min(200, Number(value) || fallback));
        const initial = () => mobile.matches ? size(root.dataset.mobileInitialTerms, 10) : size(root.dataset.initialTerms, 20);
        const step = () => mobile.matches ? size(root.dataset.mobileLoadTerms, 10) : size(root.dataset.loadTerms, 20);
        let letter = 'all', limit = initial(), loads = 0;
        function filter(focusNew) {
            const q = search.value.trim().toLocaleLowerCase();
            let total = 0, shown = 0, firstNew = null;
            groups.forEach(({group, cards}) => {
                let visible = 0;
                cards.forEach(card => {
                    const match = (letter === 'all' || group.dataset.group === letter) && card.textContent.toLocaleLowerCase().includes(q);
                    if (match) total++;
                    const show = match && (!enabled || shown < limit);
                    if (show) {
                        if (focusNew && card.hidden && !firstNew) firstNew = card;
                        shown++;
                        visible++;
                    }
                    card.hidden = !show;
                });
                group.hidden = visible === 0;
            });
            count.textContent = enabled && total > shown
                ? (root.dataset.countTemplate || 'Showing %1$s of %2$s glossary terms').replace('%1$s', String(shown)).replace('%2$s', String(total))
                : total === 1 ? (root.dataset.countSingle || '1 glossary term') : (root.dataset.countAll || '%s glossary terms').replace('%s', String(total));
            empty.hidden = total !== 0 || groups.length === 0;
            if (pagination) pagination.hidden = !enabled || shown >= total;
            if (firstNew) {
                const heading = firstNew.querySelector('h3') || firstNew;
                heading.setAttribute('tabindex', '-1');
                heading.focus();
            }
        }
        function reset() { loads = 0; limit = initial(); filter(false); }
        buttons.forEach(button => button.addEventListener('click', () => {
            letter = button.dataset.letter;
            buttons.forEach(b => b.setAttribute('aria-pressed', String(b === button)));
            reset();
        }));
        search.addEventListener('input', reset);
        if (more) more.addEventListener('click', () => { loads++; limit += step(); filter(true); });
        const resize = () => { limit = initial() + loads * step(); filter(false); };
        if (mobile.addEventListener) mobile.addEventListener('change', resize);
        else if (mobile.addListener) mobile.addListener(resize);
        controls.hidden = false;
        filter(false);
    }
    function start() { document.querySelectorAll('.woc-glossary').forEach(init); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
