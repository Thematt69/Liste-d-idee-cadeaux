document.querySelectorAll('.g-recaptcha').forEach(container => {
    const label = document.createElement('label');
    const check = document.createElement('input');
    check.type = 'checkbox';
    check.name = 'g-recaptcha-response';
    check.value = 'local-test';
    label.append(check, ' Confirmer le CAPTCHA de test local');
    container.append(label);
});
