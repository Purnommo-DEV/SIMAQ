let keanggotaanHalaqohTable = null;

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
    const $table = $('#keanggotaan-halaqoh-table');

    if (! $table.length) {
        return;
    }

    keanggotaanHalaqohTable = window.Simaq.datatable.init('#keanggotaan-halaqoh-table', {
        ajax: {
            url: $table.data('datatable-url'),
            data(data) {
                data.participant_id = $('[data-keanggotaan-halaqoh-participant-filter]').val();
                data.group_id = $('[data-keanggotaan-halaqoh-group-filter]').val();
                data.status = $('[data-keanggotaan-halaqoh-status-filter]').val();
            },
        },
        columns: [
            { data: 'row_number', name: 'row_number', orderable: false, searchable: false },
            { data: 'participant', name: 'participant', orderable: false },
            { data: 'group', name: 'group', orderable: false },
            { data: 'teacher', name: 'teacher', orderable: false },
            { data: 'joined_at', name: 'joined_at' },
            { data: 'left_at', name: 'left_at' },
            { data: 'status', name: 'status' },
            { data: 'created_at', name: 'created_at' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false },
        ],
        order: [[4, 'desc']],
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
        keanggotaanHalaqohTable?.search($(this).val()).draw();
    });

    $(document).on('input', '[data-keanggotaan-halaqoh-search]', search);
    $(document).on('change', '[data-keanggotaan-halaqoh-participant-filter], [data-keanggotaan-halaqoh-group-filter], [data-keanggotaan-halaqoh-status-filter]', () => keanggotaanHalaqohTable?.ajax.reload());
    $(document).on('click', '[data-keanggotaan-halaqoh-reset-filter]', () => {
        $('[data-keanggotaan-halaqoh-search]').val('');
        $('[data-keanggotaan-halaqoh-participant-filter]').val('');
        $('[data-keanggotaan-halaqoh-group-filter]').val('');
        $('[data-keanggotaan-halaqoh-status-filter]').val('');
        keanggotaanHalaqohTable?.search('').ajax.reload();
    });
}

function bindCreate() {
    $(document).on('submit', '[data-keanggotaan-halaqoh-create-form]', function (event) {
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
                window.SimaqFoundation.closeModal('keanggotaan-halaqoh-create-modal');
                window.Simaq.datatable.reload(keanggotaanHalaqohTable);
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindShow() {
    $(document).on('click', '[data-keanggotaan-halaqoh-action="show"]', function () {
        const url = routeFromTemplate($('#keanggotaan-halaqoh-table').data('show-url-template'), $(this).data('id'));

        window.Simaq.ajax.request({
            url,
            notify: false,
            onSuccess(response) {
                fillShow(response.data.membership);
                window.SimaqFoundation.openModal('keanggotaan-halaqoh-show-modal');
            },
        });
    });
}

function bindEdit() {
    $(document).on('click', '[data-keanggotaan-halaqoh-action="edit"]', function () {
        const id = $(this).data('id');
        const showUrl = routeFromTemplate($('#keanggotaan-halaqoh-table').data('show-url-template'), id);
        const updateUrl = routeFromTemplate($('#keanggotaan-halaqoh-table').data('update-url-template'), id);

        window.Simaq.ajax.request({
            url: showUrl,
            notify: false,
            onSuccess(response) {
                fillEdit(response.data.membership, updateUrl);
                window.SimaqFoundation.openModal('keanggotaan-halaqoh-edit-modal');
            },
        });
    });

    $(document).on('change', '[data-keanggotaan-halaqoh-status]', function () {
        toggleLeftAt($(this).closest('form'));
    });

    $(document).on('submit', '[data-keanggotaan-halaqoh-edit-form]', function (event) {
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
                window.SimaqFoundation.closeModal('keanggotaan-halaqoh-edit-modal');
                window.Simaq.datatable.reload(keanggotaanHalaqohTable);
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindDelete() {
    $(document).on('click', '[data-keanggotaan-halaqoh-action="delete"]', function () {
        const url = routeFromTemplate($('#keanggotaan-halaqoh-table').data('destroy-url-template'), $(this).data('id'));

        window.Simaq.alert.confirmDelete({
            title: 'Nonaktifkan keanggotaan?',
            text: 'Riwayat keanggotaan tetap disimpan dan tanggal keluar akan diisi hari ini.',
        }).then((result) => {
            if (! result.isConfirmed) {
                return;
            }

            window.Simaq.ajax.request({
                url,
                method: 'DELETE',
                onSuccess() {
                    window.Simaq.datatable.reload(keanggotaanHalaqohTable);
                },
            });
        });
    });
}

function fillShow(membership) {
    $('[data-keanggotaan-halaqoh-show="participant_label"]').text(membership.participant_label || '-');
    $('[data-keanggotaan-halaqoh-show="group_label"]').text(membership.group_label || '-');
    $('[data-keanggotaan-halaqoh-show="teacher_label"]').text(membership.teacher_label || '-');
    $('[data-keanggotaan-halaqoh-show="joined_at_label"]').text(membership.joined_at_label || '-');
    $('[data-keanggotaan-halaqoh-show="left_at_label"]').text(membership.left_at_label || '-');
    $('[data-keanggotaan-halaqoh-show="status_label"]').text(membership.status_label || '-');
    $('[data-keanggotaan-halaqoh-show="updated_at"]').text(membership.updated_at || '-');
}

function fillEdit(membership, updateUrl) {
    const $form = $('[data-keanggotaan-halaqoh-edit-form]');

    $form.attr('action', updateUrl);
    $form.find('[name="participant_id"]').val(membership.participant_id || '');
    $form.find('[name="group_id"]').val(membership.group_id || '');
    $form.find('[name="joined_at"]').val(membership.joined_at || '');
    $form.find('[name="left_at"]').val(membership.left_at || '');
    $form.find('[name="status"]').val(membership.status || 'active');
    toggleLeftAt($form);
    window.Simaq.form.clearErrors($form);
}

function toggleLeftAt($form) {
    const $leftAt = $form.find('[data-keanggotaan-halaqoh-left-at]');

    if (! $leftAt.length) {
        return;
    }

    const isInactive = $form.find('[data-keanggotaan-halaqoh-status]').val() === 'inactive';
    $leftAt.prop('disabled', ! isInactive);
}

$(function () {
    initDataTable();
    bindFilters();
    bindCreate();
    bindShow();
    bindEdit();
    bindDelete();
});
