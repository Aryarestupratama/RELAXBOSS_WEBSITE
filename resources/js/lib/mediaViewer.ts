/** Penampil foto (galeri) dan video di halaman Tentang. Dipicu elemen `data-media`; tanpa elemen itu tidak berjalan. */
export function initMediaViewer(): void {
    const dialog = document.querySelector<HTMLDialogElement>('[data-viewer]');
    if (!dialog) return;

    const get = <T extends HTMLElement>(name: string): T => dialog.querySelector<T>(`[data-${name}]`)!;
    const image = get<HTMLImageElement>('viewer-image');
    const player = get('viewer-player');
    const video = get<HTMLVideoElement>('viewer-video');
    const seek = get<HTMLInputElement>('viewer-seek');
    const nav = get('viewer-nav');
    const play = get('viewer-play');
    const mute = get('viewer-mute');

    let images: string[] = [];
    let index = 0;
    let title = '';

    const show = (next: number): void => {
        index = (next + images.length) % images.length;
        image.src = images[index];
        image.alt = title;
        get('viewer-count').textContent = `${index + 1} / ${images.length}`;
    };
    const clock = (seconds: number): string => {
        const s = Number.isFinite(seconds) ? Math.round(seconds) : 0;
        return `${String(Math.floor(s / 60)).padStart(2, '0')}:${String(s % 60).padStart(2, '0')}`;
    };
    const sync = (): void => {
        get('icon-play').hidden = !video.paused;
        get('icon-pause').hidden = video.paused;
        play.setAttribute('aria-label', video.paused ? 'Putar' : 'Jeda');
        get('icon-sound').hidden = video.muted;
        get('icon-muted').hidden = !video.muted;
        mute.setAttribute('aria-pressed', String(video.muted));
        seek.value = String(video.duration ? (video.currentTime / video.duration) * 100 : 0);
        get('viewer-time').textContent = `${clock(video.currentTime)} / ${clock(video.duration)}`;
    };
    const toggle = (): void => {
        if (video.paused) void video.play().catch(sync);
        else video.pause();
    };

    document.querySelectorAll<HTMLElement>('[data-media]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const media = JSON.parse(trigger.dataset.media!) as { images?: string[]; video?: string; poster?: string };
            title = trigger.dataset.mediaTitle ?? '';
            images = media.images ?? [];
            get('viewer-title').textContent = title;
            get('viewer-date').textContent = trigger.dataset.mediaDate ?? '';
            image.hidden = images.length === 0;
            player.hidden = !media.video;
            nav.hidden = images.length < 2;
            dialog.showModal();
            if (images.length > 0) show(0);
            if (media.video) {
                video.poster = media.poster ?? '';
                video.src = media.video;
                sync();
                void video.play().catch(sync);
            }
        });
    });

    ['play', 'pause', 'timeupdate', 'loadedmetadata', 'volumechange'].forEach((type) => video.addEventListener(type, sync));
    video.addEventListener('click', toggle);
    play.addEventListener('click', toggle);
    mute.addEventListener('click', () => (video.muted = !video.muted));
    seek.addEventListener('input', () => {
        if (video.duration) video.currentTime = (Number(seek.value) / 100) * video.duration;
    });
    get('viewer-full').addEventListener('click', () => {
        // iPhone tidak mendukung requestFullscreen, hanya pemutar bawaannya.
        const ios = video as HTMLVideoElement & { webkitEnterFullscreen?: () => void };
        if (video.requestFullscreen) void video.requestFullscreen();
        else ios.webkitEnterFullscreen?.();
    });

    get('viewer-prev').addEventListener('click', () => show(index - 1));
    get('viewer-next').addEventListener('click', () => show(index + 1));
    dialog.addEventListener('keydown', (event) => {
        if (images.length < 2) return;
        if (event.key === 'ArrowLeft') show(index - 1);
        if (event.key === 'ArrowRight') show(index + 1);
    });
    get('viewer-close').addEventListener('click', () => dialog.close());
    // Ketukan di area gelap (di luar isi) menutup.
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => {
        video.pause();
        video.removeAttribute('src');
        video.load();
        image.removeAttribute('src');
    });
}
