import { Modal } from 'bootstrap';


// Review each rejection before sending the existing POST form.
document.querySelectorAll('[data-rejection-form]').forEach((form) => {
    const modalElement = document.getElementById(form.dataset.confirmModal);
    if (!modalElement) return;
    const confirmButton = modalElement.querySelector('[data-confirm-rejection]');
    const preview = modalElement.querySelector('[data-rejection-notes-preview]');
    const notes = form.elements.namedItem('revision_notes');
    let confirmed = false;
    let submitting = false;

    form.addEventListener('submit', (event) => {
        if (submitting) {
            event.preventDefault();
            return;
        }
        if (!confirmed) {
            event.preventDefault();
            if (!form.reportValidity()) return;
            preview.textContent = notes.value;
            Modal.getOrCreateInstance(modalElement).show();
            return;
        }
        submitting = true;
        confirmButton.disabled = true;
        confirmButton.textContent = 'Memproses...';
        form.querySelectorAll('button[type="submit"]').forEach((button) => { button.disabled = true; });
    });

    confirmButton.addEventListener('click', () => {
        if (submitting || !form.reportValidity()) return;
        confirmed = true;
        form.requestSubmit();
    });
    modalElement.addEventListener('hidden.bs.modal', () => {
        if (!submitting) confirmed = false;
    });
});


// Present missing uploads safely without changing any food or transaction data.
document.querySelectorAll('img[data-food-image]').forEach((image) => {
    const showFallback = () => {
        if (image.dataset.fallbackShown) return;
        image.dataset.fallbackShown = 'true';
        image.hidden = true;
        const placeholder = document.createElement('div');
        placeholder.className = 'food-image-fallback food-placeholder d-flex align-items-center justify-content-center rounded-3 text-center p-3';
        placeholder.setAttribute('role', 'img');
        placeholder.setAttribute('aria-label', 'Foto makanan tidak tersedia');
        placeholder.textContent = 'Foto makanan tidak tersedia';
        image.after(placeholder);
    };
    image.addEventListener('error', showFallback);
    if (image.complete && image.naturalWidth === 0) showFallback();
});

// Non-blocking visual feedback; keep native validation and submit data intact.
document.querySelectorAll('form').forEach((form) => {
    if (form.method.toLowerCase() === 'get' || form.hasAttribute('data-rejection-form')) return;
    form.addEventListener('submit', (event) => {
        if (!event.defaultPrevented) form.setAttribute('aria-busy', 'true');
    });
});
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[aria-busy]').forEach((form) => form.removeAttribute('aria-busy'));
});

// Expose completion of shared UI setup for browser diagnostics.
document.documentElement.dataset.santapUiReady = 'true';

// Require a delivery rate only when the vendor enables delivery.
const deliveryCheckbox = document.getElementById('offers_delivery');
const deliveryRateInput = document.getElementById('delivery_rate_per_km');

if (deliveryCheckbox && deliveryRateInput) {
    const updateDeliveryRateRequirement = () => {
        deliveryRateInput.required = deliveryCheckbox.checked;
    };

    deliveryCheckbox.addEventListener('change', updateDeliveryRateRequirement);
    updateDeliveryRateRequirement();
}