(() => {
    const inbox = document.querySelector('.inbox');
    const me = Number(inbox.dataset.me);
    const active = Number(inbox.dataset.contact);
    const contacts = document.querySelector('#contacts');
    const search = document.querySelector('#contact-search');
    const thread = document.querySelector('#thread');
    const composer = document.querySelector('#composer');
    const input = composer?.elements.content;
    const menu = document.querySelector('.chat-menu');
    const typing = document.querySelector('#typing');
    const headers = {
        Accept: 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
    };
    let peer, typingTimer, lastWhisper = 0, lastRead = 0;

    // Prefer the actual history entry so filters and scroll position survive.
    const navigation = window.navigation;
    const prior = navigation?.entries().find(entry => entry.index === navigation.currentEntry?.index - 1);
    const previous = prior?.url || (!navigation && history.length > 1 && document.referrer);
    if (previous && new URL(previous).origin === location.origin) {
        document.querySelectorAll('.chat-back').forEach(arrow => {
            arrow.href = previous;
            arrow.onclick = event => {
                if (event.button || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
                event.preventDefault();
                history.back();
            };
        });
    }

    function hideTyping() {
        clearTimeout(typingTimer);
        if (typing) typing.hidden = true;
    }

    function stopTyping() {
        if (lastWhisper && peer?.subscription?.subscribed) {
            peer.whisper('typing', { sender:me, active:false });
        }
        lastWhisper = 0;
    }

    function filterContacts() {
        const query = search.value.trim().toLowerCase();
        for (const row of contacts.querySelectorAll('.contact')) {
            row.hidden = !row.textContent.toLowerCase().includes(query);
        }
        document.querySelector('#no-contacts').hidden = !!contacts.querySelector('.contact:not([hidden])');
    }
    search.oninput = filterContacts;
    contacts.querySelector('[aria-current]')?.scrollIntoView({ block:'nearest' });

    function scrollDown() {
        thread.scrollTop = thread.scrollHeight;
    }

    function updateContact(message, mine) {
        const id = Number(mine ? message.receiver_id : message.sender_id);
        const row = contacts.querySelector(`[data-id="${id}"]`);
        if (!row) {
            // First message from a new seller. Refresh only the sidebar, preserving any draft.
            fetch(location.href, { headers }).then(res => res.text()).then(html => {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const contact = doc.querySelector(`.contact[data-id="${id}"]`);
                if (contact && !contacts.querySelector(`[data-id="${id}"]`)) {
                    contacts.prepend(contact);
                    document.querySelector('#no-contacts').textContent = 'No matching conversations.';
                    filterContacts();
                }
            }).catch(() => {});
            return;
        }
        row.querySelector('.snippet').textContent = (mine ? 'You: ' : '') + message.content;
        row.querySelector('time').textContent = timeOf(message);
        if (!mine && id !== active) {
            const badge = row.querySelector('.badge');
            badge.textContent = Number(badge.textContent) + 1;
            badge.hidden = false;
        }
        contacts.prepend(row);
        filterContacts();
    }

    function timeOf(message) {
        return new Date(message.created_at).toLocaleTimeString('en-GB', { hour:'2-digit', minute:'2-digit' });
    }

    function acknowledge() {
        if (!lastRead || document.hidden) return;
        const through = lastRead;
        fetch(`${composer.action}/read/${active}/${through}`, { method:'POST', headers })
            .then(response => { if (response.ok && lastRead === through) lastRead = 0; })
            .catch(() => {});
    }

    let currentFlight;
    function appendBubble(content, mine, timestamp) {
        // A new bubble can move the previous destination while it is in flight.
        currentFlight?.finish();
        const empty = document.querySelector('#start');
        if (empty) {
            empty.className = 'day';
            empty.removeAttribute('id');
            empty.textContent = 'Today';
        }
        const bubble = document.createElement('div');
        bubble.className = mine ? 'bubble mine' : 'bubble theirs new';
        const text = document.createElement('p');
        text.textContent = content;
        const time = document.createElement('time');
        time.textContent = timestamp;
        bubble.append(text, time);
        thread.append(bubble);
        return bubble;
    }

    function receive(message) {
        if (thread?.querySelector(`[data-message="${Number(message.id)}"]`)) return;
        updateContact(message, false);
        if (active !== Number(message.sender_id)) {
            document.getElementById('dot').hidden = false;
            return;
        }
        const nearBottom = thread.scrollHeight - thread.clientHeight - thread.scrollTop < 80;
        hideTyping();
        const bubble = appendBubble(message.content, false, timeOf(message));
        bubble.dataset.message = message.id;
        lastRead = Number(message.id);
        acknowledge();
        if (nearBottom) scrollDown();
    }

    function flyFromInput(bubble, source) {
        if (!bubble.animate || matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        // The real bubble reserves the final space. A temporary copy can cross
        // the thread's scroll boundary without stretching the text.
        const dest = bubble.getBoundingClientRect();
        if (!dest.width || !dest.height || dest.height > thread.clientHeight) return;
        const flight = bubble.cloneNode(true);
        flight.setAttribute('aria-hidden', 'true');
        flight.classList.add('flight');
        Object.assign(flight.style, {
            left:dest.left+'px', top:dest.top+'px', width:dest.width+'px', height:dest.height+'px',
        });
        document.body.append(flight);
        const style = getComputedStyle(flight);
        const dx = source.left - dest.left - parseFloat(style.paddingLeft);
        const dy = source.top + source.height / 2 - dest.top -
            parseFloat(style.paddingTop) - parseFloat(style.lineHeight) / 2;
        // Travel along the composer before turning upward. Sample the curve
        // independently of the spring so long vertical trips start gently too.
        const lift = Math.min(10, dy * .12);
        const bounce = Math.max(4, Math.min(8, dy * .07));
        const frames = [];
        for (let i = 0; i <= 32; i++) {
            const t = i / 32;
            const x = dx * (1 - t) ** 2 * (1 + .85 * t);
            const rise = t ** 4 * (5 - 4 * t);
            const y = dy - lift * t * (2 - t) - (dy - lift + bounce) * rise;
            frames.push({ offset: .68 * t, transform: `translate(${x}px,${y}px)` });
        }

        const crop = `inset(0 ${Math.max(0,dest.width-source.width-15)}px ${Math.max(0,dest.height-40)}px 0 round 22px)`;
        for (const i of [0, 10]) {
            Object.assign(frames[i], { color:'#141414', backgroundColor:'transparent', clipPath:crop });
        }
        Object.assign(frames[21], { color:'white', backgroundColor:'var(--blue)', clipPath:'inset(0 round 22px)' });

        // Each change of direction loses energy. Keep the text at its natural size.
        const settle = 'cubic-bezier(.4,0,.55,1)';
        frames[32].easing = settle;
        frames.push(
            { offset:.82, transform:`translate(0,${bounce * .32}px)`, easing:settle },
            { offset:.93, transform:`translate(0,${-bounce * .09}px)`, easing:settle },
            { transform:'translate(0,0)' },
        );
        const move = flight.animate(frames, { duration:350, easing:'linear' });
        bubble.style.opacity = '0';
        composer.classList.add('sending');
        currentFlight = move;
        const finish = () => {
            flight.remove();
            bubble.style.opacity = '';
            if (currentFlight === move) {
                currentFlight = null;
                composer.classList.remove('sending');
            }
        };
        move.finished.then(finish, finish);
        return move;
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (!window.Echo) return;
        window.Echo.private('messages.' + me).listen('MessageSent', event => receive(event.message));
        if (!active) return;
        peer = window.Echo.private('typing.' + Math.min(me, active) + '.' + Math.max(me, active));
        peer.listenForWhisper('typing', state => {
            if (Number(state?.sender) !== active || active === me) return;
            if (!state.active || document.hidden) return hideTyping();
            const atBottom = thread.scrollHeight - thread.clientHeight - thread.scrollTop < 80;
            typing.hidden = false;
            if (atBottom) scrollDown();
            clearTimeout(typingTimer);
            typingTimer = setTimeout(hideTyping, 2200);
        });
    });

    if (!composer) return;
    scrollDown();
    input.onblur = stopTyping;
    window.addEventListener('pagehide', () => { hideTyping(); stopTyping(); });
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) { hideTyping(); stopTyping(); }
        else acknowledge();
    });
    document.querySelector('#latest').onclick = () => { scrollDown(); menu.open = false; };
    document.addEventListener('click', event => { if (!menu.contains(event.target)) menu.open = false; });
    document.addEventListener('keydown', event => { if (event.key === 'Escape') menu.open = false; });

    const emoji = document.querySelector('#emoji');
    emoji.addEventListener('beforetoggle', () => {
        const box = composer.getBoundingClientRect();
        emoji.style.left = box.left + 'px';
        emoji.style.bottom = (innerHeight - box.top + 6) + 'px';
    });
    emoji.onclick = event => {
        const button = event.target.closest('button');
        if (!button) return;
        input.setRangeText(button.textContent, input.selectionStart, input.selectionEnd, 'end');
        emoji.hidePopover();
        input.focus();
    };
    input.oninput = () => {
        if (!input.value.trim()) return stopTyping();
        if (peer?.subscription?.subscribed && Date.now() - lastWhisper > 900) {
            peer.whisper('typing', { sender:me, active:true });
            lastWhisper = Date.now();
        }
    };

    const send = composer.querySelector('[type=submit]');
    const error = document.querySelector('#send-error');
    let sentTimer;
    composer.onsubmit = async event => {
        event.preventDefault();
        const draft = input.value;
        if (!draft.trim() || send.disabled) return;
        stopTyping();
        send.disabled = true;
        send.classList.remove('sent');
        error.hidden = true;
        const body = new FormData(composer);
        const source = input.getBoundingClientRect();
        input.value = '';
        input.focus({ preventScroll:true });
        const bubble = appendBubble(draft.trim(), true, timeOf({ created_at:Date.now() }) + ' …');
        scrollDown();
        const flight = flyFromInput(bubble, source);
        try {
            const response = await fetch(composer.action, { method:'POST', headers, body });
            if (!response.ok) throw new Error('Message not confirmed');
            const message = await response.json();
            bubble.dataset.message = message.id;
            bubble.querySelector('time').textContent = timeOf(message) + ' ✓';
            updateContact(message, true);
            send.classList.add('sent');
            clearTimeout(sentTimer);
            sentTimer = setTimeout(() => send.classList.remove('sent'), 1100);
        } catch {
            flight?.cancel();
            bubble.remove();
            input.value = input.value ? draft + ' ' + input.value : draft;
            const day = thread.querySelector('.day');
            if (day && !thread.querySelector('.bubble')) {
                day.id = 'start';
                day.className = 'hint';
                day.textContent = 'Send a message to start the conversation.';
            }
            error.hidden = false;
        } finally {
            send.disabled = false;
        }
    };
})();

// On phones the virtual keyboard can shrink the visible area without changing 100dvh.
(() => {
    const viewport = window.visualViewport;
    const composer = document.querySelector('#composer');
    if (!viewport || !composer) return;
    function fitChat() {
        const keyboard = innerWidth <= 820 && viewport.scale === 1 && innerHeight - viewport.height > 100;
        const thread = document.querySelector('#thread');
        const pinned = thread.scrollHeight - thread.clientHeight - thread.scrollTop < 70;
        document.body.classList.toggle('keyboard-open', keyboard);
        if (keyboard) document.body.style.setProperty('--chat-height', viewport.height + 'px');
        else document.body.style.removeProperty('--chat-height');
        if (pinned) thread.scrollTop = thread.scrollHeight;
    }
    viewport.addEventListener('resize', fitChat);
})();
