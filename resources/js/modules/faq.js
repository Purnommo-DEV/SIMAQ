let faqTable = null;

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
    return $('#faq-table');
}

function initAccordion() {
    $(document).on('click', '[data-faq-accordion-trigger]', function () {
        const $trigger = $(this);
        const $card = $trigger.closest('[data-faq-card]');
        const $panel = $card.find('[data-faq-accordion-panel]');
        const isOpen = $trigger.attr('aria-expanded') === 'true';

        $trigger.attr('aria-expanded', isOpen ? 'false' : 'true');
        $panel.attr('data-faq-panel-state', isOpen ? 'closed' : 'open');
        $card.find('[data-faq-chevron]').toggleClass('rotate-180', ! isOpen);
    });
}

function initDisplaySearch() {
    const applyFilter = debounce(filterDisplayFaqs, 150);

    $(document).on('input', '[data-faq-display-search]', applyFilter);
    $(document).on('change', '[data-faq-display-category]', filterDisplayFaqs);
    $(document).on('click', '[data-faq-display-reset]', () => {
        $('[data-faq-display-search]').val('');
        $('[data-faq-display-category]').val('');
        filterDisplayFaqs();
    });
}

function filterDisplayFaqs() {
    const search = String($('[data-faq-display-search]').val() || '').toLowerCase().trim();
    const category = String($('[data-faq-display-category]').val() || '');
    let visibleCount = 0;

    $('[data-faq-card]').each(function () {
        const $card = $(this);
        const matchesSearch = ! search || String($card.data('faq-search') || '').includes(search);
        const matchesCategory = ! category || String($card.data('category') || '') === category;
        const visible = matchesSearch && matchesCategory;

        $card.toggleClass('hidden', ! visible);

        if (visible) {
            visibleCount++;
        }
    });

    $('[data-faq-category-section]').each(function () {
        const hasVisibleCards = $(this).find('[data-faq-card]:not(.hidden)').length > 0;
        $(this).toggleClass('hidden', ! hasVisibleCards);
    });

    $('[data-faq-visible-count]').text(visibleCount);
    $('[data-faq-no-result]').toggleClass('hidden', visibleCount > 0 || Number($('[data-faq-total-count]').text()) === 0);
    $('[data-faq-display-empty]').toggleClass('hidden', Number($('[data-faq-total-count]').text()) > 0);
}

function refreshDisplayRegion() {
    const $region = $('[data-faq-display-region]');

    if (! $region.length) {
        return;
    }

    $.get(window.location.href).done((html) => {
        const nextHtml = $('<div>').html(html).find('[data-faq-display-region]').html();

        if (! nextHtml) {
            return;
        }

        $region.html(nextHtml);
        window.refreshSimaqIcons?.();
        filterDisplayFaqs();
    });
}

function initDataTable() {
    const $table = tableElement();

    if (! $table.length) {
        return;
    }

    faqTable = window.Simaq.datatable.init('#faq-table', {
        ajax: {
            url: $table.data('datatable-url'),
            data(data) {
                data.category = $('[data-faq-category-filter]').val();
                data.status = $('[data-faq-status-filter]').val();
            },
        },
        columns: [
            { data: 'row_number', name: 'row_number', orderable: false, searchable: false },
            { data: 'question', name: 'question' },
            { data: 'category', name: 'category' },
            { data: 'sort_order', name: 'sort_order' },
            { data: 'status', name: 'status', orderable: false },
            { data: 'answer_excerpt', name: 'answer_excerpt', orderable: false },
            { data: 'updated_by', name: 'updated_by', orderable: false },
            { data: 'updated_at', name: 'updated_at' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false },
        ],
        order: [[2, 'asc'], [3, 'asc']],
        columnDefs: [
            { targets: [3, 4, 8], className: 'dt-body-right' },
        ],
        drawCallback() {
            window.refreshSimaqIcons?.();
        },
    });
}

function bindTableFilters() {
    const search = debounce(function () {
        faqTable?.search($(this).val()).draw();
    });

    $(document).on('input', '[data-faq-table-search]', search);
    $(document).on('change', '[data-faq-category-filter], [data-faq-status-filter]', () => faqTable?.ajax.reload());
    $(document).on('click', '[data-faq-table-reset]', () => {
        $('[data-faq-table-search]').val('');
        $('[data-faq-category-filter]').val('');
        $('[data-faq-status-filter]').val('');
        faqTable?.search('').ajax.reload();
    });
}

