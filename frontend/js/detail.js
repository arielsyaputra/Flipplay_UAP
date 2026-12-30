const detailParams = new URLSearchParams(window.location.search);
const detailMediaId = detailParams.get('id');
let detailMedia = null;
let shareFeedbackTimer = null;

function makeDetailPlaceholder(media) {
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

function updateLikeUi(liked, count) {
    const button = document.getElementById('like-button');
    const counter = document.getElementById('like-count');
    if (!button || !counter) return;
    button.classList.toggle('is-liked', liked);
    button.setAttribute('aria-pressed', liked ? 'true' : 'false');
    button.textContent = liked ? '♥ Disukai' : '♥ Suka';
    counter.textContent = `${count} suka`;
}

function showShareFeedback(message) {
    const element = document.getElementById('share-feedback');
    if (!element) return;
    element.textContent = message;
    clearTimeout(shareFeedbackTimer);
    shareFeedbackTimer = setTimeout(() => { element.textContent = ''; }, 2600);
}

async function copyText(text) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch (_) {
            // lanjut ke fallback execCommand
        }
    }
    try {
        const area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        const ok = document.execCommand('copy');
        area.remove();
        return ok;
    } catch (_) {
        return false;
    }
}

function renderDetail(media) {
    detailMedia = media;
    document.title = `${media.title} - FlipPlay`;
    document.getElementById('detail-crumb').textContent = media.title;

    const frame = document.getElementById('detail-frame');
    frame.classList.remove('no-img');
    frame.replaceChildren();
    if (media.thumbnail_url) {
        const img = document.createElement('img');
        img.src = media.thumbnail_url;
        img.alt = `Cover ${media.title}`;
        img.onerror = () => { img.remove(); frame.classList.add('no-img'); frame.append(makeDetailPlaceholder(media)); };
        frame.appendChild(img);
    } else {
        frame.classList.add('no-img');
        frame.append(makeDetailPlaceholder(media));
    }

    document.getElementById('detail-title').textContent = media.title;
    document.getElementById('detail-meta').textContent = [media.type, media.genre, media.release_year].filter(Boolean).join(' • ');
    document.getElementById('detail-desc').textContent = media.description || 'Belum ada deskripsi.';
    updateLikeUi(Boolean(media.is_liked), Number(media.likes_count || 0));

    const watch = document.getElementById('watch-button');
    if (media.stream_url) {
        watch.classList.remove('hidden');
        watch.textContent = media.stream_type === 'audio' ? '▶ Putar' : '▶ Tonton';
    } else {
        watch.classList.add('hidden');
    }

    document.getElementById('detail-status').classList.add('hidden');
    document.getElementById('detail-content').classList.remove('hidden');
}

async function loadDetail() {
    const status = document.getElementById('detail-status');
    const content = document.getElementById('detail-content');
    if (!detailMediaId) {
        status.textContent = 'Konten tidak ditemukan. Kembali ke katalog.';
        return;
    }
    try {
        const result = await apiFetch(`/media/${encodeURIComponent(detailMediaId)}`);
        const media = getResourceData(result);
        if (!media || !media.id) throw new Error('Konten tidak ditemukan.');
        renderDetail(media);
    } catch (error) {
        content.classList.add('hidden');
        status.textContent = error.status === 404 || error.message === 'Konten tidak ditemukan.'
            ? 'Konten tidak ditemukan. Kembali ke katalog.'
            : `Gagal memuat konten: ${error.message}`;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    loadDetail();

    document.getElementById('like-button')?.addEventListener('click', async () => {
        if (!detailMedia) return;
        if (!isLoggedIn()) {
            sessionStorage.setItem('flashMessage', 'Silakan login dulu untuk menyukai konten.');
            window.location.href = 'login.html';
            return;
        }
        const button = document.getElementById('like-button');
        button.disabled = true;
        try {
            const result = await apiFetch(`/media/${detailMedia.id}/like`, { method: 'POST' });
            const data = getResourceData(result) || {};
            detailMedia.is_liked = Boolean(data.liked);
            detailMedia.likes_count = Number(data.likes_count || 0);
            updateLikeUi(detailMedia.is_liked, detailMedia.likes_count);
        } catch (error) {
            if (error.status !== 401) showShareFeedback(error.message);
        } finally {
            button.disabled = false;
        }
    });

    document.getElementById('share-button')?.addEventListener('click', async () => {
        const url = window.location.href;
        const title = detailMedia ? `${detailMedia.title} — FlipPlay` : 'FlipPlay';
        const nativeShare = typeof navigator.share === 'function' && window.matchMedia('(pointer: coarse)').matches;
        if (nativeShare) {
            try {
                await navigator.share({ title, text: title, url });
                showShareFeedback('Link dibagikan.');
                return;
            } catch (error) {
                if (error && error.name === 'AbortError') return;
            }
        }
        const copied = await copyText(url);
        showShareFeedback(copied ? 'Link disalin ke clipboard!' : 'Gagal menyalin link.');
    });

    document.getElementById('watch-button')?.addEventListener('click', () => {
        if (detailMedia) openPlayer(detailMedia);
    });
});
