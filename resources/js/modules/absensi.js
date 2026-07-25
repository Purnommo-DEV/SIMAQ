let absensiTable = null;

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

function statuses() {
    return $('#absensi-table').data('statuses') || [];
}

function initDataTable() {
    const $table = $('#absensi-table');

    if (! $table.length) {
        return;
    }

    absensiTable = window.Simaq.datatable.init('#absensi-table', {
        ajax: {
            url: $table.data('datatable-url'),
            data(data) {
                data.group_id = $('[data-absensi-group-filter]').val();
                data.date_from = $('[data-absensi-date-from]').val();
                data.date_to = $('[data-absensi-date-to]').val();
            },
        },
        columns: [
            { data: 'row_number', name: 'row_number', orderable: false, searchable: false },
            { data: 'meeting_date', name: 'meeting_date' },
            { data: 'group', name: 'group', orderable: false },
            { data: 'teacher', name: 'teacher', orderable: false },
            { data: 'topic', name: 'topic' },
            { data: 'details_count', name: 'details_count', searchable: false },
            { data: 'present_count', name: 'present_count', searchable: false },
            { data: 'permission_count', name: 'permission_count', searchable: false },
            { data: 'sick_count', name: 'sick_count', searchable: false },
            { data: 'absent_count', name: 'absent_count', searchable: false },
            { data: 'created_at', name: 'created_at' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false },
        ],
        order: [[1, 'desc']],
        columnDefs: [
            { targets: [5, 6, 7, 8, 9, 11], className: 'dt-body-right' },
        ],
        drawCallback() {
            window.refreshSimaqIcons?.();
        },
    });
}

function bindFilters() {
    const search = debounce(function () {
        absensiTable?.search($(this).val()).draw();
    });

    $(document).on('input', '[data-absensi-search]', search);
    $(document).on('change', '[data-absensi-group-filter], [data-absensi-date-from], [data-absensi-date-to]', () => absensiTable?.ajax.reload());
    $(document).on('click', '[data-absensi-reset-filter]', () => {
        $('[data-absensi-search]').val('');
        $('[data-absensi-group-filter]').val('');
        $('[data-absensi-date-from]').val('');
        $('[data-absensi-date-to]').val('');
        absensiTable?.search('').ajax.reload();
    });
}

function bindDetailLoader() {
    $(document).on('change', '[data-absensi-group-input], [data-absensi-meeting-date-input]', function () {
        const $form = $(this).closest('form');

        if ($form.is('[data-absensi-edit-form]') && $form.data('loading-record')) {
            return;
        }

        loadMembersForForm($form);
    });
}

function bindStatusCards() {
    $(document).on('click', '[data-absensi-status-option]', function () {
        const $button = $(this);
        const $card = $button.closest('[data-absensi-detail-card]');
        const $form = $button.closest('form');

        $card.find('[data-absensi-status-select]').val($button.data('value')).trigger('change');
        syncStatusCard($card);
        updateStatusSummary($form);
    });

    $(document).on('change', '[data-absensi-status-select]', function () {
        const $card = $(this).closest('[data-absensi-detail-card]');
        const $form = $(this).closest('form');

        syncStatusCard($card);
        updateStatusSummary($form);
    });
}

