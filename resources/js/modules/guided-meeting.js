const GUIDED_STATUS_CLASSES = {
    present: {
        active: 'border-emerald-600 bg-emerald-600 text-white shadow-lg shadow-emerald-700/18',
        label: 'bg-emerald-50 text-emerald-700 ring-emerald-600/15',
        text: 'Hadir',
    },
    permission: {
        active: 'border-amber-500 bg-amber-500 text-white shadow-lg shadow-amber-700/16',
        label: 'bg-amber-50 text-amber-700 ring-amber-600/15',
        text: 'Izin',
    },
    sick: {
        active: 'border-sky-500 bg-sky-500 text-white shadow-lg shadow-sky-700/16',
        label: 'bg-sky-50 text-sky-700 ring-sky-600/15',
        text: 'Sakit',
    },
    absent: {
        active: 'border-red-500 bg-red-500 text-white shadow-lg shadow-red-700/16',
        label: 'bg-red-50 text-red-700 ring-red-600/15',
        text: 'Alpha',
    },
};

const GUIDED_STATUS_BASE = 'inline-flex min-h-11 items-center justify-center rounded-2xl border px-2 text-xs font-black transition focus:outline-none focus:ring-2 focus:ring-emerald-500';
const GUIDED_STATUS_INACTIVE = {
    present: 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100',
    permission: 'border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100',
    sick: 'border-sky-200 bg-sky-50 text-sky-800 hover:bg-sky-100',
    absent: 'border-red-200 bg-red-50 text-red-800 hover:bg-red-100',
};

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

const guidedHistoryCache = new Map();
let guidedCandidateSearchTimer = null;
let guidedViewportCleanup = null;

function escapeGuidedHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function replaceGuidedId(template, id) {
    return String(template || '').replace('__ID__', id);
}

function guidedRoot() {
    return $('[data-guided-meeting][data-guided-group-id]');
}

function keepActiveGuidedFieldVisible() {
    const active = document.activeElement;

    if (! active || ! active.matches('[data-guided-form] input:not([type="hidden"]), [data-guided-form] textarea, [data-guided-form] select')) {
        return;
    }

    const viewportHeight = window.visualViewport?.height || window.innerHeight;
    const rect = active.getBoundingClientRect();

    if (rect.top >= 64 && rect.bottom <= viewportHeight - 24) {
        return;
    }

    active.scrollIntoView({
        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
        block: 'center',
        inline: 'nearest',
    });
}

function bindGuidedKeyboardVisibility() {
    $(document)
        .off('focusin.guidedMeetingKeyboard')
        .on('focusin.guidedMeetingKeyboard', '[data-guided-form] input:not([type="hidden"]), [data-guided-form] textarea, [data-guided-form] select', function () {
            window.setTimeout(keepActiveGuidedFieldVisible, 180);
        });

    $(window)
        .off('.guidedMeetingKeyboard')
        .on('resize.guidedMeetingKeyboard orientationchange.guidedMeetingKeyboard', keepActiveGuidedFieldVisible);

    guidedViewportCleanup?.();

    if (window.visualViewport?.addEventListener) {
        window.visualViewport.addEventListener('resize', keepActiveGuidedFieldVisible, { passive: true });
        window.visualViewport.addEventListener('scroll', keepActiveGuidedFieldVisible, { passive: true });
        guidedViewportCleanup = () => {
            window.visualViewport.removeEventListener('resize', keepActiveGuidedFieldVisible);
            window.visualViewport.removeEventListener('scroll', keepActiveGuidedFieldVisible);
        };
    } else {
        guidedViewportCleanup = null;
    }
}

function guidedStatus(value) {
    return GUIDED_STATUS_CLASSES[value] || GUIDED_STATUS_CLASSES.present;
}

function guidedStatusButtonClass(value, active) {
    const status = guidedStatus(value);

    return `${GUIDED_STATUS_BASE} ${active ? status.active : GUIDED_STATUS_INACTIVE[value] || GUIDED_STATUS_INACTIVE.present}`;
}

