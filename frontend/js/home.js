let currentPage = 1;
let mediaItems = [];
let activeIndex = 0;
let searchQuery = '';
let typeFilter = '';

function makePlaceholder(media) {
    const wrap = document.createDocumentFragment();
    const initial = document.createElement('span');
    initial.className = 'deck-initial';
    initial.textContent = (media.title || 'F').trim().charAt(0).toUpperCase();
    const title = document.createElement('span');
    title.className = 'deck-ph-title';
    title.textContent = media.title || 'Tanpa judul';
    wrap.append(initial, title);
    return wrap;
}

function makeMediaCard(media, index) {
    const card = document.createElement('article');
    card.className = 'media-card deck-card no-anim';
    card.dataset.index = String(index);

    const frame = document.createElement('div');
    frame.className = 'deck-frame';
    if (media.thumbnail_url) {
        const img = document.createElement('img');
        img.src = media.thumbnail_url;
        img.alt = `Cover ${media.title}`;
        img.loading = 'lazy';
        img.onerror = () => { img.remove(); frame.classList.add('no-img'); frame.append(makePlaceholder(media)); };
        frame.appendChild(img);
    } else {
        frame.classList.add('no-img');
        frame.append(makePlaceholder(media));
    }

    const label = document.createElement('span');
    label.className = 'deck-label';
    label.textContent = `FlipPlay_${String(media.id).padStart(2, '0')}`;

    const body = document.createElement('div');
    body.className = 'card-body';
    const type = document.createElement('span');
    type.className = 'tag';
    type.textContent = media.type || 'media';
    const title = document.createElement('h3');
    title.textContent = media.title;
    const meta = document.createElement('p');
    meta.className = 'meta';
    meta.textContent = `${media.genre || '-'}${media.release_year ? ` • ${media.release_year}` : ''}`;
    const description = document.createElement('p');
    description.className = 'desc';
    description.textContent = media.description || 'Belum ada deskripsi.';
    body.append(type, title, meta, description);

    const actions = document.createElement('div');
    actions.className = 'card-actions';
    if (media.stream_url) {
        const watch = document.createElement('button');
        watch.type = 'button';
        watch.className = 'button watch-btn';
        watch.textContent = media.stream_type === 'audio' ? '▶ Putar' : '▶ Tonton';
        watch.addEventListener('click', (event) => {
            event.stopPropagation();
            openPlayer(media);
        });
        actions.appendChild(watch);
    }
    const detail = document.createElement('a');
    detail.className = 'button button-outline watch-btn';
    detail.href = `detail.html?id=${encodeURIComponent(media.id)}`;
    detail.textContent = 'Detail';
    detail.addEventListener('click', (event) => event.stopPropagation());
    actions.appendChild(detail);
    body.appendChild(actions);

    card.append(frame, label, body);
    card.addEventListener('click', () => {
        if (index === activeIndex) {
            window.location.href = `detail.html?id=${encodeURIComponent(media.id)}`;
        } else {
            setActive(index);
        }
    });
    return card;
}

function layoutDeck() {
    const cards = [...document.querySelectorAll('#media-list .deck-card')];
    cards.forEach((card, i) => {
        const offset = i - activeIndex;
        const abs = Math.abs(offset);
        const visible = abs <= 2;
        card.classList.toggle('is-active', offset === 0);
        card.style.zIndex = String(10 - abs);
        card.style.opacity = visible ? '1' : '0';
        card.style.pointerEvents = visible ? 'auto' : 'none';
        card.style.transform = `translate(-50%, -50%) translateX(${offset * 46}%) scale(${1 - abs * 0.15})`;
    });
    const many = cards.length > 1;
    document.getElementById('deck-prev')?.classList.toggle('hidden', !many);
    document.getElementById('deck-next')?.classList.toggle('hidden', !many);
}

function setActive(index) {
    const total = mediaItems.length;
    if (!total) return;
    activeIndex = ((index % total) + total) % total;
    layoutDeck();
}

async function getMedia(page = 1) {
    currentPage = page;
    const status = document.getElementById('status-message');
    const list = document.getElementById('media-list');
    const pagination = document.getElementById('pagination');
    status.textContent = 'Memuat konten...';
    list.replaceChildren();
    pagination.replaceChildren();

    const params = new URLSearchParams({ page: String(page) });
    if (searchQuery) params.set('search', searchQuery);
    if (typeFilter) params.set('type', typeFilter);

    try {
        const result = await apiFetch(`/media?${params.toString()}`);
        const items = getResourceData(result) || [];
        mediaItems = items;
        activeIndex = 0;
        const filtered = Boolean(searchQuery || typeFilter);
        status.textContent = items.length ? '' : (filtered ? 'Konten tidak ditemukan untuk pencarian itu.' : 'Belum ada konten yang tersedia.');
        items.forEach((item, index) => list.appendChild(makeMediaCard(item, index)));
        layoutDeck();
        requestAnimationFrame(() => requestAnimationFrame(() => {
            list.querySelectorAll('.deck-card').forEach((card) => card.classList.remove('no-anim'));
        }));
        const meta = result.meta;
        if (meta) {
            if (meta.current_page > 1) {
                const prev = document.createElement('button');
                prev.className = 'button button-outline';
                prev.textContent = '← Sebelumnya';
                prev.addEventListener('click', () => getMedia(meta.current_page - 1));
                pagination.appendChild(prev);
            }
            if (meta.current_page < meta.last_page) {
                const next = document.createElement('button');
                next.className = 'button button-outline';
                next.textContent = 'Berikutnya →';
                next.addEventListener('click', () => getMedia(meta.current_page + 1));
                pagination.appendChild(next);
            }
        }
    } catch (error) {
        mediaItems = [];
        status.textContent = `Gagal memuat konten: ${error.message}`;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const loggedIn = isLoggedIn();
    document.getElementById('catalog-search')?.classList.toggle('hidden', !loggedIn);
    document.getElementById('catalog-lock')?.classList.toggle('hidden', loggedIn);

    getMedia();
    document.getElementById('refresh-button')?.addEventListener('click', () => getMedia(currentPage));

    document.getElementById('search-form')?.addEventListener('submit', (event) => {
        event.preventDefault();
        searchQuery = document.getElementById('search-input').value.trim();
        getMedia(1);
    });
    document.querySelectorAll('.filter-chips .chip').forEach((chip) => {
        chip.addEventListener('click', () => {
            typeFilter = chip.dataset.type || '';
            document.querySelectorAll('.filter-chips .chip').forEach((c) => c.classList.toggle('is-active', c === chip));
            getMedia(1);
        });
    });

    document.getElementById('deck-prev')?.addEventListener('click', () => setActive(activeIndex - 1));
    document.getElementById('deck-next')?.addEventListener('click', () => setActive(activeIndex + 1));
    document.addEventListener('keydown', (event) => {
        const modal = document.getElementById('player-modal');
        if (modal && !modal.classList.contains('hidden')) return;
        const tag = document.activeElement ? document.activeElement.tagName : '';
        if (['INPUT', 'TEXTAREA', 'SELECT'].includes(tag)) return;
        if (event.key === 'ArrowLeft') setActive(activeIndex - 1);
        if (event.key === 'ArrowRight') setActive(activeIndex + 1);
    });

    const word = document.getElementById('hero-word');
    if (word) word.classList.add('is-playing');
    document.getElementById('replay-button')?.addEventListener('click', () => {
        if (!word) return;
        word.classList.remove('is-playing');
        void word.offsetWidth;
        word.classList.add('is-playing');
    });
});