function bindCreate() {
    $(document).on('submit', '[data-absensi-create-form]', function (event) {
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
                renderDetailRows($(form), []);
                window.SimaqFoundation.closeModal('absensi-create-modal');
                window.Simaq.datatable.reload(absensiTable);
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindShow() {
    $(document).on('click', '[data-absensi-action="show"]', function () {
        const url = routeFromTemplate($('#absensi-table').data('show-url-template'), $(this).data('id'));

        window.Simaq.ajax.request({
            url,
            notify: false,
            onSuccess(response) {
                fillShow(response.data.attendance);
                window.SimaqFoundation.openModal('absensi-show-modal');
            },
        });
    });
}

function bindEdit() {
    $(document).on('click', '[data-absensi-action="edit"]', function () {
        const id = $(this).data('id');
        const showUrl = routeFromTemplate($('#absensi-table').data('show-url-template'), id);
        const updateUrl = routeFromTemplate($('#absensi-table').data('update-url-template'), id);

        window.Simaq.ajax.request({
            url: showUrl,
            notify: false,
            onSuccess(response) {
                fillEdit(response.data.attendance, updateUrl);
                window.SimaqFoundation.openModal('absensi-edit-modal');
            },
        });
    });

    $(document).on('submit', '[data-absensi-edit-form]', function (event) {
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
                window.SimaqFoundation.closeModal('absensi-edit-modal');
                window.Simaq.datatable.reload(absensiTable);
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindDelete() {
    $(document).on('click', '[data-absensi-action="delete"]', function () {
        const url = routeFromTemplate($('#absensi-table').data('destroy-url-template'), $(this).data('id'));

        window.Simaq.alert.confirmDelete({
            title: 'Hapus absensi?',
            text: 'Data absensi pertemuan beserta detail anggota akan dihapus oleh admin.',
        }).then((result) => {
            if (! result.isConfirmed) {
                return;
            }

            window.Simaq.ajax.request({
                url,
                method: 'DELETE',
                onSuccess() {
                    window.Simaq.datatable.reload(absensiTable);
                },
            });
        });
    });
}

function loadMembersForForm($form) {
    const groupId = $form.find('[data-absensi-group-input]').val();
    const meetingDate = $form.find('[data-absensi-meeting-date-input]').val();

    if (! groupId) {
        renderDetailRows($form, []);
        return;
    }

    const url = routeFromTemplate($('#absensi-table').data('members-url-template'), groupId);

    window.Simaq.ajax.request({
        url,
        data: { meeting_date: meetingDate },
        notify: false,
        onSuccess(response) {
            const members = (response.data.members || []).map((member) => ({
                user_id: member.id,
                member_profile_id: member.member_profile_id,
                member_label: member.name,
                status: 'present',
                remark: '',
            }));

            renderDetailRows($form, members);
        },
        onError() {
            renderDetailRows($form, []);
        },
    });
}

function renderDetailRows($form, details) {
    const $container = $form.find('[data-absensi-detail-container]');
    const $empty = $form.find('[data-absensi-detail-empty]');
    const $count = $form.find('[data-absensi-detail-count]');

    $container.empty();
    $count.text(details.length);
    $empty.toggleClass('hidden', details.length > 0);

    details.forEach((detail, index) => {
        $container.append(detailRow(detail, index));
    });

    $container.find('[data-absensi-detail-card]').each(function () {
        syncStatusCard($(this));
    });

    updateStatusSummary($form);
    window.refreshSimaqIcons?.();
}

function detailRow(detail, index) {
    const selectedStatus = detail.status || 'present';
    const options = statuses().map((status) => `<option value="${status.value}" ${status.value === selectedStatus ? 'selected' : ''}>${status.label}</option>`).join('');
    const statusButtons = statuses().map((status) => statusButton(status, selectedStatus)).join('');
    const memberLabel = detail.member_label || detail.participant_label || '-';
    const memberInput = detail.user_id
        ? `<input type="hidden" name="details[${index}][user_id]" value="${detail.user_id}">`
        : `<input type="hidden" name="details[${index}][participant_id]" value="${detail.participant_id || detail.member_profile_id || ''}">`;
    const initial = escapeHtml(memberLabel.trim().charAt(0).toUpperCase() || '?');

    return `
        <div data-absensi-detail-card class="overflow-hidden rounded-3xl border border-slate-200 bg-gradient-to-br from-white to-slate-50 p-3.5 shadow-sm sm:p-4">
            ${memberInput}
            <div class="grid min-w-0 gap-4 lg:grid-cols-[minmax(0,0.7fr)_minmax(0,1.3fr)] lg:items-start">
                <div class="flex min-w-0 gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-100 text-sm font-black text-emerald-800">
                        ${initial}
                    </span>
                    <div class="min-w-0">
                        <p class="break-words text-sm font-black text-slate-950">${escapeHtml(memberLabel)}</p>
                        <p class="mt-1 text-xs font-semibold text-slate-500">Anggota halaqoh</p>
                        <span data-absensi-status-label class="mt-2 inline-flex min-h-7 items-center rounded-full px-2.5 text-xs font-black"></span>
                    </div>
                </div>

                <div class="min-w-0 space-y-3">
                    <div>
                        <label class="block text-sm font-black text-slate-900">Status Kehadiran</label>
                        <select name="details[${index}][status]" required data-absensi-status-select class="sr-only">
                            ${options}
                        </select>
                        <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                            ${statusButtons}
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-black text-slate-900">Keterangan</label>
                        <input type="text" name="details[${index}][remark]" maxlength="255" value="${escapeAttribute(detail.remark || '')}" placeholder="Opsional, contoh: izin keluarga" class="mt-2 block min-h-11 w-full rounded-2xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    </div>
                </div>
            </div>
        </div>
    `;
}

function statusButton(status, selectedStatus) {
    const isActive = status.value === selectedStatus;

    return `
        <button type="button" data-absensi-status-option data-value="${status.value}" aria-pressed="${isActive ? 'true' : 'false'}" class="${statusButtonClass(status.value, isActive)}">
            ${escapeHtml(status.label)}
        </button>
    `;
}

function statusButtonClass(status, isActive) {
    const activeClasses = {
        present: 'border-emerald-600 bg-emerald-600 text-white shadow-lg shadow-emerald-700/18',
        permission: 'border-amber-500 bg-amber-500 text-white shadow-lg shadow-amber-700/16',
        sick: 'border-sky-500 bg-sky-500 text-white shadow-lg shadow-sky-700/16',
        absent: 'border-red-500 bg-red-500 text-white shadow-lg shadow-red-700/16',
    };
    const inactiveClasses = {
        present: 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100',
        permission: 'border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100',
        sick: 'border-sky-200 bg-sky-50 text-sky-800 hover:bg-sky-100',
        absent: 'border-red-200 bg-red-50 text-red-800 hover:bg-red-100',
    };

    return [
        'inline-flex min-h-11 items-center justify-center rounded-2xl border px-2 text-xs font-black transition focus:outline-none focus:ring-2 focus:ring-emerald-500',
        isActive ? activeClasses[status] || activeClasses.present : inactiveClasses[status] || inactiveClasses.present,
    ].join(' ');
}

function statusLabelClass(status) {
    const classes = {
        present: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/10',
        permission: 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/10',
        sick: 'bg-sky-50 text-sky-700 ring-1 ring-sky-600/10',
        absent: 'bg-red-50 text-red-700 ring-1 ring-red-600/10',
    };

    return classes[status] || classes.present;
}

function statusLabel(statusValue) {
    return statuses().find((status) => status.value === statusValue)?.label || statusValue || '-';
}

function syncStatusCard($card) {
    const selectedStatus = $card.find('[data-absensi-status-select]').val() || 'present';

    $card.find('[data-absensi-status-option]').each(function () {
        const $button = $(this);
        const isActive = $button.data('value') === selectedStatus;

        $button
            .attr('aria-pressed', isActive ? 'true' : 'false')
            .attr('class', statusButtonClass($button.data('value'), isActive));
    });

    $card
        .find('[data-absensi-status-label]')
        .attr('class', `mt-2 inline-flex min-h-7 items-center rounded-full px-2.5 text-xs font-black ${statusLabelClass(selectedStatus)}`)
        .text(statusLabel(selectedStatus));
}

function updateStatusSummary($form) {
    const totals = {
        present: 0,
        permission: 0,
        sick: 0,
        absent: 0,
    };

    $form.find('[data-absensi-status-select]').each(function () {
        const value = $(this).val() || 'present';

        totals[value] = (totals[value] || 0) + 1;
    });

    Object.entries(totals).forEach(([status, total]) => {
        $form.find(`[data-absensi-summary="${status}"]`).text(total);
    });
}

function fillShow(attendance) {
    $('[data-absensi-show="group_label"]').text(attendance.group_label || '-');
    $('[data-absensi-show="teacher_label"]').text(attendance.teacher_label || '-');
    $('[data-absensi-show="meeting_date_label"]').text(attendance.meeting_date_label || '-');
    $('[data-absensi-show="topic"]').text(attendance.topic || '-');
    $('[data-absensi-show="notes"]').text(attendance.notes || '-');
    $('[data-absensi-show="updated_at"]').text(attendance.updated_at || '-');

    const $container = $('[data-absensi-show-details]');
    $container.empty();

    (attendance.details || []).forEach((detail) => {
        $container.append(showDetailRow(detail));
    });
}

function showDetailRow(detail) {
    return `
        <div class="rounded-3xl border border-slate-200 bg-gradient-to-br from-white to-emerald-50/50 p-4 shadow-sm">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <p class="break-words text-sm font-black text-slate-950">${escapeHtml(detail.member_label || detail.participant_label || '-')}</p>
                    <p class="mt-1 break-words text-xs font-semibold text-slate-500">${escapeHtml(detail.remark || 'Tidak ada keterangan')}</p>
                </div>
                <span class="inline-flex min-h-8 w-fit items-center rounded-full bg-emerald-50 px-3 text-xs font-black text-emerald-700 ring-1 ring-inset ring-emerald-600/20">${escapeHtml(detail.status_label || '-')}</span>
            </div>
        </div>
    `;
}

function fillEdit(attendance, updateUrl) {
    const $form = $('[data-absensi-edit-form]');

    $form.data('loading-record', true);
    $form.attr('action', updateUrl);
    $form.find('[name="group_id"]').val(attendance.group_id || '');
    $form.find('[name="meeting_date"]').val(attendance.meeting_date || '');
    $form.find('[name="topic"]').val(attendance.topic || '');
    $form.find('[name="notes"]').val(attendance.notes || '');
    renderDetailRows($form, attendance.details || []);
    window.Simaq.form.clearErrors($form);
    $form.removeData('loading-record');
}

function escapeHtml(value) {
    return String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function escapeAttribute(value) {
    return escapeHtml(value).replaceAll('`', '&#096;');
}

function applyMeetingContext() {
    const query = new URLSearchParams(window.location.search);
    const groupId = query.get('group_id');
    const meetingDate = query.get('meeting_date');
    const $form = $('[data-absensi-create-form]');

    if (!groupId || !meetingDate || !$form.length) {
        return;
    }

    $form.find('[name="group_id"]').val(groupId);
    $form.find('[name="meeting_date"]').val(meetingDate);
    loadMembersForForm($form);
    window.SimaqFoundation.openModal('absensi-create-modal');
}

$(function () {
    initDataTable();
    bindFilters();
    bindDetailLoader();
    bindStatusCards();
    bindCreate();
    bindShow();
    bindEdit();
    bindDelete();
    applyMeetingContext();
});