function bindGuidedMembers() {
    $(document)
        .off('click.guidedMeeting', '[data-guided-member]')
        .on('click.guidedMeeting', '[data-guided-member]', function () {
            const $card = $(this);

            if ($card.attr('aria-expanded') === 'true') {
                closeGuidedMember();

                return;
            }

            selectGuidedMember($card);
        })
        .off('click.guidedMeeting', '[data-guided-detail-close]')
        .on('click.guidedMeeting', '[data-guided-detail-close]', function () {
            closeGuidedMember();
        });
}

function bindGuidedQuickAdd() {
    $(document)
        .off('click.guidedMeetingQuickAdd', '[data-guided-quick-add-toggle]')
        .on('click.guidedMeetingQuickAdd', '[data-guided-quick-add-toggle]', function () {
            $('[data-guided-quick-add]').removeClass('hidden');
            $('[data-guided-member-search]').trigger('focus');
            searchGuidedCandidates();
        })
        .off('click.guidedMeetingQuickAdd', '[data-guided-quick-add-close]')
        .on('click.guidedMeetingQuickAdd', '[data-guided-quick-add-close]', function () {
            $('[data-guided-quick-add]').addClass('hidden');
            $('[data-guided-member-candidates]').empty();
        })
        .off('input.guidedMeetingQuickAdd', '[data-guided-member-search]')
        .on('input.guidedMeetingQuickAdd', '[data-guided-member-search]', function () {
            window.clearTimeout(guidedCandidateSearchTimer);
            guidedCandidateSearchTimer = window.setTimeout(searchGuidedCandidates, 250);
        })
        .off('click.guidedMeetingQuickAdd', '[data-guided-candidate-add]')
        .on('click.guidedMeetingQuickAdd', '[data-guided-candidate-add]', function () {
            confirmGuidedCandidate($(this));
        });
}

function bindGuidedStatus() {
    $(document)
        .off('click.guidedMeeting', '[data-guided-status-option]')
        .on('click.guidedMeeting', '[data-guided-status-option]', function () {
            const $button = $(this);
            const $form = $button.closest('[data-guided-form]');
            const value = String($button.data('value') || 'present');

            $form.find('[data-guided-status-input]').val(value);
            syncGuidedStatus($form, value);
        });
}

function bindGuidedHistoryActions() {
    $(document)
        .off('click.guidedMeetingHistory', '[data-guided-history-delete]')
        .on('click.guidedMeetingHistory', '[data-guided-history-delete]', function () {
            const $root = guidedRoot();
            const url = replaceGuidedId($root.data('guided-history-delete-url-template'), $(this).data('id'));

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
                        const memberId = $root.attr('data-guided-active-member-id');

                        if (memberId) {
                            loadGuidedHistory(memberId);
                        }
                    },
                });
            });
        });
}

function bindGuidedSubmit() {
    $(document)
        .off('submit.guidedMeeting', '[data-guided-form]')
        .on('submit.guidedMeeting', '[data-guided-form]', function (event) {
            event.preventDefault();

            const form = this;
            const $form = $(form);
            const $root = guidedRoot();
            const $submit = $form.find('[data-guided-submit]');
            const groupId = $root.data('guided-group-id');
            const status = String($form.find('[data-guided-status-input]').val() || 'absent');
            const currentId = String($form.find('[data-guided-user-input]').val() || '');
            const action = isLastGuidedMember(currentId) ? 'finish' : 'continue';

            if (! groupId || ! currentId) {
                return;
            }

            $form.find('[data-guided-action-input]').val(action);
            window.Simaq.form.clearErrors(form);
            window.Simaq.loading.setButtonLoading($submit, true);

            const url = replaceGuidedId($root.data('guided-save-url-template'), groupId);

            window.Simaq.ajax.request({
                url,
                method: 'POST',
                data: window.Simaq.form.formData(form),
                form,
                notify: false,
                onSuccess(response) {
                    const guided = response.data?.guided || {};

                    updateGuidedProgress(guided.progress || {});
                    updateGuidedMember(guided.member || guided.participant || {}, status);

                    if (guided.meeting_completed) {
                        window.SimaqFoundation?.endFocusMode?.();
                        window.setTimeout(() => {
                            window.location.href = $root.data('guided-dashboard-url');
                        }, 350);

                        return;
                    }

                    const nextId = guided.next_member_id || currentId;
                    const $next = $(`[data-guided-member][data-guided-member-id="${nextId}"]`);

                    if ($next.length) {
                        window.Simaq.alert.success('Simpan berhasil. Anggota berikutnya siap dicatat.');
                        selectGuidedMember($next, { focusDetail: true });
                    }
                },
                onFinish() {
                    window.Simaq.loading.setButtonLoading($submit, false);
                },
            });
        });
}

