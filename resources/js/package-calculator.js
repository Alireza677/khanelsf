const initPackageCalculators = () => {
    document.querySelectorAll('[data-package-calculator][data-quote-url]').forEach((calculator) => {
        const form = calculator.querySelector('[data-package-form]');
        const input = calculator.querySelector('[data-package-quantity]');
        const result = calculator.querySelector('[data-package-result]');
        const status = calculator.querySelector('[data-package-status]');
        let timer;
        let pending;
        let generation = 0;
        const invalidate = () => {
            clearTimeout(timer);
            pending?.abort();
            generation += 1;
            result.replaceChildren();
            result.setAttribute('aria-busy', 'true');
        };
        const calculate = async () => {
            const current = generation;
            if (! input.value || ! input.checkValidity()) {
                result.setAttribute('aria-busy', 'false');
                status.textContent = 'مقدار مثبت با حداکثر شش رقم اعشار وارد کنید.';
                return;
            }
            pending = new AbortController();
            status.textContent = 'در حال محاسبه قیمت…';
            const url = new URL(calculator.dataset.quoteUrl);
            url.searchParams.set('package_quantity', input.value);
            try {
                const response = await fetch(url, { signal: pending.signal, headers: { Accept: 'text/html' }, cache: 'no-store' });
                if (! response.ok) throw new Error('quote failed');
                const html = await response.text();
                if (current !== generation) return;
                result.innerHTML = html;
                status.textContent = '';
            } catch (error) {
                if (error.name !== 'AbortError' && current === generation) {
                    status.textContent = 'محاسبه انجام نشد؛ اتصال را بررسی و دوباره محاسبه کنید.';
                }
            } finally {
                if (current === generation) result.setAttribute('aria-busy', 'false');
            }
        };
        input.addEventListener('input', () => {
            invalidate();
            status.textContent = 'در انتظار محاسبه مقدار جدید…';
            timer = setTimeout(calculate, 400);
        });
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            invalidate();
            calculate();
        });
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPackageCalculators);
} else {
    initPackageCalculators();
}
