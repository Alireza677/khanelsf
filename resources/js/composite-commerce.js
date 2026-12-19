const initCompositeCommerce = () => {
    document.querySelectorAll('[data-composite-commerce]').forEach((shop) => {
        if (shop.dataset.ready) return;
        shop.dataset.ready = 'true';
        const panel = shop.querySelector('.cc-filters');
        const opener = shop.querySelector('[data-cc-open]');
        const mobile = matchMedia('(max-width: 767px)');
        const headers = [...document.querySelectorAll('body > header, [data-site-header], .site-header')].filter((header) => !shop.contains(header));
        const measureHeader = () => {
            const offset = mobile.matches ? 0 : Math.max(0, ...headers.map((header) => {
                const style = getComputedStyle(header);
                return ['sticky', 'fixed'].includes(style.position)
                    ? header.getBoundingClientRect().height + Math.max(0, parseFloat(style.top) || 0)
                    : 0;
            }));
            shop.style.setProperty('--cc-header-offset', `${Math.ceil(offset)}px`);
        };
        const headerObserver = new ResizeObserver(measureHeader);
        headers.forEach((header) => headerObserver.observe(header));
        window.addEventListener('resize', measureHeader, { passive: true });
        mobile.addEventListener('change', measureHeader);
        measureHeader();
        const close = () => {
            const wasOpen = panel.classList.contains('is-open');
            panel.classList.remove('is-open');
            panel.removeAttribute('role');
            panel.removeAttribute('aria-modal');
            opener.setAttribute('aria-expanded', 'false');
            if (wasOpen) opener.focus();
        };
        opener.addEventListener('click', () => {
            panel.classList.add('is-open');
            panel.setAttribute('role', 'dialog');
            panel.setAttribute('aria-modal', 'true');
            opener.setAttribute('aria-expanded', 'true');
            panel.focus();
        });
        shop.querySelectorAll('[data-cc-close]').forEach((button) => button.addEventListener('click', close));
        document.addEventListener('keydown', (event) => {
            if (!panel.classList.contains('is-open')) return;
            if (event.key === 'Escape') close();
            if (event.key !== 'Tab') return;
            const controls = [...panel.querySelectorAll('a, button, input, select, summary')].filter((el) => el.getClientRects().length && !el.disabled);
            const first = controls[0], last = controls.at(-1);
            if (event.shiftKey && (document.activeElement === first || document.activeElement === panel)) { event.preventDefault(); last?.focus(); }
            else if (!event.shiftKey && (document.activeElement === last || document.activeElement === panel)) { event.preventDefault(); first?.focus(); }
        });
        mobile.addEventListener('change', close);
        const invalidate = () => {
            shop.querySelectorAll('[data-cc-estimate]').forEach((estimate) => {
                estimate.textContent = 'برای مقدار جدید، محاسبه برآورد را بزنید.';
            });
            shop.querySelectorAll('.cc-card--package a').forEach((link) => {
                const url = new URL(link.href);
                url.searchParams.delete('package_quantity');
                link.href = url.toString();
            });
        };
        shop.querySelector('[name="area"]')?.addEventListener('input', invalidate);
        shop.querySelector('[name="area_unit"]')?.addEventListener('change', invalidate);
        shop.querySelectorAll('[data-cc-area]').forEach((button) => button.addEventListener('click', () => {
            const input = shop.querySelector('[name="area"]');
            input.value = button.dataset.ccArea;
            input.form.requestSubmit();
        }));
        const bottom = shop.querySelector('[data-cc-bottom]');
        const measure = () => document.documentElement.style.setProperty('--cc-bottom-height', `${Math.ceil(bottom.getBoundingClientRect().height)}px`);
        new ResizeObserver(measure).observe(bottom);
        measure();
    });
};
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initCompositeCommerce);
else initCompositeCommerce();
