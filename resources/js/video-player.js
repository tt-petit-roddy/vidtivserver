const modal = document.getElementById('video-modal');

if (modal) {
    const video = modal.querySelector('video');
    const error = modal.querySelector('[role="alert"]');
    let hls = null;
    let current = null;

    const fail = () => error.classList.remove('d-none');
    const play = () => video.play().catch(() => {}); // the controls remain if autoplay is blocked

    video.addEventListener('error', () => current && fail());

    modal.addEventListener('show.bs.modal', async ({ relatedTarget }) => {
        const { stream, title } = relatedTarget.dataset;
        const request = (current = {});
        modal.querySelector('.modal-title').textContent = title;
        error.classList.add('d-none');

        try {
            const { default: Hls } = await import('hls.js');
            if (request !== current) return; // closed while loading

            if (Hls.isSupported()) {
                hls = new Hls();
                hls.on(Hls.Events.ERROR, (event, data) => data.fatal && fail());
                hls.on(Hls.Events.MANIFEST_PARSED, play);
                hls.loadSource(stream);
                hls.attachMedia(video);
            } else {
                video.src = stream;
                play();
            }
        } catch {
            fail();
        }
    });

    modal.addEventListener('hidden.bs.modal', () => {
        current = null;
        hls?.destroy();
        hls = null;
        video.pause();
        video.removeAttribute('src');
        video.load();
    });
}
