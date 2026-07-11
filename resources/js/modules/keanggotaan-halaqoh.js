let keanggotaanHalaqohTable = null;

const membershipState = {
    groupId: '',
    activeMembershipsByParticipant: new Map(),
    activeGroupsByParticipant: new Map(),
    loadedParticipantDetails: false,
    loadedTimelineIds: new Set(),
    loadingGroup: false,
};

function routeFromTemplate(template, id) {
    return String(template || '').replace('__ID__', id);
}

function debounce(callback, delay = 350) {
    let timeout = null;

    return (...args) => {
        clearTimeout(timeout);
        timeout = setTimeout(() => callback(...args), delay);
    };
}

function managerConfig() {
    const $manager = $('[data-membership-manager]');

    return {
        $manager,
        storeUrl: $manager.data('membership-store-url'),
        membershipDatatableUrl: $manager.data('membership-datatable-url'),
        membershipShowUrlTemplate: $manager.data('membership-show-url-template'),
        membershipDestroyUrlTemplate: $manager.data('membership-destroy-url-template'),
        participantsDatatableUrl: $manager.data('participants-datatable-url'),
        timelineShowUrlTemplate: $manager.data('timeline-show-url-template'),
        canCreate: $manager.data('can-create') === true || $manager.data('can-create') === 'true',
        canDelete: $manager.data('can-delete') === true || $manager.data('can-delete') === 'true',
        canViewParticipants: $manager.data('can-view-participants') === true || $manager.data('can-view-participants') === 'true',
        canViewTimeline: $manager.data('can-view-timeline') === true || $manager.data('can-view-timeline') === 'true',
    };
}

function initDataTable() {
    const $table = $('#keanggotaan-halaqoh-table');

    if (! $table.length) {
        return;
    }

    keanggotaanHalaqohTable = window.Simaq.datatable.init('#keanggotaan-halaqoh-table', {
        ajax: {
            url: $table.data('datatable-url'),
            data(data) {
                data.participant_id = $('[data-keanggotaan-halaqoh-participant-filter]').val();
                data.group_id = $('[data-keanggotaan-halaqoh-group-filter]').val();
                data.status = $('[data-keanggotaan-halaqoh-status-filter]').val();
            },
        },
        columns: [
            { data: 'row_number', name: 'row_number', orderable: false, searchable: false },
            { data: 'participant', name: 'participant', orderable: false },
            { data: 'group', name: 'group', orderable: false },
            { data: 'teacher', name: 'teacher', orderable: false },
            { data: 'joined_at', name: 'joined_at' },
            { data: 'left_at', name: 'left_at' },
            { data: 'status', name: 'status' },
            { data: 'created_at', name: 'created_at' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false },
        ],
        order: [[4, 'desc']],
        columnDefs: [
            { targets: [6, 8], className: 'dt-body-right' },
        ],
        drawCallback() {
            window.refreshSimaqIcons?.();
        },
    });
}

function requestJson(options) {
    return new Promise((resolve, reject) => {
        window.Simaq.ajax.request({
            notify: false,
            ...options,
            onSuccess(response) {
                options.onSuccess?.(response);
                resolve(response);
            },
            onError(xhr) {
                options.onError?.(xhr);
                reject(xhr);
            },
        });
    });
}

function datatableRequest(url, payload = {}) {
    return $.ajax({
        url,
        method: 'GET',
        dataType: 'json',
        data: {
            draw: payload.draw ?? 1,
            start: payload.start ?? 0,
            length: payload.length ?? 100,
            search: { value: payload.search ?? '' },
            order: payload.order ?? [{ column: 4, dir: 'desc' }],
            ...payload.extra,
        },
    });
}

async function fetchDatatableRows(url, extra = {}) {
    const rows = [];
    let start = 0;
    let recordsFiltered = 0;
    let draw = 1;

    do {
        const response = await datatableRequest(url, {
            draw,
            start,
            extra,
        });

        rows.push(...(response.data || []));
        recordsFiltered = Number(response.recordsFiltered || 0);
        start += 100;
        draw += 1;
    } while (start < recordsFiltered);

    return rows;
}