function selectGuidedMember($card, options = {}) {
    const $root = guidedRoot();
    const $panel = $('[data-guided-detail-panel]');
    const $form = $('[data-guided-form]');
    const memberId = String($card.data('guided-member-id') || '');
    const status = String($card.attr('data-guided-member-status') || 'absent') || 'absent';

    if (! memberId || ! $panel.length || ! $form.length) {
        return;
    }

    const $cardShell = $card.closest('[data-guided-member-card]');
    const $slot = $cardShell.find('[data-guided-member-slot]');

    $('[data-guided-member-card]').removeClass('border-emerald-400 ring-2 ring-emerald-500/40 shadow-lg shadow-emerald-900/8');
    $('[data-guided-member]').attr('aria-expanded', 'false');
    $('[data-guided-member-slot]').addClass('hidden');
    $cardShell.addClass('border-emerald-400 ring-2 ring-emerald-500/40 shadow-lg shadow-emerald-900/8');
    $card.attr('aria-expanded', 'true');
    $slot.removeClass('hidden').append($panel);
    $panel.removeClass('hidden');
    $card.find('[data-guided-member-chevron]').removeClass('rotate-180');
    $('[data-guided-member]').not($card).find('[data-guided-member-chevron]').removeClass('rotate-180');
    $card.find('[data-guided-member-chevron]').addClass('rotate-180');

    $form.attr('action', replaceGuidedId($root.data('guided-save-url-template'), $root.data('guided-group-id')));
    $form.find('[data-guided-user-input]').val(memberId);
    $form.find('[name="topic"]').val($card.attr('data-guided-member-topic') || '');
    $form.find('[name="note"]').val($card.attr('data-guided-member-note') || '');
    $form.find('[name="absence_reason"]').val($card.attr('data-guided-member-reason') || '');
    $form.find('[data-guided-status-input]').val(status);
    window.Simaq.form.clearErrors($form[0]);

    syncGuidedStatus($form, status);
    loadGuidedHistory(memberId);
    updateGuidedSubmitLabel(memberId);

    if (options.focusDetail) {
        window.setTimeout(() => {
            $panel[0]?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }, 80);
    }
}

function syncGuidedStatus($form, value) {
    const status = guidedStatus(value);
    const isPresent = value === 'present';

    $form.find('[data-guided-status-option]').each(function () {
        const $button = $(this);
        const buttonValue = String($button.data('value') || '');
        const active = buttonValue === value;

        $button
            .attr('aria-pressed', active ? 'true' : 'false')
            .attr('class', guidedStatusButtonClass(buttonValue, active));
    });

    $form.find('[data-guided-current-status]')
        .attr('class', `inline-flex min-h-8 items-center rounded-full px-3 text-xs font-black ring-1 ${status.label}`)
        .text(status.text);
    $form.find('[data-guided-present-fields]').toggleClass('hidden', ! isPresent);
    $form.find('[data-guided-absence-fields]').toggleClass('hidden', isPresent);
    updateGuidedSubmitLabel(String($form.find('[data-guided-user-input]').val() || ''));
}

function isLastGuidedMember(currentId) {
    return $('[data-guided-member][data-guided-member-completed="0"]').filter(function () {
        return String($(this).data('guided-member-id')) !== String(currentId);
    }).length === 0;
}

function updateGuidedSubmitLabel(currentId) {
    const $submit = $('[data-guided-submit]');

    if (! $submit.length) {
        return;
    }

    const last = isLastGuidedMember(currentId);
    $submit.html(`
        <i data-lucide="${last ? 'check-check' : 'arrow-right'}" class="h-4 w-4"></i>
        ${last ? 'Selesaikan Pertemuan' : 'Simpan &amp; Lanjut ke Anggota Berikutnya'}
    `);
    window.refreshSimaqIcons?.();
}

