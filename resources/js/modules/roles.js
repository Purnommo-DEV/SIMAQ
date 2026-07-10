let roleTable = null;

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

function tableElement() {
    return $('#role-table');
}

function initDataTable() {
    const $table = tableElement();

    if (! $table.length) {
        return;
    }

    roleTable = window.Simaq.datatable.init('#role-table', {
        ajax: {
            url: $table.data('datatable-url'),
        },
        columns: [
            { data: 'row_number', name: 'row_number', orderable: false, searchable: false },
            { data: 'name', name: 'name' },
            { data: 'description', name: 'description' },
            { data: 'permissions_count', name: 'permissions_count', searchable: false },
            { data: 'users_count', name: 'users_count', searchable: false },
            { data: 'created_at', name: 'created_at' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false },
        ],
        order: [[1, 'asc']],
        columnDefs: [
            { targets: [3, 4, 6], className: 'dt-body-right' },
        ],
        drawCallback() {
            window.refreshSimaqIcons?.();
        },
    });
}

function bindFilters() {
    const search = debounce(function () {
        roleTable?.search($(this).val()).draw();
    });

    $(document).on('input', '[data-role-search]', search);
    $(document).on('click', '[data-role-reset-filter]', () => {
        $('[data-role-search]').val('');
        roleTable?.search('').ajax.reload();
    });
}

function bindCheckAll() {
    $(document).on('click', '[data-role-check-all]', function () {
        const $form = $(this).closest('form');
        const checkboxes = $form.find('[name="permissions[]"]');
        const shouldCheck = checkboxes.filter(':checked').length !== checkboxes.length;

        checkboxes.prop('checked', shouldCheck);
    });
}

function bindCreate() {
    $(document).on('submit', '[data-role-create-form]', function (event) {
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
                window.SimaqFoundation.closeModal('role-create-modal');
                window.Simaq.datatable.reload(roleTable);
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindShow() {
    $(document).on('click', '[data-role-action="show"]', function () {
        const url = routeFromTemplate(tableElement().data('show-url-template'), $(this).data('id'));

        window.Simaq.ajax.request({
            url,
            notify: false,
            onSuccess(response) {
                fillShow(response.data.role);
                window.SimaqFoundation.openModal('role-show-modal');
            },
        });
    });
}

function bindEdit() {
    $(document).on('click', '[data-role-action="edit"]', function () {
        const id = $(this).data('id');
        const showUrl = routeFromTemplate(tableElement().data('show-url-template'), id);
        const updateUrl = routeFromTemplate(tableElement().data('update-url-template'), id);

        window.Simaq.ajax.request({
            url: showUrl,
            notify: false,
            onSuccess(response) {
                fillEdit(response.data.role, updateUrl);
                window.SimaqFoundation.openModal('role-edit-modal');
            },
        });
    });

    $(document).on('submit', '[data-role-edit-form]', function (event) {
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
                window.SimaqFoundation.closeModal('role-edit-modal');
                window.Simaq.datatable.reload(roleTable);
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindDelete() {
    $(document).on('click', '[data-role-action="delete"]', function () {
        const url = routeFromTemplate(tableElement().data('destroy-url-template'), $(this).data('id'));

        window.Simaq.alert.confirmDelete({
            title: 'Hapus role?',
            text: 'Role hanya dapat dihapus jika tidak dipakai user.',
        }).then((result) => {
            if (! result.isConfirmed) {
                return;
            }

            window.Simaq.ajax.request({
                url,
                method: 'DELETE',
                onSuccess() {
                    window.Simaq.datatable.reload(roleTable);
                },
            });
        });
    });
}

function fillShow(role) {
    $('[data-role-show="name"]').text(role.name || '-');
    $('[data-role-show="code"]').text(role.code || '-');
    $('[data-role-show="description"]').text(role.description || '-');
    $('[data-role-show="created_at"]').text(role.created_at || '-');
    $('[data-role-show="updated_at"]').text(role.updated_at || '-');

    const $permissions = $('[data-role-show="permissions"]');
    $permissions.empty();

    if (! role.permissions?.length) {
        $permissions.append('<span class="text-sm text-slate-500">Belum ada permission.</span>');
        return;
    }

    role.permissions.forEach((permission) => {
        $permissions.append(`<span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">${permission}</span>`);
    });
}

function fillEdit(role, updateUrl) {
    const $form = $('[data-role-edit-form]');

    $form.attr('action', updateUrl);
    $form.find('[name="name"]').val(role.name || '');
    $form.find('[name="description"]').val(role.description || '');
    $form.find('[name="permissions[]"]').prop('checked', false);

    (role.permissions || []).forEach((permission) => {
        $form.find(`[name="permissions[]"][value="${permission}"]`).prop('checked', true);
    });

    window.Simaq.form.clearErrors($form);
}

$(function () {
    initDataTable();
    bindFilters();
    bindCheckAll();
    bindCreate();
    bindShow();
    bindEdit();
    bindDelete();
});
