function debounce(callback, delay = 350) {
    let timeout = null;

    return (...args) => {
        clearTimeout(timeout);
        timeout = setTimeout(() => callback(...args), delay);
    };
}

let attendanceTable = null;
let memberTable = null;
let journalTable = null;

function escapeReportHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function loadMonthlySummary() {
    const $root = $('[data-laporan-monthly]');
    const $month = $('[data-laporan-monthly-month]');
    const $refresh = $('[data-laporan-monthly-refresh]');

    if (! $root.length || ! $month.length) {
        return;
    }

    const month = String($month.val() || '');
    const url = `${$root.data('laporan-monthly-url')}?month=${encodeURIComponent(month)}`;

    window.Simaq.loading.setButtonLoading($refresh, true);
    window.Simaq.ajax.request({
        url,
        notify: false,
        onSuccess(response) {
            renderMonthlySummary(response.data || {});
        },
        onFinish() {
            window.Simaq.loading.setButtonLoading($refresh, false);
        },
    });
}

function renderMonthlySummary(summary) {
    const metrics = summary.metrics || {};

    $('[data-laporan-monthly-label]').text(summary.month_label || summary.month || '-');
    $('[data-laporan-monthly-value]').each(function () {
        const key = $(this).data('laporan-monthly-value');
        const value = metrics[key] ?? 0;

        $(this).text(`${value}${key === 'average_attendance' ? '%' : ''}`);
    });

    renderMonthlyChart('meeting_trend', summary.charts?.meeting_trend || [], (item) => ({
        value: Number(item.meetings || 0),
        label: item.label || '-',
        valueLabel: `${Number(item.meetings || 0)} pertemuan`,
    }));
    renderMonthlyChart('attendance_trend', summary.charts?.attendance_trend || [], (item) => {
        const total = Number(item.attendance || 0);
        const present = Number(item.present || 0);
        const percent = total > 0 ? Math.round((present / total) * 100) : 0;

        return { value: percent, label: item.label || '-', valueLabel: `${percent}% hadir` };
    });
    renderMonthlyChart('teacher_activity', summary.charts?.teacher_activity || [], (item) => ({
        value: Number(item.meetings || 0),
        label: item.label || '-',
        valueLabel: `${Number(item.meetings || 0)} pertemuan`,
    }));
    renderMonthlyChart('participant_attendance', summary.charts?.participant_attendance || [], (item) => ({
        value: Number(item.percent || 0),
        label: item.label || '-',
        valueLabel: `${Number(item.percent || 0)}% hadir`,
    }));
    window.refreshSimaqIcons?.();
}

function renderMonthlyChart(key, items, mapper) {
    const $chart = $(`[data-laporan-monthly-chart="${key}"]`);

    if (! $chart.length) {
        return;
    }

    const rows = items.map(mapper);
    const max = Math.max(...rows.map((row) => row.value), 1);

    if (! rows.length) {
        $chart.html('<p class="rounded-2xl border border-dashed border-slate-200 p-4 text-center text-xs font-semibold text-slate-500">Belum ada data pada bulan ini.</p>');
        return;
    }

    $chart.html(rows.map((row) => `
        <div class="min-w-0">
            <div class="flex min-w-0 items-center justify-between gap-3 text-xs font-bold text-slate-600">
                <span class="min-w-0 break-words">${escapeReportHtml(row.label)}</span>
                <span class="shrink-0 text-slate-950">${escapeReportHtml(row.valueLabel)}</span>
            </div>
            <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 transition-all duration-300" style="width: ${Math.min(100, Math.max(0, (row.value / max) * 100))}%"></div>
            </div>
        </div>
    `).join(''));
}

function initAttendanceTable() {
    const $table = $('#laporan-absensi-table');

    if (! $table.length) {
        return;
    }

    attendanceTable = window.Simaq.datatable.init('#laporan-absensi-table', {
        ajax: {
            url: $table.data('datatable-url'),
            data(data) {
                data.group_id = $('[data-laporan-absensi-group]').val();
                data.date_from = $('[data-laporan-absensi-date-from]').val();
                data.date_to = $('[data-laporan-absensi-date-to]').val();
            },
        },
        columns: [
            { data: 'row_number', orderable: false, searchable: false },
            { data: 'meeting_date' },
            { data: 'group', orderable: false },
            { data: 'teacher', orderable: false },
            { data: 'topic' },
            { data: 'details_count', searchable: false },
            { data: 'present_count', searchable: false },
            { data: 'permission_count', searchable: false },
            { data: 'sick_count', searchable: false },
            { data: 'absent_count', searchable: false },
            { data: 'created_at' },
        ],
        order: [[1, 'desc']],
        columnDefs: [
            { targets: [5, 6, 7, 8, 9], className: 'dt-body-right' },
        ],
    });
}