function updateGuidedMember(member, fallbackStatus) {
    const memberId = String(member.id || $('[data-guided-user-input]').val() || '');
    const $card = $(`[data-guided-member][data-guided-member-id="${memberId}"]`);
    const completed = Boolean(member.completed);
    const status = String(member.status || fallbackStatus || 'absent');
    const statusLabel = completed ? 'Sudah Selesai' : 'Belum Selesai';

    if (! $card.length) {
        return;
    }

    $card
        .attr('data-guided-member-status', status)
        .attr('data-guided-member-reason', member.absence_reason || '')
        .attr('data-guided-member-topic', member.topic || '')
        .attr('data-guided-member-note', member.note || '')
        .attr('data-guided-member-completed', completed ? '1' : '0');
    $card.find('[data-guided-member-status-label]')
        .attr('class', `inline-flex min-h-8 w-fit shrink-0 items-center rounded-full px-2.5 text-[11px] font-black ring-1 ${completed ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/15' : 'bg-amber-50 text-amber-700 ring-amber-600/15'}`)
        .text(statusLabel);
    updateGuidedSubmitLabel(memberId);
}

function updateGuidedProgress(progress) {
    $('[data-guided-progress-total]').text(progress.total ?? 0);
    $('[data-guided-progress-completed]').text(progress.completed ?? 0);
    $('[data-guided-progress-remaining]').text(progress.remaining ?? 0);
    $('[data-guided-progress-percent]').text(`${progress.percent ?? 0}%`);
    $('[data-guided-progress-bar]').css('width', `${progress.percent ?? 0}%`);
    $('[data-guided-meeting-status]').text(progress.status_label || 'Belum dimulai');
}

function loadGuidedHistory(memberId) {
    const $root = guidedRoot();
    const $history = $('[data-guided-history]');
    const url = replaceGuidedId($root.data('guided-history-url-template'), memberId);

    $root.attr('data-guided-active-member-id', memberId);

    if (guidedHistoryCache.has(memberId)) {
        renderGuidedHistory(guidedHistoryCache.get(memberId));
        return;
    }

    $history.html(`
        <div class="rounded-2xl border border-sky-100 bg-sky-50/60 p-4 text-sm font-semibold text-sky-700">
            <span class="mr-2 inline-block h-4 w-4 animate-spin rounded-full border-2 border-sky-600 border-r-transparent align-[-2px]" aria-hidden="true"></span>
            Memuat riwayat belajar...
        </div>
    `);

    window.Simaq.ajax.request({
        url,
        notify: false,
        onSuccess(response) {
            const journals = response.data?.journals || [];
            guidedHistoryCache.set(memberId, journals);
            renderGuidedHistory(journals);
        },
        onError() {
            $history.html('<div class="rounded-2xl border border-red-100 bg-red-50 p-4 text-sm font-semibold text-red-700">Riwayat belajar belum dapat dimuat.</div>');
        },
    });
}

function closeGuidedMember() {
    const $root = guidedRoot();
    const $panel = $('[data-guided-detail-panel]');
    const $home = $('[data-guided-detail-home]');

    if ($panel.length && $home.length) {
        $home.append($panel);
    }

    $panel.addClass('hidden');
    $('[data-guided-member-card]').removeClass('border-emerald-400 ring-2 ring-emerald-500/40 shadow-lg shadow-emerald-900/8');
    $('[data-guided-member]').attr('aria-expanded', 'false');
    $('[data-guided-member-slot]').addClass('hidden');
    $('[data-guided-member-chevron]').removeClass('rotate-180');
    $root.removeAttr('data-guided-active-member-id');
}

