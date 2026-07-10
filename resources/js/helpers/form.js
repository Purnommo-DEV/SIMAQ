function clearErrors(form) {
    const $form = $(form);

    $form.find('.field-error').remove();
    $form.find('[aria-invalid="true"]').removeAttr('aria-invalid');
    $form.find('.border-red-500').removeClass('border-red-500');
}

function showErrors(form, errors) {
    const $form = $(form);

    clearErrors($form);

    Object.entries(errors).forEach(([field, messages]) => {
        const inputName = field.replaceAll('.', '_');
        const bracketName = field.split('.').reduce((name, part, index) => (index === 0 ? part : `${name}[${part}]`), '');
        const $input = $form.find(`[name="${field}"], [name="${inputName}"], [name="${bracketName}"]`).first();

        if (! $input.length) {
            return;
        }

        $input.attr('aria-invalid', 'true').addClass('border-red-500');
        $input.after(`<div class="field-error">${messages[0]}</div>`);
    });
}

function reset(form) {
    form.reset();
    clearErrors(form);
}

function formData(form) {
    return new FormData(form);
}

export const SimaqForm = {
    clearErrors,
    showErrors,
    reset,
    formData,
};
