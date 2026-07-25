let publicUsernameRequest = 0;

function registrationDebounce(callback, delay = 350) {
    let timeout = null;

    return (...args) => {
        clearTimeout(timeout);
        timeout = setTimeout(() => callback(...args), delay);
    };
}

function publicRegistrationGroups() {
    const element = document.querySelector('[data-public-group-options]');

    if (!element) {
        return [];
    }

    try {
        return JSON.parse(element.textContent || '[]');
    } catch {
        return [];
    }
}

function renderPublicGroups(gender = '') {
    const $select = $('[data-public-group]');
    const $feedback = $('[data-public-group-feedback]');
    const groups = publicRegistrationGroups().filter((group) => group.audience_gender === gender);

    $select.empty().append($('<option>', {
        value: '',
        text: gender ? 'Pilih halaqoh' : 'Pilih jenis kelamin terlebih dahulu',
    }));

    groups.forEach((group) => {
        const days = (group.meeting_days || []).join(' • ');
        const label = [group.group_name, group.teacher_name, days, group.meeting_time]
            .filter(Boolean)
            .join(' · ');

        $select.append($('<option>', {
            value: group.id,
            text: label,
        }));
    });

    $select.prop('disabled', !gender || groups.length === 0).val('');
    $('[data-public-registration-submit]').prop('disabled', !gender || groups.length === 0);
    $feedback.text(
        !gender
            ? 'Halaqoh akan difilter otomatis.'
            : groups.length
                ? `${groups.length} halaqoh sesuai tersedia.`
                : 'Belum ada halaqoh untuk kategori ini.',
    );
}

function setUsernameFeedback(message, tone = 'neutral') {
    const $feedback = $('[data-public-username-feedback]');
    const classes = {
        neutral: 'text-slate-500',
        success: 'text-emerald-700',
        error: 'text-red-700',
    };

    $feedback
        .removeClass('text-slate-500 text-emerald-700 text-red-700')
        .addClass(classes[tone] || classes.neutral)
        .text(message);
}

function bindUsernameAvailability() {
    const check = registrationDebounce((input, requestId) => {
        const username = String($(input).val() || '').trim();

        input.setCustomValidity('');

        if (username.length < 3 || !/^[a-zA-Z0-9_-]+$/.test(username)) {
            setUsernameFeedback('Username 3-100 karakter, tanpa spasi.', 'neutral');
            return;
        }

        setUsernameFeedback('Memeriksa username...', 'neutral');

        $.getJSON($(input).data('username-url'), { username })
            .done((response) => {
                if (requestId !== publicUsernameRequest) {
                    return;
                }

                const available = response?.data?.available === true;
                input.setCustomValidity(available ? '' : 'Username sudah digunakan.');
                setUsernameFeedback(
                    available ? 'Username tersedia.' : 'Username sudah digunakan.',
                    available ? 'success' : 'error',
                );
            })
            .fail(() => {
                if (requestId === publicUsernameRequest) {
                    setUsernameFeedback('Username akan diverifikasi saat dikirim.', 'neutral');
                }
            });
    }, 400);

    $(document).on('input', '[data-public-username]', function () {
        check(this, ++publicUsernameRequest);
    });
}

function bindRegistration() {
    $(document).on('change', '[data-public-gender]', function () {
        renderPublicGroups($(this).val() || '');
    });
    $(document).on('change', '[data-public-group]', function () {
        $('[data-public-registration-submit]').prop('disabled', !$(this).val());
    });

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

                $('[data-public-registration-name]').text(registration.full_name || '-');
                $('[data-public-registration-group]').text(registration.group_name || '-');
                $success.removeClass('hidden');
                window.Simaq.form.reset(form);
                renderPublicGroups('');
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
    renderPublicGroups('');
    bindRegistration();
    bindUsernameAvailability();
    bindPageTransitions();
});
