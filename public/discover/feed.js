const categories = document.querySelector('.categories');
const drawer = document.querySelector('dialog[aria-labelledby=filter-title]');
const { min, max } = form.elements;
drawer.addEventListener('click', event => {
    if (event.target === drawer && event.clientX < drawer.getBoundingClientRect().left) drawer.close();
});

const track = categories.querySelector('.track');
const tabs = [...track.children];
// A visual copy keeps the lettering aligned at every point of the slide.
const highlight = track.cloneNode(true);
highlight.classList.add('highlight');
highlight.inert = true;
highlight.setAttribute('aria-hidden', 'true');
for (const copy of highlight.children) {
    copy.removeAttribute('aria-pressed');
    copy.removeAttribute('data-category');
}
track.append(highlight);

function showCategory() {
    const active = tabs.find(tab => tab.dataset.category === category.value) || tabs[0];
    for (const tab of tabs) tab.setAttribute('aria-pressed', tab === active);
    highlight.style.setProperty('--left', active.offsetLeft + 'px');
    highlight.style.setProperty('--right', (track.offsetWidth - active.offsetLeft - active.offsetWidth) + 'px');
    const center = active.offsetLeft - (categories.clientWidth - active.offsetWidth) / 2;
    categories.scrollTo({ left: center, behavior: motion.matches && track.classList.contains('ready') ? 'smooth' : 'instant' });
}

showCategory();
requestAnimationFrame(() => track.classList.add('ready'));
new ResizeObserver(showCategory).observe(track);
document.querySelector('#filters').onclick = () => { drawer.returnValue = ''; drawer.showModal(); };
document.querySelector('#close').onclick = () => drawer.close();
drawer.addEventListener('close', () => {
    if (drawer.returnValue === 'apply') return;
    const active = new URLSearchParams(location.search);
    min.value = active.get('min') || '';
    max.value = active.get('max') || '';
    checkRange();
});
categories.onclick = event => {
    const tab = event.target.closest('button');
    if (!tab || tab.dataset.category === category.value) return;
    category.value = tab.dataset.category;
    showCategory();
    form.requestSubmit();
};
function checkRange() {
    max.setCustomValidity(max.valueAsNumber < min.valueAsNumber ? 'Maximum must be at least the minimum.' : '');
}
min.oninput = max.oninput = checkRange;

let pending;
form.addEventListener('submit', async event => {
    event.preventDefault();
    if (drawer.open) drawer.close('apply');
    const url = new URL(form.action);
    for (const [name, value] of new FormData(form)) {
        if (value && !(name === 'sort' && value === 'newest')) url.searchParams.set(name, value);
    }

    pending?.abort();
    const controller = new AbortController();
    pending = controller;
    const results = document.querySelector('#results');
    results.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(url, { signal: controller.signal });
        if (!response.ok || response.redirected) throw new Error('Full navigation required');
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        if (controller.signal.aborted) return;
        const update = () => {
            if (controller.signal.aborted) return;
            for (const selector of ['h1 em', '#filters', '#results']) {
                document.querySelector(selector).replaceChildren(...page.querySelector(selector).childNodes);
            }
            favorites.setAttribute('aria-pressed', Boolean(saved.value));
            markSaved();
            history.pushState({ discover: true }, '', url);
        };
        if (document.startViewTransition && motion.matches) {
            await document.startViewTransition(() => {
                results.classList.add('morphing');
                update();
            }).updateCallbackDone;
        } else update();
    } catch {
        if (!controller.signal.aborted) location.assign(url);
    } finally {
        if (pending === controller) results.removeAttribute('aria-busy');
    }
});

window.addEventListener('popstate', () => location.reload());
