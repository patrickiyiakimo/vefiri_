import { showToast } from './toast';

const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
const maxFileSize = 4 * 1024 * 1024;

const focusableSelector = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(',');

const csrfToken = () => {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
};

const requestSignature = async (url) => {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
        },
    });
    const payload = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new Error(payload.message ?? 'Unable to prepare the photo upload. Please try again.');
    }

    return payload;
};

const uploadImage = async (signature, file) => {
    const body = new FormData();

    body.append('file', file);
    body.append('api_key', signature.apiKey);
    body.append('timestamp', String(signature.timestamp));
    body.append('public_id', signature.publicId);
    body.append('signature', signature.signature);

    const response = await fetch(signature.url, {
        method: 'POST',
        body,
    });
    const result = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new Error(result.error?.message ?? 'The photo could not be uploaded. Please try again.');
    }

    return result;
};

const setStatus = (element, message) => {
    if (!element) {
        return;
    }

    element.textContent = message;
    element.classList.toggle('hidden', message === '');
};

const clearUploadFields = (form) => {
    form.querySelectorAll('[data-cloudinary-token], [data-cloudinary-version], [data-cloudinary-signature]').forEach((input) => {
        input.value = '';
    });
};

const focusableElements = (container) => {
    return [...container.querySelectorAll(focusableSelector)].filter((element) => {
        return element.offsetParent !== null;
    });
};

export function initProductPhotoInquiry() {
    const modal = document.querySelector('[data-photo-inquiry-modal]');

    if (!modal) {
        return;
    }

    const form = modal.querySelector('[data-photo-inquiry-form]');
    const submitButton = form.querySelector('[data-photo-inquiry-submit]');
    const fileInput = form.querySelector('[data-photo-inquiry-file]');
    const tokenInput = form.querySelector('[data-cloudinary-token]');
    const versionInput = form.querySelector('[data-cloudinary-version]');
    const signatureInput = form.querySelector('[data-cloudinary-signature]');
    const uploadStatus = form.querySelector('[data-cloudinary-inquiry-status]');
    const submitLabel = submitButton.textContent.trim();
    let lastFocusedElement = null;
    let closeTimer = null;

    const clearErrors = () => {
        form.querySelectorAll('[data-photo-inquiry-error]').forEach((element) => {
            element.textContent = '';
            element.classList.add('hidden');
        });

        form.querySelectorAll('[aria-invalid="true"]').forEach((element) => {
            element.setAttribute('aria-invalid', 'false');
        });
    };

    const showErrors = (errors = {}, message = '') => {
        let firstInvalidInput = null;

        const uploadFields = ['image', 'image_token', 'image_version', 'image_signature'];

        Object.entries(errors).forEach(([field, messages]) => {
            const errorElement = form.querySelector(`[data-photo-inquiry-error="${field === 'image_token' || field === 'image_version' || field === 'image_signature' ? 'image' : field}"]`);
            const input = uploadFields.includes(field)
                ? fileInput
                : form.querySelector(`[name="${field}"]`);
            const text = Array.isArray(messages) ? messages[0] : messages;

            if (errorElement) {
                errorElement.textContent = text;
                errorElement.classList.remove('hidden');
            }

            if (input) {
                input.setAttribute('aria-invalid', 'true');
                firstInvalidInput ??= input;
            }
        });

        if (firstInvalidInput) {
            firstInvalidInput.focus({ preventScroll: true });
        } else if (message) {
            const generalError = form.querySelector('[data-photo-inquiry-error="general"]');

            if (generalError) {
                generalError.textContent = message;
                generalError.classList.remove('hidden');
            }
        }
    };

    fileInput.addEventListener('change', () => {
        clearUploadFields(form);
        setStatus(uploadStatus, '');
    });

    const open = () => {
        window.clearTimeout(closeTimer);
        clearErrors();
        clearUploadFields(form);
        setStatus(uploadStatus, '');

        lastFocusedElement = document.activeElement;
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';

        window.requestAnimationFrame(() => {
            modal.dataset.open = 'true';
            fileInput.focus({ preventScroll: true });
        });
    };

    const close = () => {
        delete modal.dataset.open;

        closeTimer = window.setTimeout(() => {
            modal.classList.add('hidden');

            const hasOtherOverlay = document.querySelector('[data-auth-modal][data-open="true"], [data-drawer][data-open="true"]');

            if (!hasOtherOverlay) {
                document.body.style.overflow = '';
            }

            if (lastFocusedElement instanceof HTMLElement) {
                lastFocusedElement.focus({ preventScroll: true });
            }
        }, 300);
    };

    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-photo-inquiry-open]')) {
            event.preventDefault();
            open();

            return;
        }

        if (event.target.closest('[data-photo-inquiry-close]')) {
            event.preventDefault();
            close();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (modal.dataset.open !== 'true') {
            return;
        }

        if (event.key === 'Escape') {
            close();

            return;
        }

        if (event.key !== 'Tab') {
            return;
        }

        const elements = focusableElements(modal);

        if (elements.length === 0) {
            return;
        }

        const first = elements[0];
        const last = elements[elements.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearErrors();

        const file = fileInput.files?.[0];

        if (!file) {
            showErrors({ image: ['Please choose a product photo.'] });

            return;
        }

        if (!allowedTypes.includes(file.type)) {
            showErrors({ image: ['Choose a JPG, PNG or WebP image.'] });

            return;
        }

        if (file.size > maxFileSize) {
            showErrors({ image: ['The photo must be 4MB or smaller.'] });

            return;
        }

        clearUploadFields(form);
        submitButton.disabled = true;
        submitButton.textContent = 'Uploading photo...';

        try {
            setStatus(uploadStatus, 'Uploading photo...');

            const signature = await requestSignature(form.dataset.cloudinarySignatureUrl);
            const result = await uploadImage(signature, file);

            if (result.public_id !== signature.publicId) {
                throw new Error('Cloudinary returned an unexpected photo. Please try again.');
            }

            tokenInput.value = signature.token;
            versionInput.value = String(result.version);
            signatureInput.value = result.signature;

            setStatus(uploadStatus, 'Photo uploaded. Sending...');

            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                },
            });
            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                clearUploadFields(form);
                showErrors(payload.errors ?? {}, payload.message ?? 'Please check the highlighted fields.');

                return;
            }

            form.reset();
            setStatus(uploadStatus, '');
            close();
            showToast(payload.message ?? 'Photo sent. Our team will review it shortly.');
        } catch (error) {
            clearUploadFields(form);
            setStatus(uploadStatus, '');
            showErrors({ image: [error instanceof Error ? error.message : 'Unable to send right now. Please try again.'] });
        } finally {
            submitButton.disabled = false;
            submitButton.textContent = submitLabel;
        }
    });
}
