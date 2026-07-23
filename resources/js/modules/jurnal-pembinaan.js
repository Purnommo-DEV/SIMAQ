let jurnalPembinaanTable = null;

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
    const $table = $('#jurnal-pembinaan-table');

    if (! $table.length) {
        return;
    }

    jurnalPembinaanTable = window.Simaq.datatable.init('#jurnal-pembinaan-table', {
        ajax: {
            url: $table.data('datatable-url'),
            data(data) {
                data.group_id = $('[data-jurnal-pembinaan-group-filter]').val();
                data.participant_id = $('[data-jurnal-pembinaan-participant-filter]').val();
                data.date_from = $('[data-jurnal-pembinaan-date-from]').val();
                data.date_to = $('[data-jurnal-pembinaan-date-to]').val();
            },
        },
        columns: [
            { data: 'row_number', name: 'row_number', orderable: false, searchable: false },
            { data: 'journal_date', name: 'journal_date' },
            { data: 'participant', name: 'participant', orderable: false },
            { data: 'group', name: 'group', orderable: false },
            { data: 'teacher', name: 'teacher', orderable: false },
            { data: 'topic', name: 'topic' },
            { data: 'next_target', name: 'next_target', visible: false, searchable: false },
            { data: 'created_at', name: 'created_at' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false },
        ],
        order: [[1, 'desc']],
        columnDefs: [
            { targets: [8], className: 'dt-body-right' },
        ],
        drawCallback() {
            window.refreshSimaqIcons?.();
        },
    });
}

function bindFilters() {
    const search = debounce(function () {
        filterStudentCards();
        jurnalPembinaanTable?.search($(this).val()).draw();
    });

    $(document).on('input', '[data-jurnal-pembinaan-search]', search);
    $(document).on('change', '[data-jurnal-pembinaan-group-filter], [data-jurnal-pembinaan-participant-filter], [data-jurnal-pembinaan-date-from], [data-jurnal-pembinaan-date-to]', () => {
        filterStudentCards();
        jurnalPembinaanTable?.ajax.reload();
    });
    $(document).on('click', '[data-jurnal-pembinaan-reset-filter]', () => {
        $('[data-jurnal-pembinaan-search]').val('');
        $('[data-jurnal-pembinaan-group-filter]').val('');
        $('[data-jurnal-pembinaan-participant-filter]').val('');
        $('[data-jurnal-pembinaan-date-from]').val('');
        $('[data-jurnal-pembinaan-date-to]').val('');
        filterStudentCards();
        jurnalPembinaanTable?.search('').ajax.reload();
    });

    filterStudentCards();
}

function bindStudentCards() {
    $(document).on('click', '[data-student-coaching-start]', function () {
        const $card = $(this).closest('[data-student-coaching-card]');
        const $form = $('[data-jurnal-pembinaan-create-form]');

        if (! $card.length || ! $form.length) {
            return;
        }

        prepareCreateFormFromStudent($form, studentFromCard($card));
        window.SimaqFoundation.openModal('jurnal-pembinaan-create-modal');
    });

    $(document).on('click', '[data-modal-open="jurnal-pembinaan-create-modal"]', function () {
        const $form = $('[data-jurnal-pembinaan-create-form]');

        if (! $form.length || $(this).closest('[data-student-coaching-card]').length) {
            return;
        }

        window.Simaq.form.reset($form[0]);
        $form.find('[data-jurnal-pembinaan-date-input]').val(todayIsoDate());
        resetParticipantSelect($form);
        resetStudentContext($form);
    });
}

