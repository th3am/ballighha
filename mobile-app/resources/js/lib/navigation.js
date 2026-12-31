export function installMobileNavigation(nav, browser = window) {
    if (!nav) return;
    const links = [...nav.querySelectorAll('a')];
    const original = links.find(link => link.classList.contains('is-active'));
    let pending = false;
    let timer;

    function reset() {
        pending = false;
        browser.clearTimeout(timer);
        nav.removeAttribute('aria-busy');
        links.forEach(link => {
            link.classList.toggle('is-active', link === original);
            link.classList.remove('is-loading');
            link.removeAttribute('aria-disabled');
            if (link === original) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
        });
    }

    nav.addEventListener('click', event => {
        const link = event.target.closest('a');
        if (!links.includes(link) || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (pending || link === original) return;
        pending = true;
        nav.setAttribute('aria-busy', 'true');
        links.forEach(item => {
            item.classList.toggle('is-active', item === link);
            item.classList.toggle('is-loading', item === link);
            item.setAttribute('aria-disabled', 'true');
            item.removeAttribute('aria-current');
        });
        // Allow the pressed state to paint before the native PHP request starts.
        browser.requestAnimationFrame(() => browser.requestAnimationFrame(() => {
            browser.location.assign(link.href);
        }));
        timer = browser.setTimeout(reset, 15000);
    });
    browser.addEventListener('pageshow', reset);
}