function searchGuidedCandidates() {
    const $root = guidedRoot();
    const $list = $('[data-guided-member-candidates]');
    const groupId = $root.data('guided-group-id');

    if (! groupId || ! $list.length) {
        return;
    }

    const term = String($('[data-guided-member-search]').val() || '');
    const url = `${replaceGuidedId($root.data('guided-member-search-url-template'), groupId)}?search=${encodeURIComponent(term)}`;

    $list.html('<div class="rounded-2xl border border-emerald-100 bg-white p-3 text-sm font-semibold text-emerald-700">Memuat peserta...</div>');

    window.Simaq.ajax.request({
        url,
        notify: false,
        onSuccess(response) {
            renderGuidedCandidates(response.data?.members || []);
        },
        onError() {
            $list.html('<div class="rounded-2xl border border-red-100 bg-red-50 p-3 text-sm font-semibold text-red-700">Peserta belum dapat dimuat.</div>');
        },
    });
}

function renderGuidedCandidates(candidates) {
    const $list = $('[data-guided-member-candidates]');

    if (! candidates.length) {
        $list.html('<div class="rounded-2xl border border-dashed border-emerald-200 bg-white p-4 text-center text-sm font-semibold text-emerald-700">Peserta tidak ditemukan.</div>');
        return;
    }

    $list.html(candidates.map((candidate) => {
        const groups = Array.isArray(candidate.current_groups) && candidate.current_groups.length
            ? candidate.current_groups.join(', ')
            : 'Belum memiliki halaqoh';
        const assigned = Boolean(candidate.assigned);

        return `
            <button type="button" data-guided-candidate-add data-id="${escapeGuidedHtml(candidate.id)}" ${assigned ? 'disabled' : ''} class="flex min-h-[4.5rem] min-w-0 items-center gap-3 rounded-2xl border border-white bg-white p-3 text-left shadow-sm transition hover:border-emerald-300 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-emerald-500 disabled:cursor-default disabled:opacity-70">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-sm font-black text-emerald-800">${escapeGuidedHtml(String(candidate.name || '?').trim().charAt(0).toUpperCase())}</span>
                <span class="min-w-0 flex-1">
                    <span class="block break-words text-sm font-black text-slate-950">${escapeGuidedHtml(candidate.name || '-')}</span>
                    <span class="mt-1 block break-words text-xs font-semibold text-slate-500">${escapeGuidedHtml(candidate.gender_label || '-')} &middot; ${escapeGuidedHtml(candidate.latest_topic || 'Materi belum dicatat')}</span>
                    <span class="mt-1 block break-words text-[11px] font-semibold text-slate-500">Target: ${escapeGuidedHtml(candidate.current_target || 'Belum ditentukan')}</span>
                    <span class="mt-1 block break-words text-[11px] font-semibold text-slate-400">${escapeGuidedHtml(groups)}</span>
                </span>
                <span class="shrink-0 text-right text-[11px] font-black ${assigned ? 'text-emerald-700' : 'text-amber-700'}">${escapeGuidedHtml(candidate.assigned_label || 'Tambahkan')}</span>
            </button>
        `;
    }).join(''));
}

function confirmGuidedCandidate($candidate) {
    const $root = guidedRoot();
    const name = $candidate.find('.text-sm.font-black').first().text().trim() || 'peserta ini';
    const groupName = String($root.data('guided-group-name') || 'halaqoh ini');

    if (! window.Swal?.fire) {
        if (window.confirm(`Tambahkan ${name} ke ${groupName}?`)) {
            addGuidedCandidate($candidate);
        }

        return;
    }

    window.Swal.fire({
        icon: 'question',
        title: 'Tambahkan peserta?',
        text: `Anda akan menambahkan ${name} ke ${groupName}.`,
        showCancelButton: true,
        confirmButtonText: 'Tambahkan Peserta',
        cancelButtonText: 'Batal',
        reverseButtons: true,
        focusCancel: true,
    }).then((result) => {
        if (result.isConfirmed) {
            addGuidedCandidate($candidate);
        }
    });
}