function filterStudentCards() {
    const search = String($('[data-jurnal-pembinaan-search]').val() || '').trim().toLowerCase();
    const groupId = String($('[data-jurnal-pembinaan-group-filter]').val() || '');
    const participantId = String($('[data-jurnal-pembinaan-participant-filter]').val() || '');
    let visibleCount = 0;

    $('[data-student-coaching-card]').each(function () {
        const $card = $(this);
        const cardSearch = String($card.attr('data-student-search') || '');
        const groupIds = String($card.attr('data-student-group-ids') || '');
        const cardParticipantId = String($card.attr('data-student-id') || '');
        const matchesSearch = ! search || cardSearch.includes(search);
        const matchesGroup = ! groupId || groupIds.includes(`|${groupId}|`);
        const matchesParticipant = ! participantId || cardParticipantId === participantId;
        const isVisible = matchesSearch && matchesGroup && matchesParticipant;

        $card.toggleClass('hidden', ! isVisible);

        if (isVisible) {
            visibleCount += 1;
        }
    });

    $('[data-student-coaching-card]').removeClass('md:col-span-2');
    const $visibleCards = $('[data-student-coaching-card]').not('.hidden');

    if (visibleCount % 2 === 1) {
        $visibleCards.last().addClass('md:col-span-2');
    }

    $('[data-student-coaching-empty]').toggleClass('hidden', visibleCount > 0);
    $('[data-student-card-visible-count]').text(visibleCount);
    updateLearningProgress();
}

function studentFromCard($card) {
    return {
        id: String($card.attr('data-student-id') || ''),
        name: String($card.attr('data-student-display-name') || ''),
        initial: String($card.attr('data-student-initial') || '?'),
        groupLabel: String($card.attr('data-student-group-label') || '-'),
        defaultGroupId: String($card.attr('data-student-default-group-id') || ''),
        defaultGroupLabel: String($card.attr('data-student-default-group-label') || ''),
        defaultTeacherLabel: String($card.attr('data-student-default-teacher-label') || ''),
        progress: String($card.attr('data-student-progress') || '-'),
        lastCoaching: String($card.attr('data-student-last-coaching') || '-'),
        status: String($card.attr('data-student-status') || '-'),
    };
}

function isCompletedTodayCard($card) {
    const status = String($card.attr('data-student-status') || '').toLowerCase();
    const lastCoaching = String($card.attr('data-student-last-coaching') || '').toLowerCase();

    return lastCoaching === 'hari ini' || status.includes('hari ini');
}

function updateLearningProgress() {
    const $progressCard = $('[data-learning-progress-card]');

    if (! $progressCard.length) {
        return;
    }

    const $cards = $('[data-student-coaching-card]').not('.hidden');
    const total = $cards.length;
    const completed = $cards.filter(function () {
        return isCompletedTodayCard($(this));
    }).length;
    const remaining = Math.max(total - completed, 0);
    const percent = total > 0 ? Math.floor((completed / total) * 100) : 0;

    $('[data-learning-progress-total]').text(total);
    $('[data-learning-progress-completed]').text(completed);
    $('[data-learning-progress-remaining]').text(remaining);
    $('[data-learning-progress-percent]').text(`${percent}%`);
    $('[data-learning-progress-bar]').css('width', `${percent}%`);
}

function normalizeLearningText(value) {
    return String(value || '')
        .replaceAll('Belum ada progress pembinaan', 'Belum ada progress catatan belajar')
        .replaceAll('Dibina Hari Ini', 'Dicatat Hari Ini')
        .replaceAll('Belum Dibina', 'Belum Dicatat')
        .replaceAll('Aktif Dibina', 'Aktif Dicatat')
        .replaceAll('Belum pernah dibina', 'Belum pernah dicatat')
        .replaceAll('Memiliki riwayat pembinaan', 'Memiliki riwayat belajar')
        .replaceAll('Belum ada riwayat pembinaan', 'Belum ada riwayat belajar');
}

function syncStudentCardFromJournal(journal, options = {}) {
    if (! journal?.participant_id) {
        updateLearningProgress();
        return;
    }

    const $card = $(`[data-student-coaching-card][data-student-id="${journal.participant_id}"]`);

    if (! $card.length) {
        updateLearningProgress();
        return;
    }

    if (options.incrementCount) {
        const nextCount = Number($card.attr('data-student-journals-count') || 0) + 1;

        $card.attr('data-student-journals-count', nextCount);
        $card.find('[data-student-count-text]').text(`${nextCount} catatan`);
    }

    if (journal.journal_date !== todayIsoDate()) {
        updateLearningProgress();
        return;
    }

    const progress = String(journal.topic || '-');
    const status = 'Dicatat Hari Ini';

    $card
        .attr('data-student-progress', progress)
        .attr('data-student-last-coaching', 'Hari ini')
        .attr('data-student-status', status);

    $card.find('[data-student-progress-text]').text(progress);
    $card.find('[data-student-last-text]').text('Hari ini');
    $card.find('[data-student-status-badge]')
        .attr('class', 'inline-flex w-fit shrink-0 rounded-full bg-emerald-50 px-3 py-1 text-xs font-black text-emerald-800 ring-1 ring-emerald-600/15')
        .text(status);

    updateLearningProgress();
}

