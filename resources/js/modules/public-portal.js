function cloneTemplate(selector) {
    const template = document.querySelector(selector);

    return template?.content?.firstElementChild?.cloneNode(true) || null;
}

function setText(root, selector, value, fallback = '-') {
    const element = root.querySelector(selector);

    if (element) {
        element.textContent = value || fallback;
    }
}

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

                $('[data-public-registration-name]').text(registration.participant_name || '-');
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

function renderMemberships(memberships) {
    const container = document.querySelector('[data-public-history-memberships]');

    if (! container) {
        return;
    }

    container.replaceChildren();

    memberships.forEach((membership) => {
        const card = cloneTemplate('[data-public-membership-template]');

        if (! card) {
            return;
        }

        setText(card, '[data-membership-group]', membership.group_name);
        setText(card, '[data-membership-teacher]', membership.teacher_name);
        setText(card, '[data-membership-schedule]', membership.schedule);
        setText(card, '[data-membership-location]', membership.location, 'Masjid Ummuh');
        container.append(card);
    });

    $('[data-public-history-memberships-empty]').toggleClass('hidden', memberships.length > 0);
}

function renderJournals(journals) {
    const container = document.querySelector('[data-public-history-journals]');

    if (! container) {
        return;
    }

    container.replaceChildren();

    journals.forEach((journal) => {
        const card = cloneTemplate('[data-public-journal-template]');

        if (! card) {
            return;
        }

        setText(card, '[data-journal-date]', journal.date);
        setText(card, '[data-journal-teacher]', journal.teacher_name);
        setText(card, '[data-journal-topic]', journal.topic);
        setText(card, '[data-journal-note]', journal.note);
        container.append(card);
    });

    $('[data-public-history-journals-empty]').toggleClass('hidden', journals.length > 0);
}

function bindHistoryLookup() {
    $(document).on('submit', '[data-public-history-form]', function (event) {
        event.preventDefault();

        const form = this;
        const $submitButton = $(form).find('[type="submit"]').first();

        window.Simaq.form.clearErrors(form);
        $('[data-public-history-result]').addClass('hidden');
        window.Simaq.loading.setButtonLoading($submitButton, true);

        window.Simaq.ajax.request({
            url: form.action,
            method: 'POST',
            data: window.Simaq.form.formData(form),
            form,
            notify: false,
            onSuccess(response) {
                const history = response.data.history;
                const participant = history.participant;
                const meta = [participant.gender, participant.joined_at ? `Bergabung ${participant.joined_at}` : null]
                    .filter(Boolean)
                    .join(' · ');

                $('[data-public-history-participant]').text(participant.full_name || '-');
                $('[data-public-history-meta]').text(meta || '-');
                renderMemberships(history.memberships || []);
                renderJournals(history.journals || []);
                $('[data-public-history-result]').removeClass('hidden').get(0)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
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
    bindHistoryLookup();
    bindPageTransitions();
});
