let jadwalHalaqohTable = null;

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
    const $table = $('#jadwal-halaqoh-table');

    if (! $table.length) {
        return;
    }

    jadwalHalaqohTable = window.Simaq.datatable.init('#jadwal-halaqoh-table', {
        ajax: {
            url: $table.data('datatable-url'),
            data(data) {
                data.group_id = $('[data-jadwal-halaqoh-group-filter]').val();
                data.status = $('[data-jadwal-halaqoh-status-filter]').val();
            },
        },
        columns: [
            { data: 'row_number', name: 'row_number', orderable: false, searchable: false },
            { data: 'group', name: 'group', orderable: false },
            { data: 'teacher', name: 'teacher', orderable: false },
            { data: 'meeting_days', name: 'meeting_days', orderable: false },
            { data: 'meeting_time', name: 'meeting_time' },
            { data: 'status', name: 'status' },
            { data: 'created_at', name: 'created_at' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false },
        ],
        order: [[1, 'asc']],
        columnDefs: [
            { targets: [5, 7], className: 'dt-body-right' },
        ],
        drawCallback() {
            window.refreshSimaqIcons?.();
        },
    });
}

function bindFilters() {
    const search = debounce(function () {
        jadwalHalaqohTable?.search($(this).val()).draw();
    });

    $(document).on('input', '[data-jadwal-halaqoh-search]', search);
    $(document).on('change', '[data-jadwal-halaqoh-group-filter], [data-jadwal-halaqoh-status-filter]', () => jadwalHalaqohTable?.ajax.reload());
    $(document).on('click', '[data-jadwal-halaqoh-reset-filter]', () => {
        $('[data-jadwal-halaqoh-search]').val('');
        $('[data-jadwal-halaqoh-group-filter]').val('');
        $('[data-jadwal-halaqoh-status-filter]').val('');
        jadwalHalaqohTable?.search('').ajax.reload();
    });
}

function bindCreate() {
    $(document).on('submit', '[data-jadwal-halaqoh-create-form]', function (event) {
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
                window.SimaqFoundation.closeModal('jadwal-halaqoh-create-modal');
                window.Simaq.datatable.reload(jadwalHalaqohTable);
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindShow() {
    $(document).on('click', '[data-jadwal-halaqoh-action="show"]', function () {
        const url = routeFromTemplate($('#jadwal-halaqoh-table').data('show-url-template'), $(this).data('id'));

        window.Simaq.ajax.request({
            url,
            notify: false,
            onSuccess(response) {
                fillShow(response.data.schedule);
                window.SimaqFoundation.openModal('jadwal-halaqoh-show-modal');
            },
        });
    });
}

function bindEdit() {
    $(document).on('click', '[data-jadwal-halaqoh-action="edit"]', function () {
        const id = $(this).data('id');
        const showUrl = routeFromTemplate($('#jadwal-halaqoh-table').data('show-url-template'), id);
        const updateUrl = routeFromTemplate($('#jadwal-halaqoh-table').data('update-url-template'), id);

        window.Simaq.ajax.request({
            url: showUrl,
            notify: false,
            onSuccess(response) {
                fillEdit(response.data.schedule, updateUrl);
                window.SimaqFoundation.openModal('jadwal-halaqoh-edit-modal');
            },
        });
    });

    $(document).on('submit', '[data-jadwal-halaqoh-edit-form]', function (event) {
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
                window.SimaqFoundation.closeModal('jadwal-halaqoh-edit-modal');
                window.Simaq.datatable.reload(jadwalHalaqohTable);
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindDelete() {
    $(document).on('click', '[data-jadwal-halaqoh-action="delete"]', function () {
        const url = routeFromTemplate($('#jadwal-halaqoh-table').data('destroy-url-template'), $(this).data('id'));

        window.Simaq.alert.confirmDelete({
            title: 'Nonaktifkan jadwal?',
            text: 'Jadwal akan tetap tersimpan sebagai riwayat dengan status nonaktif.',
        }).then((result) => {
            if (! result.isConfirmed) {
                return;
            }

            window.Simaq.ajax.request({
                url,
                method: 'DELETE',
                onSuccess() {
                    window.Simaq.datatable.reload(jadwalHalaqohTable);
                },
            });
        });
    });
}

function fillShow(schedule) {
    $('[data-jadwal-halaqoh-show="group_label"]').text(schedule.group_label || '-');
    $('[data-jadwal-halaqoh-show="teacher_label"]').text(schedule.teacher_label || '-');
    $('[data-jadwal-halaqoh-show="meeting_days_label"]').text(schedule.meeting_days_label || '-');
    $('[data-jadwal-halaqoh-show="meeting_time"]').text(schedule.meeting_time || '-');
    $('[data-jadwal-halaqoh-show="status_label"]').text(schedule.status_label || '-');
    $('[data-jadwal-halaqoh-show="updated_at"]').text(schedule.updated_at || '-');
}

function fillEdit(schedule, updateUrl) {
    const $form = $('[data-jadwal-halaqoh-edit-form]');

    $form.attr('action', updateUrl);
    $form.find('[name="group_id"]').val(schedule.group_id || '');
    $form.find('[name="teacher_user_id"]').val(schedule.teacher_user_id || '');
    $form.find('[name="meeting_days[]"]').prop('checked', false);
    (schedule.meeting_days || []).forEach((day) => {
        $form.find(`[name="meeting_days[]"][value="${day}"]`).prop('checked', true);
    });
    $form.find('[name="meeting_time"]').val(schedule.meeting_time || '');
    $form.find('[name="status"]').val(schedule.status || 'active');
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
