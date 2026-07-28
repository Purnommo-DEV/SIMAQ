let islamicQuoteTable = null;

function routeFromTemplate(template, id) {
    return template.replace('__ID__', id);
}

function debounce(callback, delay = 300) {
    let timeout = null;

    return (...args) => {
        clearTimeout(timeout);
        timeout = setTimeout(() => callback(...args), delay);
    };
}

function tableElement() {
    return $('#islamic-quote-table');
}

function initDataTable() {
    const $table = tableElement();

    if (! $table.length) {
        return;
    }

    islamicQuoteTable = window.Simaq.datatable.init('#islamic-quote-table', {
        ajax: {
            url: $table.data('datatable-url'),
            data(data) {
                data.category = $('[data-islamic-quote-category-filter]').val();
                data.status = $('[data-islamic-quote-status-filter]').val();
            },
        },
        columns: [
            { data: 'row_number', name: 'row_number', orderable: false, searchable: false },
            { data: 'title', name: 'title' },
            { data: 'quote_text', name: 'quote_text' },
            { data: 'reference', name: 'reference' },
            { data: 'category', name: 'category' },
            { data: 'display_order', name: 'display_order' },
            { data: 'status', name: 'status', orderable: false },
            { data: 'published_at', name: 'published_at' },
            { data: 'updated_by', name: 'updated_by', orderable: false },
            { data: 'updated_at', name: 'updated_at' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false },
        ],
        order: [[4, 'asc'], [5, 'asc']],
        columnDefs: [
            { targets: [5, 6, 10], className: 'dt-body-right' },
        ],
        drawCallback() {
            window.refreshSimaqIcons?.();
        },
    });
}

function bindFilters() {
    const search = debounce(function () {
        islamicQuoteTable?.search($(this).val()).draw();
    });

    $(document).on('input', '[data-islamic-quote-search]', search);
    $(document).on('change', '[data-islamic-quote-category-filter], [data-islamic-quote-status-filter]', () => {
        islamicQuoteTable?.ajax.reload();
    });
    $(document).on('click', '[data-islamic-quote-reset-filter]', () => {
        $('[data-islamic-quote-search]').val('');
        $('[data-islamic-quote-category-filter]').val('');
        $('[data-islamic-quote-status-filter]').val('');
        islamicQuoteTable?.search('').ajax.reload();
    });
}

