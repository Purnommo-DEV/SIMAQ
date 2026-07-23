function debounce(callback, delay = 350) {
    let timeout = null;

    return (...args) => {
        clearTimeout(timeout);
        timeout = setTimeout(() => callback(...args), delay);
    };
}

let attendanceTable = null;
let participantTable = null;
let journalTable = null;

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

function initParticipantTable() {
    const $table = $('#laporan-peserta-table');

    if (! $table.length) {
        return;
    }

    participantTable = window.Simaq.datatable.init('#laporan-peserta-table', {
        ajax: {
            url: $table.data('datatable-url'),
            data(data) {
                data.gender = $('[data-laporan-peserta-gender]').val();
                data.status = $('[data-laporan-peserta-status]').val();
            },
        },
        columns: [
            { data: 'row_number', orderable: false, searchable: false },
            { data: 'full_name' },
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
                data.participant_id = $('[data-laporan-jurnal-participant]').val();
                data.date_from = $('[data-laporan-jurnal-date-from]').val();
                data.date_to = $('[data-laporan-jurnal-date-to]').val();
            },
        },
        columns: [
            { data: 'row_number', orderable: false, searchable: false },
            { data: 'journal_date' },
            { data: 'participant', orderable: false },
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
    const participantSearch = debounce(function () {
        participantTable?.search($(this).val()).draw();
    });
    const journalSearch = debounce(function () {
        journalTable?.search($(this).val()).draw();
    });

    $(document).on('input', '[data-laporan-absensi-search]', attendanceSearch);
    $(document).on('input', '[data-laporan-peserta-search]', participantSearch);
    $(document).on('input', '[data-laporan-jurnal-search]', journalSearch);

    $(document).on('change', '[data-laporan-absensi-group], [data-laporan-absensi-date-from], [data-laporan-absensi-date-to]', () => attendanceTable?.ajax.reload());
    $(document).on('change', '[data-laporan-peserta-gender], [data-laporan-peserta-status]', () => participantTable?.ajax.reload());
    $(document).on('change', '[data-laporan-jurnal-group], [data-laporan-jurnal-participant], [data-laporan-jurnal-date-from], [data-laporan-jurnal-date-to]', () => journalTable?.ajax.reload());

    $(document).on('click', '[data-laporan-absensi-reset]', () => {
        $('[data-laporan-absensi-search], [data-laporan-absensi-group], [data-laporan-absensi-date-from], [data-laporan-absensi-date-to]').val('');
        attendanceTable?.search('').ajax.reload();
    });
    $(document).on('click', '[data-laporan-peserta-reset]', () => {
        $('[data-laporan-peserta-search], [data-laporan-peserta-gender], [data-laporan-peserta-status]').val('');
        participantTable?.search('').ajax.reload();
    });
    $(document).on('click', '[data-laporan-jurnal-reset]', () => {
        $('[data-laporan-jurnal-search], [data-laporan-jurnal-group], [data-laporan-jurnal-participant], [data-laporan-jurnal-date-from], [data-laporan-jurnal-date-to]').val('');
        journalTable?.search('').ajax.reload();
    });
}

$(function () {
    initAttendanceTable();
    initParticipantTable();
    initJournalTable();
    bindFilters();
});
