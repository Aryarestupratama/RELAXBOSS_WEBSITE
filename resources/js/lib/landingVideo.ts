/** Video pengenalan di Beranda: tombol putar besar, kontrol bawaan muncul setelah diputar. Tanpa JS, kontrol bawaan tetap ada. */
export function initLandingVideo(): void {
    const wrapper = document.querySelector<HTMLElement>('[data-video]');
    const video = wrapper?.querySelector('video');
    const button = wrapper?.querySelector<HTMLButtonElement>('[data-video-play]');
    if (!video || !button) return;

    video.controls = false;
    button.hidden = false;
    button.addEventListener('click', () => {
        video.controls = true;
        button.hidden = true;
        video.focus();
        void video.play().catch(() => (button.hidden = false));
    });
}
