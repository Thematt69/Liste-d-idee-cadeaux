function markNotificationAsRead(form, toastElement, button) {
    const errorMessage = toastElement.querySelector('.notification-error');
    errorMessage.hidden = true;

    const wasFocused = document.activeElement === button;
    let confirmed = false;
    button.disabled = true;
    fetch(form.action, {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: new URLSearchParams(new FormData(form))
    })
        .then(response => response.json().then(data => {
            if (!response.ok || !data.success) {
                throw new Error('Lecture non confirmée.');
            }
        }))
        .then(() => {
            confirmed = true;
            if (wasFocused && document.activeElement === document.body) {
                document.getElementById('main-content')?.focus();
            }
            const toast = window.bootstrap?.Toast.getInstance(toastElement);
            if (toast) {
                toast.hide();
            } else {
                toastElement.remove();
            }
        })
        .catch(error => {
            errorMessage.hidden = false;
            console.error('Impossible de confirmer la lecture de la notification.', error);
        })
        .finally(() => {
            button.disabled = false;
            if (!confirmed && wasFocused && document.activeElement === document.body) {
                button.focus();
            }
        });
}

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.toast').forEach(function (toastElement) {
        if (window.bootstrap?.Toast) {
            new window.bootstrap.Toast(toastElement, { autohide: false });
        }
    });

    document.addEventListener('submit', function (event) {
        const form = event.target.closest('.notification-read-form');
        if (form && typeof fetch === 'function') {
            event.preventDefault();
            markNotificationAsRead(form, form.closest('.toast'), form.querySelector('.notif-close-btn'));
        }
    });
});
