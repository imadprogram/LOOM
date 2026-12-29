const hero = document.querySelector('.hero');
const scene = document.querySelector('.scene');
const motion = matchMedia('(pointer:fine) and (prefers-reduced-motion:no-preference)');

hero.addEventListener('pointermove', event => {
    if (!motion.matches) return;
    const box = hero.getBoundingClientRect();
    scene.style.setProperty('--x', ((event.clientX - box.left) / box.width - .5) * 20 + 'px');
    scene.style.setProperty('--y', ((event.clientY - box.top) / box.height - .5) * 16 + 'px');
});
hero.addEventListener('pointerleave', () => {
    scene.style.removeProperty('--x');
    scene.style.removeProperty('--y');
});

const menu = document.querySelector('details');
document.addEventListener('click', event => {
    if (!menu.contains(event.target)) menu.open = false;
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && menu.open) {
        menu.open = false;
        menu.querySelector('summary').focus();
    }
});

for (const button of document.querySelectorAll('.save')) {
    const key = 'loom.saved.' + button.dataset.id;
    try {
        button.setAttribute('aria-pressed', localStorage.getItem(key) === '1');
    } catch {
        button.hidden = true;
    }
    button.addEventListener('click', () => {
        const save = button.getAttribute('aria-pressed') !== 'true';
        try {
            if (save) localStorage.setItem(key, '1');
            else localStorage.removeItem(key);
            button.setAttribute('aria-pressed', save);
        } catch {
            button.title = 'Browser storage unavailable';
        }
    });
}
