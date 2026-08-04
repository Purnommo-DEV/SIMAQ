import { SimaqAlert } from './alert';
import { SimaqForm } from './form';

const statusMessages = {
    401: 'Sesi login tidak valid.',
    403: 'Anda tidak memiliki akses untuk aksi ini.',
    404: 'Data tidak ditemukan.',
    419: 'Sesi Anda telah berakhir. Silakan masuk kembali.',
    422: 'Periksa kembali isian form.',
    500: 'Terjadi kesalahan pada server.',
};

let sessionRecoveryShown = false;

function sessionLoginUrl() {
    return document.head.querySelector('meta[name="login-url"]')?.content || '/login';
}

function showSessionRecovery() {
    if (sessionRecoveryShown || /\/login\/?$/i.test(window.location.pathname)) {
        return;
    }

    sessionRecoveryShown = true;
    window.SimaqFoundation?.resetTransientUi?.();

    const redirectToLogin = () => {
        window.location.assign(sessionLoginUrl());
    };

    if (! window.Swal?.fire) {
        redirectToLogin();
        return;
    }

    window.Swal.fire({
        icon: 'warning',
        title: 'Sesi Anda telah berakhir.',
        text: 'Silakan masuk kembali.',
        confirmButtonText: 'Masuk Lagi',
        allowOutsideClick: false,
        allowEscapeKey: false,
        customClass: {
            confirmButton: 'simaq-session-recovery-button',
        },
    }).then(redirectToLogin);
}

window.addEventListener('simaq:session-expired', showSessionRecovery);

$(document)
    .off('ajaxError.simaqSession')
    .on('ajaxError.simaqSession', function (_event, xhr) {
        if (xhr?.status === 419) {
            showSessionRecovery();
        }
    });

function request(options) {
    const settings = {
        method: 'GET',
        data: {},
        notify: true,
        ...options,
    };

    return $.ajax({
        url: settings.url,
        method: settings.method,
        data: settings.data,
        processData: settings.processData ?? !(settings.data instanceof FormData),
        contentType: settings.contentType ?? (settings.data instanceof FormData ? false : undefined),
        dataType: settings.dataType ?? 'json',
    }).done((response) => {
        if (settings.notify && response?.message) {
            SimaqAlert.success(response.message);
        }

        settings.onSuccess?.(response);
    }).fail((xhr) => {
        handleError(xhr, settings);
    }).always(() => {
        settings.onFinish?.();
    });
}

function handleError(xhr, settings = {}) {
    if (xhr.status === 419) {
        showSessionRecovery();
        settings.onError?.(xhr);
        return;
    }

    if (xhr.status === 422 && xhr.responseJSON?.errors) {
        if (settings.form) {
            SimaqForm.showErrors(settings.form, xhr.responseJSON.errors);
        }

        if (settings.notify !== false) {
            SimaqAlert.error(xhr.responseJSON.message || statusMessages[422]);
        }

        settings.onError?.(xhr);
        return;
    }

    const message = xhr.responseJSON?.message || statusMessages[xhr.status] || 'Terjadi kesalahan.';

    if (settings.notify !== false) {
        SimaqAlert.error(message);
    }

    settings.onError?.(xhr);
}

export const SimaqAjax = {
    request,
    handleError,
};
