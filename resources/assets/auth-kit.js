import { Passkeys } from './vendor/laravel-passkeys/index.js';

const byAttr = (name, root = document) => root.querySelector(`[${name}]`);

function safeNavigate(url) {
    if (typeof url !== 'string' || url === '') {
        return false;
    }

    try {
        const target = new URL(url, window.location.origin);

        if (target.origin !== window.location.origin) {
            return false;
        }

        window.location.assign(target.toString());

        return true;
    } catch {
        return false;
    }
}

function passkeyErrorMessage(error) {
    if (!error) {
        return 'Something went wrong. Please try again.';
    }

    if (error.name === 'UserCancelledError') {
        return 'The passkey prompt was cancelled.';
    }

    if (error.name === 'NotSupportedError') {
        return 'This browser does not support passkeys.';
    }

    if (error.name === 'InvalidDomainError') {
        return 'Passkeys cannot be used from this domain. Check APP_URL; for development use localhost.';
    }

    if (error.name === 'PasskeyExistsError') {
        return 'This device is already registered as a passkey.';
    }

    if (error.name === 'ServerError' && error.status === 419) {
        return 'Your session expired. Reload the page and try again.';
    }

    if (error.name === 'ServerError' && error.status === 423) {
        return 'Please confirm your password before continuing.';
    }

    return error.message || 'Something went wrong. Please try again.';
}

function showError(element, message) {
    if (!element) {
        return;
    }

    element.textContent = message;
    element.hidden = message === '';
}

function setBusy(button, busy, busyLabel) {
    if (!button) {
        return;
    }

    if (busy) {
        button.dataset.authkitLabel = button.textContent;
        button.textContent = busyLabel;
        button.disabled = true;
    } else {
        if (button.dataset.authkitLabel) {
            button.textContent = button.dataset.authkitLabel;
        }
        button.disabled = false;
    }
}

function handlePasskeyError(error, errorElement, confirmUrl = null) {
    if (error && error.name === 'UnexpectedResponseError' && error.redirected && safeNavigate(error.url)) {
        return;
    }

    if (error && error.name === 'ServerError' && error.status === 423 && confirmUrl) {
        window.location.assign(confirmUrl);
        return;
    }

    showError(errorElement, passkeyErrorMessage(error));
}

function initPasskeyLogin() {
    const container = byAttr('data-authkit-passkey-login');

    if (!container) {
        return;
    }

    const button = byAttr('data-authkit-passkey-login-button', container);
    const errorElement = byAttr('data-authkit-passkey-error', container);
    const routes = {
        options: container.dataset.optionsUrl,
        submit: container.dataset.submitUrl,
    };

    if (!Passkeys.isSupported()) {
        container.hidden = true;
        return;
    }

    const remember = () => {
        const checkbox = container.dataset.rememberSource
            ? document.querySelector(container.dataset.rememberSource)
            : null;

        return checkbox instanceof HTMLInputElement ? checkbox.checked : false;
    };

    if (button) {
        button.addEventListener('click', async () => {
            showError(errorElement, '');
            setBusy(button, true, 'Waiting for your passkey…');

            try {
                const response = await Passkeys.verify({ remember, routes });

                if (response && response.redirect && safeNavigate(response.redirect)) {
                    return;
                }

                window.location.reload();
            } catch (error) {
                handlePasskeyError(error, errorElement);
            } finally {
                setBusy(button, false);
            }
        });
    }

    if (container.dataset.autofill === 'true') {
        Passkeys.autofill({ remember, routes })
            .then((response) => {
                if (response && response.redirect) {
                    safeNavigate(response.redirect);
                }
            })
            .catch((error) => {
                if (!error || (error.name !== 'UserCancelledError' && error.name !== 'NotSupportedError')) {
                    console.warn('Passkey autofill failed', error);
                }
            });
    }
}

function initPasskeyRegistration() {
    const container = byAttr('data-authkit-passkey-register');

    if (!container) {
        return;
    }

    const button = byAttr('data-authkit-passkey-register-button', container);
    const nameInput = byAttr('data-authkit-passkey-name', container);
    const errorElement = byAttr('data-authkit-passkey-error', container);

    if (!button) {
        return;
    }

    if (!Passkeys.isSupported()) {
        button.disabled = true;
        showError(errorElement, 'This browser does not support passkeys.');
        return;
    }

    button.addEventListener('click', async () => {
        const name = nameInput ? nameInput.value.trim() : '';

        if (name === '') {
            showError(errorElement, 'Give this passkey a name first.');
            nameInput?.focus();
            return;
        }

        showError(errorElement, '');
        setBusy(button, true, 'Waiting for your device…');

        try {
            await Passkeys.register({
                name,
                routes: {
                    options: container.dataset.optionsUrl,
                    submit: container.dataset.submitUrl,
                },
            });

            window.location.reload();
        } catch (error) {
            handlePasskeyError(error, errorElement, container.dataset.confirmUrl);
        } finally {
            setBusy(button, false);
        }
    });
}

function initPasskeyConfirmation() {
    const container = byAttr('data-authkit-passkey-confirm');

    if (!container) {
        return;
    }

    const button = byAttr('data-authkit-passkey-confirm-button', container);
    const errorElement = byAttr('data-authkit-passkey-error', container);

    if (!button) {
        return;
    }

    if (!Passkeys.isSupported()) {
        container.hidden = true;
        return;
    }

    button.addEventListener('click', async () => {
        showError(errorElement, '');
        setBusy(button, true, 'Waiting for your passkey…');

        try {
            const response = await Passkeys.verify({
                routes: {
                    options: container.dataset.optionsUrl,
                    submit: container.dataset.submitUrl,
                },
            });

            if (response && response.redirect && safeNavigate(response.redirect)) {
                return;
            }

            window.location.reload();
        } catch (error) {
            handlePasskeyError(error, errorElement);
        } finally {
            setBusy(button, false);
        }
    });
}

function initConfirmForms() {
    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const message = form.dataset.confirm;

        if (message && !window.confirm(message)) {
            event.preventDefault();
        }
    });
}

function init() {
    initPasskeyLogin();
    initPasskeyRegistration();
    initPasskeyConfirmation();
    initConfirmForms();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
