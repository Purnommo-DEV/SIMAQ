import { SimaqAlert } from './alert';
import { SimaqForm } from './form';

const statusMessages = {
    401: 'Sesi login tidak valid.',
    403: 'Anda tidak memiliki akses untuk aksi ini.',
    404: 'Data tidak ditemukan.',
    419: 'Sesi halaman kedaluwarsa. Muat ulang halaman.',
    422: 'Periksa kembali isian form.',
    500: 'Terjadi kesalahan pada server.',
};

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