function prepareCreateFormFromStudent($form, student) {
    window.Simaq.form.reset($form[0]);
    window.Simaq.form.clearErrors($form[0]);

    $form.find('[data-jurnal-pembinaan-date-input]').val(todayIsoDate());
    $form.find('[data-jurnal-pembinaan-group-input]').val(student.defaultGroupId);

    renderStudentContext($form, null, [], {
        full_name: student.name,
        initial: student.initial,
        group_label: student.groupLabel,
        progress: student.progress,
        last_coaching: student.lastCoaching,
        status: student.status,
    });

    if (student.defaultGroupId) {
        loadParticipantsForForm($form, student.id, student.name);
        return;
    }

    resetParticipantSelect($form, student.id, student.name);
}

function todayIsoDate() {
    const date = new Date();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${date.getFullYear()}-${month}-${day}`;
}

function bindParticipantLoader() {
    $(document).on('change', '[data-jurnal-pembinaan-group-input], [data-jurnal-pembinaan-date-input]', function () {
        const $form = $(this).closest('form');

        if ($form.data('loading-record')) {
            return;
        }

        loadParticipantsForForm($form);
    });

    $(document).on('change', '[data-jurnal-pembinaan-participant-input]', function () {
        loadLearningHistory($(this).closest('form'));
    });
}

function bindCreate() {
    $(document).on('submit', '[data-jurnal-pembinaan-create-form]', function (event) {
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
            notify: false,
            onSuccess(response) {
                syncStudentCardFromJournal(response.data?.journal, { incrementCount: true });
                window.Simaq.alert.success('Catatan belajar berhasil disimpan.');
                window.Simaq.form.reset(form);
                resetParticipantSelect($(form));
                resetStudentContext($(form));
                renderLearningHistory($(form), {
                    type: 'empty',
                    message: 'Pilih peserta untuk memuat riwayat belajar.',
                });
                window.SimaqFoundation.closeModal('jurnal-pembinaan-create-modal');
                window.Simaq.datatable.reload(jurnalPembinaanTable);
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindShow() {
    $(document).on('click', '[data-jurnal-pembinaan-action="show"]', function () {
        const url = routeFromTemplate($('#jurnal-pembinaan-table').data('show-url-template'), $(this).data('id'));

        window.Simaq.ajax.request({
            url,
            notify: false,
            onSuccess(response) {
                fillShow(response.data.journal);
                window.SimaqFoundation.openModal('jurnal-pembinaan-show-modal');
            },
        });
    });
}

function bindEdit() {
    $(document).on('click', '[data-jurnal-pembinaan-action="edit"]', function () {
        const id = $(this).data('id');
        const showUrl = routeFromTemplate($('#jurnal-pembinaan-table').data('show-url-template'), id);
        const updateUrl = routeFromTemplate($('#jurnal-pembinaan-table').data('update-url-template'), id);

        window.Simaq.ajax.request({
            url: showUrl,
            notify: false,
            onSuccess(response) {
                fillEdit(response.data.journal, updateUrl);
                window.SimaqFoundation.openModal('jurnal-pembinaan-edit-modal');
            },
        });
    });

    $(document).on('submit', '[data-jurnal-pembinaan-edit-form]', function (event) {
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
            notify: false,
            onSuccess(response) {
                syncStudentCardFromJournal(response.data?.journal);
                window.Simaq.alert.success('Catatan belajar berhasil disimpan.');
                window.SimaqFoundation.closeModal('jurnal-pembinaan-edit-modal');
                window.Simaq.datatable.reload(jurnalPembinaanTable);
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindDelete() {
    $(document).on('click', '[data-jurnal-pembinaan-action="delete"]', function () {
        const url = routeFromTemplate($('#jurnal-pembinaan-table').data('destroy-url-template'), $(this).data('id'));

        window.Simaq.alert.confirmDelete({
            title: 'Hapus catatan belajar?',
            text: 'Catatan belajar peserta merupakan riwayat permanen.',
        }).then((result) => {
            if (! result.isConfirmed) {
                return;
            }

            window.Simaq.ajax.request({
                url,
                method: 'DELETE',
                onSuccess() {
                    window.Simaq.datatable.reload(jurnalPembinaanTable);
                },
            });
        });
    });
}

function closeJournalActionMenus() {
    $('[data-jurnal-action-menu-panel]').addClass('hidden');
    $('[data-jurnal-action-menu-toggle]').attr('aria-expanded', 'false');
}

function bindActionMenus() {
    $(document).on('click', '[data-jurnal-action-menu-toggle]', function (event) {
        event.stopPropagation();

        const $button = $(this);
        const $panel = $button.closest('[data-jurnal-action-menu]').find('[data-jurnal-action-menu-panel]');
        const isOpen = ! $panel.hasClass('hidden');

        closeJournalActionMenus();

        if (! isOpen) {
            $panel.removeClass('hidden');
            $button.attr('aria-expanded', 'true');
        }
    });

    $(document).on('click', '[data-jurnal-action-menu-panel] button', closeJournalActionMenus);
    $(document).on('click', closeJournalActionMenus);
    $(document).on('keydown', function (event) {
        if (event.key === 'Escape') {
            closeJournalActionMenus();
        }
    });
}

function bindLearningHistoryAccordion() {
    $(document).on('click', '[data-learning-history-toggle]', function () {
        const $button = $(this);
        const panelId = $button.attr('data-learning-history-toggle');
        const $history = $button.closest('[data-jurnal-learning-history], [data-timeline-peserta-items]');
        const $panel = $history.find(`#${panelId}`);
        const isOpen = $button.attr('aria-expanded') === 'true';

        $history.find('[data-learning-history-toggle]').attr('aria-expanded', 'false');
        $history.find('[data-learning-history-panel]').addClass('hidden').attr('aria-hidden', 'true');
        $history.find('[data-learning-history-chevron]').attr('data-lucide', 'chevron-down');

        if (! isOpen) {
            $button.attr('aria-expanded', 'true');
            $panel.removeClass('hidden').attr('aria-hidden', 'false');
            $button.find('[data-learning-history-chevron]').attr('data-lucide', 'chevron-up');
        }

        window.refreshSimaqIcons?.();
    });
}