function addGuidedCandidate($candidate) {
    const $root = guidedRoot();
    const groupId = $root.data('guided-group-id');
    const userId = $candidate.data('id');

    if (! groupId || ! userId || $candidate.is(':disabled')) {
        return;
    }

    window.Simaq.loading.setButtonLoading($candidate, true);
    window.Simaq.ajax.request({
        url: replaceGuidedId($root.data('guided-member-add-url-template'), groupId),
        method: 'POST',
        data: {
            _token: $('[data-guided-form] input[name="_token"]').val(),
            user_id: userId,
            meeting_date: $root.data('guided-meeting-date'),
        },
        notify: false,
        onSuccess(response) {
            const membership = response.data?.membership;

            if (! membership) {
                return;
            }

            if (membership.already_assigned) {
                window.Simaq.alert.info('Peserta sudah terdaftar di Halaqoh ini.');
                return;
            }

            appendGuidedMemberCard(membership);
            incrementGuidedProgress();
            $('[data-guided-quick-add]').addClass('hidden');
            $('[data-guided-member-search]').val('');
            $('[data-guided-member-candidates]').empty();
            window.Simaq.alert.success('Peserta berhasil ditambahkan.');
            selectGuidedMember($(`[data-guided-member][data-guided-member-id="${membership.user_id}"]`), { focusDetail: true });
        },
        onFinish() {
            window.Simaq.loading.setButtonLoading($candidate, false);
        },
    });
}

function appendGuidedMemberCard(member) {
    const $list = $('[data-guided-member-list]');
    const memberId = String(member.user_id || member.id || '');

    if (! $list.length || ! memberId || $(`[data-guided-member][data-guided-member-id="${memberId}"]`).length) {
        return;
    }

    $('[data-guided-member-empty-state]').remove();

    const initial = String(member.name || '?').trim().charAt(0).toUpperCase();
    const groupName = escapeGuidedHtml(guidedRoot().data('guided-group-name') || 'Halaqoh');
    $list.append(`
        <article data-guided-member-card class="simaq-guided-member-card min-w-0 overflow-visible rounded-3xl border border-slate-200 bg-white shadow-sm transition sm:overflow-hidden">
            <button type="button" data-guided-member data-guided-member-id="${escapeGuidedHtml(memberId)}" data-guided-member-name="${escapeGuidedHtml(member.name || '-') }" data-guided-member-initial="${escapeGuidedHtml(initial)}" data-guided-member-status="" data-guided-member-reason="" data-guided-member-topic="" data-guided-member-note="" data-guided-member-completed="0" aria-expanded="false" class="simaq-guided-member-header group grid min-h-[5.75rem] w-full min-w-0 grid-cols-[auto_minmax(0,1fr)_auto] grid-rows-[auto_auto] items-start gap-x-3 gap-y-1 p-3 text-left transition hover:bg-emerald-50/50 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-emerald-500 sm:flex sm:items-center sm:gap-3 sm:p-4">
                <span data-guided-member-avatar class="row-span-2 flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-100 text-sm font-black text-emerald-800 sm:row-auto">${escapeGuidedHtml(initial)}</span>
                <span class="col-start-2 row-start-1 min-w-0 sm:col-auto sm:row-auto sm:flex-1"><span class="block break-words text-sm font-black text-slate-950">${escapeGuidedHtml(member.name || '-')}</span><span class="mt-1 block break-words text-xs font-semibold text-slate-500">${groupName}</span></span>
                <span data-guided-member-status-label class="col-start-2 row-start-2 inline-flex min-h-8 w-fit shrink-0 items-center justify-self-start rounded-full bg-amber-50 px-2.5 text-[11px] font-black text-amber-700 ring-1 ring-amber-600/15 sm:col-auto sm:row-auto">Alpa</span>
                <i data-guided-member-chevron data-lucide="chevron-down" class="col-start-3 row-span-2 h-4 w-4 shrink-0 self-center text-slate-400 transition sm:col-auto sm:row-auto"></i>
            </button>
            <div data-guided-member-slot class="hidden w-full min-w-0 border-t border-emerald-100 bg-slate-50/60 p-0 sm:p-2"></div>
        </article>
    `);
    window.refreshSimaqIcons?.();
}

function incrementGuidedProgress() {
    const total = Number($('[data-guided-progress-total]').text()) || 0;
    const remaining = Number($('[data-guided-progress-remaining]').text()) || 0;
    const currentStatus = $('[data-guided-meeting-status]').text().trim() || 'Belum dimulai';

    updateGuidedProgress({
        total: total + 1,
        completed: Number($('[data-guided-progress-completed]').text()) || 0,
        remaining: remaining + 1,
        percent: total + 1 > 0 ? Math.floor(((total - remaining) / (total + 1)) * 100) : 0,
        status_label: currentStatus,
    });
}

