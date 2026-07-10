let guruTable = null;

function routeFromTemplate(template, id) {
    return template.replace('__ID__', id);
}

function debounce(callback, delay = 350) {
    let timeout = null;

    return (...args) => {
        clearTimeout(timeout);
        timeout = setTimeout(() => callback(...args), delay);
    };
}

function initDataTable() {
    const $table = $('#guru-table');

    if (! $table.length) {
        return;
    }

    guruTable = window.Simaq.datatable.init('#guru-table', {
        ajax: {
            url: $table.data('datatable-url'),
            data(data) {
                data.status = $('[data-guru-status-filter]').val();
            },
        },
        columns: [
            { data: 'row_number', name: 'row_number', orderable: false, searchable: false },
            { data: 'full_name', name: 'full_name' },
            { data: 'phone', name: 'phone' },
            { data: 'email', name: 'email' },
            { data: 'status', name: 'status' },
            { data: 'created_at', name: 'created_at' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false },
        ],
        order: [[1, 'asc']],
        columnDefs: [
            { targets: [4, 6], className: 'dt-body-right' },
        ],
        drawCallback() {
            window.refreshSimaqIcons?.();
        },
    });
}

function bindFilters() {
    const search = debounce(function () {
        guruTable?.search($(this).val()).draw();
    });

    $(document).on('input', '[data-guru-search]', search);
    $(document).on('change', '[data-guru-status-filter]', () => guruTable?.ajax.reload());
    $(document).on('click', '[data-guru-reset-filter]', () => {
        $('[data-guru-search]').val('');
        $('[data-guru-status-filter]').val('');
        guruTable?.search('').ajax.reload();
    });
}

function bindCreate() {
    $(document).on('submit', '[data-guru-create-form]', function (event) {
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
                window.SimaqFoundation.closeModal('guru-create-modal');
                window.Simaq.datatable.reload(guruTable);
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindShow() {
    $(document).on('click', '[data-guru-action="show"]', function () {
        const url = routeFromTemplate($('#guru-table').data('show-url-template'), $(this).data('id'));

        window.Simaq.ajax.request({
            url,
            notify: false,
            onSuccess(response) {
                fillShow(response.data.teacher);
                window.SimaqFoundation.openModal('guru-show-modal');
            },
        });
    });
}

function bindEdit() {
    $(document).on('click', '[data-guru-action="edit"]', function () {
        const id = $(this).data('id');
        const showUrl = routeFromTemplate($('#guru-table').data('show-url-template'), id);
        const updateUrl = routeFromTemplate($('#guru-table').data('update-url-template'), id);

        window.Simaq.ajax.request({
            url: showUrl,
            notify: false,
            onSuccess(response) {
                fillEdit(response.data.teacher, updateUrl);
                window.SimaqFoundation.openModal('guru-edit-modal');
            },
        });
    });

    $(document).on('submit', '[data-guru-edit-form]', function (event) {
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
                window.SimaqFoundation.closeModal('guru-edit-modal');
                window.Simaq.datatable.reload(guruTable);
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindDelete() {
    $(document).on('click', '[data-guru-action="delete"]', function () {
        const url = routeFromTemplate($('#guru-table').data('destroy-url-template'), $(this).data('id'));

        window.Simaq.alert.confirmDelete({
            title: 'Hapus guru?',
            text: 'Data guru akan dipindahkan ke arsip.',
        }).then((result) => {
            if (! result.isConfirmed) {
                return;
            }

            window.Simaq.ajax.request({
                url,
                method: 'DELETE',
                onSuccess() {
                    window.Simaq.datatable.reload(guruTable);
                },
            });
        });
    });
}

function fillShow(teacher) {
    $('[data-guru-show="full_name"]').text(teacher.full_name || '-');
    $('[data-guru-show="phone"]').text(teacher.phone || '-');
    $('[data-guru-show="email"]').text(teacher.email || '-');
    $('[data-guru-show="status_label"]').text(teacher.status_label || '-');
    $('[data-guru-show="updated_at"]').text(teacher.updated_at || '-');
}

function fillEdit(teacher, updateUrl) {
    const $form = $('[data-guru-edit-form]');

    $form.attr('action', updateUrl);
    $form.find('[name="full_name"]').val(teacher.full_name || '');
    $form.find('[name="phone"]').val(teacher.phone || '');
    $form.find('[name="email"]').val(teacher.email || '');
    $form.find('[name="status"]').val(teacher.status || 'active');
    window.Simaq.form.clearErrors($form);
}

$(function () {
    initDataTable();
    bindFilters();
    bindCreate();
    bindShow();
    bindEdit();
    bindDelete();
});
