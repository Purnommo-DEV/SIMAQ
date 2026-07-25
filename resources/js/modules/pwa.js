const INSTALLED_KEY = 'haqu_pwa_installed';
let deferredInstallPrompt = null;

function pwaStorageAvailable() {
    try {
        window.localStorage.setItem('__haqu_pwa_test', '1');
        window.localStorage.removeItem('__haqu_pwa_test');
        return true;
    } catch {
        return false;
    }
}

function pwaIsStandalone() {
    return window.matchMedia('(display-mode: standalone)').matches
        || window.navigator.standalone === true;
}

function pwaWasInstalled() {
    return pwaIsStandalone()
        || pwaStorageAvailable() && window.localStorage.getItem(INSTALLED_KEY) === 'true';
}

function pwaIsIos() {
    return /iphone|ipad|ipod/i.test(window.navigator.userAgent)
        || window.navigator.platform === 'MacIntel' && window.navigator.maxTouchPoints > 1;
}

function pwaPromptElement() {
    return $('[data-pwa-install-prompt]');
}

function pwaTriggerElement() {
    return $('[data-pwa-install-trigger]');
}

function pwaRenderAvailability() {
    const installed = pwaWasInstalled();
    const nativeAvailable = Boolean(deferredInstallPrompt);

    pwaTriggerElement()
        .toggleClass('hidden', installed)
        .toggleClass('inline-flex', !installed)
        .attr('aria-hidden', installed ? 'true' : 'false');

    $('[data-pwa-native-action]').toggleClass('hidden', !nativeAvailable);
    $('[data-pwa-fallback]').toggleClass('hidden', nativeAvailable);
    $('[data-pwa-ios-guide]').toggleClass('hidden', !pwaIsIos());
    $('[data-pwa-android-guide]').toggleClass('hidden', pwaIsIos());

    if (installed) {
        pwaHidePanel();
    }

    window.refreshSimaqIcons?.();
}

function pwaShowPanel() {
    if (pwaWasInstalled()) {
        return;
    }

    pwaPromptElement()
        .removeClass('hidden')
        .attr('aria-hidden', 'false');
    pwaRenderAvailability();
}

function pwaHidePanel() {
    pwaPromptElement()
        .addClass('hidden')
        .attr('aria-hidden', 'true');
}

function pwaRememberInstalled() {
    if (pwaStorageAvailable()) {
        window.localStorage.setItem(INSTALLED_KEY, 'true');
    }
}

function registerServiceWorker() {
    if (!('serviceWorker' in navigator)) {
        return;
    }

    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {
            window.Simaq?.alert?.warning?.('Mode offline belum dapat diaktifkan pada browser ini.');
        });
    });
}

function bindInstallPrompt() {
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferredInstallPrompt = event;
        pwaRenderAvailability();
    });

    window.addEventListener('appinstalled', () => {
        pwaRememberInstalled();
        deferredInstallPrompt = null;
        pwaRenderAvailability();
        window.Simaq?.alert?.success?.('HAQU berhasil diinstall.');
    });

    $(document)
        .off('click.haquPwa')
        .on('click.haquPwa', '[data-pwa-install-trigger]', pwaShowPanel)
        .on('click.haquPwa', '[data-pwa-install-dismiss]', pwaHidePanel)
        .on('click.haquPwa', '[data-pwa-install-accept]', async () => {
            if (!deferredInstallPrompt) {
                pwaShowPanel();
                return;
            }

            const prompt = deferredInstallPrompt;
            deferredInstallPrompt = null;
            pwaHidePanel();
            await prompt.prompt();
            await prompt.userChoice;
            pwaRenderAvailability();
        });

    const standaloneMedia = window.matchMedia('(display-mode: standalone)');

    if (standaloneMedia.addEventListener) {
        standaloneMedia.addEventListener('change', pwaRenderAvailability);
    } else {
        standaloneMedia.addListener?.(pwaRenderAvailability);
    }
}

$(function () {
    registerServiceWorker();
    bindInstallPrompt();
    pwaRenderAvailability();
});
