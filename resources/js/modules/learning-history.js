let learningHistoryTable = null;
let activeHistoryMemberId = null;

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
    const $table = $('#learning-history-table');

    if (!$table.length) {
        return;
    }

    const teacherWorkflow = String($table.data('teacher-workflow')) === 'true';
    const columns = teacherWorkflow
        ? [
            { data: 'row_number', name: 'row_number', orderable: false, searchable: false },
            { data: 'participant', name: 'participant' },
            { data: 'username', name: 'username' },
            { data: 'group_label', name: 'group_label' },
            { data: 'gender', name: 'gender' },
            { data: 'latest_topic', name: 'latest_topic', searchable: false },
            { data: 'latest_journal', name: 'latest_journal', searchable: false },
            { data: 'actions', name: 'actions', orderable: false, searchable: false },
        ]
        : [
            { data: 'row_number', name: 'row_number', orderable: false, searchable: false },
            { data: 'name', name: 'name' },
            { data: 'gender', name: 'gender' },
            { data: 'phone', name: 'phone' },
            { data: 'joined_at', name: 'joined_at' },
            { data: 'status', name: 'status' },
            { data: 'journals_count', name: 'journals_count', searchable: false },
            { data: 'latest_journal', name: 'latest_journal', searchable: false },
            { data: 'actions', name: 'actions', orderable: false, searchable: false },
        ];

    learningHistoryTable = window.Simaq.datatable.init('#learning-history-table', {
        ajax: {
            url: $table.data('datatable-url'),
        },
        columns,
        order: [[1, 'asc']],
        columnDefs: [
            { targets: teacherWorkflow ? [4, 6, 7] : [5, 6, 8], className: 'dt-body-right' },
        ],
        drawCallback() {
            window.refreshSimaqIcons?.();
        },
    });
}

function bindFilters() {
    const search = debounce(function () {
        learningHistoryTable?.search($(this).val()).draw();
    });

    $(document).on('input', '[data-learning-history-search]', search);
    $(document).on('click', '[data-learning-history-reset-filter]', () => {
        $('[data-learning-history-search]').val('');
        learningHistoryTable?.search('').ajax.reload();
    });
}

function bindShow() {
    $(document).on('click', '[data-learning-history-action="show"]', function () {
        const memberId = $(this).data('id');
        const url = routeFromTemplate($('#learning-history-table').data('show-url-template'), memberId);
        activeHistoryMemberId = memberId;

        window.Simaq.ajax.request({
            url,
            notify: false,
            onSuccess(response) {
                fillShow(response.data.member, response.data.journals || []);
                window.SimaqFoundation.openModal('learning-history-show-modal');
            },
        });
    });
}

function fillShow(member, journals) {
    $('[data-learning-history-show="name"]').text(member.name || '-');
    $('[data-learning-history-show="gender_label"]').text(member.gender_label || '-');
    $('[data-learning-history-show="phone"]').text(member.phone || '-');
    $('[data-learning-history-show="status_label"]').text(member.status_label || '-');
    $('[data-learning-history-avatar]').text((member.name || '?').trim().charAt(0).toUpperCase());

    const $items = $('[data-learning-history-items]');
    const $empty = $('[data-learning-history-empty]');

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
    const timelineStatus = journal.is_latest_record
        ? 'Progress Terbaru'
        : (journal.timeline_status_label || 'Riwayat Guru Sebelumnya');
    const statusClass = journal.is_latest_record
        ? 'bg-emerald-50 text-emerald-800 ring-emerald-600/15'
        : 'bg-slate-100 text-slate-600 ring-slate-400/20';
    const actions = [];

    if (journal.can_update) {
        actions.push(`<a href="${journalEditUrl(journal.id)}" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-white px-3 py-2 text-xs font-black text-emerald-700 shadow-sm transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-600" data-learning-history-action="edit" data-id="${escapeHtml(journal.id)}">
                <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                Edit Catatan
            </a>`);
    }

    if (journal.can_delete) {
        actions.push(`<button type="button" data-learning-history-action="delete" data-id="${escapeHtml(journal.id)}" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-red-200 bg-white px-3 py-2 text-xs font-black text-red-700 shadow-sm transition hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-600">
                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                Hapus
            </button>`);
    }

    const action = actions.length
        ? `<div class="flex flex-wrap gap-2">${actions.join('')}</div>`
        : '<span class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-slate-100 px-3 py-2 text-xs font-black text-slate-500 ring-1 ring-slate-300/40"><i data-lucide="lock-keyhole" class="h-3.5 w-3.5"></i>Read Only</span>';

    return `
        <article class="min-w-0 rounded-3xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-4 flex flex-col gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                <span class="inline-flex w-fit items-center gap-2 rounded-full px-3 py-1 text-xs font-black ring-1 ${statusClass}">
                    <i data-lucide="badge-check" class="h-3.5 w-3.5"></i>
                    ${escapeHtml(timelineStatus)}
                </span>
                ${action}
            </div>
            <dl class="divide-y divide-slate-100">
                ${learningHistoryItem('Hari & Tanggal', date.fullDate, 'calendar-days')}
                ${learningHistoryItem('Nama Guru', journal.teacher_label || 'Guru tidak diketahui', 'graduation-cap')}
                ${learningHistoryItem('Materi', journal.topic || '-', 'book-open-check')}
                ${learningHistoryItem('Catatan Guru', journal.note || '-', 'notebook-pen')}
            </dl>
        </article>
    `;
}

function journalEditUrl(id) {
    const baseUrl = $('#learning-history-table').data('journal-edit-url');

    return `${baseUrl}?edit_journal_id=${encodeURIComponent(id)}`;
}

function bindDelete() {
    $(document).on('click', '[data-learning-history-action="delete"]', function () {
        const $table = $('#learning-history-table');
        const url = routeFromTemplate($table.data('journal-delete-url-template'), $(this).data('id'));

        window.Simaq.alert.confirmDelete({
            title: 'Hapus catatan belajar?',
            text: 'Hanya catatan milik Guru yang sedang login yang dapat dihapus.',
        }).then((result) => {
            if (! result.isConfirmed) {
                return;
            }

            window.Simaq.ajax.request({
                url,
                method: 'DELETE',
                onSuccess() {
                    window.Simaq.datatable.reload(learningHistoryTable);

                    if (! activeHistoryMemberId) {
                        return;
                    }

                    const historyUrl = routeFromTemplate($table.data('show-url-template'), activeHistoryMemberId);

                    window.Simaq.ajax.request({
                        url: historyUrl,
                        notify: false,
                        onSuccess(response) {
                            fillShow(response.data.member, response.data.journals || []);
                        },
                    });
                },
            });
        });
    });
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
    bindDelete();
});
