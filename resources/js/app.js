import './bootstrap';
import '@tabler/core/dist/css/tabler.min.css';
import '@tabler/core/dist/js/tabler.min.js';
import './video-player';

// Refuse oversized files before they are sent.
document.querySelectorAll('input[type="file"][data-max-bytes]').forEach((input) => {
    input.addEventListener('change', () => {
        const tooBig = input.files[0]?.size > Number(input.dataset.maxBytes);
        input.setCustomValidity(tooBig ? 'Le fichier est trop volumineux.' : '');
        input.reportValidity();
    });
});

// Long submissions: show progress and prevent a second send.
document.querySelectorAll('form[data-busy]').forEach((form) => {
    form.addEventListener('submit', () => {
        const button = form.querySelector('[type="submit"]');
        button.disabled = true;
        button.textContent = form.dataset.busy;
    });
});

// Fill the revision form from the clicked video.
document.getElementById('video-revise-modal')?.addEventListener('show.bs.modal', (event) => {
    const video = event.relatedTarget?.dataset;
    if (!video?.action) return; // reopened after an error: keep the submitted values

    const form = event.target.querySelector('form');
    form.action = video.action;
    form.elements.revise_id.value = video.id;
    form.elements.revise_title.value = video.title;
    form.elements.revise_description.value = video.description;
    form.querySelector('.alert')?.remove();
});

// Reopen a form modal that came back with validation errors.
document.querySelectorAll('.modal[data-open]').forEach((modal) => {
    document.querySelector(`[data-bs-target="#${modal.id}"]`)?.click();
});