function parseActionId(actions) {
    const match = String(actions || '').match(/data-id=["']?(\d+)/);

    return match ? match[1] : null;
}

function stripHtml(value) {
    return $('<div>').html(String(value ?? '')).text().trim();
}

function csrfToken() {
    return $('meta[name="csrf-token"]').attr('content') || '';
}

async function mapLimited(items, limit, callback) {
    const results = [];
    const executing = [];

    for (const item of items) {
        const promise = Promise.resolve().then(() => callback(item));
        results.push(promise);
        executing.push(promise);

        const clean = () => executing.splice(executing.indexOf(promise), 1);
        promise.then(clean).catch(clean);

        if (executing.length >= limit) {
            await Promise.race(executing);
        }
    }

    return Promise.allSettled(results);
}

function studentCards() {
    return $('[data-membership-student-card]');
}

function checkboxForCard($card) {
    return $card.find('[data-membership-checkbox]');
}

function isCardChecked($card) {
    return checkboxForCard($card).is(':checked');
}

function setLoadState(text, loading = false) {
    $('[data-membership-load-state]').text(text);
    $('[data-membership-manager]').attr('data-membership-loading', loading ? 'true' : 'false');
}

function updateCardSelection($card) {
    const checked = isCardChecked($card);

    $card.toggleClass('border-emerald-300 bg-emerald-50/80 ring-2 ring-emerald-500/20 shadow-lg shadow-emerald-900/10', checked);
    $card.toggleClass('border-slate-200 bg-white shadow-sm shadow-slate-950/5', ! checked);

    const $badge = $card.find('[data-membership-selection-badge]');
    $badge
        .toggleClass('bg-emerald-100 text-emerald-800 ring-emerald-200', checked)
        .toggleClass('bg-slate-100 text-slate-600 ring-slate-200', ! checked)
        .text(checked ? 'Terpilih' : 'Belum dipilih');
}

function updateAllCardSelections() {
    studentCards().each(function () {
        updateCardSelection($(this));
    });
}

function selectedParticipantIds() {
    return studentCards()
        .filter(function () {
            return isCardChecked($(this));
        })
        .map(function () {
            return String($(this).data('participant-id'));
        })
        .get();
}

function membershipDiff() {
    const selected = new Set(selectedParticipantIds());
    const existing = membershipState.activeMembershipsByParticipant;
    const additions = [];
    const removals = [];

    selected.forEach((participantId) => {
        if (! existing.has(participantId)) {
            additions.push(participantId);
        }
    });

    existing.forEach((membership, participantId) => {
        if (! selected.has(participantId)) {
            removals.push(membership);
        }
    });

    return { additions, removals };
}

function updateSummary() {
    const total = studentCards().length;
    const selected = selectedParticipantIds().length;
    const remaining = Math.max(total - selected, 0);
    const visible = studentCards().filter(function () {
        return ! $(this).hasClass('hidden');
    }).length;
    const { additions, removals } = membershipDiff();
    const changes = [];

    if (additions.length) {
        changes.push(`${additions.length} tambah`);
    }

    if (removals.length) {
        changes.push(`${removals.length} nonaktifkan`);
    }

    $('[data-membership-total]').text(total);
    $('[data-membership-selected]').text(selected);
    $('[data-membership-remaining]').text(remaining);
    $('[data-membership-visible-count]').text(visible);
    $('[data-membership-empty]').toggleClass('hidden', visible > 0);
    $('[data-membership-dirty-label]').text(changes.length ? changes.join(', ') : 'Belum ada perubahan');
}

function applyMembershipFilters() {
    const search = String($('[data-membership-search]').val() || '').trim().toLowerCase();
    const filter = $('[data-membership-filter]').val() || 'all';

    studentCards().each(function () {
        const $card = $(this);
        const name = String($card.data('participant-name') || '');
        const nis = String($card.data('participant-nis') || '');
        const gender = String($card.attr('data-participant-gender') || '');
        const checked = isCardChecked($card);
        const matchesSearch = ! search || name.includes(search) || nis.includes(search);
        const matchesFilter = filter === 'all'
            || (filter === 'male' && gender === 'L')
            || (filter === 'female' && gender === 'P')
            || (filter === 'assigned' && checked)
            || (filter === 'unassigned' && ! checked);

        $card.toggleClass('hidden', ! (matchesSearch && matchesFilter));
    });

    updateSummary();
}

function setCheckboxAvailability() {
    const config = managerConfig();
    const hasGroup = Boolean(membershipState.groupId);

    studentCards().each(function () {
        const $card = $(this);
        const participantId = String($card.data('participant-id'));
        const isExisting = membershipState.activeMembershipsByParticipant.has(participantId);
        const canToggle = hasGroup && ((isExisting && config.canDelete) || (! isExisting && config.canCreate));

        checkboxForCard($card).prop('disabled', ! canToggle);
    });
}

async function fetchMembershipPayloads(rows) {
    const config = managerConfig();
    const ids = [...new Set(rows.map((row) => parseActionId(row.actions)).filter(Boolean))];
    const memberships = [];

    await mapLimited(ids, 6, async (id) => {
        const response = await requestJson({
            url: routeFromTemplate(config.membershipShowUrlTemplate, id),
            method: 'GET',
        });

        if (response.data?.membership) {
            memberships.push(response.data.membership);
        }
    });

    return memberships;
}

async function hydrateAllActiveMemberships() {
    const config = managerConfig();

    if (! config.$manager.length) {
        return;
    }

    try {
        const rows = await fetchDatatableRows(config.membershipDatatableUrl, {
            status: 'active',
            order: [{ column: 2, dir: 'asc' }],
        });
        const memberships = await fetchMembershipPayloads(rows);

        membershipState.activeGroupsByParticipant.clear();
        memberships.forEach((membership) => {
            const participantId = String(membership.participant_id);
            const groups = membershipState.activeGroupsByParticipant.get(participantId) || [];

            if (membership.group_label && ! groups.includes(membership.group_label)) {
                groups.push(membership.group_label);
            }

            membershipState.activeGroupsByParticipant.set(participantId, groups);
        });

        updateCurrentGroupLabels();
    } catch (_error) {
        studentCards().find('[data-membership-current-groups]').text('Belum tersedia');
    }
}

async function hydrateSelectedGroupMemberships() {
    const config = managerConfig();
    const groupId = $('[data-membership-group-select]').val();

    membershipState.groupId = String(groupId || '');
    membershipState.activeMembershipsByParticipant.clear();
    membershipState.loadingGroup = Boolean(groupId);

    studentCards().each(function () {
        checkboxForCard($(this)).prop('checked', false);
    });
    updateAllCardSelections();
    setCheckboxAvailability();
    applyMembershipFilters();

    if (! groupId) {
        setLoadState('Pilih halaqoh');
        $('[data-membership-helper]').text('Semua peserta aktif ditampilkan sebagai card. Centang peserta setelah memilih halaqoh.');
        membershipState.loadingGroup = false;
        return;
    }

    setLoadState('Memuat anggota...', true);
    $('[data-membership-helper]').text('Memuat anggota aktif halaqoh terpilih.');

    try {
        const rows = await fetchDatatableRows(config.membershipDatatableUrl, {
            group_id: groupId,
            status: 'active',
            order: [{ column: 1, dir: 'asc' }],
        });
        const memberships = await fetchMembershipPayloads(rows);

        memberships.forEach((membership) => {
            const participantId = String(membership.participant_id);
            membershipState.activeMembershipsByParticipant.set(participantId, membership);

            const $card = studentCards().filter(`[data-participant-id="${participantId}"]`);
            checkboxForCard($card).prop('checked', true);
        });

        updateAllCardSelections();
        setCheckboxAvailability();
        applyMembershipFilters();
        setLoadState(`${memberships.length} anggota aktif`);
        $('[data-membership-helper]').text('Centang peserta untuk menambah anggota atau hapus centang untuk menonaktifkan anggota aktif.');
    } catch (_error) {
        setLoadState('Gagal memuat');
        window.Simaq.alert.error('Data anggota halaqoh gagal dimuat.');
    } finally {
        membershipState.loadingGroup = false;
    }
}

function updateCurrentGroupLabels() {
    studentCards().each(function () {
        const $card = $(this);
        const participantId = String($card.data('participant-id'));
        const groups = membershipState.activeGroupsByParticipant.get(participantId) || [];

        $card.find('[data-membership-current-groups]').text(groups.length ? groups.join(', ') : 'Belum aktif di halaqoh mana pun');
    });
}

async function hydrateParticipantDetails() {
    const config = managerConfig();

    if (! config.canViewParticipants || ! config.participantsDatatableUrl || membershipState.loadedParticipantDetails) {
        if (! config.canViewParticipants) {
            studentCards().find('[data-membership-gender-badge]').text('Tidak tersedia');
        }

        return;
    }

    try {
        const rows = await fetchDatatableRows(config.participantsDatatableUrl, {
            status: 'active',
            order: [{ column: 1, dir: 'asc' }],
        });

        rows.forEach((row) => {
            const participantId = parseActionId(row.actions);

            if (! participantId) {
                return;
            }

            const genderLabel = stripHtml(row.gender) || 'Tidak tersedia';
            const gender = genderLabel.toLowerCase().includes('perempuan') ? 'P' : (genderLabel.toLowerCase().includes('laki') ? 'L' : '');
            const $card = studentCards().filter(`[data-participant-id="${participantId}"]`);

            $card.attr('data-participant-gender', gender);
            $card.find('[data-membership-gender-badge]')
                .toggleClass('bg-sky-50 text-sky-700 ring-sky-200', gender === 'L')
                .toggleClass('bg-amber-50 text-amber-700 ring-amber-200', gender === 'P')
                .toggleClass('bg-slate-100 text-slate-600 ring-slate-200', gender === '')
                .text(genderLabel);
        });

        membershipState.loadedParticipantDetails = true;
        applyMembershipFilters();
    } catch (_error) {
        studentCards().find('[data-membership-gender-badge]').text('Tidak tersedia');
    }
}

async function hydrateTimelineDetails() {
    const config = managerConfig();

    if (! config.canViewTimeline || ! config.timelineShowUrlTemplate) {
        studentCards().each(function () {
            $(this).find('[data-membership-progress]').text('Tidak tersedia');
            $(this).find('[data-membership-target]').text('Tidak tersedia');
        });

        return;
    }

    const cards = studentCards()
        .filter(function () {
            return ! membershipState.loadedTimelineIds.has(String($(this).data('participant-id')));
        })
        .toArray();

    await mapLimited(cards, 4, async (card) => {
        const $card = $(card);
        const participantId = String($card.data('participant-id'));

        try {
            const response = await requestJson({
                url: routeFromTemplate(config.timelineShowUrlTemplate, participantId),
                method: 'GET',
            });
            const latestJournal = response.data?.journals?.[0] || {};

            $card.find('[data-membership-progress]').text(latestJournal.topic || 'Belum ada catatan belajar');
            $card.find('[data-membership-target]').text(latestJournal.next_target || 'Belum ada target lanjutan');
        } catch (_error) {
            $card.find('[data-membership-progress]').text('Tidak tersedia');
            $card.find('[data-membership-target]').text('Tidak tersedia');
        }

        membershipState.loadedTimelineIds.add(participantId);
    });
}

function bindMembershipManager() {
    const config = managerConfig();

    if (! config.$manager.length) {
        return;
    }

    $(document).on('click', '[data-membership-scroll-manager]', () => {
        $('[data-membership-manager]')[0]?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    $(document).on('change', '[data-membership-group-select]', hydrateSelectedGroupMemberships);
    $(document).on('input', '[data-membership-search]', debounce(applyMembershipFilters, 150));
    $(document).on('change', '[data-membership-filter]', applyMembershipFilters);

    $(document).on('change', '[data-membership-checkbox]', function () {
        const $card = $(this).closest('[data-membership-student-card]');
        const participantId = String($card.data('participant-id'));
        const existed = membershipState.activeMembershipsByParticipant.has(participantId);
        const checked = $(this).is(':checked');
        const currentConfig = managerConfig();

        if (! membershipState.groupId) {
            $(this).prop('checked', false);
            window.Simaq.alert.warning('Pilih halaqoh terlebih dahulu.');
            updateCardSelection($card);
            updateSummary();
            return;
        }

        if (checked && ! existed && ! currentConfig.canCreate) {
            $(this).prop('checked', false);
            window.Simaq.alert.warning('Anda tidak memiliki izin menambah keanggotaan.');
        }

        if (! checked && existed && ! currentConfig.canDelete) {
            $(this).prop('checked', true);
            window.Simaq.alert.warning('Anda tidak memiliki izin menonaktifkan keanggotaan.');
        }

        updateCardSelection($card);
        applyMembershipFilters();
    });

    $(document).on('click', '[data-membership-save]', saveMembership);

    setCheckboxAvailability();
    updateSummary();
    hydrateParticipantDetails();
    hydrateTimelineDetails();
    hydrateAllActiveMemberships();
}

async function saveMembership() {
    const config = managerConfig();
    const groupId = membershipState.groupId;
    const joinedAt = $('[data-membership-joined-at]').val();
    const submitButton = $('[data-membership-save]').first();
    const { additions, removals } = membershipDiff();

    if (! groupId) {
        window.Simaq.alert.warning('Pilih halaqoh terlebih dahulu.');
        return;
    }

    if (! additions.length && ! removals.length) {
        window.Simaq.alert.info('Belum ada perubahan keanggotaan.');
        return;
    }

    if (additions.length && ! config.canCreate) {
        window.Simaq.alert.error('Anda tidak memiliki izin menambah keanggotaan.');
        return;
    }

    if (removals.length && ! config.canDelete) {
        window.Simaq.alert.error('Anda tidak memiliki izin menonaktifkan keanggotaan.');
        return;
    }

    window.Simaq.loading.setButtonLoading(submitButton, true, 'Menyimpan...');
    setLoadState('Menyimpan perubahan...', true);

    try {
        for (const participantId of additions) {
            await requestJson({
                url: config.storeUrl,
                method: 'POST',
                data: {
                    participant_id: participantId,
                    group_id: groupId,
                    joined_at: joinedAt,
                    status: 'active',
                    _token: csrfToken(),
                },
            });
        }

        for (const membership of removals) {
            await requestJson({
                url: routeFromTemplate(config.membershipDestroyUrlTemplate, membership.id),
                method: 'DELETE',
                data: {
                    _token: csrfToken(),
                },
            });
        }

        window.Simaq.alert.success('Keanggotaan halaqoh berhasil diperbarui.');
        window.Simaq.datatable.reload(keanggotaanHalaqohTable);
        await hydrateAllActiveMemberships();
        await hydrateSelectedGroupMemberships();
    } catch (_error) {
        window.Simaq.alert.error('Sebagian perubahan belum tersimpan. Periksa kembali pilihan keanggotaan.');
        window.Simaq.datatable.reload(keanggotaanHalaqohTable);
        await hydrateAllActiveMemberships();
        await hydrateSelectedGroupMemberships();
    } finally {
        window.Simaq.loading.setButtonLoading(submitButton, false);
        setLoadState(membershipState.groupId ? `${membershipState.activeMembershipsByParticipant.size} anggota aktif` : 'Pilih halaqoh');
    }
}

function refreshMembershipManagerState() {
    if (! $('[data-membership-manager]').length) {
        return;
    }

    hydrateAllActiveMemberships();
    hydrateSelectedGroupMemberships();
}

function bindFilters() {
    const search = debounce(function () {
        keanggotaanHalaqohTable?.search($(this).val()).draw();
    });

    $(document).on('input', '[data-keanggotaan-halaqoh-search]', search);
    $(document).on('change', '[data-keanggotaan-halaqoh-participant-filter], [data-keanggotaan-halaqoh-group-filter], [data-keanggotaan-halaqoh-status-filter]', () => keanggotaanHalaqohTable?.ajax.reload());
    $(document).on('click', '[data-keanggotaan-halaqoh-reset-filter]', () => {
        $('[data-keanggotaan-halaqoh-search]').val('');
        $('[data-keanggotaan-halaqoh-participant-filter]').val('');
        $('[data-keanggotaan-halaqoh-group-filter]').val('');
        $('[data-keanggotaan-halaqoh-status-filter]').val('');
        keanggotaanHalaqohTable?.search('').ajax.reload();
    });
}

function bindCreate() {
    $(document).on('submit', '[data-keanggotaan-halaqoh-create-form]', function (event) {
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
                window.SimaqFoundation.closeModal('keanggotaan-halaqoh-create-modal');
                window.Simaq.datatable.reload(keanggotaanHalaqohTable);
                refreshMembershipManagerState();
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindShow() {
    $(document).on('click', '[data-keanggotaan-halaqoh-action="show"]', function () {
        const url = routeFromTemplate($('#keanggotaan-halaqoh-table').data('show-url-template'), $(this).data('id'));

        window.Simaq.ajax.request({
            url,
            notify: false,
            onSuccess(response) {
                fillShow(response.data.membership);
                window.SimaqFoundation.openModal('keanggotaan-halaqoh-show-modal');
            },
        });
    });
}

function bindEdit() {
    $(document).on('click', '[data-keanggotaan-halaqoh-action="edit"]', function () {
        const id = $(this).data('id');
        const showUrl = routeFromTemplate($('#keanggotaan-halaqoh-table').data('show-url-template'), id);
        const updateUrl = routeFromTemplate($('#keanggotaan-halaqoh-table').data('update-url-template'), id);

        window.Simaq.ajax.request({
            url: showUrl,
            notify: false,
            onSuccess(response) {
                fillEdit(response.data.membership, updateUrl);
                window.SimaqFoundation.openModal('keanggotaan-halaqoh-edit-modal');
            },
        });
    });

    $(document).on('change', '[data-keanggotaan-halaqoh-status]', function () {
        toggleLeftAt($(this).closest('form'));
    });

    $(document).on('submit', '[data-keanggotaan-halaqoh-edit-form]', function (event) {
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
                window.SimaqFoundation.closeModal('keanggotaan-halaqoh-edit-modal');
                window.Simaq.datatable.reload(keanggotaanHalaqohTable);
                refreshMembershipManagerState();
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading(submitButton, false);
            },
        });
    });
}

function bindDelete() {
    $(document).on('click', '[data-keanggotaan-halaqoh-action="delete"]', function () {
        const url = routeFromTemplate($('#keanggotaan-halaqoh-table').data('destroy-url-template'), $(this).data('id'));

        window.Simaq.alert.confirmDelete({
            title: 'Nonaktifkan keanggotaan?',
            text: 'Riwayat keanggotaan tetap disimpan dan tanggal keluar akan diisi hari ini.',
        }).then((result) => {
            if (! result.isConfirmed) {
                return;
            }

            window.Simaq.ajax.request({
                url,
                method: 'DELETE',
                onSuccess() {
                    window.Simaq.datatable.reload(keanggotaanHalaqohTable);
                    refreshMembershipManagerState();
                },
            });
        });
    });
}

function fillShow(membership) {
    $('[data-keanggotaan-halaqoh-show="participant_label"]').text(membership.participant_label || '-');
    $('[data-keanggotaan-halaqoh-show="group_label"]').text(membership.group_label || '-');
    $('[data-keanggotaan-halaqoh-show="teacher_label"]').text(membership.teacher_label || '-');
    $('[data-keanggotaan-halaqoh-show="joined_at_label"]').text(membership.joined_at_label || '-');
    $('[data-keanggotaan-halaqoh-show="left_at_label"]').text(membership.left_at_label || '-');
    $('[data-keanggotaan-halaqoh-show="status_label"]').text(membership.status_label || '-');
    $('[data-keanggotaan-halaqoh-show="updated_at"]').text(membership.updated_at || '-');
}

function fillEdit(membership, updateUrl) {
    const $form = $('[data-keanggotaan-halaqoh-edit-form]');

    $form.attr('action', updateUrl);
    $form.find('[name="participant_id"]').val(membership.participant_id || '');
    $form.find('[name="group_id"]').val(membership.group_id || '');
    $form.find('[name="joined_at"]').val(membership.joined_at || '');
    $form.find('[name="left_at"]').val(membership.left_at || '');
    $form.find('[name="status"]').val(membership.status || 'active');
    toggleLeftAt($form);
    window.Simaq.form.clearErrors($form);
}

function toggleLeftAt($form) {
    const $leftAt = $form.find('[data-keanggotaan-halaqoh-left-at]');

    if (! $leftAt.length) {
        return;
    }

    const isInactive = $form.find('[data-keanggotaan-halaqoh-status]').val() === 'inactive';
    $leftAt.prop('disabled', ! isInactive);
}

$(function () {
    initDataTable();
    bindMembershipManager();
    bindFilters();
    bindCreate();
    bindShow();
    bindEdit();
    bindDelete();
});
