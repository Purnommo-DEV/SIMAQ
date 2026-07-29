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
                data.user_id = $('[data-jurnal-pembinaan-member-filter]').val();
                data.date_from = $('[data-jurnal-pembinaan-date-from]').val();
                data.date_to = $('[data-jurnal-pembinaan-date-to]').val();
            },
        },
        columns: [
            { data: 'row_number', name: 'row_number', orderable: false, searchable: false },
            { data: 'journal_date', name: 'journal_date' },
            { data: 'member', name: 'member', orderable: false },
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
        filterMemberCards();
        jurnalPembinaanTable?.search($(this).val()).draw();
    });

    $(document).on('input', '[data-jurnal-pembinaan-search]', search);
    $(document).on('change', '[data-jurnal-pembinaan-group-filter], [data-jurnal-pembinaan-member-filter], [data-jurnal-pembinaan-date-from], [data-jurnal-pembinaan-date-to]', () => {
        filterMemberCards();
        jurnalPembinaanTable?.ajax.reload();
    });
    $(document).on('click', '[data-jurnal-pembinaan-reset-filter]', () => {
        $('[data-jurnal-pembinaan-search]').val('');
        $('[data-jurnal-pembinaan-group-filter]').val('');
        $('[data-jurnal-pembinaan-member-filter]').val('');
        $('[data-jurnal-pembinaan-date-from]').val('');
        $('[data-jurnal-pembinaan-date-to]').val('');
        filterMemberCards();
        jurnalPembinaanTable?.search('').ajax.reload();
    });

    filterMemberCards();
}

function bindMemberCards() {
    $(document).on('click', '[data-member-learning-start]', function () {
        const $card = $(this).closest('[data-member-learning-card]');
        const $form = $('[data-jurnal-pembinaan-create-form]');

        if (! $card.length || ! $form.length) {
            return;
        }

        prepareCreateFormFromMember($form, memberFromCard($card));
        window.SimaqFoundation.openModal('jurnal-pembinaan-create-modal');
    });

    $(document).on('click', '[data-modal-open="jurnal-pembinaan-create-modal"]', function () {
        const $form = $('[data-jurnal-pembinaan-create-form]');

        if (! $form.length || $(this).closest('[data-member-learning-card]').length) {
            return;
        }

        window.Simaq.form.reset($form[0]);
        $form.find('[data-jurnal-pembinaan-date-input]').val(todayIsoDate());
        resetMemberSelect($form);
        resetMemberContext($form);
    });
}

function filterMemberCards() {
    const search = String($('[data-jurnal-pembinaan-search]').val() || '').trim().toLowerCase();
    const groupId = String($('[data-jurnal-pembinaan-group-filter]').val() || '');
    const memberId = String($('[data-jurnal-pembinaan-member-filter]').val() || '');
    let visibleCount = 0;

    $('[data-member-learning-card]').each(function () {
        const $card = $(this);
        const cardSearch = String($card.attr('data-member-search') || '');
        const groupIds = String($card.attr('data-member-group-ids') || '');
        const cardMemberId = String($card.attr('data-member-id') || '');
        const matchesSearch = ! search || cardSearch.includes(search);
        const matchesGroup = ! groupId || groupIds.includes(`|${groupId}|`);
        const matchesMember = ! memberId || cardMemberId === memberId;
        const isVisible = matchesSearch && matchesGroup && matchesMember;

        $card.toggleClass('hidden', ! isVisible);

        if (isVisible) {
            visibleCount += 1;
        }
    });

    $('[data-member-learning-card]').removeClass('md:col-span-2');
    const $visibleCards = $('[data-member-learning-card]').not('.hidden');

    if (visibleCount % 2 === 1) {
        $visibleCards.last().addClass('md:col-span-2');
    }

    $('[data-member-learning-empty]').toggleClass('hidden', visibleCount > 0);
    $('[data-member-card-visible-count]').text(visibleCount);
    updateLearningProgress();
}

