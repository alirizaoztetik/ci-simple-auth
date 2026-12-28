const alertClasses = {
    success: 'alert-success',
    warning: 'alert-warning',
    block: 'alert-danger',
    error: 'alert-danger',
};

// Sends the login forms without reloading the page.
document.querySelectorAll('[data-ajax-form]').forEach((form) => {
    const alert = form.querySelector('.alert');
    const button = form.querySelector('[type="submit"]');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        button.disabled = true;

        let result;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            result = await response.json();
        } catch {
            result = { type: 'error', message: form.dataset.error };
        }

        alert.className = `alert ${alertClasses[result.type]}`;
        alert.textContent = result.message;

        if (result.redirect) {
            setTimeout(() => window.location.assign(result.redirect), 1500);
        } else {
            button.disabled = false;
        }
    });
});

// Counts down to zero, then opens the given page.
document.querySelectorAll('[data-countdown]').forEach((element) => {
    const end = Date.now() + Number(element.dataset.countdown) * 1000;

    const timer = setInterval(() => {
        const seconds = Math.max(0, Math.ceil((end - Date.now()) / 1000));
        const pad = (value) => String(value).padStart(2, '0');

        element.textContent = `${pad(Math.floor(seconds / 60))}:${pad(seconds % 60)}`;

        if (seconds === 0) {
            clearInterval(timer);
            window.location.assign(element.dataset.redirect);
        }
    }, 250);
});
