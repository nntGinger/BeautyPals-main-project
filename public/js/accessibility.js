document.querySelector('[data-validation-summary]')?.focus();

document.querySelectorAll('[data-scroll-region]').forEach((region) => {
    const updateTabStop = () => {
        if (region.scrollWidth > region.clientWidth) {
            region.tabIndex = 0;
        } else {
            region.removeAttribute('tabindex');
        }
    };

    updateTabStop();
    new ResizeObserver(updateTabStop).observe(region);
});
