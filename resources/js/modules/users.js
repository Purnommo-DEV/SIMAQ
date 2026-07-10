let userTable = null;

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
    return $('#user-table');
}

function initDataTable() {
    const $table = tableElement();

    if (! $table.length) {
        return;
    }

    userTable = window.Simaq.datatable.init('#user-table', {
        ajax: {
            url: $table.data('datatable-url'),
            data(data) {
                data.status = $('[data-user-status-filter]').val();
                data.role_id = $('[data-user-role-filter]').val();
            },
        },
        columns: [
            { data: 'row_number', name: 'row_number', orderable: false, searchable: false },
            { data: 'name', name: 'name' },
            { data: 'username', name: 'username' },
            { data: 'email', name: 'email' },
            { data: 'role', name: 'role', orderable: false },
            { data: 'teacher', name: 'teacher', orderable: false },
            { data: 'status', name: 'status', orderable: false },
            { data: 'last_login_at', name: 'last_login_at' },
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
        userTable?.search($(this).val()).draw();
    });

    $(document).on('input', '[data-user-search]', search);
    $(document).on('change', '[data-user-status-filter], [data-user-role-filter]', () => userTable?.ajax.reload());
    $(document).on('click', '[data-user-reset-filter]', () => {
        $('[data-user-search]').val('');
        $('[data-user-status-filter]').val('');
        $('[data-user-role-filter]').val('');
        userTable?.search('').ajax.reload();
    });
}

function bindCreate() {
    $(document).on('submit', '[data-user-create-form]', function (event) {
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
                window.SimaqFoundation.closeModal('user-create-modal');
                window.Simaq.datatable.reload(userTable);
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindShow() {
    $(document).on('click', '[data-user-action="show"]', function () {
        const url = routeFromTemplate(tableElement().data('show-url-template'), $(this).data('id'));

        window.Simaq.ajax.request({
            url,
            notify: false,
            onSuccess(response) {
                fillShow(response.data.user);
                window.SimaqFoundation.openModal('user-show-modal');
            },
        });
    });
}

function bindEdit() {
    $(document).on('click', '[data-user-action="edit"]', function () {
        const id = $(this).data('id');
        const showUrl = routeFromTemplate(tableElement().data('show-url-template'), id);
        const updateUrl = routeFromTemplate(tableElement().data('update-url-template'), id);

        window.Simaq.ajax.request({
            url: showUrl,
            notify: false,
            onSuccess(response) {
                fillEdit(response.data.user, updateUrl);
                window.SimaqFoundation.openModal('user-edit-modal');
            },
        });
    });

    $(document).on('submit', '[data-user-edit-form]', function (event) {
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
                window.SimaqFoundation.closeModal('user-edit-modal');
                window.Simaq.datatable.reload(userTable);
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindStatusActions() {
    $(document).on('click', '[data-user-action="deactivate"]', function () {
        const url = routeFromTemplate(tableElement().data('destroy-url-template'), $(this).data('id'));

        window.Simaq.alert.confirmDelete({
            title: 'Nonaktifkan user?',
            text: 'User tidak dapat login sampai diaktifkan kembali.',
            confirmButtonText: 'Nonaktifkan',
        }).then((result) => {
            if (! result.isConfirmed) {
                return;
            }

            window.Simaq.ajax.request({
                url,
                method: 'DELETE',
                onSuccess() {
                    window.Simaq.datatable.reload(userTable);
                },
            });
        });
    });

    $(document).on('click', '[data-user-action="activate"]', function () {
        const url = routeFromTemplate(tableElement().data('activate-url-template'), $(this).data('id'));

        window.Simaq.ajax.request({
            url,
            method: 'PUT',
            onSuccess() {
                window.Simaq.datatable.reload(userTable);
            },
        });
    });
}

function bindResetPassword() {
    $(document).on('click', '[data-user-action="reset-password"]', function () {
        const url = routeFromTemplate(tableElement().data('reset-password-url-template'), $(this).data('id'));
        const $form = $('[data-user-reset-password-form]');

        $form.attr('action', url);
        window.Simaq.form.reset($form[0]);
        window.SimaqFoundation.openModal('user-reset-password-modal');
    });

    $(document).on('submit', '[data-user-reset-password-form]', function (event) {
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
                window.SimaqFoundation.closeModal('user-reset-password-modal');
                window.Simaq.form.reset(form);
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function fillShow(user) {
    $('[data-user-show="name"]').text(user.name || '-');
    $('[data-user-show="username"]').text(user.username || '-');
    $('[data-user-show="email"]').text(user.email || '-');
    $('[data-user-show="role_name"]').text(user.role_name || '-');
    $('[data-user-show="teacher_name"]').text(user.teacher_name || '-');
    $('[data-user-show="status_label"]').text(user.status_label || '-');
    $('[data-user-show="last_login_at"]').text(user.last_login_at || '-');
    $('[data-user-show="created_at"]').text(user.created_at || '-');
    $('[data-user-show="updated_at"]').text(user.updated_at || '-');
}

function fillEdit(user, updateUrl) {
    const $form = $('[data-user-edit-form]');

    $form.attr('action', updateUrl);
    $form.find('[name="name"]').val(user.name || '');
    $form.find('[name="username"]').val(user.username || '');
    $form.find('[name="email"]').val(user.email || '');
    $form.find('[name="role_id"]').val(user.role_id || '');
    $form.find('[name="teacher_id"]').val(user.teacher_id || '');
    $form.find('[name="status"]').val(user.status || 'active');
    window.Simaq.form.clearErrors($form);
}

$(function () {
    initDataTable();
    bindFilters();
    bindCreate();
    bindShow();
    bindEdit();
    bindStatusActions();
    bindResetPassword();
});
