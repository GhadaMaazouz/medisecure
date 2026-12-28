/**
 * Medisecure — Scripts de sécurité Frontend (sans JS inline, compatible CSP stricte).
 * - Confirmations d'actions sensibles via attribut data-confirm
 * - Aperçu sécurisé des images uploadées via attribut data-image-preview
 */
(function () {
    'use strict';

    var ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    var MAX_IMAGE_BYTES = 2 * 1024 * 1024; // 2 Mo
    var activeObjectUrl = null;

    function revokePreviewUrl() {
        if (activeObjectUrl) {
            URL.revokeObjectURL(activeObjectUrl);
            activeObjectUrl = null;
        }
    }

    function showPreviewError(errorEl, message) {
        if (!errorEl) {
            return;
        }
        errorEl.textContent = message;
        errorEl.classList.remove('d-none');
    }

    function clearPreviewError(errorEl) {
        if (!errorEl) {
            return;
        }
        errorEl.textContent = '';
        errorEl.classList.add('d-none');
    }

    function initConfirmForms() {
        document.addEventListener('submit', function (event) {
            var form = event.target;
            if (!(form instanceof HTMLFormElement)) {
                return;
            }
            var message = form.getAttribute('data-confirm');
            if (!message) {
                return;
            }
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    }

    function initImagePreviews() {
        var inputs = document.querySelectorAll('input[type="file"][data-image-preview]');
        inputs.forEach(function (input) {
            input.addEventListener('change', function () {
                var targetId = input.getAttribute('data-image-preview');
                var preview = targetId ? document.getElementById(targetId) : null;
                var errorId = input.getAttribute('data-image-error');
                var errorEl = errorId ? document.getElementById(errorId) : null;

                revokePreviewUrl();
                clearPreviewError(errorEl);

                if (!preview) {
                    return;
                }

                var file = input.files && input.files[0];
                if (!file) {
                    preview.removeAttribute('src');
                    preview.classList.add('d-none');
                    return;
                }

                if (ALLOWED_IMAGE_TYPES.indexOf(file.type) === -1) {
                    preview.removeAttribute('src');
                    preview.classList.add('d-none');
                    input.value = '';
                    showPreviewError(errorEl, 'Format non autorisé. Utilisez uniquement JPG, PNG ou WebP.');
                    return;
                }

                if (file.size > MAX_IMAGE_BYTES) {
                    preview.removeAttribute('src');
                    preview.classList.add('d-none');
                    input.value = '';
                    showPreviewError(errorEl, 'L\'image ne doit pas dépasser 2 Mo.');
                    return;
                }

                activeObjectUrl = URL.createObjectURL(file);
                preview.src = activeObjectUrl;
                preview.classList.remove('d-none');
            });
        });

        window.addEventListener('beforeunload', revokePreviewUrl);
    }

    document.addEventListener('DOMContentLoaded', function () {
        initConfirmForms();
        initImagePreviews();
    });
})();
