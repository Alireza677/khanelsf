/** Progressive enhancement only. Content and actions always originate in Blade. */
export const initContentTabs = (scope = document) => {
    scope.querySelectorAll('[data-content-tabs]').forEach((root) => {
        if (root.dataset.tabsInitialized === 'true') return;
        const list = root.querySelector('[data-tabs-list]');
        const tabs = [...root.querySelectorAll('[data-tabs-tab]')];
        const panels = [...root.querySelectorAll('[data-tabs-panel]')];
        if (!list || !tabs.length || tabs.length !== panels.length) return;

        const previous = root.querySelector('[data-tabs-previous]');
        const next = root.querySelector('[data-tabs-next]');
        const progress = root.querySelector('[data-tabs-progress]');
        const fill = root.querySelector('[data-tabs-progress-fill]');
        const counter = root.querySelector('[data-tabs-counter]');
        const navigation = root.querySelector('[data-tabs-navigation]');
        const responsive = root.dataset.tabsOrientation === 'responsive';
        const desktop = responsive ? window.matchMedia('(min-width: 1024px)') : null;
        let active = Math.max(0, tabs.findIndex((tab) => tab.dataset.itemId === root.dataset.defaultItem));

        const revealActiveTab = () => {
            if (!responsive || desktop.matches) return;
            // Scroll only the compact selector, never the document or the active panel.
            const item = tabs[active].getBoundingClientRect();
            const bounds = list.getBoundingClientRect();
            const delta = item.left < bounds.left ? item.left - bounds.left : item.right > bounds.right ? item.right - bounds.right : 0;
            if (delta) list.scrollBy({ left: delta, behavior: 'instant' });
        };
        const syncOrientation = () => {
            list.setAttribute('aria-orientation', desktop?.matches ? 'vertical' : 'horizontal');
            revealActiveTab();
        };

        const activate = (index, focus = false) => {
            active = (index + tabs.length) % tabs.length;
            tabs.forEach((tab, i) => {
                tab.setAttribute('aria-selected', String(i === active));
                tab.tabIndex = i === active ? 0 : -1;
                panels[i].hidden = i !== active;
            });
            if (previous) previous.disabled = active === 0;
            if (next) next.disabled = active === tabs.length - 1;
            if (fill) fill.style.inlineSize = `${tabs.length === 1 ? 100 : active / (tabs.length - 1) * 100}%`;
            if (counter) counter.textContent = `${active + 1} / ${tabs.length}`;
            if (focus) tabs[active].focus();
            revealActiveTab();
        };

        list.setAttribute('role', 'tablist');
        syncOrientation();
        desktop?.addEventListener('change', syncOrientation);
        tabs.forEach((tab, index) => {
            tab.setAttribute('role', 'tab');
            tab.setAttribute('aria-controls', panels[index].id);
            panels[index].setAttribute('role', 'tabpanel');
            tab.addEventListener('click', (event) => {
                event.preventDefault();
                activate(index);
            });
            tab.addEventListener('keydown', (event) => {
                const rtl = getComputedStyle(root).direction === 'rtl';
                let target;
                if (event.key === 'Home') target = 0;
                if (event.key === 'End') target = tabs.length - 1;
                if (event.key === 'ArrowRight') target = active + (rtl ? -1 : 1);
                if (event.key === 'ArrowLeft') target = active + (rtl ? 1 : -1);
                if (responsive && desktop.matches && event.key === 'ArrowDown') target = active + 1;
                if (responsive && desktop.matches && event.key === 'ArrowUp') target = active - 1;
                if (event.key === ' ' || event.key === 'Enter') target = index;
                if (target === undefined) return;
                event.preventDefault();
                activate(target, true);
            });
        });
        // Moving focus to the selected tab avoids stranding it on a newly
        // disabled boundary button and announces the new panel's accessible name.
        previous?.addEventListener('click', () => { if (active > 0) activate(active - 1, true); });
        next?.addEventListener('click', () => { if (active < tabs.length - 1) activate(active + 1, true); });
        activate(active);
        if (progress) progress.hidden = false;
        if (navigation) navigation.hidden = false;
        root.dataset.tabsInitialized = 'true';
    });
};
