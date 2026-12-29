// The product and conversation share only the listing photo.
// Keep the last geometry for navigations where the browser skips the transition.
(() => {
    const key = 'loom.chat-transition';
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const root = document.documentElement;
    let native = false;

    function targets() {
        return {
            photo: document.querySelector('.listing img, #mainImage'),
            chat: Boolean(document.querySelector('.inbox')),
        };
    }

    window.addEventListener('pagehide', () => {
        native = false;
        const { photo, chat } = targets();
        try {
            sessionStorage.removeItem(key);
            if (!photo || reduced.matches) return;
            sessionStorage.setItem(key, JSON.stringify({
                chat, time:Date.now(), listing:photo.style.viewTransitionName,
                photo:photo.getBoundingClientRect(),
            }));
        } catch { /* Storage is optional. */ }
    });

    function morph(element, from) {
        const to = element.getBoundingClientRect();
        if (!from.width || !from.height || !to.width || !to.height) return;
        const dx = from.left - to.left;
        const dy = from.top - to.top;
        element.animate([
            { transformOrigin:'0 0', transform:`translate(${dx}px,${dy}px) scale(${from.width/to.width},${from.height/to.height})` },
            { transformOrigin:'0 0', transform:'none' },
        ], { duration:580, easing:'cubic-bezier(.22,.8,.22,1)' });
    }

    function prepare() {
        const { photo, chat } = targets();
        if (!photo || reduced.matches) return;
        let entry;
        try {
            entry = JSON.parse(sessionStorage.getItem(key));
            sessionStorage.removeItem(key);
        } catch { return; }
        if (!entry || entry.chat === chat || Date.now() - entry.time > 8000 ||
            entry.listing !== photo.style.viewTransitionName) return;
        root.classList.toggle('from-chat', !chat);
        requestAnimationFrame(() => {
            if (native) return;
            // Lift the photo outside the panel so it doesn't inherit its scale or clipping.
            const clone = photo.cloneNode();
            clone.removeAttribute('id');
            const rect = photo.getBoundingClientRect();
            Object.assign(clone.style, {
                position:'fixed', left:rect.left+'px', top:rect.top+'px',
                width:rect.width+'px', height:rect.height+'px', objectFit:'cover',
                borderRadius:'15px', pointerEvents:'none', zIndex:20, viewTransitionName:'none',
            });
            document.body.append(clone);
            photo.style.visibility = 'hidden';
            if (chat) {
                document.querySelector('#thread')?.animate([
                    { opacity:0, transform:'translateY(10px)' },
                    { opacity:1, transform:'none' },
                ], { duration:260, delay:60, fill:'backwards', easing:'ease-out' });
            }
            morph(clone, entry.photo);
            Promise.allSettled(clone.getAnimations().map(animation => animation.finished)).then(() => {
                clone.remove();
                photo.style.visibility = '';
            });
        });
    }

    window.addEventListener('pagereveal', event => {
        native = Boolean(event.viewTransition);
        const source = window.navigation?.activation?.from?.url || document.referrer;
        if (source && new URL(source).pathname === '/messages') root.classList.add('from-chat');
    });
    document.addEventListener('DOMContentLoaded', prepare);
    window.addEventListener('pageshow', event => { if (event.persisted) prepare(); });
})();
