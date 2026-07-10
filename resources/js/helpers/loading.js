function loadingTextFor(button) {
    const text = $(button).text().trim().toLowerCase();

    if (text.includes('simpan')) {
        return 'Menyimpan...';
    }

    if (text.includes('ubah') || text.includes('update') || text.includes('perubahan')) {
        return 'Memperbarui...';
    }

    if (text.includes('hapus') || text.includes('nonaktif')) {
        return 'Memproses...';
    }

    if (text.includes('selesai')) {
        return 'Menyelesaikan...';
    }

    return 'Memproses...';
}

function setButtonLoading(button, loading = true, loadingText = null) {
    const $button = $(button);

    if (loading) {
        if (! $button.data('original-html')) {
            $button.data('original-html', $button.html());
        }

        $button.prop('disabled', true);
        $button.attr('aria-busy', 'true');
        $button.html(`<span class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-current border-r-transparent" aria-hidden="true"></span><span>${loadingText || loadingTextFor(button)}</span>`);
        return;
    }

    $button.prop('disabled', false);
    $button.removeAttr('aria-busy');

    if ($button.data('original-html')) {
        $button.html($button.data('original-html'));
        $button.removeData('original-html');
    }

    window.refreshSimaqIcons?.();
}

export const SimaqLoading = {
    loadingTextFor,
    setButtonLoading,
};
