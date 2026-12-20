function markNotificationAsRead(toastElement, button) {
    const errorMessage = toastElement.querySelector('.notification-error');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    errorMessage.hidden = true;
    if (!csrfToken) {
        errorMessage.hidden = false;
        console.error('Jeton de sécurité absent; notification non modifiée.');
        return;
    }

    const wasFocused = document.activeElement === button;
    let confirmed = false;
    button.disabled = true;
    fetch('/scripts/mark-notif-read/', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-CSRF-Token': csrfToken,
        },
        body: 'notif_id=' + encodeURIComponent(toastElement.dataset.notifId)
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
            const toast = window.bootstrap.Toast.getInstance(toastElement);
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
        new window.bootstrap.Toast(toastElement, { autohide: false });
    });

    document.addEventListener('click', function (event) {
        const button = event.target.closest('.notif-close-btn');
        const toastElement = button?.closest('.toast');
        if (toastElement?.dataset.notifId) {
            markNotificationAsRead(toastElement, button);
        }
    });
});
