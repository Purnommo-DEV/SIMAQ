const DISMISSED_KEY = 'simaq_pwa_install_dismissed';
const INSTALLED_KEY = 'simaq_pwa_installed';
let deferredInstallPrompt = null;

function storageAvailable() {
    try {
        window.localStorage.setItem('__simaq_pwa_test', '1');
        window.localStorage.removeItem('__simaq_pwa_test');

        return true;
    } catch {
        return false;
    }
}

function isStandalone() {
    return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
}

function wasDismissed() {
    return storageAvailable() && window.localStorage.getItem(DISMISSED_KEY) === 'true';
}

function rememberDismissal() {
    if (storageAvailable()) {
        window.localStorage.setItem(DISMISSED_KEY, 'true');
    }
}

function rememberInstalled() {
    if (storageAvailable()) {
        window.localStorage.setItem(INSTALLED_KEY, 'true');
        window.localStorage.removeItem(DISMISSED_KEY);
    }
}

function promptElement() {
    return $('[data-pwa-install-prompt]');
}

function showInstallPrompt() {
    if (!deferredInstallPrompt || wasDismissed() || isStandalone()) {
        return;
    }

    promptElement()
        .removeClass('hidden')
        .attr('aria-hidden', 'false');
    window.refreshSimaqIcons?.();
}

function hideInstallPrompt() {
    promptElement()
        .addClass('hidden')
        .attr('aria-hidden', 'true');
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
        showInstallPrompt();
    });

    window.addEventListener('appinstalled', () => {
        rememberInstalled();
        deferredInstallPrompt = null;
        hideInstallPrompt();
        window.Simaq?.alert?.success?.('SIMAQ berhasil diinstall.');
    });

    $(document)
        .off('click.simaqPwa')
        .on('click.simaqPwa', '[data-pwa-install-dismiss]', () => {
            rememberDismissal();
            hideInstallPrompt();
        })
        .on('click.simaqPwa', '[data-pwa-install-accept]', async () => {
            if (!deferredInstallPrompt) {
                hideInstallPrompt();
                return;
            }

            const prompt = deferredInstallPrompt;
            deferredInstallPrompt = null;
            hideInstallPrompt();
            await prompt.prompt();
            const choice = await prompt.userChoice;

            if (choice?.outcome === 'accepted') {
                rememberInstalled();
                return;
            }

            rememberDismissal();
        });
}

$(function () {
    registerServiceWorker();
    bindInstallPrompt();
});
