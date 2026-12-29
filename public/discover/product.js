const mainImage = document.querySelector('#mainImage');
const viewer = document.querySelector('#viewer');
const fullImage = viewer.querySelector('img');
const strip = document.querySelector('.thumbs');
const thumbs = [...document.querySelectorAll('.thumbs button')];
const counter = document.querySelector('.counter');
const report = document.querySelector('#reportForm');
let index = 0;

function enterProduct() {
    let entry;
    try {
        entry = JSON.parse(sessionStorage.getItem('loom.opening'));
        sessionStorage.removeItem('loom.opening');
    } catch { return; }
    if (!entry || entry.target !== location.href) return;
    const back = document.querySelector('.back');
    if (entry.feed) {
        const feed = new URL(entry.feed, location.href);
        if (feed.origin === location.origin && [back.pathname, '/my-listings'].includes(feed.pathname)) {
            back.href = feed.href;
            if (feed.pathname === '/my-listings') back.lastChild.textContent = ' Back to my listings';
            if (document.referrer === feed.href) {
                back.onclick = event => {
                    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                    event.preventDefault();
                    history.back();
                };
            }
        }
    }

    // Native navigation shares the named photo. Otherwise animate from its last position.
    if (!motion.matches || Date.now() - entry.time > 6000) return;
    requestAnimationFrame(() => {
        if (!document.documentElement.dataset.morph) animateFromCard(entry.rect);
    });
}

function animateFromCard(from) {
    const target = mainImage.getBoundingClientRect();
    if (!target.width || !target.height) return;
    const hero = mainImage.parentElement;
    hero.animate([
        { transformOrigin:'0 0', transform:`translate(${from.left-target.left}px,${from.top-target.top}px) scale(${from.width/target.width},${from.height/target.height})` },
        { transformOrigin:'0 0', transform:'none' },
    ], { duration:580, easing:'cubic-bezier(.2,.75,.22,1)' });
}
enterProduct();

function placeSelection() {
    strip.style.setProperty('--x', thumbs[index].offsetLeft + 'px');
    strip.style.setProperty('--width', thumbs[index].offsetWidth + 'px');
}

function showPhoto(next) {
    if (!thumbs.length) return;
    index = (next + thumbs.length) % thumbs.length;
    const active = thumbs[index];
    for (const thumb of thumbs) thumb.setAttribute('aria-pressed', thumb === active);
    placeSelection();
    strip.scrollTo({ left:active.offsetLeft - (strip.clientWidth - active.offsetWidth)/2,
        behavior:motion.matches ? 'smooth' : 'instant' });
    counter.textContent = (index + 1) + ' / ' + thumbs.length;
    mainImage.src = active.querySelector('img').src;
    fullImage.classList.remove('zoom');
    if (viewer.open) fullImage.src = mainImage.src;
    if (motion.matches) (viewer.open ? fullImage : mainImage).animate([
        { opacity:.45, transform:'scale(1.04)' }, { opacity:1, transform:'scale(1)' },
    ], { duration:320, easing:'ease-out' });
}

if (strip) {
    new ResizeObserver(placeSelection).observe(strip);
    thumbs.forEach((thumb, position) => thumb.onclick = () => showPhoto(position));
    viewer.querySelector('.next').onclick = () => showPhoto(index + 1);
    viewer.querySelector('.previous').onclick = () => showPhoto(index - 1);
    for (const area of [viewer, document.querySelector('.gallery')]) {
        area.addEventListener('keydown', event => {
            if (!['ArrowLeft','ArrowRight'].includes(event.key)) return;
            event.preventDefault();
            showPhoto(index + (event.key === 'ArrowLeft' ? -1 : 1));
            if (strip.contains(event.target)) thumbs[index].focus({ preventScroll:true });
        });
    }
    let startX;
    fullImage.ontouchstart = event => { startX = event.touches[0].clientX; };
    fullImage.ontouchend = event => {
        const dx = event.changedTouches[0].clientX - startX;
        if (Math.abs(dx) > 50 && !fullImage.classList.contains('zoom')) showPhoto(index - Math.sign(dx));
    };
}

mainImage.parentElement.onclick = () => {
    fullImage.src = mainImage.src;
    fullImage.classList.remove('zoom');
    viewer.showModal();
};
fullImage.onclick = event => {
    fullImage.style.transformOrigin = `${event.offsetX}px ${event.offsetY}px`;
    fullImage.classList.toggle('zoom');
};
viewer.onclick = event => { if (event.target === viewer) viewer.close(); };
if (report) {
    document.querySelector('#report').onclick = () => report.showModal();
    if (report.querySelector('[role=alert]')) report.showModal();
    report.onclick = event => {
        if (event.target === report && event.clientX < report.getBoundingClientRect().left) report.close();
    };
}

document.querySelector('#share').onclick = async () => {
    const status = document.querySelector('#share-status');
    try {
        if (navigator.share) {
            await navigator.share({ url:location.href, title:document.title });
        } else {
            await navigator.clipboard.writeText(location.href);
            status.textContent = 'Link copied';
            setTimeout(() => { status.textContent = ''; }, 2400);
        }
    } catch (error) {
        if (error.name !== 'AbortError') window.prompt('Copy this listing link', location.href);
    }
};

const similar = document.querySelector('.similar');
if (similar && motion.matches && 'IntersectionObserver' in window) {
    similar.classList.add('waiting');
    const observer = new IntersectionObserver(([entry]) => {
        if (!entry.isIntersecting) return;
        similar.classList.replace('waiting', 'reveal');
        observer.disconnect();
    });
    observer.observe(similar);
}
