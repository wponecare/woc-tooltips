(function () {
    'use strict';
    function init() {
        document.querySelectorAll('[data-woc-screen]').forEach(function (screen) {
            const list = screen.querySelector('[data-woc-tab-list]');
            const tabs = Array.from(list.querySelectorAll('[data-woc-tab]'));
            const panels = Array.from(screen.querySelectorAll('[data-woc-panel]'));
            const glossaryForm = screen.querySelector('#woc-glossary-settings');
            const storageKey = 'woc-admin-tab:' + screen.dataset.wocScreen;
            if (!tabs.length || tabs.some(tab => !panels.some(panel => panel.dataset.wocPanel === tab.dataset.wocTab))) return;
            list.setAttribute('role', 'tablist');
            tabs.forEach(tab => tab.setAttribute('role', 'tab'));
            panels.forEach(panel => {
                panel.setAttribute('role', 'tabpanel');
                panel.setAttribute('aria-labelledby', tabs.find(tab => tab.dataset.wocTab === panel.dataset.wocPanel).id);
                panel.tabIndex = 0;
            });
            function activate(tab, focus) {
                const key = tab.dataset.wocTab;
                tabs.forEach(item => {
                    const active = item === tab;
                    item.setAttribute('aria-selected', String(active));
                    item.tabIndex = active ? 0 : -1;
                    item.classList.toggle('nav-tab-active', active);
                });
                panels.forEach(panel => { panel.hidden = panel.dataset.wocPanel !== key; });
                if (glossaryForm) glossaryForm.hidden = key === 'setup';
                try { sessionStorage.setItem(storageKey, key); } catch (error) { /* Storage is optional. */ }
                if (focus) tab.focus();
            }
            tabs.forEach((tab, index) => {
                tab.addEventListener('click', () => activate(tab, false));
                tab.addEventListener('keydown', event => {
                    let next;
                    if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
                    else if (event.key === 'ArrowLeft') next = (index - 1 + tabs.length) % tabs.length;
                    else if (event.key === 'Home') next = 0;
                    else if (event.key === 'End') next = tabs.length - 1;
                    else return;
                    event.preventDefault();
                    activate(tabs[next], true);
                });
            });
            // Reveal the first invalid control before the browser tries to focus it.
            let revealingInvalid = false;
            screen.addEventListener('invalid', event => {
                if (revealingInvalid) return;
                const panel = event.target.closest('[data-woc-panel]');
                if (!panel) return;
                revealingInvalid = true;
                activate(tabs.find(tab => tab.dataset.wocTab === panel.dataset.wocPanel), false);
                setTimeout(() => { revealingInvalid = false; }, 0);
            }, true);
            let saved;
            try { saved = sessionStorage.getItem(storageKey); } catch (error) { /* Storage is optional. */ }
            activate(tabs.find(tab => tab.dataset.wocTab === saved) || tabs[0], false);
            screen.classList.add('woc-tabs-ready');
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