function loadParticipantsForForm($form, selectedId = null, selectedLabel = null) {
    const groupId = $form.find('[data-jurnal-pembinaan-group-input]').val();
    const journalDate = $form.find('[data-jurnal-pembinaan-date-input]').val();

    if (! groupId) {
        resetParticipantSelect($form, selectedId, selectedLabel);
        return;
    }

    const url = routeFromTemplate($('#jurnal-pembinaan-table').data('participants-url-template'), groupId);

    window.Simaq.ajax.request({
        url,
        data: { journal_date: journalDate },
        notify: false,
        onSuccess(response) {
            fillParticipantOptions($form, response.data.participants || [], selectedId, selectedLabel);
        },
        onError() {
            resetParticipantSelect($form, selectedId, selectedLabel);
        },
    });
}

function fillParticipantOptions($form, participants, selectedId = null, selectedLabel = null) {
    const $select = $form.find('[data-jurnal-pembinaan-participant-input]');

    $select.empty().append('<option value="">Pilih peserta</option>');

    participants.forEach((participant) => {
        $select.append(`<option value="${participant.id}">${escapeHtml(participant.full_name)}</option>`);
    });

    if (selectedId && ! participants.some((participant) => Number(participant.id) === Number(selectedId))) {
        $select.append(`<option value="${selectedId}">${escapeHtml(selectedLabel || 'Peserta terpilih')}</option>`);
    }

    $select.val(selectedId || '');
    loadLearningHistory($form);
}

