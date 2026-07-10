let timelinePesertaTable = null;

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

    groupedLearningHistories(journals).forEach((group, index) => {
        $items.append(journalCard(group, index));
    });

    window.refreshSimaqIcons?.();
}

function groupedLearningHistories(journals) {
    return journals.reduce((groups, journal) => {
        const teacher = journal.teacher_label || 'Guru tidak diketahui';
        const existing = groups.find((group) => group.teacher === teacher);

        if (existing) {
            existing.journals.push(journal);
            return groups;
        }

        groups.push({
            teacher,
            journals: [journal],
        });

        return groups;
    }, []);
}

function bindLearningHistoryAccordion() {
    $(document).on('click', '[data-timeline-learning-history-toggle]', function () {
        const $button = $(this);
        const panelId = $button.attr('data-timeline-learning-history-toggle');
        const $history = $button.closest('[data-timeline-peserta-items]');
        const $panel = $history.find(`#${panelId}`);
        const isOpen = $button.attr('aria-expanded') === 'true';

        $history.find('[data-timeline-learning-history-toggle]').attr('aria-expanded', 'false');
        $history.find('[data-timeline-learning-history-panel]').addClass('hidden').attr('aria-hidden', 'true');
        $history.find('[data-timeline-learning-history-chevron]').attr('data-lucide', 'chevron-down');

        if (! isOpen) {
            $button.attr('aria-expanded', 'true');
            $panel.removeClass('hidden').attr('aria-hidden', 'false');
            $button.find('[data-timeline-learning-history-chevron]').attr('data-lucide', 'chevron-up');
        }

        window.refreshSimaqIcons?.();
    });
}

function journalCard(group, groupIndex) {
    const panelId = `timeline-learning-history-${Date.now()}-${groupIndex}`;
    const isOpen = groupIndex === 0;

    return `
        <article class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
            <button type="button" data-timeline-learning-history-toggle="${panelId}" aria-expanded="${isOpen ? 'true' : 'false'}" class="flex min-h-16 w-full items-center justify-between gap-3 px-4 py-3 text-left transition hover:bg-emerald-50/60 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-emerald-500">
                <span class="flex min-w-0 items-center gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700">
                        <i data-lucide="graduation-cap" class="h-5 w-5"></i>
                    </span>
                    <span class="min-w-0">
                        <span class="block break-words text-sm font-black text-slate-950">${escapeHtml(group.teacher)}</span>
                        <span class="mt-0.5 block text-xs font-semibold text-slate-500">${group.journals.length} catatan pembinaan</span>
                    </span>
                </span>
                <i data-lucide="${isOpen ? 'chevron-up' : 'chevron-down'}" data-timeline-learning-history-chevron class="h-4 w-4 shrink-0 text-slate-400"></i>
            </button>

            <div id="${panelId}" data-timeline-learning-history-panel aria-hidden="${isOpen ? 'false' : 'true'}" class="${isOpen ? '' : 'hidden'} border-t border-slate-100 bg-slate-50/70 p-3">
                <div class="grid gap-3">
                    ${group.journals.map(journalRecordCard).join('')}
                </div>
            </div>
        </article>
    `;
}

function journalRecordCard(journal) {
    return `
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-black uppercase text-slate-400">Pelajaran</p>
                    <p class="mt-1 break-words text-sm font-black text-slate-950">${escapeHtml(journal.topic || '-')}</p>
                    <p class="mt-1 break-words text-xs font-semibold text-slate-500">${escapeHtml(journal.group_label || '-')}</p>
                </div>
                <span class="inline-flex w-fit rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">${escapeHtml(journal.journal_date_label || '-')}</span>
            </div>
            <dl class="mt-3 grid gap-2">
                <div class="rounded-2xl bg-slate-50 p-3">
                    <dt class="text-xs font-black uppercase text-slate-400">Catatan Guru</dt>
                    <dd class="mt-1 whitespace-pre-line break-words text-sm font-medium leading-6 text-slate-700">${escapeHtml(journal.note || '-')}</dd>
                </div>
                <div class="rounded-2xl bg-amber-50 p-3 ring-1 ring-amber-100">
                    <dt class="text-xs font-black uppercase text-amber-700">Target</dt>
                    <dd class="mt-1 whitespace-pre-line break-words text-sm font-semibold leading-6 text-amber-950">${escapeHtml(journal.next_target || '-')}</dd>
                </div>
                <div class="rounded-2xl bg-emerald-50 p-3 ring-1 ring-emerald-100">
                    <dt class="text-xs font-black uppercase text-emerald-700">Evaluasi</dt>
                    <dd class="mt-1 whitespace-pre-line break-words text-sm font-medium leading-6 text-emerald-950">${escapeHtml(journal.note || '-')}</dd>
                </div>
            </dl>
        </div>
    `;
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
    bindLearningHistoryAccordion();
});
