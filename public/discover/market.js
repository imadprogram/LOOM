const form = document.querySelector('#browse');
const menus = document.querySelectorAll('header details, .tools details');
const favorites = document.querySelector('#favorites');
const motion = matchMedia('(prefers-reduced-motion: no-preference)');
const { saved, category } = form.elements;
const key = id => 'loom.saved.' + id;
const savedIds = new Set();

try {
    for (const name of Object.keys(localStorage)) {
        const id = name.match(/^loom\.saved\.(\d+)$/)?.[1];
        if (id && localStorage.getItem(name) === '1') savedIds.add(id);
    }
} catch {
    // The current tab can still keep favorites if storage is unavailable.
}

function markSaved() {
    document.querySelectorAll('.save').forEach(button => {
        button.setAttribute('aria-pressed', savedIds.has(button.dataset.id));
    });
}

markSaved();
document.addEventListener('click', event => {
    for (const menu of menus) if (!menu.contains(event.target)) menu.open = false;
});
document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    for (const menu of menus) {
        if (!menu.open) continue;
        menu.open = false;
        menu.querySelector('summary').focus();
    }
});

function updateSavedFilter() {
    saved.value = [...savedIds].join(',') || '0';
}

favorites.onclick = () => {
    if (saved.value) saved.value = '';
    else updateSavedFilter();
    form.requestSubmit();
};

document.addEventListener('click', event => {
    const button = event.target.closest('.save');
    if (!button) return;
    const id = button.dataset.id;
    const adding = !savedIds.has(id);
    if (adding) savedIds.add(id);
    else savedIds.delete(id);
    try {
        if (adding) localStorage.setItem(key(id), '1');
        else localStorage.removeItem(key(id));
    } catch {
        button.title = 'Saved changes only last in this tab';
    }
    button.setAttribute('aria-pressed', adding);
    button.classList.add('pop');
    button.onanimationend = () => button.classList.remove('pop');
    if (saved.value && document.querySelector('#results')) {
        updateSavedFilter();
        form.requestSubmit();
    }
});

for (const picker of document.querySelectorAll('.picker')) {
    const trigger = picker.querySelector('summary');
    const input = picker.querySelector('input');
    const options = [...picker.querySelectorAll('button')];
    for (const option of options) {
        option.onclick = () => {
            picker.open = false;
            trigger.focus({ preventScroll: true });
            if (input.value === option.value) return;
            input.value = option.value;
            picker.querySelector('.choice').textContent = option.textContent;
            for (const item of options) item.setAttribute('aria-pressed', item === option);
            form.requestSubmit();
        };
    }
    picker.onkeydown = event => {
        if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) return;
        event.preventDefault();
        picker.open = true;
        const current = options.indexOf(document.activeElement);
        const step = event.key === 'ArrowDown' ? 1 : -1;
        let next = current < 0 ? options.findIndex(item => item.value === input.value)
            : (current + step + options.length) % options.length;
        if (event.key === 'Home') next = 0;
        if (event.key === 'End') next = options.length - 1;
        (options[next] || options[0]).focus();
    };
    picker.addEventListener('focusout', event => {
        if (event.relatedTarget && !picker.contains(event.relatedTarget)) picker.open = false;
    });
}

window.addEventListener('pageshow', event => {
    if (!event.persisted) return;
    try {
        for (const button of document.querySelectorAll('.save')) {
            const id = button.dataset.id;
            if (localStorage.getItem(key(id)) === '1') savedIds.add(id);
            else savedIds.delete(id);
        }
        markSaved();
    } catch { /* Keep tab-local favorites. */ }
});
document.addEventListener('error', event => {
    const img = event.target;
    if (img.matches?.('.photo img, .gallery img, #viewer img, .stock img, .admin-row img') && !img.src.endsWith('/placeholder.svg')) {
        img.src = '/discover/placeholder.svg';
    }
}, true);

// Only the chosen card should move between pages. Other cards may also
// appear in the related listings grid on the destination page.
window.addEventListener('pageswap', event => {
    if (!event.viewTransition || !event.activation?.entry) return;
    const destination = new URL(event.activation.entry.url);
    const selected = [...document.querySelectorAll('article > a, .stock-name')]
        .find(link => link.pathname === destination.pathname);
    if (!selected) return;
    const card = selected.querySelector('.photo, img');
    card.classList.add('opening');
    document.documentElement.classList.add('opening-listing');
    event.viewTransition.finished.finally(() => {
        card.classList.remove('opening');
        document.documentElement.classList.remove('opening-listing');
    });
});

// Remember the visible card rectangle for browsers without cross-document transitions.
document.addEventListener('click', event => {
    const link = event.target.closest('article > a, .stock-name');
    if (!link || event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const photo = link.querySelector('.photo, img');
    const fromFeed = Boolean(document.querySelector('#results, .inventory'));
    const entry = {
        target: link.href,
        rect: photo.getBoundingClientRect(),
        time: Date.now(),
        feed: fromFeed ? location.href : document.querySelector('.back')?.href,
    };
    try {
        sessionStorage.setItem('loom.opening', JSON.stringify(entry));
    } catch { /* Native page transitions still work without storage. */ }
});
