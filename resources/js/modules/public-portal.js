function bindRegistration() {
    $(document).on('submit', '[data-public-registration-form]', function (event) {
        event.preventDefault();

        const form = this;
        const $submitButton = $(form).find('[type="submit"]').first();

        window.Simaq.form.clearErrors(form);
        window.Simaq.loading.setButtonLoading($submitButton, true);

        window.Simaq.ajax.request({
            url: form.action,
            method: 'POST',
            data: window.Simaq.form.formData(form),
            form,
            onSuccess(response) {
                const registration = response.data.registration;
                const $success = $('[data-public-registration-success]');

                $('[data-public-registration-name]').text(
                    registration.user_name
                    || registration.member_name
                    || registration.participant_name
                    || '-',
                );
                $('[data-public-registration-group]').text(registration.group_name || '-');
                $success.removeClass('hidden');
                window.Simaq.form.reset(form);
                $success.get(0)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                window.refreshSimaqIcons?.();
            },
            onFinish() {
                window.Simaq.loading.setButtonLoading($submitButton, false);
            },
        });
    });
}

function bindPageTransitions() {
    $(document).on('click', 'a[data-public-link]', function (event) {
        if (event.isDefaultPrevented() || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || this.target === '_blank') {
            return;
        }

        const url = new URL(this.href, window.location.href);

        if (url.origin !== window.location.origin || url.hash && url.pathname === window.location.pathname) {
            return;
        }

        $('[data-public-loading]').removeClass('hidden').attr('aria-hidden', 'false');
    });

    window.addEventListener('pageshow', () => {
        $('[data-public-loading]').addClass('hidden').attr('aria-hidden', 'true');
    });
}

$(function () {
    bindRegistration();
    bindPageTransitions();
});
