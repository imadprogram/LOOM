(() => {
    const confirmation = document.querySelector('#confirm-action');
    const toast = document.querySelector('.notice');
    const animate = !matchMedia('(prefers-reduced-motion: reduce)').matches;
    let approved;
    if (toast) {
        const dismiss = () => toast.remove();
        toast.querySelector('button').onclick = dismiss;
        if (!toast.classList.contains('problem')) setTimeout(dismiss, 3800);
    }

    document.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || form.method === 'dialog' || form.method === 'get' || form.id === 'composer') return;
        if (form.dataset.confirm && approved !== form) {
            event.preventDefault();
            confirmation.returnValue = '';
            confirmation.querySelector('h2').textContent = form.dataset.confirm;
            confirmation.querySelector('p').textContent = form.dataset.note || '';
            confirmation.onclose = async () => {
                if (confirmation.returnValue !== 'yes') return;
                const row = form.closest('.stock,.admin-row');
                if (row && form.hasAttribute('data-remove') && animate) {
                    await row.animate([{opacity:1},{opacity:0, transform:'translateX(24px)'}], {duration:190, fill:'forwards'}).finished;
                }
                approved = form;
                form.requestSubmit();
                approved = null;
            };
            confirmation.showModal();
            return;
        }
        if (form.getAttribute('method')?.toLowerCase() === 'post') {
            document.documentElement.classList.add('working');
            if (event.submitter) event.submitter.classList.add('busy');
        }
    });
    window.addEventListener('pageshow', () => {
        document.documentElement.classList.remove('working');
        document.querySelectorAll('.busy').forEach(el => el.classList.remove('busy'));
    });
    document.addEventListener('click', event => {
        for (const menu of document.querySelectorAll('.overflow[open]')) {
            if (!menu.contains(event.target)) menu.open = false;
        }
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') document.querySelectorAll('.overflow[open]').forEach(menu => menu.open = false);
    });

    function change(update) {
        if (animate && document.startViewTransition) document.startViewTransition(update);
        else update();
    }
    const profile = document.querySelector('.account-grid');
    if (profile) {
        const saved = profile.querySelector('.saved-check');
        if (saved) {
            const button = saved.parentElement;
            const restore = () => { button.textContent = 'Save changes'; };
            profile.addEventListener('input', restore, { once:true });
            setTimeout(restore, 2000);
        }
        const select = section => {
            profile.querySelector('#personal').hidden = section !== 'personal';
            profile.querySelector('#password').hidden = section !== 'password';
            profile.querySelector('.password-link').hidden = section !== 'personal';
            profile.querySelectorAll('.settings-nav button').forEach(button => button.setAttribute('aria-pressed', button.dataset.section === section));
        };
        select(profile.querySelector('[data-invalid]') ? 'password' : 'personal');
        profile.querySelectorAll('[data-section]').forEach(button => {
            button.onclick = () => change(() => select(button.dataset.section));
        });
    }
    const list = document.querySelector('.inventory');
    if (!list) return;
    const rows = [...list.querySelectorAll('.stock')];
    const query = document.querySelector('.inventory-search input');
    const sort = document.querySelector('.inventory-search select');
    const filters = document.querySelectorAll('[data-filter]');
    let filter = 'all';
    function refresh() {
        const term = query.value.trim().toLowerCase();
        filters.forEach(button => button.setAttribute('aria-pressed', button.dataset.filter === filter));
        for (const row of rows) {
            row.hidden = !(filter === 'all' || row.dataset.status.split(' ').includes(filter)) ||
                !row.querySelector('h2').textContent.toLowerCase().includes(term);
        }
        list.querySelector('.empty').hidden = rows.some(row => !row.hidden);
    }
    filters.forEach(button => button.onclick = () => {
        filter = button.dataset.filter;
        change(refresh);
    });
    query.oninput = refresh;
    sort.onchange = () => change(() => {
        const sorted = [...rows];
        if (sort.value === 'oldest') sorted.reverse();
        if (['low','high'].includes(sort.value)) sorted.sort((a,b) => (a.dataset.price-b.dataset.price)*(sort.value === 'low' ? 1 : -1));
        list.prepend(...sorted);
    });
    const reset = list.querySelector('[data-reset]');
    if (reset) reset.onclick = () => { filter = 'all'; query.value = ''; change(refresh); };
})();
