let timelinePesertaTable = null;

const INDONESIAN_DAYS = ['Ahad', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const INDONESIAN_MONTHS = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
];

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
    const $table = $('#timeline-peserta-table');

    if (!$table.length) {
        return;
    }

    timelinePesertaTable = window.Simaq.datatable.init('#timeline-peserta-table', {
        ajax: {
            url: $table.data('datatable-url'),
        },
        columns: [
            { data: 'row_number', name: 'row_number', orderable: false, searchable: false },
            { data: 'full_name', name: 'full_name' },
            { data: 'gender', name: 'gender' },
            { data: 'phone', name: 'phone' },
            { data: 'joined_at', name: 'joined_at' },
            { data: 'status', name: 'status' },
            { data: 'journals_count', name: 'journals_count', searchable: false },
            { data: 'latest_journal', name: 'latest_journal', searchable: false },
            { data: 'actions', name: 'actions', orderable: false, searchable: false },
        ],
        order: [[1, 'asc']],
        columnDefs: [
            { targets: [5, 6, 8], className: 'dt-body-right' },
        ],
        drawCallback() {
            window.refreshSimaqIcons?.();
        },
    });
}

function bindFilters() {
    const search = debounce(function () {
        timelinePesertaTable?.search($(this).val()).draw();
    });

    $(document).on('input', '[data-timeline-peserta-search]', search);
    $(document).on('click', '[data-timeline-peserta-reset-filter]', () => {
        $('[data-timeline-peserta-search]').val('');
        timelinePesertaTable?.search('').ajax.reload();
    });
}

function bindShow() {
    $(document).on('click', '[data-timeline-peserta-action="show"]', function () {
        const url = routeFromTemplate($('#timeline-peserta-table').data('show-url-template'), $(this).data('id'));

        window.Simaq.ajax.request({
            url,
            notify: false,
            onSuccess(response) {
                fillShow(response.data.participant, response.data.journals || []);
                window.SimaqFoundation.openModal('timeline-peserta-show-modal');
            },
        });
    });
}

function fillShow(participant, journals) {
    $('[data-timeline-peserta-show="full_name"]').text(participant.full_name || '-');
    $('[data-timeline-peserta-show="gender_label"]').text(participant.gender_label || '-');
    $('[data-timeline-peserta-show="phone"]').text(participant.phone || '-');
    $('[data-timeline-peserta-show="status_label"]').text(participant.status_label || '-');
    $('[data-timeline-peserta-avatar]').text((participant.full_name || '?').trim().charAt(0).toUpperCase());

    const $items = $('[data-timeline-peserta-items]');
    const $empty = $('[data-timeline-peserta-empty]');

    $items.empty();
    $empty.toggleClass('hidden', journals.length > 0);

    $items.append(learningHistoryTimeline(journals));

    window.refreshSimaqIcons?.();
}

function learningHistoryTimeline(journals) {
    const records = [...journals].sort((first, second) => {
        const firstDate = parseJournalDate(first?.journal_date || first?.journal_date_label)?.getTime() || 0;
        const secondDate = parseJournalDate(second?.journal_date || second?.journal_date_label)?.getTime() || 0;

        return secondDate - firstDate;
    });

    return `
        <div class="grid gap-4">
            ${records.map((journal) => journalRecordCard(journal)).join('')}
        </div>
    `;
}

function journalRecordCard(journal) {
    const date = journalDateParts(journal);

    return `
        <article class="min-w-0 rounded-3xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <dl class="divide-y divide-slate-100">
                ${learningHistoryItem('Hari & Tanggal', date.fullDate, 'calendar-days')}
                ${learningHistoryItem('Nama Guru', journal.teacher_label || 'Guru tidak diketahui', 'graduation-cap')}
                ${learningHistoryItem('Materi', journal.topic || '-', 'book-open-check')}
                ${learningHistoryItem('Catatan Guru', journal.note || '-', 'notebook-pen')}
            </dl>
        </article>
    `;
}

function learningHistoryItem(label, value, icon) {
    return `
        <div class="grid min-w-0 gap-1.5 py-3 first:pt-0 last:pb-0 sm:grid-cols-[minmax(0,10rem)_minmax(0,1fr)] sm:gap-4">
            <dt class="flex items-center gap-2 text-xs font-black uppercase text-slate-500">
                <i data-lucide="${icon}" class="h-4 w-4 shrink-0 text-emerald-600"></i>
                ${escapeHtml(label)}
            </dt>
            <dd class="whitespace-pre-line break-words text-sm font-semibold leading-6 text-slate-900">${escapeHtml(value || '-')}</dd>
        </div>
    `;
}

function journalDateParts(journal) {
    const parsed = parseJournalDate(journal?.journal_date || journal?.journal_date_label);

    if (! parsed) {
        return {
            fullDate: journal?.journal_date_label || '-',
        };
    }

    return {
        fullDate: `${INDONESIAN_DAYS[parsed.getDay()]}, ${parsed.getDate()} ${INDONESIAN_MONTHS[parsed.getMonth()]} ${parsed.getFullYear()}`,
    };
}

function parseJournalDate(value) {
    if (! value) {
        return null;
    }

    const text = String(value);
    const iso = text.match(/^(\d{4})-(\d{2})-(\d{2})$/);
    const slash = text.match(/^(\d{2})\/(\d{2})\/(\d{4})$/);

    if (iso) {
        return new Date(Number(iso[1]), Number(iso[2]) - 1, Number(iso[3]));
    }

    if (slash) {
        return new Date(Number(slash[3]), Number(slash[2]) - 1, Number(slash[1]));
    }

    return null;
}

function escapeHtml(value) {
    return String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

$(function () {
    initDataTable();
    bindFilters();
    bindShow();
});
