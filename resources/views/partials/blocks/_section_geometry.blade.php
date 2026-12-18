@once
    <script>
        (() => {
            const init = () => {
                const sections = [...document.querySelectorAll('[data-feature-grid-section], [data-section-layout]')];
                const grids = sections.flatMap(section => [...section.querySelectorAll('.block-grid--responsive')]);
                const root = document.documentElement;
                const update = () => {
                    // clientWidth excludes the scrollbar; keep each parent's existing content box.
                    const viewportWidth = root.clientWidth;
                    const viewportLeft = root.getBoundingClientRect().left + root.clientLeft;
                    const measurements = sections.map(section => {
                        const parent = section.parentElement;
                        const rect = parent.getBoundingClientRect();
                        const style = getComputedStyle(parent);
                        const left = rect.left + parent.clientLeft + parseFloat(style.paddingLeft) - viewportLeft;
                        const width = rect.width - (parent.offsetWidth - parent.clientWidth)
                            - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight);

                        return { section, left, width, right: viewportWidth - left - width };
                    });
                    const layouts = grids.map(grid => {
                        const style = getComputedStyle(grid);
                        const gap = parseFloat(style.columnGap) || 0;
                        const minimum = parseFloat(getComputedStyle(grid, '::before').width) || 160;
                        const requested = parseInt(style.getPropertyValue('--feature-grid-requested-columns'), 10) || 1;
                        const width = grid.getBoundingClientRect().width;
                        const columns = Math.max(1, Math.min(requested, Math.floor((width + gap) / (minimum + gap))));

                        return { grid, columns };
                    });

                    measurements.forEach(({ section, left, width, right }) => {
                        section.style.setProperty('--section-viewport-width', `${viewportWidth}px`);
                        section.style.setProperty('--section-inset-left', `${left}px`);
                        section.style.setProperty('--section-inset-right', `${right}px`);
                        section.style.setProperty('--section-parent-width', `${width}px`);
                        section.style.setProperty('--feature-grid-section-width', `${viewportWidth}px`);
                        section.style.setProperty('--feature-grid-inner-width', `${width}px`);
                        section.style.setProperty('--feature-grid-inset-left', `${left}px`);
                        section.style.setProperty('--feature-grid-inset-right', `${right}px`);
                    });
                    layouts.forEach(({ grid, columns }) => {
                        grid.style.setProperty('--feature-grid-effective-columns', columns);
                    });
                };

                update();
                const observer = new ResizeObserver(update);
                observer.observe(root);
                new Set(sections.map(section => section.parentElement)).forEach(parent => observer.observe(parent));
                grids.forEach(grid => observer.observe(grid));
                window.addEventListener('resize', update);
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', init, { once: true });
            } else {
                init();
            }
        })();
    </script>
@endonce
