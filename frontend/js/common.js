function isLoggedIn() {
    return Boolean(localStorage.getItem('token'));
}

function updateNavigation() {
    const role = localStorage.getItem('userRole');
    const loggedIn = isLoggedIn();
    const creatorMenu = document.getElementById('creator-menu');
    const loginMenu = document.getElementById('login-menu');
    const registerMenu = document.getElementById('register-menu');
    const logoutButton = document.getElementById('logout-button');
    if (creatorMenu) creatorMenu.classList.toggle('hidden', !(role === 'creator'));
    if (loginMenu) loginMenu.classList.toggle('hidden', loggedIn);
    if (registerMenu) registerMenu.classList.toggle('hidden', loggedIn);
    if (logoutButton) logoutButton.classList.toggle('hidden', !loggedIn);
}

async function logout() {
    try {
        if (localStorage.getItem('token')) await apiFetch('/auth/logout', { method: 'POST' });
    } catch (error) {
        console.warn('Logout API:', error.message);
    } finally {
        localStorage.removeItem('token');
        localStorage.removeItem('userRole');
        localStorage.removeItem('userName');
        window.location.href = 'login.html';
    }
}

function openPlayer(media) {
    if (!isLoggedIn()) {
        sessionStorage.setItem('flashMessage', 'Silakan login dulu untuk menonton konten.');
        window.location.href = 'login.html';
        return;
    }
    if (!media || !media.stream_url) return;

    const modal = document.getElementById('player-modal');
    const stage = document.getElementById('player-stage');
    if (!modal || !stage) return;
    stage.replaceChildren();
    stage.classList.remove('is-audio');

    if (media.stream_type === 'audio') {
        stage.classList.add('is-audio');
        if (media.thumbnail_url) {
            const cover = document.createElement('img');
            cover.className = 'player-cover';
            cover.src = media.thumbnail_url;
            cover.alt = `Cover ${media.title}`;
            stage.appendChild(cover);
        }
        const audio = document.createElement('audio');
        audio.className = 'player-audio';
        audio.controls = true;
        audio.autoplay = true;
        audio.src = media.stream_url;
        stage.appendChild(audio);
    } else if (media.stream_type === 'iframe') {
        const frame = document.createElement('iframe');
        frame.className = 'player-frame';
        frame.src = media.stream_url + (media.stream_url.includes('?') ? '&' : '?') + 'autoplay=1';
        frame.allow = 'autoplay; encrypted-media; fullscreen; picture-in-picture';
        frame.allowFullscreen = true;
        frame.title = `Tonton ${media.title}`;
        stage.appendChild(frame);
    } else if (media.stream_type === 'video') {
        const video = document.createElement('video');
        video.className = 'player-frame';
        video.controls = true;
        video.autoplay = true;
        video.src = media.stream_url;
        stage.appendChild(video);
    } else {
        const note = document.createElement('p');
        note.className = 'muted';
        note.textContent = 'Media untuk konten ini belum tersedia.';
        stage.appendChild(note);
    }

    document.getElementById('player-type').textContent = `${media.type || 'media'}${media.release_year ? ` • ${media.release_year}` : ''}`;
    document.getElementById('player-title').textContent = media.title;
    document.getElementById('player-meta').textContent = media.genre || '';
    modal.classList.remove('hidden');
    document.body.classList.add('modal-open');
}

function closePlayer() {
    const modal = document.getElementById('player-modal');
    if (!modal || modal.classList.contains('hidden')) return;
    document.getElementById('player-stage')?.replaceChildren();
    modal.classList.add('hidden');
    document.body.classList.remove('modal-open');
}

document.addEventListener('DOMContentLoaded', () => {
    updateNavigation();
    const button = document.getElementById('logout-button');
    if (button) button.addEventListener('click', logout);

    const playerModal = document.getElementById('player-modal');
    if (playerModal) {
        document.getElementById('player-close')?.addEventListener('click', closePlayer);
        playerModal.querySelectorAll('[data-close]').forEach((el) => el.addEventListener('click', closePlayer));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') closePlayer();
        });
    }
});
