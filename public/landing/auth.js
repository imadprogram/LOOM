function enablePasswordToggle(main) {
    const password = main.querySelector('#password');
    const toggle = main.querySelector('.password button');
    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        const reveal = password.type === 'password';
        password.type = reveal ? 'text' : 'password';
        toggle.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
    });
}

enablePasswordToggle(document.querySelector('main'));

let pending;
async function switchForm(url, push) {
    pending?.abort();
    const controller = new AbortController();
    pending = controller;
    const { signal } = controller;

    try {
        const response = await fetch(url, { signal });
        if (!response.ok || response.redirected) throw new Error('Navigation required');

        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const main = document.importNode(page.querySelector('main.login, main.signup'), true);
        enablePasswordToggle(main);

        // Decode in the active document before capturing the new panel.
        await main.querySelector('img').decode();
        if (signal.aborted) return;

        const update = () => {
            if (signal.aborted) return;
            if (push) history.pushState(null, '', url);
            document.title = page.title;
            document.querySelector('main').replaceWith(main);
            window.scrollTo({ top: 0, behavior: 'instant' });
            const heading = main.querySelector('h1');
            heading.tabIndex = -1;
            heading.focus({ preventScroll: true });
        };

        if (document.startViewTransition && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
            await document.startViewTransition(update).updateCallbackDone;
        } else {
            update();
        }
    } catch {
        if (!signal.aborted) location.assign(url);
    }
}

document.addEventListener('click', event => {
    const link = event.target.closest('main section > p a');
    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey ||
        event.ctrlKey || event.shiftKey || event.altKey || link.origin !== location.origin) return;

    event.preventDefault();
    switchForm(link.href, true);
});

window.addEventListener('popstate', () => switchForm(location.href, false));