function renderGuidedHistory(journals) {
    const $history = $('[data-guided-history]');

    if (! journals.length) {
        $history.html('<div class="rounded-2xl border border-dashed border-sky-200 bg-sky-50/60 p-4 text-center text-sm font-semibold text-sky-700">Belum ada riwayat belajar sebelumnya.</div>');
        return;
    }

    const sortedJournals = [...journals].sort((first, second) => guidedDateValue(second) - guidedDateValue(first));
    const latestJournal = sortedJournals[0];
    const olderJournals = sortedJournals.slice(1);

    $history.html(`
        <div class="space-y-4">
            <section data-guided-history-latest class="space-y-2">
                <div class="flex min-w-0 items-center justify-between gap-3 px-1">
                    <div class="min-w-0">
                        <h4 class="break-words text-sm font-black text-emerald-900">Pertemuan Terakhir</h4>
                        <p class="mt-1 text-xs font-semibold text-slate-500">Progress belajar terbaru sebelum melanjutkan catatan hari ini.</p>
                    </div>
                    <span class="inline-flex min-h-8 shrink-0 items-center rounded-full bg-emerald-50 px-2.5 text-[11px] font-black text-emerald-700 ring-1 ring-emerald-600/15">Terbuka</span>
                </div>
                ${guidedHistoryRecord(latestJournal, true)}
            </section>
            ${olderJournals.length ? `
                <details data-guided-history-previous data-guided-history-loaded="false" class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <summary class="grid min-h-12 cursor-pointer grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-3 p-3 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-emerald-500">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-700"><i data-lucide="book-open" class="h-4 w-4"></i></span>
                        <span class="min-w-0"><span class="block break-words text-sm font-black text-slate-900">Riwayat Sebelumnya</span><span class="mt-1 block text-xs font-semibold text-slate-500">Buka untuk melihat catatan terdahulu.</span></span>
                        <span class="flex items-center gap-2"><span class="inline-flex min-h-8 items-center rounded-full bg-slate-100 px-2.5 text-[11px] font-black text-slate-600 ring-1 ring-slate-400/20">${olderJournals.length}</span><i data-guided-history-previous-chevron data-lucide="chevron-down" class="h-4 w-4 shrink-0 text-slate-400 transition group-open:rotate-180"></i></span>
                    </summary>
                    <div data-guided-history-older class="border-t border-slate-100 bg-slate-50/70 p-3"></div>
                </details>
            ` : ''}
        </div>
    `);

    const previousAccordion = $history.find('[data-guided-history-previous]')[0];

    if (previousAccordion) {
        previousAccordion.addEventListener('toggle', () => {
            if (! previousAccordion.open || previousAccordion.dataset.guidedHistoryLoaded === 'true') {
                return;
            }

            previousAccordion.dataset.guidedHistoryLoaded = 'true';
            $(previousAccordion).find('[data-guided-history-older]').html(
                `<div class="space-y-3">${olderJournals.map((journal) => guidedHistoryRecord(journal)).join('')}</div>`,
            );
            window.refreshSimaqIcons?.();
        });
    }

    window.refreshSimaqIcons?.();
}

