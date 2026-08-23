const bodyScrollLocks = new Set();
const SIDEBAR_LOCK_KEY = 'sidebar';
const BOTTOM_SHEET_LOCK_KEY = 'bottom-sheet';
const SIDEBAR_OPEN = 'open';
const SIDEBAR_CLOSED = 'closed';
const BOTTOM_SHEET_OPEN = 'open';
const BOTTOM_SHEET_CLOSED = 'closed';
const HEADER_TOP = 'top';
const HEADER_SCROLLED = 'scrolled';
const DESKTOP_COLLAPSED = 'true';
const DESKTOP_EXPANDED = 'false';
const FOCUS_STORAGE_KEY = 'simaq_focus_meeting';
const FOCUS_TTL_MS = 8 * 60 * 60 * 1000;
const largeScreenMedia = window.matchMedia('(min-width: 1024px)');
let bottomSheetOverlayTimer = null;
let sidebarMediaCleanup = null;
let headerScrollFrame = null;
let globalSearchTimer = null;

function isLargeScreen() {
    return largeScreenMedia.matches;
}

function lockBodyScroll(key) {
    bodyScrollLocks.add(key);
    $('body').addClass('overflow-hidden');
}

function unlockBodyScroll(key) {
    bodyScrollLocks.delete(key);

    if (!bodyScrollLocks.size) {
        $('body').removeClass('overflow-hidden');
    }
}

function clearBodyScrollIfIdle() {
    const hasOpenModal = $('[data-modal]:not(.hidden)').length > 0;
    const hasOpenBottomSheet = $(`[data-bottom-sheet][data-bottom-sheet-state="${BOTTOM_SHEET_OPEN}"]`).length > 0;

    if (!hasOpenModal && !hasOpenBottomSheet && !isSidebarOpen()) {
        bodyScrollLocks.clear();
        $('body').removeClass('overflow-hidden');
    }
}

function isSidebarOpen() {
    return getSidebarState() === SIDEBAR_OPEN;
}

function getSidebarState() {
    return $('[data-sidebar]').attr('data-sidebar-state') === SIDEBAR_OPEN
        ? SIDEBAR_OPEN
        : SIDEBAR_CLOSED;
}

function syncSidebarAccessibility() {
    const desktop = isLargeScreen();

    $('[data-sidebar]').each(function () {
        this.inert = ! desktop;

        if (desktop) {
            this.removeAttribute('inert');
            this.setAttribute('aria-hidden', 'false');
            return;
        }

        this.setAttribute('inert', '');
        this.setAttribute('aria-hidden', 'true');
    });

    $('[data-sidebar-collapse-toggle]').attr('tabindex', desktop ? '0' : '-1');
}

function setSidebarState(state) {
    const nextState = isLargeScreen() && state === SIDEBAR_OPEN ? SIDEBAR_OPEN : SIDEBAR_CLOSED;
    const isOpen = nextState === SIDEBAR_OPEN;
    const $sidebar = $('[data-sidebar]');

    $sidebar.attr('data-sidebar-state', nextState);
    syncSidebarAccessibility();

    if (! isLargeScreen()) {
        unlockBodyScroll(SIDEBAR_LOCK_KEY);
        return;
    }

    if (isOpen) {
        closeHeaderMenus();
        closeAllBottomSheets({ animateOverlay: false });

        return;
    }

    unlockBodyScroll(SIDEBAR_LOCK_KEY);
}

function openSidebar() {
    if (! isLargeScreen()) {
        resetSidebarState();
        return;
    }

    setSidebarState(SIDEBAR_OPEN);
}

function closeSidebar() {
    setSidebarState(SIDEBAR_CLOSED);
}

function resetSidebarState() {
    setSidebarState(SIDEBAR_CLOSED, { animateOverlay: false });
    clearBodyScrollIfIdle();
}

function toggleSidebar() {
    if (! isLargeScreen()) {
        resetSidebarState();
        return;
    }

    if (isSidebarOpen()) {
        closeSidebar();
        return;
    }

    openSidebar();
}

function isDesktopSidebarCollapsed() {
    return $('[data-app-shell]').attr('data-sidebar-collapsed') === DESKTOP_COLLAPSED;
}