function initMemberTable() {
    const $table = $('#laporan-anggota-table');

    if (! $table.length) {
        return;
    }

    memberTable = window.Simaq.datatable.init('#laporan-anggota-table', {
        ajax: {
            url: $table.data('datatable-url'),
            data(data) {
                data.gender = $('[data-laporan-anggota-gender]').val();
                data.status = $('[data-laporan-anggota-status]').val();
            },
        },
        columns: [
            { data: 'row_number', orderable: false, searchable: false },
            { data: 'name' },
            { data: 'gender' },
            { data: 'phone' },
            { data: 'joined_at' },
            { data: 'status' },
            { data: 'active_memberships_count', searchable: false },
            { data: 'journals_count', searchable: false },
        ],
        order: [[1, 'asc']],
        columnDefs: [
            { targets: [5, 6, 7], className: 'dt-body-right' },
        ],
        drawCallback() {
            window.refreshSimaqIcons?.();
        },
    });
}

function initJournalTable() {
    const $table = $('#laporan-jurnal-table');

    if (! $table.length) {
        return;
    }

    journalTable = window.Simaq.datatable.init('#laporan-jurnal-table', {
        ajax: {
            url: $table.data('datatable-url'),
            data(data) {
                data.group_id = $('[data-laporan-jurnal-group]').val();
                data.user_id = $('[data-laporan-jurnal-member]').val();
                data.date_from = $('[data-laporan-jurnal-date-from]').val();
                data.date_to = $('[data-laporan-jurnal-date-to]').val();
            },
        },
        columns: [
            { data: 'row_number', orderable: false, searchable: false },
            { data: 'journal_date' },
            { data: 'member', orderable: false },
            { data: 'group', orderable: false },
            { data: 'teacher', orderable: false },
            { data: 'topic' },
            { data: 'next_target', visible: false, searchable: false },
            { data: 'created_at' },
        ],
        order: [[1, 'desc']],
    });
}

function bindFilters() {
    const attendanceSearch = debounce(function () {
        attendanceTable?.search($(this).val()).draw();
    });
    const memberSearch = debounce(function () {
        memberTable?.search($(this).val()).draw();
    });
    const journalSearch = debounce(function () {
        journalTable?.search($(this).val()).draw();
    });

    $(document).on('input', '[data-laporan-absensi-search]', attendanceSearch);
    $(document).on('input', '[data-laporan-anggota-search]', memberSearch);
    $(document).on('input', '[data-laporan-jurnal-search]', journalSearch);

    $(document).on('change', '[data-laporan-absensi-group], [data-laporan-absensi-date-from], [data-laporan-absensi-date-to]', () => attendanceTable?.ajax.reload());
    $(document).on('change', '[data-laporan-anggota-gender], [data-laporan-anggota-status]', () => memberTable?.ajax.reload());
    $(document).on('change', '[data-laporan-jurnal-group], [data-laporan-jurnal-member], [data-laporan-jurnal-date-from], [data-laporan-jurnal-date-to]', () => journalTable?.ajax.reload());

    $(document).on('click', '[data-laporan-absensi-reset]', () => {
        $('[data-laporan-absensi-search], [data-laporan-absensi-group], [data-laporan-absensi-date-from], [data-laporan-absensi-date-to]').val('');
        attendanceTable?.search('').ajax.reload();
    });
    $(document).on('click', '[data-laporan-anggota-reset]', () => {
        $('[data-laporan-anggota-search], [data-laporan-anggota-gender], [data-laporan-anggota-status]').val('');
        memberTable?.search('').ajax.reload();
    });
    $(document).on('click', '[data-laporan-jurnal-reset]', () => {
        $('[data-laporan-jurnal-search], [data-laporan-jurnal-group], [data-laporan-jurnal-member], [data-laporan-jurnal-date-from], [data-laporan-jurnal-date-to]').val('');
        journalTable?.search('').ajax.reload();
    });
}

function bindMonthlyReport() {
    $(document)
        .off('change.laporanMonthly', '[data-laporan-monthly-month]')
        .on('change.laporanMonthly', '[data-laporan-monthly-month]', loadMonthlySummary)
        .off('click.laporanMonthly', '[data-laporan-monthly-refresh]')
        .on('click.laporanMonthly', '[data-laporan-monthly-refresh]', loadMonthlySummary);
}

$(function () {
    bindMonthlyReport();
    loadMonthlySummary();
    initAttendanceTable();
    initMemberTable();
    initJournalTable();
    bindFilters();
});