function guidedHistoryRecord(journal, expanded = false) {
    const $root = guidedRoot();
    const actions = [];

    if (journal.can_update) {
        const editUrl = `${$root.data('guided-journal-edit-url')}?edit_journal_id=${encodeURIComponent(journal.id)}`;

        actions.push(`<a href="${editUrl}" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-white px-3 py-2 text-xs font-black text-emerald-700 shadow-sm transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                Edit Catatan
            </a>`);
    }

    if (journal.can_delete) {
        actions.push(`<button type="button" data-guided-history-delete data-id="${escapeGuidedHtml(journal.id)}" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-red-200 bg-white px-3 py-2 text-xs font-black text-red-700 shadow-sm transition hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-600">
                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                Hapus
            </button>`);
    }

    const action = actions.length
        ? `<div class="mt-3 flex flex-wrap gap-2">${actions.join('')}</div>`
        : '<span class="mt-3 inline-flex min-h-9 items-center justify-center gap-2 rounded-xl bg-slate-100 px-3 py-2 text-[11px] font-black text-slate-500 ring-1 ring-slate-300/40"><i data-lucide="lock-keyhole" class="h-3.5 w-3.5"></i>Read Only</span>';

    return `
        <details ${expanded ? 'open' : ''} class="group rounded-2xl border border-slate-200 bg-white shadow-sm">
            <summary class="grid min-h-12 cursor-pointer grid-cols-[auto_minmax(0,1fr)_auto] grid-rows-[auto_auto] items-center gap-x-2 gap-y-1 p-3 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-emerald-500 sm:flex sm:gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700"><i data-lucide="calendar-days" class="h-4 w-4"></i></span>
                <span class="col-start-2 row-start-1 min-w-0 sm:col-auto sm:row-auto sm:flex-1"><span class="block break-words text-xs font-black text-emerald-700">${escapeGuidedHtml(guidedDateLabel(journal))}</span><span class="mt-1 block break-words text-[11px] font-semibold text-slate-500">${escapeGuidedHtml(journal.teacher_label || 'Guru tidak diketahui')}</span></span>
                <span class="col-start-2 row-start-2 inline-flex min-h-8 w-fit max-w-full items-center justify-self-start break-words rounded-full px-2.5 text-center text-[11px] font-black ring-1 sm:col-auto sm:row-auto sm:shrink-0 ${expanded ? 'bg-emerald-50 text-emerald-800 ring-emerald-600/15' : 'bg-slate-100 text-slate-600 ring-slate-400/20'}">${expanded ? 'Terbaru' : 'Riwayat'}</span>
                <i data-lucide="chevron-down" class="col-start-3 row-span-2 h-4 w-4 shrink-0 self-center text-slate-400 transition group-open:rotate-180 sm:col-auto sm:row-auto"></i>
            </summary>
            <div class="border-t border-slate-100 bg-slate-50/70 p-3">
            <dl class="grid gap-2">
                <div>
                    <dt class="text-[11px] font-black uppercase text-slate-400">Materi</dt>
                    <dd class="mt-1 whitespace-pre-line break-words text-sm font-bold leading-6 text-slate-900">${escapeGuidedHtml(journal.topic || '-')}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-black uppercase text-slate-400">Catatan Guru</dt>
                    <dd class="mt-1 whitespace-pre-line break-words text-sm font-semibold leading-6 text-slate-700">${escapeGuidedHtml(journal.note || '-')}</dd>
                </div>
            </dl>
            ${action}
            </div>
        </details>
    `;
}

function guidedDateValue(journal) {
    const value = journal.journal_date || journal.journal_date_label || '';
    const iso = String(value).match(/^(\d{4})-(\d{2})-(\d{2})$/);

    if (iso) {
        return new Date(Number(iso[1]), Number(iso[2]) - 1, Number(iso[3])).getTime();
    }

    return 0;
}

function guidedDateLabel(journal) {
    const value = String(journal.journal_date || journal.journal_date_label || '');
    const iso = value.match(/^(\d{4})-(\d{2})-(\d{2})$/);

    if (iso) {
        const date = new Date(Number(iso[1]), Number(iso[2]) - 1, Number(iso[3]));

        return `${INDONESIAN_DAYS[date.getDay()]}, ${date.getDate()} ${INDONESIAN_MONTHS[date.getMonth()]} ${date.getFullYear()}`;
    }

    return journal.journal_date_label || '-';
}

$(function () {
    if (! guidedRoot().length) {
        return;
    }

    bindGuidedMembers();
    bindGuidedQuickAdd();
    bindGuidedStatus();
    bindGuidedHistoryActions();
    bindGuidedSubmit();
    bindGuidedKeyboardVisibility();

    const $firstIncomplete = $('[data-guided-member][data-guided-member-completed="0"]').first();
    const $firstMember = $firstIncomplete.length ? $firstIncomplete : $('[data-guided-member]').first();

    if ($firstMember.length) {
        selectGuidedMember($firstMember);
    }
});
