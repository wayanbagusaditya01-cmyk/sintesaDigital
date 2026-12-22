document.addEventListener('click', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) return;

    const dismiss = target.closest('[data-dismiss]');
    if (dismiss) {
        dismiss.closest('.alert, .toast')?.remove();
    }

    const dialogTrigger = target.closest('[data-dialog-trigger]');
    if (dialogTrigger) {
        const dialog = document.getElementById(dialogTrigger.dataset.dialogTrigger);
        if (dialog instanceof HTMLDialogElement) dialog.showModal();
    }

    if (target.closest('[data-reload]')) window.location.reload();

    const passwordToggle = target.closest('[data-password-toggle]');
    if (passwordToggle) {
        const passwordInput = document.getElementById(passwordToggle.getAttribute('aria-controls'));
        if (passwordInput instanceof HTMLInputElement) {
            const isVisible = passwordInput.type === 'text';
            passwordInput.type = isVisible ? 'password' : 'text';
            passwordToggle.classList.toggle('is-visible', !isVisible);
            passwordToggle.setAttribute('aria-pressed', String(!isVisible));
            passwordToggle.setAttribute('aria-label', isVisible ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
        }
    }

    if (target.closest('[data-sidebar-toggle]')) {
        const button = target.closest('[data-sidebar-toggle]');
        const isOpen = document.body.classList.toggle('sidebar-open');
        button.setAttribute('aria-expanded', String(isOpen));
    }

    if (document.body.classList.contains('sidebar-open') && target === document.body) {
        document.body.classList.remove('sidebar-open');
        document.querySelector('[data-sidebar-toggle]')?.setAttribute('aria-expanded', 'false');
    }

    if (document.body.classList.contains('sidebar-open') && target.closest('.sidebar-nav a')) {
        document.body.classList.remove('sidebar-open');
        document.querySelector('[data-sidebar-toggle]')?.setAttribute('aria-expanded', 'false');
    }

    document.querySelectorAll('.header-popover[open]').forEach((popover) => {
        if (!popover.contains(target)) popover.removeAttribute('open');
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        document.body.classList.remove('sidebar-open');
        document.querySelector('[data-sidebar-toggle]')?.setAttribute('aria-expanded', 'false');
    }
});
