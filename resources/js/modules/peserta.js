let pesertaTable = null;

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
    const $table = $('#peserta-table');

    if (! $table.length) {
        return;
    }

    pesertaTable = window.Simaq.datatable.init('#peserta-table', {
        ajax: {
            url: $table.data('datatable-url'),
            data(data) {
                data.status = $('[data-peserta-status-filter]').val();
                data.gender = $('[data-peserta-gender-filter]').val();
            },
        },
        columns: [
            { data: 'row_number', name: 'row_number', orderable: false, searchable: false },
            { data: 'full_name', name: 'full_name' },
            { data: 'gender', name: 'gender' },
            { data: 'phone', name: 'phone' },
            { data: 'joined_at', name: 'joined_at' },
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
        pesertaTable?.search($(this).val()).draw();
    });

    $(document).on('input', '[data-peserta-search]', search);
    $(document).on('change', '[data-peserta-status-filter], [data-peserta-gender-filter]', () => pesertaTable?.ajax.reload());
    $(document).on('click', '[data-peserta-reset-filter]', () => {
        $('[data-peserta-search]').val('');
        $('[data-peserta-status-filter]').val('');
        $('[data-peserta-gender-filter]').val('');
        pesertaTable?.search('').ajax.reload();
    });
}

function bindCreate() {
    $(document).on('submit', '[data-peserta-create-form]', function (event) {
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
                window.SimaqFoundation.closeModal('peserta-create-modal');
                window.Simaq.datatable.reload(pesertaTable);
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindShow() {
    $(document).on('click', '[data-peserta-action="show"]', function () {
        const url = routeFromTemplate($('#peserta-table').data('show-url-template'), $(this).data('id'));

        window.Simaq.ajax.request({
            url,
            notify: false,
            onSuccess(response) {
                fillShow(response.data.participant);
                window.SimaqFoundation.openModal('peserta-show-modal');
            },
        });
    });
}

function bindEdit() {
    $(document).on('click', '[data-peserta-action="edit"]', function () {
        const id = $(this).data('id');
        const showUrl = routeFromTemplate($('#peserta-table').data('show-url-template'), id);
        const updateUrl = routeFromTemplate($('#peserta-table').data('update-url-template'), id);

        window.Simaq.ajax.request({
            url: showUrl,
            notify: false,
            onSuccess(response) {
                fillEdit(response.data.participant, updateUrl);
                window.SimaqFoundation.openModal('peserta-edit-modal');
            },
        });
    });

    $(document).on('submit', '[data-peserta-edit-form]', function (event) {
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
                window.SimaqFoundation.closeModal('peserta-edit-modal');
                window.Simaq.datatable.reload(pesertaTable);
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindDelete() {
    $(document).on('click', '[data-peserta-action="delete"]', function () {
        const url = routeFromTemplate($('#peserta-table').data('destroy-url-template'), $(this).data('id'));

        window.Simaq.alert.confirmDelete({
            title: 'Hapus peserta?',
            text: 'Data peserta akan dipindahkan ke arsip dan histori pembinaan tetap disiapkan untuk tetap tersimpan.',
        }).then((result) => {
            if (! result.isConfirmed) {
                return;
            }

            window.Simaq.ajax.request({
                url,
                method: 'DELETE',
                onSuccess() {
                    window.Simaq.datatable.reload(pesertaTable);
                },
            });
        });
    });
}

function fillShow(participant) {
    $('[data-peserta-show="full_name"]').text(participant.full_name || '-');
    $('[data-peserta-show="gender_label"]').text(participant.gender_label || '-');
    $('[data-peserta-show="joined_at_label"]').text(participant.joined_at_label || '-');
    $('[data-peserta-show="phone"]').text(participant.phone || '-');
    $('[data-peserta-show="status_label"]').text(participant.status_label || '-');
    $('[data-peserta-show="address"]').text(participant.address || '-');
    $('[data-peserta-show="updated_at"]').text(participant.updated_at || '-');
}

function fillEdit(participant, updateUrl) {
    const $form = $('[data-peserta-edit-form]');

    $form.attr('action', updateUrl);
    $form.find('[name="full_name"]').val(participant.full_name || '');
    $form.find('[name="gender"]').val(participant.gender || '');
    $form.find('[name="joined_at"]').val(participant.joined_at || '');
    $form.find('[name="phone"]').val(participant.phone || '');
    $form.find('[name="address"]').val(participant.address || '');
    $form.find('[name="status"]').val(participant.status || 'active');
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