function bindCreate() {
    $(document).on('submit', '[data-faq-create-form]', function (event) {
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
                window.SimaqFoundation.closeModal('faq-create-modal');
                window.Simaq.datatable.reload(faqTable);
                refreshDisplayRegion();
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindShow() {
    $(document).on('click', '[data-faq-action="show"]', function () {
        const url = routeFromTemplate(tableElement().data('show-url-template'), $(this).data('id'));

        window.Simaq.ajax.request({
            url,
            notify: false,
            onSuccess(response) {
                fillShow(response.data.faq);
                window.SimaqFoundation.openModal('faq-show-modal');
            },
        });
    });
}

function bindEdit() {
    $(document).on('click', '[data-faq-action="edit"]', function () {
        const id = $(this).data('id');
        const showUrl = routeFromTemplate(tableElement().data('show-url-template'), id);
        const updateUrl = routeFromTemplate(tableElement().data('update-url-template'), id);

        window.Simaq.ajax.request({
            url: showUrl,
            notify: false,
            onSuccess(response) {
                fillEdit(response.data.faq, updateUrl);
                window.SimaqFoundation.openModal('faq-edit-modal');
            },
        });
    });

    $(document).on('submit', '[data-faq-edit-form]', function (event) {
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
                window.SimaqFoundation.closeModal('faq-edit-modal');
                window.Simaq.datatable.reload(faqTable);
                refreshDisplayRegion();
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindRowActions() {
    $(document).on('click', '[data-faq-action="toggle-status"], [data-faq-action="move-up"], [data-faq-action="move-down"]', function () {
        const action = $(this).data('faq-action');
        const templateKeys = {
            'toggle-status': 'toggle-url-template',
            'move-up': 'move-up-url-template',
            'move-down': 'move-down-url-template',
        };
        const template = tableElement().data(templateKeys[action]);
        const url = routeFromTemplate(template, $(this).data('id'));

        window.Simaq.ajax.request({
            url,
            method: 'PUT',
            onSuccess() {
                window.Simaq.datatable.reload(faqTable);
                refreshDisplayRegion();
            },
        });
    });

    $(document).on('click', '[data-faq-action="delete"]', function () {
        const url = routeFromTemplate(tableElement().data('destroy-url-template'), $(this).data('id'));

        window.Simaq.alert.confirmDelete({
            title: 'Hapus FAQ?',
            text: 'FAQ akan dihapus dari knowledge base dan daftar manajemen.',
            confirmButtonText: 'Hapus',
        }).then((result) => {
            if (! result.isConfirmed) {
                return;
            }

            window.Simaq.ajax.request({
                url,
                method: 'DELETE',
                onSuccess() {
                    window.Simaq.datatable.reload(faqTable);
                    refreshDisplayRegion();
                },
            });
        });
    });
}

function fillShow(faq) {
    $('[data-faq-show="question"]').text(faq.question || '-');
    $('[data-faq-show="answer"]').text(faq.answer || '-');
    $('[data-faq-show="category"]').text(faq.category || '-');
    $('[data-faq-show="sort_order"]').text(faq.sort_order ?? '-');
    $('[data-faq-show="status_label"]').text(faq.status_label || '-');
    $('[data-faq-show="created_by_name"]').text(faq.created_by_name || '-');
    $('[data-faq-show="updated_by_name"]').text(faq.updated_by_name || '-');
    $('[data-faq-show="created_at"]').text(faq.created_at || '-');
    $('[data-faq-show="updated_at"]').text(faq.updated_at || '-');
}

function fillEdit(faq, updateUrl) {
    const $form = $('[data-faq-edit-form]');

    $form.attr('action', updateUrl);
    $form.find('[name="question"]').val(faq.question || '');
    $form.find('[name="answer"]').val(faq.answer || '');
    $form.find('[name="category"]').val(faq.category || '');
    $form.find('[name="sort_order"]').val(faq.sort_order ?? '');
    $form.find('[name="status"]').val(faq.status || 'active');
    window.Simaq.form.clearErrors($form);
}

$(function () {
    initAccordion();
    initDisplaySearch();
    initDataTable();
    bindTableFilters();
    bindCreate();
    bindShow();
    bindEdit();
    bindRowActions();
});
