/*
 * Galeri foto kamar di halaman publik. Tanpa JavaScript, tiap foto tetap bisa dibuka lewat tautannya.
 * Setelah mengubah file ini, jalankan: php artisan filament:assets
 */
const viewer = document.querySelector('.viewer');

if (viewer) {
    const track = viewer.querySelector('.viewer-track');
    const thumbs = viewer.querySelector('.viewer-thumbs');
    const status = viewer.querySelector('.viewer-status');
    const previous = viewer.querySelector('[data-step="-1"]');
    const next = viewer.querySelector('[data-step="1"]');
    let room = '';
    let current = 0;

    const image = (url, alt) => Object.assign(new Image(), { src: url, alt });

    const markCurrent = (index) => {
        current = index;
        status.textContent = `Room ${room}, photo ${index + 1} of ${track.children.length}`;
        previous.disabled = index === 0;
        next.disabled = index === track.children.length - 1;

        [...thumbs.children].forEach((thumb, position) => {
            thumb.toggleAttribute('aria-current', position === index);
        });
        // Bukan scrollIntoView: itu bisa ikut menggeser foto besarnya.
        const thumb = thumbs.children[index];
        thumbs.scrollLeft = thumb.offsetLeft - (thumbs.clientWidth - thumb.offsetWidth) / 2;
    };

    const show = (index, behavior = 'auto') => {
        const target = Math.max(0, Math.min(index, track.children.length - 1));

        track.scrollTo({ left: target * track.clientWidth, behavior });
        markCurrent(target);
    };

    const open = (gallery, index) => {
        const urls = [...gallery.querySelectorAll('a')].map((link) => link.href);
        room = gallery.dataset.room;

        track.replaceChildren(...urls.map((url, position) => {
            const slide = document.createElement('div');
            slide.append(image(url, `Room ${room}, photo ${position + 1} of ${urls.length}`));

            return slide;
        }));
        thumbs.replaceChildren(...urls.map((url, position) => {
            const button = Object.assign(document.createElement('button'), { type: 'button' });
            button.setAttribute('aria-label', `Show photo ${position + 1}`);
            button.append(image(`${url}?thumb=1`, ''));
            button.addEventListener('click', () => show(position));

            return button;
        }));
        viewer.classList.toggle('is-single', urls.length === 1);

        viewer.showModal();
        show(index);
    };

    document.querySelectorAll('.gallery').forEach((gallery) => {
        gallery.addEventListener('click', (event) => {
            const link = event.target.closest('a');

            // Ctrl/Cmd + klik tetap membuka foto di tab baru.
            if (! link || event.ctrlKey || event.metaKey || event.shiftKey) {
                return;
            }

            event.preventDefault();
            open(gallery, [...gallery.querySelectorAll('a')].indexOf(link));
        });
    });

    // Geser dengan jari memakai scroll bawaan browser; di sini hanya nomor fotonya yang diikuti.
    track.addEventListener('scrollend', () => markCurrent(Math.round(track.scrollLeft / track.clientWidth)));
    window.addEventListener('resize', () => viewer.open && show(current));

    viewer.addEventListener('keydown', (event) => {
        const step = { ArrowLeft: -1, ArrowRight: 1 }[event.key];

        if (step) {
            event.preventDefault();
            show(current + step);
        }
    });

    viewer.addEventListener('click', (event) => {
        const button = event.target.closest('button');

        if (button?.dataset.step) {
            const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
            show(current + Number(button.dataset.step), calm ? 'auto' : 'smooth');
        } else if (button?.hasAttribute('data-close') || event.target.parentElement === track) {
            // Klik di luar foto juga menutup galeri.
            viewer.close();
        }
    });
}
