const initPackageCalculators = () => {
    const packageProducts = document.querySelectorAll('.package-product');
    if (packageProducts.length) {
        const headers = document.querySelectorAll('.site-header, [data-site-header]');
        let frame;
        const measureHeader = () => {
            frame = undefined;
            if (! window.matchMedia('(min-width: 761px)').matches) return;
            const bottom = Math.max(0, ...Array.from(headers, (header) => {
                const style = getComputedStyle(header);
                const rect = header.getBoundingClientRect();
                return ['fixed', 'sticky'].includes(style.position) && rect.top <= Math.max(0, parseFloat(style.top) || 0) + 1
                    ? rect.bottom : 0;
            }));
            packageProducts.forEach((product) => product.style.setProperty('--package-sticky-offset', `${Math.ceil(bottom) + 16}px`));
        };
        const scheduleMeasure = () => {
            if (frame === undefined) frame = requestAnimationFrame(measureHeader);
        };
        if ('ResizeObserver' in window) {
            const observer = new ResizeObserver(scheduleMeasure);
            headers.forEach((header) => observer.observe(header));
        }
        window.addEventListener('scroll', scheduleMeasure, { passive: true });
        window.addEventListener('resize', scheduleMeasure, { passive: true });
        window.addEventListener('pageshow', scheduleMeasure);
        measureHeader();
    }
    document.querySelectorAll('[data-package-calculator], [data-commerce-cart]').forEach((surface) => {
        surface.dataset.enhanced = 'true';
        surface.querySelectorAll('[data-quantity-stepper]').forEach((stepper) => {
            const input = stepper.querySelector('input');
            stepper.querySelectorAll('[data-quantity-change]').forEach((button) => {
                button.addEventListener('click', () => {
                    // Native input stepping changes only the requested quantity.
                    // All material and monetary calculations remain on the server.
                    const steps = input.step === '0.000001' ? 1000000 : 1;
                    if (! input.value) input.value = '1';
                    if (button.dataset.quantityChange === '1') input.stepUp(steps);
                    else input.stepDown(steps);
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                });
            });
        });
        surface.querySelectorAll('[data-package-preset]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = surface.querySelector('[data-package-quantity]');
                input.value = button.dataset.packagePreset;
                input.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });
    });
    const digits = (value) => String(value).replace(/[0-9]/g, (digit) => '۰۱۲۳۴۵۶۷۸۹'[digit]);
    document.querySelectorAll('[data-package-calculator][data-quote-url]').forEach((calculator) => {
        const form = calculator.querySelector('[data-package-form]');
        const input = calculator.querySelector('[data-package-quantity]');
        const result = calculator.querySelector('[data-package-result]');
        const status = calculator.querySelector('[data-package-status]');
        const addButton = calculator.querySelector('[data-package-add]');
        const purchaseQuantity = calculator.querySelector('[data-package-purchase-quantity]');
        const displayedTotal = calculator.querySelector('[data-package-display-total]');
        const displayedQuantity = calculator.querySelector('[data-package-display-quantity]');
        const showTotal = () => {
            if (! displayedTotal) return;
            const total = result.querySelector('[data-package-total]');
            displayedTotal.replaceChildren();
            if (total) {
                displayedTotal.append(document.createTextNode(total.textContent.replace(/\s*تومان\s*$/, '')));
                const currency = document.createElement('small');
                currency.textContent = 'تومان';
                displayedTotal.append(currency);
            } else {
                const message = document.createElement('span');
                message.className = 'commerce-purchase__pending';
                message.textContent = 'قیمت در دسترس نیست';
                displayedTotal.append(message);
            }
        };
        let timer;
        let pending;
        let generation = 0;
        const invalidate = () => {
            clearTimeout(timer);
            pending?.abort();
            generation += 1;
            calculator.removeAttribute('data-quote-failed');
            if (addButton) addButton.disabled = true;
            if (purchaseQuantity) purchaseQuantity.value = '';
            result.replaceChildren();
            showTotal();
            if (displayedQuantity) displayedQuantity.textContent = input.checkValidity() ? digits(input.value) : '—';
            calculator.querySelectorAll('[data-package-preset]').forEach((button) => {
                button.setAttribute('aria-pressed', String(input.value === button.dataset.packagePreset));
            });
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
                const quote = result.querySelector('[data-package-priceable]');
                if (purchaseQuantity) purchaseQuantity.value = quote?.dataset.packageQuotedQuantity ?? '';
                if (addButton) addButton.disabled = quote?.dataset.packagePriceable !== 'true';
                showTotal();
                status.textContent = '';
            } catch (error) {
                if (error.name !== 'AbortError' && current === generation) {
                    calculator.setAttribute('data-quote-failed', '');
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
    document.querySelectorAll('[data-commerce-cart]').forEach((cart) => {
        cart.querySelectorAll('[data-cart-update] input[type=number]').forEach((input) => {
            input.addEventListener('input', () => {
                const rowTotal = input.closest('[data-cart-item]')?.querySelector('[data-cart-line-total]');
                if (rowTotal) rowTotal.textContent = 'نیاز به محاسبه';
                const components = input.closest('[data-cart-item]')?.querySelector('.king-cart__components');
                if (components) components.hidden = true;
                cart.querySelectorAll('[data-cart-grand-total], [data-cart-summary-total]').forEach((total) => {
                    total.textContent = 'نیاز به به‌روزرسانی';
                });
                const checkout = cart.querySelector('[data-cart-checkout]');
                if (checkout) checkout.hidden = true;
                cart.querySelector('[data-cart-update-checkout]').hidden = false;
                cart.querySelector('[data-cart-update-status]').textContent = 'مقدار تغییر کرده است؛ برای محاسبه قیمت جدید، سبد را به‌روزرسانی کنید.';
            });
        });
    });
    // Measure wrapped labels and safe-area padding instead of assuming a fixed height.
    const docks = document.querySelectorAll('[data-commerce-dock]');
    if (docks.length) {
        const measure = () => {
            const height = Math.max(...Array.from(docks, (dock) => dock.getBoundingClientRect().height));
            document.documentElement.style.setProperty('--commerce-dock-height', `${Math.ceil(height)}px`);
        };
        if ('ResizeObserver' in window) {
            const observer = new ResizeObserver(measure);
            docks.forEach((dock) => observer.observe(dock));
        }
        window.addEventListener('resize', measure, { passive: true });
        measure();
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPackageCalculators);
} else {
    initPackageCalculators();
}