function resetParticipantSelect($form, selectedId = null, selectedLabel = null) {
    const $select = $form.find('[data-jurnal-pembinaan-participant-input]');

    $select.empty().append('<option value="">Pilih peserta</option>');

    if (selectedId) {
        $select.append(`<option value="${selectedId}">${escapeHtml(selectedLabel || 'Peserta terpilih')}</option>`);
        $select.val(selectedId);
    }

    loadLearningHistory($form);
}

function timelineUrlForParticipant(participantId) {
    const template = $('#jurnal-pembinaan-table').data('timeline-url-template');

    if (! template || ! participantId) {
        return null;
    }

    return routeFromTemplate(template, participantId);
}

function loadLearningHistory($form) {
    const participantId = $form.find('[data-jurnal-pembinaan-participant-input]').val();
    const url = timelineUrlForParticipant(participantId);

    if (! url) {
        resetStudentContext($form);
        renderLearningHistory($form, {
            type: 'empty',
            message: 'Pilih peserta untuk memuat riwayat belajar.',
        });

        return;
    }

    renderLearningHistory($form, {
        type: 'loading',
        message: 'Memuat riwayat belajar...',
    });

    window.Simaq.ajax.request({
        url,
        notify: false,
        onSuccess(response) {
            renderStudentContext($form, response.data?.participant, response.data?.journals || []);
            renderLearningHistory($form, {
                type: 'journals',
                journals: response.data?.journals || [],
            });
        },
        onError() {
            renderLearningHistory($form, {
                type: 'error',
                message: 'Riwayat belajar belum dapat dimuat. Coba pilih peserta kembali.',
            });
        },
    });
}

function renderLearningHistory($form, state) {
    const $history = $form.find('[data-jurnal-learning-history]');

    if (! $history.length) {
        return;
    }

    if (state.type === 'loading') {
        $history.html(learningHistorySkeleton(state.message));

        return;
    }

    if (state.type === 'error') {
        $history.html(`
            <div class="rounded-2xl border border-red-100 bg-red-50 p-4 text-sm font-semibold text-red-700">
                ${escapeHtml(state.message)}
            </div>
        `);

        return;
    }

    if (state.type === 'empty' || ! state.journals?.length) {
        $history.html(`
            <div data-jurnal-learning-empty class="rounded-2xl border border-dashed border-sky-200 bg-white/80 p-4 text-center text-sm font-semibold text-sky-700">
                ${escapeHtml(state.message || 'Belum ada riwayat belajar untuk peserta ini.')}
            </div>
        `);

        return;
    }

    $history.html(learningHistoryTimeline(state.journals));
    window.refreshSimaqIcons?.();
}

function learningHistorySkeleton(message = 'Memuat riwayat belajar...') {
    return `
        <div class="rounded-2xl border border-sky-100 bg-white/80 p-4">
            <div class="mb-4 flex items-center gap-3 text-sm font-black text-sky-700">
                <span class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-sky-600 border-r-transparent" aria-hidden="true"></span>
                ${escapeHtml(message)}
            </div>
            <div class="grid gap-3">
                ${Array.from({ length: 2 }).map(() => `
                    <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex items-center gap-3">
                            <span class="simaq-skeleton-circle h-10 w-10 shrink-0"></span>
                            <div class="grid flex-1 gap-2">
                                <span class="simaq-skeleton-line h-4 w-3/5"></span>
                                <span class="simaq-skeleton-line h-3 w-2/5"></span>
                            </div>
                        </div>
                        <div class="mt-4 grid gap-2">
                            <span class="simaq-skeleton-line h-10"></span>
                            <span class="simaq-skeleton-line h-10"></span>
                        </div>
                    </article>
                `).join('')}
            </div>
        </div>
    `;
}