function memberFromCard($card) {
    return {
        id: String($card.attr('data-member-id') || ''),
        name: String($card.attr('data-member-display-name') || ''),
        initial: String($card.attr('data-member-initial') || '?'),
        groupLabel: String($card.attr('data-member-group-label') || '-'),
        defaultGroupId: String($card.attr('data-member-default-group-id') || ''),
        defaultGroupLabel: String($card.attr('data-member-default-group-label') || ''),
        defaultTeacherLabel: String($card.attr('data-member-default-teacher-label') || ''),
        progress: String($card.attr('data-member-progress') || '-'),
        lastNote: String($card.attr('data-member-last-note') || '-'),
        status: String($card.attr('data-member-status') || '-'),
    };
}

function isCompletedTodayCard($card) {
    const status = String($card.attr('data-member-status') || '').toLowerCase();
    const lastNote = String($card.attr('data-member-last-note') || '').toLowerCase();

    return lastNote === 'hari ini' || status.includes('hari ini');
}

function updateLearningProgress() {
    const $progressCard = $('[data-learning-progress-card]');

    if (! $progressCard.length) {
        return;
    }

    const $cards = $('[data-member-learning-card]').not('.hidden');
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

function syncMemberCardFromJournal(journal, options = {}) {
    if (! journal?.user_id) {
        updateLearningProgress();
        return;
    }

    const $card = $(`[data-member-learning-card][data-member-id="${journal.user_id}"]`);

    if (! $card.length) {
        updateLearningProgress();
        return;
    }

    if (options.incrementCount) {
        const nextCount = Number($card.attr('data-member-journals-count') || 0) + 1;

        $card.attr('data-member-journals-count', nextCount);
        $card.find('[data-member-count-text]').text(`${nextCount} catatan`);
    }

    if (journal.journal_date !== todayIsoDate()) {
        updateLearningProgress();
        return;
    }

    const progress = String(journal.topic || '-');
    const status = 'Dicatat Hari Ini';

    $card
        .attr('data-member-progress', progress)
        .attr('data-member-last-note', 'Hari ini')
        .attr('data-member-status', status);

    $card.find('[data-member-progress-text]').text(progress);
    $card.find('[data-member-last-note-text]').text('Hari ini');
    $card.find('[data-member-status-badge]')
        .attr('class', 'inline-flex w-fit shrink-0 rounded-full bg-emerald-50 px-3 py-1 text-xs font-black text-emerald-800 ring-1 ring-emerald-600/15')
        .text(status);

    updateLearningProgress();
}

function prepareCreateFormFromMember($form, member) {
    window.Simaq.form.reset($form[0]);
    window.Simaq.form.clearErrors($form[0]);

    $form.find('[data-jurnal-pembinaan-date-input]').val(todayIsoDate());
    $form.find('[data-jurnal-pembinaan-group-input]').val(member.defaultGroupId);

    renderMemberContext($form, null, [], {
        name: member.name,
        initial: member.initial,
        groupLabel: member.groupLabel,
        progress: member.progress,
        lastNote: member.lastNote,
        status: member.status,
    });

    if (member.defaultGroupId) {
        loadMembersForForm($form, member.id, member.name);
        return;
    }

    resetMemberSelect($form, member.id, member.name);
}

function todayIsoDate() {
    const date = new Date();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${date.getFullYear()}-${month}-${day}`;
}

function bindMemberLoader() {
    $(document).on('change', '[data-jurnal-pembinaan-group-input], [data-jurnal-pembinaan-date-input]', function () {
        const $form = $(this).closest('form');

        if ($form.data('loading-record')) {
            return;
        }

        loadMembersForForm($form);
    });

    $(document).on('change', '[data-jurnal-pembinaan-member-input]', function () {
        const $form = $(this).closest('form');
        $form.find('[name="participant_id"]').val('');
        loadLearningHistory($form);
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
                syncMemberCardFromJournal(response.data?.journal, { incrementCount: true });
                window.Simaq.alert.success('Catatan belajar berhasil disimpan.');
                window.Simaq.form.reset(form);
                resetMemberSelect($(form));
                resetMemberContext($(form));
                renderLearningHistory($(form), {
                    type: 'empty',
                    message: 'Pilih anggota untuk memuat riwayat belajar.',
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
        openJournalEdit($(this).data('id'));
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
                syncMemberCardFromJournal(response.data?.journal);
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

function openJournalEdit(id) {
    const $table = $('#jurnal-pembinaan-table');

    if (! $table.length || ! /^\d+$/.test(String(id))) {
        return;
    }

    const showUrl = routeFromTemplate($table.data('show-url-template'), id);
    const updateUrl = routeFromTemplate($table.data('update-url-template'), id);

    window.Simaq.ajax.request({
        url: showUrl,
        notify: false,
        onSuccess(response) {
            fillEdit(response.data.journal, updateUrl);
            window.SimaqFoundation.openModal('jurnal-pembinaan-edit-modal');
        },
    });
}

function bindDelete() {
    $(document).on('click', '[data-jurnal-pembinaan-action="delete"]', function () {
        const url = routeFromTemplate($('#jurnal-pembinaan-table').data('destroy-url-template'), $(this).data('id'));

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
        const $history = $button.closest('[data-jurnal-learning-history], [data-learning-history-items]');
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

function openJournalEditFromQuery() {
    const id = new URLSearchParams(window.location.search).get('edit_journal_id');

    if (id) {
        openJournalEdit(id);
    }
}

function loadMembersForForm($form, selectedId = null, selectedLabel = null) {
    const groupId = $form.find('[data-jurnal-pembinaan-group-input]').val();
    const journalDate = $form.find('[data-jurnal-pembinaan-date-input]').val();

    if (! groupId) {
        resetMemberSelect($form, selectedId, selectedLabel);
        return;
    }

    const url = routeFromTemplate($('#jurnal-pembinaan-table').data('members-url-template'), groupId);

    window.Simaq.ajax.request({
        url,
        data: { journal_date: journalDate },
        notify: false,
        onSuccess(response) {
            fillMemberOptions($form, response.data.members || [], selectedId, selectedLabel);
        },
        onError() {
            resetMemberSelect($form, selectedId, selectedLabel);
        },
    });
}

function fillMemberOptions($form, members, selectedId = null, selectedLabel = null) {
    const $select = $form.find('[data-jurnal-pembinaan-member-input]');

    $select.empty().append('<option value="">Pilih anggota</option>');

    members.forEach((member) => {
        $select.append(`<option value="${member.id}">${escapeHtml(member.full_name)}</option>`);
    });

    if (selectedId && ! members.some((member) => Number(member.id) === Number(selectedId))) {
        $select.append(`<option value="${selectedId}">${escapeHtml(selectedLabel || 'Anggota terpilih')}</option>`);
    }

    $select.val(selectedId || '');
    loadLearningHistory($form);
}

function resetMemberSelect($form, selectedId = null, selectedLabel = null) {
    const $select = $form.find('[data-jurnal-pembinaan-member-input]');

    $select.empty().append('<option value="">Pilih anggota</option>');

    if (selectedId) {
        $select.append(`<option value="${selectedId}">${escapeHtml(selectedLabel || 'Anggota terpilih')}</option>`);
        $select.val(selectedId);
    }

    loadLearningHistory($form);
}

function learningHistoryUrlForMember(memberId) {
    const template = $('#jurnal-pembinaan-table').data('learning-history-url-template');

    if (! template || ! memberId) {
        return null;
    }

    return routeFromTemplate(template, memberId);
}

function loadLearningHistory($form) {
    const memberId = $form.find('[data-jurnal-pembinaan-member-input]').val();
    const url = learningHistoryUrlForMember(memberId);

    if (! url) {
        resetMemberContext($form);
        renderLearningHistory($form, {
            type: 'empty',
            message: 'Pilih anggota untuk memuat riwayat belajar.',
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
            renderMemberContext($form, response.data?.member, response.data?.journals || []);
            renderLearningHistory($form, {
                type: 'journals',
                journals: response.data?.journals || [],
            });
        },
        onError() {
            renderLearningHistory($form, {
                type: 'error',
                message: 'Riwayat belajar belum dapat dimuat. Coba pilih anggota kembali.',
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
                ${escapeHtml(state.message || 'Belum ada riwayat belajar untuk anggota ini.')}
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

function renderMemberContext($form, member, journals = [], fallback = null) {
    const latestJournal = journals[0] || {};
    const name = fallback?.name || member?.name || member?.full_name || selectedMemberLabel($form) || 'Pilih anggota untuk memulai catatan.';
    const initial = fallback?.initial || name.trim().charAt(0).toUpperCase() || '?';
    const groupLabel = fallback?.groupLabel || latestJournal.group_label || selectedGroupLabel($form) || 'Halaqoh akan tampil setelah anggota dipilih.';
    const progress = normalizeLearningText(fallback?.progress || latestJournal.topic || '-');
    const lastNote = normalizeLearningText(fallback?.lastNote || latestJournal.journal_date_label || '-');
    const status = normalizeLearningText(fallback?.status || (journals.length ? 'Memiliki riwayat belajar' : 'Belum ada riwayat belajar'));

    $form.find('[data-jurnal-member-avatar]').text(initial);
    $form.find('[data-jurnal-member-name]').text(name);
    $form.find('[data-jurnal-member-group]').text(groupLabel);
    $form.find('[data-jurnal-member-progress]').text(progress);
    $form.find('[data-jurnal-member-last-note]').text(lastNote);
    $form.find('[data-jurnal-member-status]').text(status);
}

function resetMemberContext($form) {
    $form.find('[data-jurnal-member-avatar]').text('?');
    $form.find('[data-jurnal-member-name]').text('Pilih anggota untuk memulai catatan.');
    $form.find('[data-jurnal-member-group]').text('Halaqoh akan tampil setelah anggota dipilih.');
    $form.find('[data-jurnal-member-progress]').text('-');
    $form.find('[data-jurnal-member-last-note]').text('-');
    $form.find('[data-jurnal-member-status]').text('-');
}

function selectedMemberLabel($form) {
    return $form.find('[data-jurnal-pembinaan-member-input] option:selected').text().trim();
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
    const timelineStatus = journal.is_latest_record
        ? 'Progress Terbaru'
        : (journal.timeline_status_label || 'Riwayat Guru Sebelumnya');
    const statusClass = journal.is_latest_record
        ? 'bg-emerald-50 text-emerald-800 ring-emerald-600/15'
        : 'bg-slate-100 text-slate-600 ring-slate-400/20';
    const actions = [];

    if (journal.can_update) {
        actions.push(`<button type="button" data-jurnal-pembinaan-action="edit" data-id="${escapeHtml(journal.id)}" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-white px-3 py-2 text-xs font-black text-emerald-700 shadow-sm transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                Edit Catatan
            </button>`);
    }

    if (journal.can_delete) {
        actions.push(`<button type="button" data-jurnal-pembinaan-action="delete" data-id="${escapeHtml(journal.id)}" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-red-200 bg-white px-3 py-2 text-xs font-black text-red-700 shadow-sm transition hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-600">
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

    $('[data-jurnal-pembinaan-show="member_label"]').text(journal.member_label || '-');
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
    $form.find('[name="participant_id"]').val(journal.user_id ? '' : (journal.participant_id || ''));
    loadMembersForForm($form, journal.user_id, journal.member_label);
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
    bindMemberCards();
    bindMemberLoader();
    bindCreate();
    bindShow();
    bindEdit();
    bindDelete();
    bindActionMenus();
    bindLearningHistoryAccordion();
    openJournalEditFromQuery();
});
