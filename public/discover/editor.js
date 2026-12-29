(() => {
    const form = document.querySelector('#listing-form');
    const input = document.querySelector('#upload');
    const tray = document.querySelector('#photos');
    const hint = document.querySelector('#photo-help');
    const instructions = hint.textContent;
    const cover = document.querySelector('.preview img');
    const fallback = cover.src;
    const editing = !!form.querySelector('[name=_method]');
    const photos = [...tray.querySelectorAll('img')].map(img => ({url:img.src, id:img.dataset.existing}));
    const required = !editing || photos.length > 0;
    let drag = null;

    function preview() {
        const fields = form.elements;
        document.querySelector('.preview .caption h2').textContent = fields.title.value.trim() || 'Your listing';
        document.querySelector('.preview .caption b').textContent = Number(fields.price.value).toLocaleString('en-US', {maximumFractionDigits:2}) + ' €';
        document.querySelector('.preview small span').textContent = fields.location.value.trim() || 'Your city';
        const next = photos[0]?.url || (required ? '/discover/placeholder.svg' : fallback);
        if (cover.src !== next) {
            cover.src = next;
            if (motion.matches) cover.animate([{opacity:.4, transform:'scale(1.05)'},{opacity:1, transform:'none'}], {duration:260});
        }
    }

    function move(from, to) {
        if (from == null || to < 0 || to >= photos.length || from === to) return;
        photos.splice(to, 0, photos.splice(from, 1)[0]);
        render();
        tray.children[to].focus();
    }

    function render() {
        const positions = new Map([...tray.children].map(el => [el.dataset.url, el.offsetLeft]));
        tray.replaceChildren();
        document.querySelector('#photo-count').textContent = photos.length + ' / 5';
        for (let i = 0; i < Math.max(5, photos.length); i++) {
            const item = photos[i];
            if (!item) {
                const add = document.createElement('button');
                add.type = 'button';
                add.setAttribute('aria-label', 'Add photos');
                add.textContent = '+';
                add.onclick = () => input.click();
                tray.append(add);
                continue;
            }
            const slot = document.createElement('div');
            slot.dataset.url = item.url;
            slot.draggable = true;
            slot.tabIndex = 0;
            slot.setAttribute('aria-label', 'Photo ' + (i+1) + '. Use arrow keys to reorder.');
            const img = new Image();
            img.src = item.url;
            img.alt = '';
            img.draggable = false;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.textContent = '×';
            remove.setAttribute('aria-label', 'Remove photo ' + (i+1));
            remove.onclick = () => {
                if (item.file) URL.revokeObjectURL(item.url);
                photos.splice(i, 1);
                render();
            };
            slot.append(img, remove);
            slot.ondragstart = event => { drag = i; event.dataTransfer.setData('text/plain', String(i)); };
            slot.ondragend = () => { drag = null; };
            slot.onkeydown = event => {
                if (!['ArrowLeft','ArrowRight'].includes(event.key)) return;
                event.preventDefault();
                move(i, i + (event.key === 'ArrowLeft' ? -1 : 1));
            };
            if (i > 0) {
                const first = document.createElement('button');
                first.type = 'button';
                first.className = 'make-cover';
                first.textContent = 'Set cover';
                first.onclick = () => move(i, 0);
                slot.append(first);
            }
            tray.append(slot);
        }
        if (motion.matches) for (const el of tray.querySelectorAll('[data-url]')) {
            const left = positions.get(el.dataset.url);
            el.animate([{ transform:left == null ? 'scale(.9)' : 'translateX('+(left-el.offsetLeft)+'px)' }, {transform:'none'}], {duration:240, easing:'ease-out'});
        }
        preview();
    }

    function addFiles(files) {
        hint.textContent = instructions;
        for (const file of files) {
            if (photos.length >= 5) { hint.textContent = 'You can add up to 5 photos.'; break; }
            if (!file.type.startsWith('image/') || file.size > 10 * 1024 * 1024) {
                hint.textContent = 'Choose images up to 10 MB each.';
                continue;
            }
            photos.push({file, url:URL.createObjectURL(file)});
        }
        render();
    }
    input.hidden = true;
    input.onchange = () => { addFiles(input.files); input.value = ''; };
    tray.ondragover = event => { event.preventDefault(); tray.classList.add('over'); };
    tray.ondragleave = () => tray.classList.remove('over');
    tray.ondrop = event => {
        event.preventDefault();
        tray.classList.remove('over');
        if (event.dataTransfer.files.length) addFiles(event.dataTransfer.files);
        else {
            const target = [...tray.children].findIndex(el => el.contains(event.target));
            move(drag, Math.min(target, photos.length - 1));
        }
        drag = null;
    };
    form.oninput = preview;
    form.addEventListener('submit', event => {
        if (required && !photos.length) {
            event.preventDefault();
            hint.textContent = 'Add a cover photo to continue.';
            tray.querySelector('button').focus();
        }
    });
    form.addEventListener('formdata', event => {
        const data = event.formData;
        data.delete('images[]');
        let upload = 0;
        for (const item of photos) {
            if (item.file) data.append('images[]', item.file);
            if (editing) data.append('photos[]', item.file ? 'new-' + upload++ : 'old-' + item.id);
        }
    });
    render();
})();
