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

function groupOptions($form) {
    const $groupSelect = $form.find('[data-jadwal-halaqoh-group-select]');
    let options = $groupSelect.data('jadwal-group-options');

    if (! options) {
        options = $groupSelect.find('option[value!=""]').map(function () {
            return {
                value: String(this.value),
                label: this.textContent,
                teacherKey: String(this.dataset.teacherKey || ''),
            };
        }).get();
        $groupSelect.data('jadwal-group-options', options);
    }

    return options;
}

function syncTeacherGroups($form, teacherKey = '', selectedGroupId = '') {
    const $groupSelect = $form.find('[data-jadwal-halaqoh-group-select]');
    const options = groupOptions($form).filter((option) => option.teacherKey === teacherKey);

    $groupSelect.empty().append($('<option>', {
        value: '',
        text: teacherKey ? 'Pilih halaqoh' : 'Pilih guru terlebih dahulu',
    }));

    options.forEach((option) => {
        $groupSelect.append($('<option>', {
            value: option.value,
            text: option.label,
        }).attr('data-teacher-key', option.teacherKey));
    });

    $groupSelect.prop('disabled', ! teacherKey).val(String(selectedGroupId || ''));
}

function teacherKeyForGroup($form, groupId) {
    return groupOptions($form).find((option) => option.value === String(groupId))?.teacherKey || '';
}

function resetTeacherGroup($form) {
    $form.find('[data-jadwal-halaqoh-teacher-select]').val('');
    syncTeacherGroups($form);
}

function initTeacherGroupSelectors() {
    $('[data-jadwal-halaqoh-create-form], [data-jadwal-halaqoh-edit-form]').each(function () {
        resetTeacherGroup($(this));
    });

    $(document).on('change', '[data-jadwal-halaqoh-teacher-select]', function () {
        const $form = $(this).closest('form');
        syncTeacherGroups($form, String($(this).val() || ''));
    });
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
                data.date_from = $('[data-jadwal-halaqoh-date-from]').val();
                data.date_to = $('[data-jadwal-halaqoh-date-to]').val();
                data.status = $('[data-jadwal-halaqoh-status-filter]').val();
            },
        },
        columns: [
            { data: 'row_number', name: 'row_number', orderable: false, searchable: false },
            { data: 'schedule_date', name: 'schedule_date' },
            { data: 'group', name: 'group', orderable: false },
            { data: 'teacher', name: 'teacher', orderable: false },
            { data: 'time', name: 'time' },
            { data: 'location', name: 'location' },
            { data: 'topic', name: 'topic' },
            { data: 'status', name: 'status' },
            { data: 'created_at', name: 'created_at' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false },
        ],
        order: [[1, 'asc']],
        columnDefs: [
            { targets: [7, 9], className: 'dt-body-right' },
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
    $(document).on('change', '[data-jadwal-halaqoh-group-filter], [data-jadwal-halaqoh-date-from], [data-jadwal-halaqoh-date-to], [data-jadwal-halaqoh-status-filter]', () => jadwalHalaqohTable?.ajax.reload());
    $(document).on('click', '[data-jadwal-halaqoh-reset-filter]', () => {
        $('[data-jadwal-halaqoh-search]').val('');
        $('[data-jadwal-halaqoh-group-filter]').val('');
        $('[data-jadwal-halaqoh-date-from]').val('');
        $('[data-jadwal-halaqoh-date-to]').val('');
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
                resetTeacherGroup($(form));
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
    $('[data-jadwal-halaqoh-show="schedule_date_label"]').text(schedule.schedule_date_label || '-');
    $('[data-jadwal-halaqoh-show="time"]').text(schedule.time || '-');
    $('[data-jadwal-halaqoh-show="location_label"]').text(schedule.location_label || '-');
    $('[data-jadwal-halaqoh-show="topic"]').text(schedule.topic || '-');
    $('[data-jadwal-halaqoh-show="status_label"]').text(schedule.status_label || '-');
    $('[data-jadwal-halaqoh-show="notes"]').text(schedule.notes || '-');
    $('[data-jadwal-halaqoh-show="updated_at"]').text(schedule.updated_at || '-');
}

function fillEdit(schedule, updateUrl) {
    const $form = $('[data-jadwal-halaqoh-edit-form]');
    const teacherKey = teacherKeyForGroup($form, schedule.group_id);

    $form.attr('action', updateUrl);
    $form.find('[data-jadwal-halaqoh-teacher-select]').val(teacherKey);
    syncTeacherGroups($form, teacherKey, schedule.group_id);
    $form.find('[name="schedule_date"]').val(schedule.schedule_date || '');
    $form.find('[name="start_time"]').val(schedule.start_time || '');
    $form.find('[name="end_time"]').val(schedule.end_time || '');
    $form.find('[name="location"]').val(schedule.location || '');
    $form.find('[name="topic"]').val(schedule.topic || '');
    $form.find('[name="notes"]').val(schedule.notes || '');
    $form.find('[name="status"]').val(schedule.status || 'active');
    window.Simaq.form.clearErrors($form);
}

$(function () {
    initTeacherGroupSelectors();
    initDataTable();
    bindFilters();
    bindCreate();
    bindShow();
    bindEdit();
    bindDelete();
});