function setDesktopSidebarCollapsed(collapsed) {
    const nextState = collapsed ? DESKTOP_COLLAPSED : DESKTOP_EXPANDED;
    const $appShell = $('[data-app-shell]');
    const $button = $('[data-sidebar-collapse-toggle]');
    const $icon = $('[data-sidebar-collapse-icon]');

    $appShell.attr('data-sidebar-collapsed', nextState);
    $button.attr('aria-pressed', collapsed ? 'true' : 'false');
    $button.attr('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
    $icon.attr('data-lucide', collapsed ? 'panel-left-open' : 'panel-left-close');
    window.refreshSimaqIcons?.();
}

function toggleDesktopSidebarCollapse() {
    if (!isLargeScreen()) {
        return;
    }

    setDesktopSidebarCollapsed(!isDesktopSidebarCollapsed());
}

function openModal(id) {
    if (!id) {
        return;
    }

    closeHeaderMenus();
    closeAllBottomSheets({ animateOverlay: false });

    $(`#${id}`)
        .removeClass('hidden')
        .attr('aria-hidden', 'false');

    lockBodyScroll(`modal:${id}`);
}

function closeModal(id) {
    if (!id) {
        return;
    }

    $(`#${id}`)
        .addClass('hidden')
        .attr('aria-hidden', 'true');

    unlockBodyScroll(`modal:${id}`);
}

function closeLatestModal() {
    const $modal = $('[data-modal]:not(.hidden)').last();

    if (!$modal.length) {
        return false;
    }

    closeModal($modal.attr('id'));

    return true;
}

function openBottomSheet(id) {
    if (!id) {
        return;
    }

    const $sheet = $(`#${id}[data-bottom-sheet]`);
    const $overlay = $('[data-bottom-sheet-overlay]');

    if (!$sheet.length) {
        return;
    }

    window.clearTimeout(bottomSheetOverlayTimer);
    closeHeaderMenus();
    closeSidebar();
    $('[data-bottom-sheet]').not($sheet).attr('data-bottom-sheet-state', BOTTOM_SHEET_CLOSED).attr('aria-hidden', 'true');

    $overlay
        .removeClass('hidden opacity-0')
        .addClass('opacity-100')
        .attr('aria-hidden', 'false');

    $sheet
        .attr('data-bottom-sheet-state', BOTTOM_SHEET_OPEN)
        .attr('aria-hidden', 'false');

    lockBodyScroll(BOTTOM_SHEET_LOCK_KEY);
}

function closeAllBottomSheets(options = {}) {
    const animateOverlay = options.animateOverlay ?? true;
    const $overlay = $('[data-bottom-sheet-overlay]');

    $('[data-bottom-sheet]')
        .attr('data-bottom-sheet-state', BOTTOM_SHEET_CLOSED)
        .attr('aria-hidden', 'true');

    $overlay
        .removeClass('opacity-100')
        .addClass('opacity-0')
        .attr('aria-hidden', 'true');

    window.clearTimeout(bottomSheetOverlayTimer);

    const hideOverlay = () => {
        if (!$(`[data-bottom-sheet][data-bottom-sheet-state="${BOTTOM_SHEET_OPEN}"]`).length) {
            $overlay.addClass('hidden');
        }
    };

    if (animateOverlay) {
        bottomSheetOverlayTimer = window.setTimeout(hideOverlay, 220);
    } else {
        hideOverlay();
    }

    unlockBodyScroll(BOTTOM_SHEET_LOCK_KEY);
}

function hasOpenBottomSheet() {
    return $(`[data-bottom-sheet][data-bottom-sheet-state="${BOTTOM_SHEET_OPEN}"]`).length > 0;
}

function syncSidebarForViewport() {
    syncSidebarAccessibility();

    if (isLargeScreen()) {
        resetSidebarState();
        closeAllBottomSheets({ animateOverlay: false });
        return;
    }

    resetSidebarState();
    setDesktopSidebarCollapsed(false);
}

function isStandaloneDisplay() {
    return window.matchMedia('(display-mode: standalone)').matches
        || window.navigator.standalone === true;
}

function bindSidebar() {
    $(document)
        .off('click.simaqSidebar')
        .on('click.simaqSidebar', '[data-sidebar-collapse-toggle]', toggleDesktopSidebarCollapse)
        .on('click.simaqSidebar', '[data-sidebar] a[href]', function () {
            closeSidebar();
        });

    $(window)
        .off('.simaqSidebar')
        .on('resize.simaqSidebar', syncSidebarForViewport)
        .on('orientationchange.simaqSidebar', syncSidebarForViewport)
        .on('load.simaqSidebar pageshow.simaqSidebar', resetSidebarState)
        .on('pagehide.simaqSidebar beforeunload.simaqSidebar popstate.simaqSidebar hashchange.simaqSidebar', resetSidebarState);

    sidebarMediaCleanup?.();

    const mediaHandler = () => syncSidebarForViewport();

    if (largeScreenMedia.addEventListener) {
        largeScreenMedia.addEventListener('change', mediaHandler);
        sidebarMediaCleanup = () => largeScreenMedia.removeEventListener('change', mediaHandler);
    } else {
        largeScreenMedia.addListener(mediaHandler);
        sidebarMediaCleanup = () => largeScreenMedia.removeListener(mediaHandler);
    }
}

function syncHeaderState() {
    $('[data-app-header]').attr('data-header-state', window.scrollY > 2 ? HEADER_SCROLLED : HEADER_TOP);
}

function scheduleHeaderStateSync() {
    if (headerScrollFrame) {
        return;
    }

    headerScrollFrame = window.requestAnimationFrame(() => {
        syncHeaderState();
        headerScrollFrame = null;
    });
}

function bindHeader() {
    $(window)
        .off('.simaqHeader')
        .on('scroll.simaqHeader', scheduleHeaderStateSync)
        .on('resize.simaqHeader orientationchange.simaqHeader load.simaqHeader pageshow.simaqHeader', syncHeaderState);
}

function closeHeaderMenus() {
    $('[data-profile-menu-panel], [data-notification-menu-panel]').addClass('hidden');
    $('[data-profile-menu-toggle], [data-notification-menu-toggle]').attr('aria-expanded', 'false');
}

function toggleHeaderMenu(menuName) {
    const $panel = $(`[data-${menuName}-panel]`);
    const $toggle = $(`[data-${menuName}-toggle]`);
    const willOpen = $panel.hasClass('hidden');

    closeHeaderMenus();

    if (willOpen) {
        closeSidebar();
        closeAllBottomSheets({ animateOverlay: false });
        $panel.removeClass('hidden');
        $toggle.attr('aria-expanded', 'true');
    }
}

function bindHeaderMenus() {
    $(document)
        .off('click.simaqHeaderMenu')
        .on('click.simaqHeaderMenu', '[data-profile-menu-toggle]', function (event) {
            event.stopPropagation();
            toggleHeaderMenu('profile-menu');
        })
        .on('click.simaqHeaderMenu', '[data-notification-menu-toggle]', function (event) {
            event.stopPropagation();
            toggleHeaderMenu('notification-menu');
        })
        .on('click.simaqHeaderMenu', '[data-profile-menu-panel], [data-notification-menu-panel]', function (event) {
            event.stopPropagation();
        })
        .on('click.simaqHeaderMenu', function () {
            closeHeaderMenus();
        });
}

function bindBottomSheets() {
    $(document)
        .off('click.simaqBottomSheet')
        .on('click.simaqBottomSheet', '[data-bottom-sheet-open]', function () {
            openBottomSheet($(this).data('bottom-sheet-open'));
        })
        .on('click.simaqBottomSheet', '[data-bottom-sheet-close], [data-bottom-sheet-overlay]', function () {
            closeAllBottomSheets();
        })
        .on('click.simaqBottomSheet', '[data-bottom-sheet] a[href]', function () {
            closeAllBottomSheets({ animateOverlay: false });
        });

    $(window)
        .off('.simaqBottomSheet')
        .on('pageshow.simaqBottomSheet pagehide.simaqBottomSheet beforeunload.simaqBottomSheet popstate.simaqBottomSheet hashchange.simaqBottomSheet', () => {
            closeAllBottomSheets({ animateOverlay: false });
        });
}

function bindModal() {
    $(document)
        .off('click.simaqModal', '[data-modal-open]')
        .on('click.simaqModal', '[data-modal-open]', function () {
            openModal($(this).data('modal-open'));
        });

    $(document)
        .off('click.simaqModal', '[data-modal-close]')
        .on('click.simaqModal', '[data-modal-close]', function () {
            closeModal($(this).data('modal-close'));
        });
}

function bindKeyboard() {
    $(document)
        .off('keydown.simaqFoundation')
        .on('keydown.simaqFoundation', function (event) {
            if (event.key !== 'Escape') {
                return;
            }

            if (hasOpenBottomSheet()) {
                closeAllBottomSheets();
                return;
            }

            if (closeLatestModal()) {
                return;
            }

            if (isSidebarOpen()) {
                closeSidebar();
                return;
            }

            closeHeaderMenus();
        });
}

function bindPasswordToggle() {
    $(document)
        .off('click.simaqPassword', '[data-password-toggle]')
        .on('click.simaqPassword', '[data-password-toggle]', function () {
            const target = document.getElementById($(this).data('password-toggle'));

            if (!target) {
                return;
            }

            target.type = target.type === 'password' ? 'text' : 'password';
            const visible = target.type === 'text';

            $(this)
                .attr('aria-label', visible ? 'Sembunyikan password' : 'Tampilkan password')
                .attr('aria-pressed', visible ? 'true' : 'false')
                .find('[data-lucide]')
                .attr('data-lucide', visible ? 'eye-off' : 'eye');
            window.refreshSimaqIcons?.();
        });
}

function applyGlobalSearch(value) {
    const searchSelectors = [
        '[data-absensi-search]',
        '[data-guru-search]',
        '[data-halaqoh-search]',
        '[data-jadwal-halaqoh-search]',
        '[data-jurnal-pembinaan-search]',
        '[data-keanggotaan-halaqoh-search]',
        '[data-role-search]',
        '[data-learning-history-search]',
        '[data-user-search]',
        '[data-laporan-absensi-search]',
        '[data-laporan-anggota-search]',
        '[data-laporan-jurnal-search]',
    ];

    const $target = $(searchSelectors.join(',')).filter(':visible').first();

    if (!$target.length) {
        const $dataTableSearch = $('.dt-container .dt-search input:visible').first();

        if ($dataTableSearch.length) {
            $dataTableSearch.val(value).trigger('input');
        }

        return;
    }

    $target.val(value).trigger('input');
}

function bindGlobalSearch() {
    $(document)
        .off('.simaqGlobalSearch', '[data-global-search]')
        .on('input.simaqGlobalSearch change.simaqGlobalSearch search.simaqGlobalSearch', '[data-global-search]', function () {
            const value = $(this).val();

            window.clearTimeout(globalSearchTimer);
            globalSearchTimer = window.setTimeout(() => applyGlobalSearch(value), 220);
        });
}

function focusStorageAvailable() {
    try {
        window.sessionStorage.setItem('__simaq_focus_test', '1');
        window.sessionStorage.removeItem('__simaq_focus_test');

        return true;
    } catch {
        return false;
    }
}

function readFocusState() {
    if (!focusStorageAvailable()) {
        return null;
    }

    try {
        const state = JSON.parse(window.sessionStorage.getItem(FOCUS_STORAGE_KEY) || 'null');

        if (!state || !state.startedAt || Date.now() - Number(state.startedAt) > FOCUS_TTL_MS) {
            window.sessionStorage.removeItem(FOCUS_STORAGE_KEY);
            return null;
        }

        return state;
    } catch {
        window.sessionStorage.removeItem(FOCUS_STORAGE_KEY);
        return null;
    }
}

function writeFocusState(state) {
    if (!focusStorageAvailable()) {
        return;
    }

    window.sessionStorage.setItem(FOCUS_STORAGE_KEY, JSON.stringify(state));
}

function clearFocusState() {
    if (focusStorageAvailable()) {
        window.sessionStorage.removeItem(FOCUS_STORAGE_KEY);
    }
}

function urlPath(url) {
    try {
        return new URL(url, window.location.origin).pathname;
    } catch {
        return '';
    }
}

function highlightFocusStep() {
    $('[data-focus-link]')
        .removeClass('bg-white/20 text-white ring-amber-200/50')
        .addClass('bg-white/10 text-emerald-50 ring-white/10');

    $('[data-focus-link]').each(function () {
        if (urlPath(this.href) !== window.location.pathname) {
            return;
        }

        $(this)
            .removeClass('bg-white/10 text-emerald-50 ring-white/10')
            .addClass('bg-white/20 text-white ring-amber-200/50');
    });
}

function renderFocusState(state) {
    const isActive = Boolean(state);
    const $banner = $('[data-focus-banner]');
    const canRenderBanner = isActive && isLargeScreen() && ! isStandaloneDisplay();

    $('body').attr('data-focus-mode', isActive ? 'active' : 'inactive');
    $banner.toggleClass('hidden', !canRenderBanner).attr('aria-hidden', canRenderBanner ? 'false' : 'true');

    if (!isActive) {
        $banner.find('[data-focus-group], [data-focus-time], [data-focus-topic]').text('');
        return;
    }

    $banner.find('[data-focus-group]').text(state.group || 'Halaqoh');
    $banner.find('[data-focus-time]').text(state.time || 'Hari ini');
    $banner.find('[data-focus-topic]').text(state.topic || 'Pandu absensi, catatan belajar anggota, lalu selesaikan pertemuan.');

    const links = {
        absensi: state.absensiUrl,
        'learning-notes': state.learningNotesUrl || state.pembinaanUrl,
    };

    Object.entries(links).forEach(([key, url]) => {
        if (url) {
            $(`[data-focus-link="${key}"]`).attr('href', url);
        }
    });

    highlightFocusStep();
}

function activateFocusFromButton(button, overrideNextUrl = null) {
    const $button = $(button);
    const state = {
        group: $button.data('focus-group') || 'Halaqoh',
        time: $button.data('focus-time') || 'Hari ini',
        topic: $button.data('focus-topic') || 'Pertemuan halaqoh',
        absensiUrl: $button.data('focus-absensi-url') || $('[data-focus-link="absensi"]').attr('href'),
        learningNotesUrl: $button.data('focus-learning-notes-url') || $('[data-focus-link="learning-notes"]').attr('href'),
        startedAt: Date.now(),
    };
    const nextUrl = overrideNextUrl || $button.data('focus-next-url') || state.absensiUrl;

    writeFocusState(state);
    renderFocusState(state);
    closeHeaderMenus();
    closeSidebar();
    closeAllBottomSheets({ animateOverlay: false });

    if (nextUrl && nextUrl !== '#' && urlPath(nextUrl) !== window.location.pathname) {
        showAppLoading();
        window.location.href = nextUrl;
    }
}

function focusButtonIdleLabel($button) {
    const configuredLabel = String($button.data('focus-idle-label') || '').trim();

    if (configuredLabel) {
        return configuredLabel;
    }

    const currentLabel = $button.text().trim();

    return currentLabel || 'Mulai Pertemuan';
}

function focusButtonLoadingLabel($button) {
    const configuredLabel = String($button.data('focus-loading-label') || '').trim();

    if (configuredLabel) {
        return configuredLabel;
    }

    return focusButtonIdleLabel($button).toLowerCase().includes('buka')
        ? 'Membuka Pertemuan...'
        : 'Memulai Pertemuan...';
}

function focusButtonIdleIcon($button) {
    return String($button.data('focus-idle-icon') || 'play').trim() || 'play';
}

function renderFocusButtonIdle($button) {
    const icon = focusButtonIdleIcon($button);
    const label = focusButtonIdleLabel($button);

    $button.html(`<i data-lucide="${icon}" class="h-4 w-4"></i><span>${label}</span>`);

    window.refreshSimaqIcons?.();
}

function setFocusButtonLoading(button) {
    const $button = $(button);
    const label = focusButtonLoadingLabel($button);

    if (! $button.data('focus-original-html-stored')) {
        $button
            .data('focus-original-html', $button.html())
            .data('focus-original-html-stored', true);
    }

    $button
        .prop('disabled', true)
        .attr('aria-busy', 'true')
        .html(`<span class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-current border-r-transparent" aria-hidden="true"></span><span>${label}</span>`);
}

function restoreFocusButton(button) {
    const $button = $(button);

    $button.prop('disabled', false).removeAttr('aria-busy');

    if ($button.data('focus-original-html-stored')) {
        $button.removeData('focus-original-html focus-original-html-stored');
    }

    renderFocusButtonIdle($button);
}

function syncFocusStartButtons() {
    $('[data-focus-start]').each(function () {
        const $button = $(this);

        if ($button.data('focus-starting') || $button.attr('aria-busy') === 'true') {
            return;
        }

        const label = focusButtonIdleLabel($button);

        if (! $button.text().trim().includes(label)) {
            renderFocusButtonIdle($button);
        }
    });
}

function startFocusFromButton(button) {
    const $button = $(button);
    const startUrl = $button.data('focus-start-url');

    if (!startUrl) {
        activateFocusFromButton(button);
        return;
    }

    if ($button.data('focus-starting')) {
        return;
    }

    $button.data('focus-starting', true);
    setFocusButtonLoading(button);

    window.Simaq.ajax.request({
        url: startUrl,
        method: 'POST',
        onSuccess(response) {
            const meeting = response.data?.meeting || {};

            if (meeting.next_url) {
                $button.attr('data-focus-absensi-url', meeting.next_url);
            }

            activateFocusFromButton(button, meeting.next_url || null);
        },
        onFinish() {
            $button.removeData('focus-starting');
            restoreFocusButton(button);
        },
    });
}

function endFocusMode(trigger = null) {
    const finishUrl = trigger ? $(trigger).data('focus-finish-url') : null;

    clearFocusState();
    renderFocusState(null);
    clearBodyScrollIfIdle();
    window.Simaq?.alert?.success('Pertemuan selesai.');

    if (finishUrl && finishUrl !== '#' && urlPath(finishUrl) !== window.location.pathname) {
        showAppLoading();
        window.location.href = finishUrl;
    }
}

function bindFocusMode() {
    $(document)
        .off('click.simaqFocus')
        .on('click.simaqFocus', '[data-focus-start]', function () {
            startFocusFromButton(this);
        })
        .on('click.simaqFocus', '[data-focus-end]', function () {
            endFocusMode(this);
        });

    $(window)
        .off('.simaqFocus')
        .on('resize.simaqFocus orientationchange.simaqFocus pageshow.simaqFocus popstate.simaqFocus hashchange.simaqFocus', function (event) {
            renderFocusState(readFocusState());

            if (event.originalEvent?.persisted) {
                syncFocusStartButtons();
            }
        });
}

function resetTransientUi() {
    closeHeaderMenus();
    closeAllBottomSheets({ animateOverlay: false });
    $('[data-modal]').each(function () {
        closeModal(this.id);
    });
    resetSidebarState();
    hideAppLoading();
    clearFocusState();
    renderFocusState(null);
    clearBodyScrollIfIdle();
}

function shouldShowAppLoading(link) {
    const href = link.getAttribute('href') || '';

    if (!href || href === '#' || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) {
        return false;
    }

    if (link.target && link.target !== '_self') {
        return false;
    }

    if (link.hasAttribute('download') || link.closest('[data-modal], [data-bottom-sheet], [data-profile-menu-panel], [data-notification-menu-panel]')) {
        return false;
    }

    return true;
}

function showAppLoading() {
    $('[data-app-loading]').removeClass('hidden').attr('aria-hidden', 'false');
    $('[data-page-skeleton]').removeClass('hidden').attr('aria-hidden', 'false');
}

function hideAppLoading() {
    $('[data-app-loading]').addClass('hidden').attr('aria-hidden', 'true');
    $('[data-page-skeleton]').addClass('hidden').attr('aria-hidden', 'true');
}

function bindAppLoading() {
    $(document)
        .off('click.simaqAppLoading')
        .on('click.simaqAppLoading', 'a[href]', function () {
            if (shouldShowAppLoading(this)) {
                showAppLoading();
            }
        });

    $(window)
        .off('.simaqAppLoading')
        .on('pageshow.simaqAppLoading load.simaqAppLoading', hideAppLoading);
}

function syncConnectionStatus(notifyOnline = false) {
    const isOffline = navigator.onLine === false;

    $('[data-offline-banner]')
        .toggleClass('hidden', !isOffline)
        .attr('aria-hidden', isOffline ? 'false' : 'true');

    if (!isOffline && notifyOnline) {
        window.Simaq?.alert?.info?.('Koneksi aktif kembali.');
    }
}

function bindConnectionStatus() {
    $(window)
        .off('.simaqConnection')
        .on('offline.simaqConnection', syncConnectionStatus)
        .on('online.simaqConnection', () => syncConnectionStatus(true));
}

$(function () {
    bindSidebar();
    bindHeader();
    bindHeaderMenus();
    bindBottomSheets();
    bindModal();
    bindKeyboard();
    bindPasswordToggle();
    bindGlobalSearch();
    bindFocusMode();
    bindAppLoading();
    bindConnectionStatus();
    resetSidebarState();
    syncSidebarForViewport();
    syncHeaderState();
    renderFocusState(readFocusState());
    syncConnectionStatus();
    hideAppLoading();
    window.refreshSimaqIcons?.();
});

window.SimaqFoundation = {
    openSidebar,
    closeSidebar,
    toggleSidebar,
    resetSidebarState,
    openModal,
    closeModal,
    openBottomSheet,
    closeAllBottomSheets,
    setDesktopSidebarCollapsed,
    endFocusMode,
    resetTransientUi,
};