function bindDisplayMode() {
    $(document).on('submit', '[data-islamic-quote-display-mode-form]', function (event) {
        event.preventDefault();

        const form = this;
        const submitButton = $(form).find('[type="submit"]').first();

        window.Simaq.loading.setButtonLoading(submitButton, true);
        window.Simaq.ajax.request({
            url: form.action,
            method: 'POST',
            data: window.Simaq.form.formData(form),
            form,
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindCreate() {
    $(document).on('click', '[data-modal-open="islamic-quote-create-modal"]', () => {
        const form = $('[data-islamic-quote-create-form]')[0];

        if (! form) {
            return;
        }

        window.Simaq.form.reset(form);
        $(form).find('[name="status"]').val('active');
        $(form).find('[name="quote_text"]').trigger('focus');
    });

    $(document).on('submit', '[data-islamic-quote-create-form]', function (event) {
        event.preventDefault();

        const form = this;
        const submitButton = $(form).find('[type="submit"]').first();

        window.Simaq.form.clearErrors(form);
        window.Simaq.loading.setButtonLoading(submitButton, true);

        window.Simaq.ajax.request({
            url: form.action,
            method: 'POST',
            data: window.Simaq.form.formData(form),
            form,
            onSuccess() {
                window.Simaq.form.reset(form);
                window.SimaqFoundation.closeModal('islamic-quote-create-modal');
                window.Simaq.datatable.reload(islamicQuoteTable);
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindShow() {
    $(document).on('click', '[data-islamic-quote-action="show"]', function () {
        const url = routeFromTemplate(tableElement().data('show-url-template'), $(this).data('id'));

        window.Simaq.ajax.request({
            url,
            notify: false,
            onSuccess(response) {
                fillShow(response.data.quote);
                window.SimaqFoundation.openModal('islamic-quote-show-modal');
            },
        });
    });
}

function bindEdit() {
    $(document).on('click', '[data-islamic-quote-action="edit"]', function () {
        const id = $(this).data('id');
        const showUrl = routeFromTemplate(tableElement().data('show-url-template'), id);
        const updateUrl = routeFromTemplate(tableElement().data('update-url-template'), id);

        window.Simaq.ajax.request({
            url: showUrl,
            notify: false,
            onSuccess(response) {
                fillEdit(response.data.quote, updateUrl);
                window.SimaqFoundation.openModal('islamic-quote-edit-modal');
            },
        });
    });

    $(document).on('submit', '[data-islamic-quote-edit-form]', function (event) {
        event.preventDefault();

        const form = this;
        const submitButton = $(form).find('[type="submit"]').first();

        window.Simaq.form.clearErrors(form);
        window.Simaq.loading.setButtonLoading(submitButton, true);

        window.Simaq.ajax.request({
            url: form.action,
            method: 'POST',
            data: window.Simaq.form.formData(form),
            form,
            onSuccess() {
                window.SimaqFoundation.closeModal('islamic-quote-edit-modal');
                window.Simaq.datatable.reload(islamicQuoteTable);
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindRowActions() {
    $(document).on('click', '[data-islamic-quote-action="toggle-status"]', function () {
        const url = routeFromTemplate(tableElement().data('toggle-url-template'), $(this).data('id'));

        window.Simaq.ajax.request({
            url,
            method: 'PUT',
            onSuccess() {
                window.Simaq.datatable.reload(islamicQuoteTable);
            },
        });
    });

    $(document).on('click', '[data-islamic-quote-action="delete"]', function () {
        const url = routeFromTemplate(tableElement().data('destroy-url-template'), $(this).data('id'));

        window.Simaq.alert.confirmDelete({
            title: 'Hapus kutipan?',
            text: 'Kutipan akan dihapus dari master data dan tidak lagi tersedia pada dashboard.',
            confirmButtonText: 'Hapus',
        }).then((result) => {
            if (! result.isConfirmed) {
                return;
            }

            window.Simaq.ajax.request({
                url,
                method: 'DELETE',
                onSuccess() {
                    window.Simaq.datatable.reload(islamicQuoteTable);
                },
            });
        });
    });
}

function fillShow(quote) {
    $('[data-islamic-quote-show="title"]').text(quote.title || 'Inspirasi Hari Ini');
    $('[data-islamic-quote-show="quote_text"]').text(quote.quote_text || '-');
    $('[data-islamic-quote-show="reference"]').text(quote.reference || '-');
    $('[data-islamic-quote-show="category_label"]').text(quote.category_label || '-');
    $('[data-islamic-quote-show="status_label"]').text(quote.status_label || '-');
    $('[data-islamic-quote-show="display_order"]').text(quote.display_order ?? '-');
    $('[data-islamic-quote-show="published_at_label"]').text(quote.published_at_label || 'Langsung');
    $('[data-islamic-quote-show="created_by_name"]').text(quote.created_by_name || '-');
    $('[data-islamic-quote-show="updated_by_name"]').text(quote.updated_by_name || '-');
    $('[data-islamic-quote-show="created_at"]').text(quote.created_at || '-');
    $('[data-islamic-quote-show="updated_at"]').text(quote.updated_at || '-');
}

function fillEdit(quote, updateUrl) {
    const $form = $('[data-islamic-quote-edit-form]');

    $form.attr('action', updateUrl);
    $form.find('[name="title"]').val(quote.title || '');
    $form.find('[name="quote_text"]').val(quote.quote_text || '');
    $form.find('[name="reference"]').val(quote.reference || '');
    $form.find('[name="category"]').val(quote.category || 'hikmah');
    $form.find('[name="status"]').val(quote.status || 'active');
    $form.find('[name="display_order"]').val(quote.display_order ?? '');
    $form.find('[name="published_at"]').val(quote.published_at || '');
    window.Simaq.form.clearErrors($form);
}

$(function () {
    initDataTable();
    bindFilters();
    bindDisplayMode();
    bindCreate();
    bindShow();
    bindEdit();
    bindRowActions();
});
