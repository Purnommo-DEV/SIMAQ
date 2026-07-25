let halaqohTable = null;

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
    const $table = $('#halaqoh-table');

    if (! $table.length) {
        return;
    }

    halaqohTable = window.Simaq.datatable.init('#halaqoh-table', {
        ajax: {
            url: $table.data('datatable-url'),
            data(data) {
                data.teacher_user_id = $('[data-halaqoh-teacher-filter]').val();
                data.day = $('[data-halaqoh-day-filter]').val();
                data.status = $('[data-halaqoh-status-filter]').val();
            },
        },
        columns: [
            { data: 'row_number', name: 'row_number', orderable: false, searchable: false },
            { data: 'name', name: 'name' },
            { data: 'teacher', name: 'teacher', orderable: false },
            { data: 'location', name: 'location' },
            { data: 'day', name: 'day' },
            { data: 'time', name: 'time' },
            { data: 'status', name: 'status' },
            { data: 'created_at', name: 'created_at' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false },
        ],
        order: [[1, 'asc']],
        columnDefs: [
            { targets: [6, 8], className: 'dt-body-right' },
        ],
        drawCallback() {
            window.refreshSimaqIcons?.();
        },
    });
}

function bindFilters() {
    const search = debounce(function () {
        halaqohTable?.search($(this).val()).draw();
    });

    $(document).on('input', '[data-halaqoh-search]', search);
    $(document).on('change', '[data-halaqoh-teacher-filter], [data-halaqoh-day-filter], [data-halaqoh-status-filter]', () => halaqohTable?.ajax.reload());
    $(document).on('click', '[data-halaqoh-reset-filter]', () => {
        $('[data-halaqoh-search]').val('');
        $('[data-halaqoh-teacher-filter]').val('');
        $('[data-halaqoh-day-filter]').val('');
        $('[data-halaqoh-status-filter]').val('');
        halaqohTable?.search('').ajax.reload();
    });
}

function bindCreate() {
    $(document).on('submit', '[data-halaqoh-create-form]', function (event) {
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
                window.SimaqFoundation.closeModal('halaqoh-create-modal');
                window.Simaq.datatable.reload(halaqohTable);
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindShow() {
    $(document).on('click', '[data-halaqoh-action="show"]', function () {
        const url = routeFromTemplate($('#halaqoh-table').data('show-url-template'), $(this).data('id'));

        window.Simaq.ajax.request({
            url,
            notify: false,
            onSuccess(response) {
                fillShow(response.data.group);
                window.SimaqFoundation.openModal('halaqoh-show-modal');
            },
        });
    });
}

function bindEdit() {
    $(document).on('click', '[data-halaqoh-action="edit"]', function () {
        const id = $(this).data('id');
        const showUrl = routeFromTemplate($('#halaqoh-table').data('show-url-template'), id);
        const updateUrl = routeFromTemplate($('#halaqoh-table').data('update-url-template'), id);

        window.Simaq.ajax.request({
            url: showUrl,
            notify: false,
            onSuccess(response) {
                fillEdit(response.data.group, updateUrl);
                window.SimaqFoundation.openModal('halaqoh-edit-modal');
            },
        });
    });

    $(document).on('submit', '[data-halaqoh-edit-form]', function (event) {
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
                window.SimaqFoundation.closeModal('halaqoh-edit-modal');
                window.Simaq.datatable.reload(halaqohTable);
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindDelete() {
    $(document).on('click', '[data-halaqoh-action="delete"]', function () {
        const url = routeFromTemplate($('#halaqoh-table').data('destroy-url-template'), $(this).data('id'));

        window.Simaq.alert.confirmDelete({
            title: 'Hapus halaqoh?',
            text: 'Data halaqoh akan dipindahkan ke arsip.',
        }).then((result) => {
            if (! result.isConfirmed) {
                return;
            }

            window.Simaq.ajax.request({
                url,
                method: 'DELETE',
                onSuccess() {
                    window.Simaq.datatable.reload(halaqohTable);
                },
            });
        });
    });
}

function fillShow(group) {
    $('[data-halaqoh-show="name"]').text(group.name || '-');
    $('[data-halaqoh-show="program_label"]').text(group.program_label || '-');
    $('[data-halaqoh-show="teacher_label"]').text(group.teacher_label || '-');
    $('[data-halaqoh-show="audience_gender_label"]').text(group.audience_gender_label || '-');
    $('[data-halaqoh-show="location"]').text(group.location || '-');
    $('[data-halaqoh-show="status_label"]').text(group.status_label || '-');
    $('[data-halaqoh-show="day_label"]').text(group.day_label || '-');
    $('[data-halaqoh-show="time"]').text(group.time || '-');
    $('[data-halaqoh-show="updated_at"]').text(group.updated_at || '-');
}

function fillEdit(group, updateUrl) {
    const $form = $('[data-halaqoh-edit-form]');

    $form.attr('action', updateUrl);
    $form.find('[name="name"]').val(group.name || '');
    $form.find('[name="teacher_user_id"]').val(group.teacher_user_id || '');
    $form.find('[name="audience_gender"]').val(group.audience_gender || '');
    $form.find('[name="location"]').val(group.location || '');
    $form.find('[name="day"]').val(group.day || '');
    $form.find('[name="start_time"]').val(group.start_time || '');
    $form.find('[name="end_time"]').val(group.end_time || '');
    $form.find('[name="status"]').val(group.status || 'active');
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
