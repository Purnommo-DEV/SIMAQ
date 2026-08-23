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

function publicRegistrationGroupLabel(group) {
    if (group.registration_label) {
        return group.registration_label;
    }

    const days = (group.meeting_days || []).filter(Boolean).join(', ') || '-';
    const meetingTime = group.meeting_time || '-';
    const teacher = group.teacher_name || '-';

    return `${days}, ${meetingTime} WIB | ${teacher}`;
}

function renderPublicGroups(gender = '') {
    const $container = $('[data-public-group]');
    const $feedback = $('[data-public-group-feedback]');
    const groups = publicRegistrationGroups().filter((group) => group.audience_gender === gender);

    $container.empty();

    if (!gender) {
        $container.append($('<p>', {
            class: 'rounded-xl border border-dashed border-slate-300 p-4 text-sm font-semibold text-slate-500',
            text: 'Pilih jenis kelamin terlebih dahulu.',
        }));
    }

    groups.forEach((group) => {
        const label = publicRegistrationGroupLabel(group);

        const $input = $('<input>', {
            type: 'checkbox',
            name: 'group_ids[]',
            value: group.id,
            class: 'mt-0.5 h-5 w-5 shrink-0 rounded border-slate-300 text-emerald-600 focus:ring-emerald-600',
            'data-public-group-option': true,
        });
        const $label = $('<label>', {
            class: 'flex min-h-16 min-w-0 cursor-pointer items-start gap-3 rounded-2xl border border-slate-200 bg-white p-3 text-left shadow-sm transition hover:border-emerald-300 has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50 has-[:checked]:ring-2 has-[:checked]:ring-emerald-500/20',
        }).append($input, $('<span>', {
            class: 'min-w-0 break-words text-sm font-bold leading-5 text-slate-800',
            text: label,
        }));

        $container.append($label);
    });

    if (gender && groups.length === 0) {
        $container.append($('<p>', {
            class: 'rounded-xl border border-dashed border-slate-300 p-4 text-sm font-semibold text-slate-500 sm:col-span-2',
            text: 'Belum ada halaqoh untuk kategori ini.',
        }));
    }

    $('[data-public-registration-submit]').prop('disabled', !gender || groups.length === 0);
    $feedback.text(
        !gender
            ? 'Halaqoh akan difilter otomatis.'
            : groups.length
                ? `${groups.length} halaqoh sesuai tersedia.`
                : 'Belum ada halaqoh untuk kategori ini.',
    );
}

function syncPublicGroupSelection() {
    const selected = $('[data-public-group-option]:checked').length;
    const gender = $('[data-public-gender]').val();

    $('[data-public-registration-submit]').prop('disabled', !gender || selected === 0);
    $('[data-public-group-feedback]').text(
        selected ? `${selected} halaqoh dipilih.` : gender ? 'Pilih minimal satu halaqoh.' : 'Halaqoh akan difilter otomatis.',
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
    $(document).on('change', '[data-public-group-option]', function () {
        syncPublicGroupSelection();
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
                $('[data-public-registration-group]').text((registration.group_names || []).join(', ') || '-');
                $('[data-public-registration-login]').attr('href', response.data.login_url || '/login');
                $success.removeClass('hidden');
                window.Simaq.form.reset(form);
                renderPublicGroups('');
                $success.get(0)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                window.refreshSimaqIcons?.();

                if (window.Swal?.fire) {
                    window.Swal.fire({
                        icon: 'success',
                        title: 'Registrasi berhasil.',
                        text: 'Akun Anda sudah aktif.',
                        confirmButtonText: 'Masuk ke HAQU',
                    }).then(() => window.location.assign(response.data.login_url || '/login'));
                }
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
