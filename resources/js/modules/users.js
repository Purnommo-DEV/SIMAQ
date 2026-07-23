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
            { data: 'photo', name: 'photo', orderable: false, searchable: false },
            { data: 'name', name: 'name' },
            { data: 'role', name: 'role', orderable: false },
            { data: 'status', name: 'status', orderable: false },
            { data: 'phone', name: 'phone', orderable: false },
            { data: 'created_at', name: 'created_at' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false },
        ],
        order: [[1, 'asc']],
        columnDefs: [
            { targets: [3, 6], className: 'dt-body-right' },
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
    $(document).on('change', '[data-user-status-filter]', () => userTable?.ajax.reload());
    $(document).on('change', '[data-user-role-filter]', function () {
        setActiveRoleChip($(this).val());
        userTable?.ajax.reload();
    });
    $(document).on('click', '[data-user-role-chip]', function () {
        const roleId = String($(this).attr('data-user-role-chip') || '');

        $('[data-user-role-filter]').val(roleId);
        setActiveRoleChip(roleId);
        userTable?.ajax.reload();
    });
    $(document).on('click', '[data-user-reset-filter]', () => {
        $('[data-user-search]').val('');
        $('[data-user-status-filter]').val('');
        $('[data-user-role-filter]').val('');
        setActiveRoleChip('');
        userTable?.search('').ajax.reload();
    });
}

function setActiveRoleChip(roleId) {
    $('[data-user-role-chip]').each(function () {
        const active = String($(this).attr('data-user-role-chip') || '') === String(roleId || '');

        $(this)
            .attr('aria-pressed', active ? 'true' : 'false')
            .toggleClass('bg-slate-950 text-white ring-slate-950', active)
            .toggleClass('bg-white text-slate-600 ring-slate-200', ! active);
    });
}

function applyRoleFromQueryString() {
    const roleCode = new URLSearchParams(window.location.search).get('role');

    if (! roleCode) {
        return;
    }

    const roleId = String(
        $('[data-user-role-filter] option')
            .filter(function () {
                return $(this).attr('data-role-code') === roleCode;
            })
            .first()
            .val() || '',
    );

    if (! roleId) {
        return;
    }

    $('[data-user-role-filter]').val(roleId);
    setActiveRoleChip(roleId);
}

function syncRoleSections(form) {
    const $form = $(form);
    const roleCode = $form.find('[name="role_id"] option:selected').attr('data-role-code') || '';
    const isTeacher = roleCode === 'teacher';
    const isParticipant = roleCode === 'participant';

    $form.find('[data-user-role-section="teacher"]').toggleClass('hidden', ! isTeacher);
    $form.find('[data-user-role-section="participant"]').toggleClass('hidden', ! isParticipant);
    $form.find('[data-participant-gender]').prop('required', isParticipant);
    window.refreshSimaqIcons?.();
}

function fillFromParticipantProfile(select) {
    const $select = $(select);
    const $form = $select.closest('form');
    const $option = $select.find('option:selected');

    if (! $select.val()) {
        return;
    }

    $form.find('[name="phone"]').val($option.attr('data-phone') || '');
    $form.find('[name="gender"]').val($option.attr('data-gender') || '');
    $form.find('[name="address"]').val($option.attr('data-address') || '');
}

function bindRoleFields() {
    $(document).on('change', '[data-user-create-form] [name="role_id"], [data-user-edit-form] [name="role_id"]', function () {
        syncRoleSections($(this).closest('form'));
    });

    $(document).on('change', '[data-participant-profile-select]', function () {
        fillFromParticipantProfile(this);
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
                syncRoleSections(form);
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
            text: 'User tidak dapat login sampai diaktifkan kembali. Periksa dahulu apabila user masih memiliki halaqoh, catatan belajar, atau pertemuan.',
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
    $('[data-user-show="participant_name"]').text(user.participant_name || '-');
    $('[data-user-show="phone"]').text(user.phone || '-');
    $('[data-user-show="gender_label"]').text(user.gender_label || '-');
    $('[data-user-show="address"]').text(user.address || '-');
    $('[data-user-show="status_label"]').text(user.status_label || '-');
    $('[data-user-show="last_login_at"]').text(user.last_login_at || '-');
    $('[data-user-show="created_at"]').text(user.created_at || '-');
    $('[data-user-show="updated_at"]').text(user.updated_at || '-');
    $('[data-user-show-section="teacher"]').toggleClass('hidden', user.role_code !== 'teacher');
    $('[data-user-show-section="participant"]').toggleClass('hidden', user.role_code !== 'participant');
}

function fillEdit(user, updateUrl) {
    const $form = $('[data-user-edit-form]');

    $form.attr('action', updateUrl);
    $form.find('[name="name"]').val(user.name || '');
    $form.find('[name="username"]').val(user.username || '');
    $form.find('[name="email"]').val(user.email || '');
    $form.find('[name="role_id"]').val(user.role_id || '');
    $form.find('[name="teacher_id"]').val(user.teacher_id || '');
    $form.find('[name="participant_id"]').val(user.participant_id || '');
    $form.find('[name="phone"]').val(user.phone || '');
    $form.find('[name="gender"]').val(user.gender || '');
    $form.find('[name="address"]').val(user.address || '');
    $form.find('[name="status"]').val(user.status || 'active');
    syncRoleSections($form);
    window.Simaq.form.clearErrors($form);
}

$(function () {
    applyRoleFromQueryString();
    initDataTable();
    bindFilters();
    bindRoleFields();
    bindCreate();
    bindShow();
    bindEdit();
    bindStatusActions();
    bindResetPassword();
    $('[data-user-create-form], [data-user-edit-form]').each(function () {
        syncRoleSections(this);
    });
});