function renderStudentContext($form, participant, journals = [], fallback = null) {
    const latestJournal = journals[0] || {};
    const name = fallback?.full_name || participant?.full_name || selectedParticipantLabel($form) || 'Pilih peserta untuk memulai catatan.';
    const initial = fallback?.initial || name.trim().charAt(0).toUpperCase() || '?';
    const groupLabel = fallback?.group_label || latestJournal.group_label || selectedGroupLabel($form) || 'Halaqoh akan tampil setelah peserta dipilih.';
    const progress = normalizeLearningText(fallback?.progress || latestJournal.topic || '-');
    const lastCoaching = normalizeLearningText(fallback?.last_coaching || latestJournal.journal_date_label || '-');
    const status = normalizeLearningText(fallback?.status || (journals.length ? 'Memiliki riwayat belajar' : 'Belum ada riwayat belajar'));

    $form.find('[data-jurnal-student-avatar]').text(initial);
    $form.find('[data-jurnal-student-name]').text(name);
    $form.find('[data-jurnal-student-group]').text(groupLabel);
    $form.find('[data-jurnal-student-progress]').text(progress);
    $form.find('[data-jurnal-student-last]').text(lastCoaching);
    $form.find('[data-jurnal-student-status]').text(status);
}

function resetStudentContext($form) {
    $form.find('[data-jurnal-student-avatar]').text('?');
    $form.find('[data-jurnal-student-name]').text('Pilih peserta untuk memulai catatan.');
    $form.find('[data-jurnal-student-group]').text('Halaqoh akan tampil setelah peserta dipilih.');
    $form.find('[data-jurnal-student-progress]').text('-');
    $form.find('[data-jurnal-student-last]').text('-');
    $form.find('[data-jurnal-student-status]').text('-');
}

function selectedParticipantLabel($form) {
    return $form.find('[data-jurnal-pembinaan-participant-input] option:selected').text().trim();
}

function selectedGroupLabel($form) {
    return $form.find('[data-jurnal-pembinaan-group-input] option:selected').text().trim();
}

function learningHistoryTimeline(journals) {
    const records = [...journals].sort((first, second) => {
        const firstDate = parseJournalDate(first?.journal_date || first?.journal_date_label)?.getTime() || 0;
        const secondDate = parseJournalDate(second?.journal_date || second?.journal_date_label)?.getTime() || 0;

        return secondDate - firstDate;
    });

    return `
        <div class="grid gap-4">
            ${records.map((journal) => learningHistoryRecord(journal)).join('')}
        </div>
    `;
}

function learningHistoryRecord(journal) {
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

function displayValue(value, fallback = '-') {
    return value === null || value === undefined || value === '' ? fallback : value;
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

function fillShow(journal) {
    const date = journalDateParts(journal);

    $('[data-jurnal-pembinaan-show="participant_label"]').text(journal.participant_label || '-');
    $('[data-jurnal-pembinaan-show="group_label"]').text(journal.group_label || '-');
    $('[data-jurnal-pembinaan-show="teacher_label"]').text(journal.teacher_label || '-');
    $('[data-jurnal-pembinaan-show="journal_date_label"]').text(date.fullDate);
    $('[data-jurnal-pembinaan-show="topic"]').text(journal.topic || '-');
    $('[data-jurnal-pembinaan-show="note"]').text(journal.note || '-');
    $('[data-jurnal-pembinaan-show="evaluation"]').text(displayValue(journal.evaluation ?? journal.evaluation_label, 'Belum tersedia'));
    $('[data-jurnal-pembinaan-show="learning_status"]').text(displayValue(journal.learning_status ?? journal.status_label, 'Belum tersedia'));
    $('[data-jurnal-pembinaan-show="updated_at"]').text(journal.updated_at || '-');
}

function fillEdit(journal, updateUrl) {
    const $form = $('[data-jurnal-pembinaan-edit-form]');

    $form.data('loading-record', true);
    $form.attr('action', updateUrl);
    $form.find('[name="group_id"]').val(journal.group_id || '');
    $form.find('[name="journal_date"]').val(journal.journal_date || '');
    $form.find('[name="topic"]').val(journal.topic || '');
    $form.find('[name="note"]').val(journal.note || '');
    loadParticipantsForForm($form, journal.participant_id, journal.participant_label);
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

$(function () {
    initDataTable();
    bindFilters();
    bindStudentCards();
    bindParticipantLoader();
    bindCreate();
    bindShow();
    bindEdit();
    bindDelete();
    bindActionMenus();
    bindLearningHistoryAccordion();
});
