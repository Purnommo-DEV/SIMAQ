function toast(type, message) {
    if (!message) {
        return;
    }

    window.toastr?.[type]?.(message);
}

function successPulse(message) {
    if (!message || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    $('[data-simaq-success-burst]').remove();

    const $burst = $(`
        <div data-simaq-success-burst class="simaq-success-burst" role="status" aria-live="polite">
            <span class="simaq-success-burst-icon">✓</span>
            <span class="min-w-0 break-words text-sm font-black"></span>
        </div>
    `);

    $burst.find('span:last').text(message);
    $('body').append($burst);

    window.setTimeout(() => $burst.remove(), 2300);
}

function success(message) {
    toast('success', message);
    successPulse(message);
}

function warning(message) {
    toast('warning', message);
}

function error(message) {
    toast('error', message);
}

function info(message) {
    toast('info', message);
}

function confirmDelete(options = {}) {
    return window.Swal.fire({
        title: options.title || 'Hapus data?',
        text: options.text || 'Data yang dihapus tidak dapat dikembalikan.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#475569',
        confirmButtonText: options.confirmButtonText || 'Hapus',
        cancelButtonText: options.cancelButtonText || 'Batal',
        reverseButtons: true,
    });
}

export const SimaqAlert = {
    success,
    warning,
    error,
    info,
    confirmDelete,
};
