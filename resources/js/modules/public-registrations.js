let registrationTable = null;

function registrationRoute(template, id) {
    return template.replace('__ID__', id);
}

function registrationDebounce(callback, delay = 350) {
    let timeout = null;

    return (...args) => {
        clearTimeout(timeout);
        timeout = setTimeout(() => callback(...args), delay);
    };
}

function registrationTableElement() {
    return $('#registration-table');
}

function initRegistrationTable() {
    const $table = registrationTableElement();

    if (!$table.length) {
        return;
    }

    registrationTable = window.Simaq.datatable.init('#registration-table', {
        ajax: {
            url: $table.data('datatable-url'),
            data(data) {
                data.status = $('[data-registration-status-filter]').val();
                data.gender = $('[data-registration-gender-filter]').val();
                data.group_id = $('[data-registration-group-filter]').val();
            },
        },
        columns: [
            { data: 'row_number', orderable: false, searchable: false },
            { data: 'full_name', name: 'full_name' },
            { data: 'username', name: 'username' },
            { data: 'gender', name: 'gender' },
            { data: 'phone', name: 'phone' },
            { data: 'group', orderable: false },
            { data: 'status', name: 'status' },
            { data: 'created_at', name: 'created_at' },
            { data: 'actions', orderable: false, searchable: false },
        ],
        order: [[7, 'desc']],
        columnDefs: [
            { targets: [6, 8], className: 'dt-body-right' },
        ],
        drawCallback() {
            window.refreshSimaqIcons?.();
        },
    });
}

function bindRegistrationFilters() {
    const search = registrationDebounce(function () {
        registrationTable?.search($(this).val()).draw();
    });

    $(document).on('input', '[data-registration-search]', search);
    $(document).on('change', '[data-registration-status-filter], [data-registration-gender-filter], [data-registration-group-filter]', () => {
        registrationTable?.ajax.reload();
    });
    $(document).on('click', '[data-registration-status-chip]', function () {
        $('[data-registration-status-filter]').val($(this).data('registration-status-chip'));
        registrationTable?.ajax.reload();
    });
    $(document).on('click', '[data-registration-reset-filter]', () => {
        $('[data-registration-search]').val('');
        $('[data-registration-status-filter], [data-registration-gender-filter], [data-registration-group-filter]').val('');
        registrationTable?.search('').ajax.reload();
    });
}

function loadRegistration(id, onSuccess) {
    const url = registrationRoute(registrationTableElement().data('show-url-template'), id);

    window.Simaq.ajax.request({
        url,
        notify: false,
        onSuccess(response) {
            onSuccess(response.data.registration);
        },
    });
}

function bindRegistrationShow() {
    $(document).on('click', '[data-registration-action="show"]', function () {
        loadRegistration($(this).data('id'), (registration) => {
            Object.entries(registration).forEach(([key, value]) => {
                $(`[data-registration-show="${key}"]`).text(value || '-');
            });
            window.SimaqFoundation.openModal('registration-show-modal');
        });
    });
}

function bindRegistrationApproval() {
    $(document).on('click', '[data-registration-action="approve"]', function () {
        const id = $(this).data('id');

        loadRegistration(id, (registration) => {
            const $form = $('[data-registration-approve-form]');
            $form.attr('action', registrationRoute(registrationTableElement().data('approve-url-template'), id));
            window.Simaq.form.reset($form[0]);
            $('[data-registration-approve-name]').text(registration.full_name || '-');
            window.SimaqFoundation.openModal('registration-approve-modal');
        });
    });

    $(document).on('submit', '[data-registration-approve-form]', function (event) {
        event.preventDefault();
        submitRegistrationDecision(this, 'registration-approve-modal');
    });
}

function bindRegistrationRejection() {
    $(document).on('click', '[data-registration-action="reject"]', function () {
        const id = $(this).data('id');

        loadRegistration(id, (registration) => {
            const $form = $('[data-registration-reject-form]');
            $form.attr('action', registrationRoute(registrationTableElement().data('reject-url-template'), id));
            window.Simaq.form.reset($form[0]);
            $('[data-registration-reject-name]').text(registration.full_name || '-');
            window.SimaqFoundation.openModal('registration-reject-modal');
        });
    });

    $(document).on('submit', '[data-registration-reject-form]', function (event) {
        event.preventDefault();
        submitRegistrationDecision(this, 'registration-reject-modal');
    });
}

function submitRegistrationDecision(form, modalId) {
    const $button = $(form).find('[type="submit"]').first();

    window.Simaq.form.clearErrors(form);
    window.Simaq.loading.setButtonLoading($button, true);
    window.Simaq.ajax.request({
        url: form.action,
        method: 'POST',
        data: window.Simaq.form.formData(form),
        form,
        onSuccess() {
            window.SimaqFoundation.closeModal(modalId);
            window.Simaq.form.reset(form);
            window.Simaq.datatable.reload(registrationTable);
        },
        onFinish() {
            window.Simaq.loading.setButtonLoading($button, false);
        },
    });
}

$(function () {
    initRegistrationTable();
    bindRegistrationFilters();
    bindRegistrationShow();
    bindRegistrationApproval();
    bindRegistrationRejection();
});
