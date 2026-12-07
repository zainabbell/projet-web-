/**
 * HomeCare Shared Vanilla JavaScript
 * Handles navigation toggles, demo autofill, confirmation dialogs, and client-side validation.
 */
(function () {
    'use strict';

    window.HomeCare = window.HomeCare || {};

    window.HomeCare.escapeHtml = function (value) {
        const div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    };

    window.HomeCare.getCsrfToken = function () {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') || '' : '';
    };

    // Public navbar mobile toggle
    const pubToggle = document.getElementById('public-nav-toggle');
    const pubBar = document.getElementById('public-nav-bar');
    if (pubToggle && pubBar) {
        pubToggle.addEventListener('click', function () {
            const expanded = pubBar.classList.toggle('nav-open');
            pubToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        });
    }

    // Dashboard sidebar mobile toggle
    const dashToggle = document.getElementById('dash-menu-toggle');
    const dashSidebar = document.getElementById('dash-sidebar');
    if (dashToggle && dashSidebar) {
        dashToggle.addEventListener('click', function () {
            const open = dashSidebar.classList.toggle('sidebar-open');
            dashToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    // Login demo credential quick-fill
    document.querySelectorAll('[data-demo-email]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const emailInput = document.getElementById('login-email');
            const passInput = document.getElementById('login-password');
            if (emailInput && passInput) {
                emailInput.value = btn.getAttribute('data-demo-email') || '';
                passInput.value = 'HomeCare2026!';
                emailInput.focus();
            }
        });
    });

    // Confirmation prompts on destructive forms
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const message = form.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // Accessible client-side validation complementing server-side Validator
    document.querySelectorAll('form[data-validate-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            // Remove prior JS-generated error messages
            form.querySelectorAll('.js-field-error').forEach(function (el) { el.remove(); });
            form.querySelectorAll('.is-invalid').forEach(function (el) {
                el.classList.remove('is-invalid');
                el.removeAttribute('aria-invalid');
            });

            let firstInvalid = null;
            const fields = form.querySelectorAll('input, select, textarea');

            fields.forEach(function (field) {
                if (field.disabled || field.type === 'hidden') return;
                const val = field.value.trim();
                let msg = '';

                if (field.hasAttribute('required') && val === '') {
                    msg = 'This field is required.';
                } else if (field.type === 'email' && val !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
                    msg = 'Please enter a valid email address.';
                } else if (field.hasAttribute('minlength')) {
                    const min = parseInt(field.getAttribute('minlength') || '0', 10);
                    if (val !== '' && val.length < min) {
                        msg = 'Must be at least ' + min + ' characters.';
                    }
                }

                // Confirm password check
                if (!msg && field.name === 'password_confirm') {
                    const pw = form.querySelector('[name="password"]');
                    if (pw && pw.value !== field.value) {
                        msg = 'Passwords do not match.';
                    }
                }

                if (msg) {
                    field.classList.add('is-invalid');
                    field.setAttribute('aria-invalid', 'true');
                    const err = document.createElement('div');
                    err.className = 'field-error js-field-error';
                    err.setAttribute('role', 'alert');
                    err.textContent = msg;
                    field.insertAdjacentElement('afterend', err);
                    if (!firstInvalid) firstInvalid = field;
                }
            });

            if (firstInvalid) {
                event.preventDefault();
                firstInvalid.focus();
            }
        });
    });
})();
