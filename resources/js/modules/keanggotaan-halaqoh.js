let keanggotaanHalaqohTable = null;

const membershipState = {
    groupId: '',
    activeMembershipsByUser: new Map(),
    activeGroupsByUser: new Map(),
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
        canCreate: $manager.data('can-create') === true || $manager.data('can-create') === 'true',
        canDelete: $manager.data('can-delete') === true || $manager.data('can-delete') === 'true',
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
                data.user_id = $('[data-keanggotaan-halaqoh-user-filter]').val();
                data.group_id = $('[data-keanggotaan-halaqoh-group-filter]').val();
                data.status = $('[data-keanggotaan-halaqoh-status-filter]').val();
            },
        },
        columns: [
            { data: 'row_number', name: 'row_number', orderable: false, searchable: false },
            { data: 'member', name: 'member', orderable: false },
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

function userCards() {
    return $('[data-membership-user-card]');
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
    userCards().each(function () {
        updateCardSelection($(this));
    });
}

function selectedUserIds() {
    return userCards()
        .filter(function () {
            return isCardChecked($(this));
        })
        .map(function () {
            return String($(this).data('user-id'));
        })
        .get();
}

function membershipDiff() {
    const selected = new Set(selectedUserIds());
    const existing = membershipState.activeMembershipsByUser;
    const additions = [];
    const removals = [];

    selected.forEach((userId) => {
        if (! existing.has(userId)) {
            additions.push(userId);
        }
    });

    existing.forEach((membership, userId) => {
        if (! selected.has(userId)) {
            removals.push(membership);
        }
    });

    return { additions, removals };
}

function updateSummary() {
    const total = userCards().length;
    const selected = selectedUserIds().length;
    const remaining = Math.max(total - selected, 0);
    const visible = userCards().filter(function () {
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

    userCards().each(function () {
        const $card = $(this);
        const name = String($card.data('user-name') || '');
        const username = String($card.data('user-username') || '');
        const gender = String($card.attr('data-user-gender') || '');
        const checked = isCardChecked($card);
        const matchesSearch = ! search || name.includes(search) || username.includes(search);
        const matchesFilter = filter === 'all'
            || (filter === 'male' && gender === 'L')
            || (filter === 'female' && gender === 'P')
            || (filter === 'assigned' && checked)
            || (filter === 'unassigned' && ! checked);

        $card.toggleClass('hidden', ! (matchesSearch && matchesFilter));
        $card.toggleClass('outline outline-2 outline-offset-2 outline-amber-300', Boolean(search) && matchesSearch);
    });

    updateSummary();
}

function setCheckboxAvailability() {
    const config = managerConfig();
    const hasGroup = Boolean(membershipState.groupId);

    userCards().each(function () {
        const $card = $(this);
        const userId = String($card.data('user-id'));
        const isExisting = membershipState.activeMembershipsByUser.has(userId);
        const canToggle = hasGroup && (
            (isExisting && config.canDelete)
            || (! isExisting && config.canCreate)
        );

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

        membershipState.activeGroupsByUser.clear();
        memberships.forEach((membership) => {
            const userId = String(membership.user_id || '');
            const groups = membershipState.activeGroupsByUser.get(userId) || [];

            if (userId && membership.group_label && ! groups.includes(membership.group_label)) {
                groups.push(membership.group_label);
            }

            if (userId) {
                membershipState.activeGroupsByUser.set(userId, groups);
            }
        });

        updateCurrentGroupLabels();
    } catch (_error) {
        userCards().find('[data-membership-current-groups]').text('Belum tersedia');
    }
}

async function hydrateSelectedGroupMemberships() {
    const config = managerConfig();
    const groupId = $('[data-membership-group-select]').val();

    membershipState.groupId = String(groupId || '');
    membershipState.activeMembershipsByUser.clear();
    membershipState.loadingGroup = Boolean(groupId);

    userCards().each(function () {
        checkboxForCard($(this)).prop('checked', false);
    });
    updateAllCardSelections();
    setCheckboxAvailability();
    applyMembershipFilters();

    if (! groupId) {
        setLoadState('Pilih halaqoh');
        $('[data-membership-helper]').text('Semua akun aktif ber-role User ditampilkan sebagai kartu. Centang akun setelah memilih halaqoh.');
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
            const userId = String(membership.user_id || '');

            if (userId) {
                membershipState.activeMembershipsByUser.set(userId, membership);
                const $card = userCards().filter(`[data-user-id="${userId}"]`);
                checkboxForCard($card).prop('checked', true);
            }
        });

        updateAllCardSelections();
        setCheckboxAvailability();
        applyMembershipFilters();
        setLoadState(`${memberships.length} anggota aktif`);
        $('[data-membership-helper]').text('Centang User untuk menambah anggota atau hapus centang untuk menonaktifkan anggota aktif.');
    } catch (_error) {
        setLoadState('Gagal memuat');
        window.Simaq.alert.error('Data anggota halaqoh gagal dimuat.');
    } finally {
        membershipState.loadingGroup = false;
    }
}

function updateCurrentGroupLabels() {
    userCards().each(function () {
        const $card = $(this);
        const userId = String($card.data('user-id'));
        const groups = membershipState.activeGroupsByUser.get(userId) || [];

        $card.find('[data-membership-current-groups]').text(groups.length ? groups.join(', ') : 'Belum aktif di halaqoh mana pun');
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
        const $card = $(this).closest('[data-membership-user-card]');
        const userId = String($card.data('user-id'));
        const existed = membershipState.activeMembershipsByUser.has(userId);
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
        for (const userId of additions) {
            await requestJson({
                url: config.storeUrl,
                method: 'POST',
                data: {
                    user_id: userId,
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
        setLoadState(membershipState.groupId ? `${membershipState.activeMembershipsByUser.size} anggota aktif` : 'Pilih halaqoh');
    }
}

function refreshMembershipManagerState() {
    if (! $('[data-membership-manager]').length) {
        return;
    }

    hydrateAllActiveMemberships();
    hydrateSelectedGroupMemberships();
}

const membershipManagerState = {
    groupId: '',
    activeMemberUserIds: new Set(),
    protectedMemberships: [],
    requestId: 0,
};

function membershipManagerConfigV2() {
    const $manager = $('[data-membership-manager]');

    return {
        $manager,
        membersUrlTemplate: $manager.data('membership-members-url-template'),
        synchronizeUrlTemplate: $manager.data('membership-synchronize-url-template'),
        canCreate: $manager.data('can-create') === true || $manager.data('can-create') === 'true',
        canDelete: $manager.data('can-delete') === true || $manager.data('can-delete') === 'true',
    };
}

function membershipManagerCards() {
    return $('[data-membership-user-card]');
}

function membershipManagerSelectedUserIds() {
    return membershipManagerCards()
        .filter(function () {
            return $(this).find('[data-membership-checkbox]').is(':checked');
        })
        .map(function () {
            return String($(this).data('user-id'));
        })
        .get();
}

function membershipManagerDiff() {
    const selectedIds = new Set(membershipManagerSelectedUserIds());
    const additions = [];
    const removals = [];

    selectedIds.forEach((userId) => {
        if (! membershipManagerState.activeMemberUserIds.has(userId)) {
            additions.push(userId);
        }
    });
    membershipManagerState.activeMemberUserIds.forEach((userId) => {
        if (! selectedIds.has(userId)) {
            removals.push(userId);
        }
    });

    return { additions, removals };
}

function membershipManagerProtectedRemovalIds() {
    return $('[data-membership-protected-checkbox]:checked')
        .map(function () {
            return Number($(this).data('membership-id'));
        })
        .get();
}

function membershipManagerSelectionClass($card, selected) {
    $card.toggleClass('border-emerald-300 bg-emerald-50/80 ring-2 ring-emerald-500/20 shadow-lg shadow-emerald-900/10', selected);
    $card.toggleClass('border-slate-200 bg-white shadow-sm shadow-slate-950/5', ! selected);
    $card.find('[data-membership-selection-badge]')
        .toggleClass('bg-emerald-100 text-emerald-800 ring-emerald-200', selected)
        .toggleClass('bg-slate-100 text-slate-600 ring-slate-200', ! selected)
        .text(selected ? 'Terpilih' : 'Belum dipilih');
}

function membershipManagerRenderCandidates(candidates) {
    const config = membershipManagerConfigV2();
    const $grid = $('[data-membership-user-grid]').empty();

    candidates.forEach((candidate) => {
        const userId = String(candidate.user_id);
        const selected = membershipManagerState.activeMemberUserIds.has(userId);
        const canToggle = membershipManagerState.groupId && (
            (selected && config.canDelete) || (! selected && config.canCreate)
        );
        const genderClass = candidate.gender === 'L'
            ? 'bg-sky-50 text-sky-700 ring-sky-200'
            : 'bg-amber-50 text-amber-700 ring-amber-200';
        const initial = String(candidate.name || '?').trim().charAt(0).toUpperCase() || '?';
        const $card = $('<article>', {
            class: 'group min-w-0 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm shadow-slate-950/5 transition duration-200',
        })
            .attr('data-membership-user-card', '')
            .attr('data-user-id', userId)
            .attr('data-user-name', `${candidate.name || ''} ${candidate.username || ''}`.toLowerCase())
            .attr('data-user-username', String(candidate.username || '').toLowerCase())
            .attr('data-user-gender', candidate.gender || '');
        const $label = $('<label>', { class: 'flex min-h-full cursor-pointer flex-col gap-4 p-4 sm:p-5' });
        const $header = $('<span>', { class: 'flex min-w-0 items-start gap-3' });
        const $avatar = $('<span>', { class: 'flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-600 to-teal-600 text-lg font-black text-white shadow-lg shadow-emerald-900/18' }).text(initial);
        const $details = $('<span>', { class: 'min-w-0 flex-1' });

        $details.append($('<span>', { class: 'block break-words text-base font-black leading-6 text-slate-950' }).text(candidate.name || '-'));
        $details.append($('<span>', { class: 'mt-1 block break-all text-xs font-semibold text-slate-500' }).text(candidate.username ? `@${candidate.username}` : (candidate.email || '-')));
        const $badges = $('<span>', { class: 'mt-2 flex flex-wrap gap-2' });
        $badges.append($('<span>', { class: `inline-flex w-fit items-center rounded-full px-3 py-1 text-xs font-black ring-1 ${genderClass}` }).text(candidate.gender_label || 'Tidak tersedia'));
        $badges.append($('<span>', { class: 'inline-flex w-fit items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-black text-emerald-700 ring-1 ring-emerald-200' }).text('Peserta'));
        $badges.append($('<span>', { class: 'inline-flex w-fit items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-black text-slate-600 ring-1 ring-slate-200' }).attr('data-membership-selection-badge', '').text(selected ? 'Terpilih' : 'Belum dipilih'));
        $details.append($badges);

        const $checkbox = $('<input>', {
            type: 'checkbox',
            class: 'mt-1 h-6 w-6 shrink-0 rounded-lg border-slate-300 text-emerald-600 focus:ring-emerald-600 disabled:cursor-not-allowed disabled:opacity-50',
            checked: selected,
            disabled: ! canToggle,
        }).attr('data-membership-checkbox', '');
        $header.append($avatar, $details, $checkbox);
        $label.append($header);

        const $progress = $('<div>', { class: 'min-w-0 rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-100' });
        $progress.append($('<p>', { class: 'text-xs font-black uppercase text-slate-500' }).text('Progress Belajar'));
        $progress.append($('<p>', { class: 'mt-2 min-h-10 break-words text-sm font-bold leading-5 text-slate-900' }).text(candidate.latest_topic || 'Belum ada catatan belajar'));
        const $groups = $('<div>', { class: 'min-w-0 rounded-2xl border border-emerald-100 bg-emerald-50/70 p-3' });
        $groups.append($('<p>', { class: 'text-xs font-black uppercase text-emerald-700' }).text('Halaqoh Aktif'));
        $groups.append($('<p>', { class: 'mt-2 break-words text-sm font-bold leading-5 text-emerald-950' }).text((candidate.group_labels || []).join(', ') || 'Belum aktif di halaqoh mana pun'));
        $label.append($progress, $groups);
        $card.append($label);
        membershipManagerSelectionClass($card, selected);
        $grid.append($card);
    });

    window.refreshSimaqIcons?.();
}

function membershipManagerRenderProtectedMembers(memberships) {
    const config = membershipManagerConfigV2();
    const $section = $('[data-membership-protected-members]');
    const $list = $('[data-membership-protected-member-list]').empty();

    memberships.forEach((membership) => {
        const $row = $('<label>', { class: 'flex min-w-0 items-start gap-3 rounded-xl border border-amber-200 bg-white/80 p-3' });
        const $text = $('<span>', { class: 'min-w-0 flex-1' });
        $text.append($('<span>', { class: 'block break-words text-sm font-black text-slate-950' }).text(membership.name || 'Peserta lama'));
        $text.append($('<span>', { class: 'mt-1 block text-xs font-semibold leading-5 text-amber-800' }).text(`${membership.gender_label || 'Tidak tersedia'} - ${membership.reason || ''}`));
        $row.append($text);

        if (config.canDelete) {
            $row.append($('<input>', {
                type: 'checkbox',
                class: 'mt-1 h-5 w-5 shrink-0 rounded border-amber-300 text-amber-600 focus:ring-amber-500',
            }).attr('data-membership-protected-checkbox', '').attr('data-membership-id', membership.id));
        }

        $list.append($row);
    });

    $section.toggleClass('hidden', memberships.length === 0);
}

function membershipManagerApplyFilters() {
    const search = String($('[data-membership-search]').val() || '').trim().toLowerCase();
    const filter = $('[data-membership-filter]').val() || 'all';

    membershipManagerCards().each(function () {
        const $card = $(this);
        const matchesSearch = ! search || String($card.data('user-name') || '').includes(search) || String($card.data('user-username') || '').includes(search);
        const isSelected = $card.find('[data-membership-checkbox]').is(':checked');
        const gender = String($card.attr('data-user-gender') || '');
        const matchesFilter = filter === 'all'
            || (filter === 'male' && gender === 'L')
            || (filter === 'female' && gender === 'P')
            || (filter === 'assigned' && isSelected)
            || (filter === 'unassigned' && ! isSelected);

        $card.toggleClass('hidden', ! (matchesSearch && matchesFilter));
    });

    membershipManagerUpdateSummary();
}

function membershipManagerUpdateSummary() {
    const total = membershipManagerCards().length;
    const selected = membershipManagerSelectedUserIds().length;
    const visible = membershipManagerCards().filter(function () {
        return ! $(this).hasClass('hidden');
    }).length;
    const { additions, removals } = membershipManagerDiff();
    const protectedRemovals = membershipManagerProtectedRemovalIds().length;
    const changes = [];

    if (additions.length) {
        changes.push(`${additions.length} tambah`);
    }
    if (removals.length) {
        changes.push(`${removals.length} nonaktifkan`);
    }
    if (protectedRemovals) {
        changes.push(`${protectedRemovals} bersihkan historis`);
    }

    $('[data-membership-total]').text(total);
    $('[data-membership-selected]').text(selected);
    $('[data-membership-remaining]').text(Math.max(total - selected, 0));
    $('[data-membership-visible-count]').text(visible);
    $('[data-membership-empty]').toggleClass('hidden', ! membershipManagerState.groupId || visible > 0);
    $('[data-membership-dirty-label]').text(changes.length ? changes.join(', ') : 'Siap disinkronkan');
}

function membershipManagerApplyPayload(payload) {
    membershipManagerState.activeMemberUserIds = new Set((payload.active_member_user_ids || []).map((id) => String(id)));
    membershipManagerState.protectedMemberships = payload.protected_memberships || [];
    membershipManagerRenderCandidates(payload.candidates || []);
    membershipManagerRenderProtectedMembers(membershipManagerState.protectedMemberships);

    const audienceLabel = payload.audience_gender_label;
    $('[data-membership-gender-notice]')
        .toggleClass('hidden', ! audienceLabel)
        .find('[data-membership-gender-notice-text]')
        .text(audienceLabel ? `Halaqoh ${audienceLabel}. Menampilkan peserta ${audienceLabel.toLowerCase()} saja.` : '');
    $('[data-membership-helper]').text(audienceLabel
        ? `Pencarian dan pilihan dibatasi pada peserta ${audienceLabel.toLowerCase()}.`
        : 'Pencarian dan pilihan mengikuti kandidat peserta aktif untuk halaqoh ini.');
    setLoadState(`${membershipManagerState.activeMemberUserIds.size} anggota aktif`);
    membershipManagerApplyFilters();
}

async function membershipManagerLoad(groupId = $('[data-membership-group-select]').val()) {
    const config = membershipManagerConfigV2();
    const requestId = ++membershipManagerState.requestId;
    membershipManagerState.groupId = String(groupId || '');
    membershipManagerState.activeMemberUserIds = new Set();
    membershipManagerState.protectedMemberships = [];

    if (! membershipManagerState.groupId) {
        $('[data-membership-user-grid]').empty();
        $('[data-membership-protected-member-list]').empty();
        $('[data-membership-protected-members], [data-membership-gender-notice]').addClass('hidden');
        $('[data-membership-helper]').text('Pilih halaqoh untuk menampilkan peserta yang dapat dikelola.');
        setLoadState('Pilih halaqoh');
        membershipManagerUpdateSummary();

        return;
    }

    setLoadState('Memuat anggota...', true);

    try {
        const response = await requestJson({
            url: routeFromTemplate(config.membersUrlTemplate, membershipManagerState.groupId),
            method: 'GET',
        });

        if (requestId === membershipManagerState.requestId) {
            membershipManagerApplyPayload(response.data?.membership_manager || {});
        }
    } catch (_error) {
        if (requestId === membershipManagerState.requestId) {
            $('[data-membership-user-grid]').empty();
            setLoadState('Gagal memuat');
            membershipManagerUpdateSummary();
            window.Simaq.alert.error('Data anggota halaqoh gagal dimuat.');
        }
    }
}

function membershipManagerErrorMessage(xhr) {
    return xhr?.responseJSON?.errors?.user_ids?.[0]
        || xhr?.responseJSON?.errors?.remove_protected_membership_ids?.[0]
        || xhr?.responseJSON?.message
        || 'Keanggotaan halaqoh gagal diperbarui.';
}

async function membershipManagerSave() {
    const config = membershipManagerConfigV2();
    const groupId = membershipManagerState.groupId;
    const submitButton = $('[data-membership-save]').first();
    const { additions, removals } = membershipManagerDiff();
    const protectedRemovals = membershipManagerProtectedRemovalIds();

    if (! groupId) {
        window.Simaq.alert.warning('Pilih halaqoh terlebih dahulu.');
        return;
    }
    if (additions.length && ! config.canCreate) {
        window.Simaq.alert.error('Anda tidak memiliki izin menambah keanggotaan.');
        return;
    }
    if ((removals.length || protectedRemovals.length) && ! config.canDelete) {
        window.Simaq.alert.error('Anda tidak memiliki izin menonaktifkan keanggotaan.');
        return;
    }

    window.Simaq.loading.setButtonLoading(submitButton, true, 'Menyimpan...');
    setLoadState('Menyinkronkan anggota...', true);

    try {
        const response = await requestJson({
            url: routeFromTemplate(config.synchronizeUrlTemplate, groupId),
            method: 'POST',
            data: {
                user_ids: membershipManagerSelectedUserIds(),
                remove_protected_membership_ids: protectedRemovals,
                joined_at: $('[data-membership-joined-at]').val(),
                _token: csrfToken(),
            },
        });

        membershipManagerApplyPayload(response.data?.membership_manager || {});
        window.Simaq.datatable.reload(keanggotaanHalaqohTable);
        window.Simaq.alert.success('Anggota Halaqoh berhasil diperbarui.');
    } catch (xhr) {
        window.Simaq.alert.error(membershipManagerErrorMessage(xhr));
        await membershipManagerLoad(groupId);
    } finally {
        window.Simaq.loading.setButtonLoading(submitButton, false);
    }
}

function bindMembershipManagerV2() {
    const config = membershipManagerConfigV2();

    if (! config.$manager.length) {
        return;
    }

    $(document).off('.membership-manager-v2');
    $(document).on('click.membership-manager-v2', '[data-membership-scroll-manager]', () => {
        config.$manager[0]?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
    $(document).on('change.membership-manager-v2', '[data-membership-group-select]', () => membershipManagerLoad());
    $(document).on('input.membership-manager-v2', '[data-membership-search]', debounce(membershipManagerApplyFilters, 150));
    $(document).on('change.membership-manager-v2', '[data-membership-filter]', membershipManagerApplyFilters);
    $(document).on('change.membership-manager-v2', '[data-membership-checkbox]', function () {
        const $card = $(this).closest('[data-membership-user-card]');
        membershipManagerSelectionClass($card, $(this).is(':checked'));
        membershipManagerApplyFilters();
    });
    $(document).on('change.membership-manager-v2', '[data-membership-protected-checkbox]', membershipManagerUpdateSummary);
    $(document).on('click.membership-manager-v2', '[data-membership-save]', membershipManagerSave);
    membershipManagerUpdateSummary();
}

function refreshMembershipManagerStateV2() {
    if ($('[data-membership-manager]').length) {
        membershipManagerLoad();
    }
}

function bindFilters() {
    const search = debounce(function () {
        keanggotaanHalaqohTable?.search($(this).val()).draw();
    });

    $(document).on('input', '[data-keanggotaan-halaqoh-search]', search);
    $(document).on('change', '[data-keanggotaan-halaqoh-user-filter], [data-keanggotaan-halaqoh-group-filter], [data-keanggotaan-halaqoh-status-filter]', () => keanggotaanHalaqohTable?.ajax.reload());
    $(document).on('click', '[data-keanggotaan-halaqoh-reset-filter]', () => {
        $('[data-keanggotaan-halaqoh-search]').val('');
        $('[data-keanggotaan-halaqoh-user-filter]').val('');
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
                refreshMembershipManagerStateV2();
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
                refreshMembershipManagerStateV2();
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
                    refreshMembershipManagerStateV2();
                },
            });
        });
    });
}

function fillShow(membership) {
    $('[data-keanggotaan-halaqoh-show="member_label"]').text(membership.member_label || '-');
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
    $form.find('[name="user_id"]').val(membership.user_id || '');
    $form.find('[name="participant_id"]').val(membership.user_id ? '' : (membership.participant_id || ''));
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
    bindMembershipManagerV2();
    bindFilters();
    bindCreate();
    bindShow();
    bindEdit();
    bindDelete();
});
