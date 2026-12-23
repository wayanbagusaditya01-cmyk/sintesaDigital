const sidebarPreferenceKey = 'sintesadigital.sidebar.collapsed';
const sidebarCollapseButton = document.querySelector('[data-sidebar-collapse-toggle]');

if (localStorage.getItem(sidebarPreferenceKey) === 'true') {
    document.body.classList.add('sidebar-collapsed');
}

if (sidebarCollapseButton) {
    const isCollapsed = document.body.classList.contains('sidebar-collapsed');
    const label = isCollapsed ? 'Buka navigasi penuh' : 'Ciutkan navigasi';
    sidebarCollapseButton.setAttribute('aria-expanded', String(!isCollapsed));
    sidebarCollapseButton.setAttribute('aria-label', label);
    sidebarCollapseButton.title = label;
}

document.querySelectorAll('[data-toast-autohide]').forEach((toast) => {
    window.setTimeout(() => toast.remove(), 6500);
});

document.querySelectorAll('input[type="number"]').forEach((input) => {
    if (input.closest('.number-control')) return;

    const label = input.closest('.form-field')?.querySelector(':scope > label')?.textContent.trim();
    const control = document.createElement('span');
    control.className = 'number-control';
    const stepper = document.createElement('span');
    stepper.className = 'number-stepper';

    for (const [step, text] of [[1, '+'], [-1, '−']]) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'number-stepper-button';
        button.dataset.numberStep = String(step);
        button.setAttribute('aria-label', `${step > 0 ? 'Tambah' : 'Kurangi'} ${label || 'nilai'}`);
        button.textContent = text;
        stepper.append(button);
    }

    input.before(control);
    control.append(input, stepper);
});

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
        if (dialog instanceof HTMLDialogElement && !dialog.open) dialog.showModal();
    }

    if (target instanceof HTMLDialogElement && target.classList.contains('confirm-dialog')) {
        target.close();
    }

    if (target.closest('[data-reload]')) window.location.reload();

    const numberStepButton = target.closest('[data-number-step]');
    if (numberStepButton) {
        const input = numberStepButton.closest('.number-control')?.querySelector('input[type="number"]');
        if (input instanceof HTMLInputElement) {
            const step = input.step === 'any' ? 1 : Number(input.step || 1);
            const min = input.min === '' ? Number.NEGATIVE_INFINITY : Number(input.min);
            const max = input.max === '' ? Number.POSITIVE_INFINITY : Number(input.max);
            const value = input.value === '' ? (Number.isFinite(min) ? min - step : 0) : Number(input.value);
            const next = Math.max(min, Math.min(max, value + Number(numberStepButton.dataset.numberStep) * step));
            input.value = String(Number(next.toPrecision(12)));
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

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
        button.setAttribute('aria-label', isOpen ? 'Tutup navigasi' : 'Buka navigasi');
    }

    if (target.closest('[data-sidebar-collapse-toggle]')) {
        const button = target.closest('[data-sidebar-collapse-toggle]');
        const isCollapsed = document.body.classList.toggle('sidebar-collapsed');
        localStorage.setItem(sidebarPreferenceKey, String(isCollapsed));
        const label = isCollapsed ? 'Buka navigasi penuh' : 'Ciutkan navigasi';
        button.setAttribute('aria-expanded', String(!isCollapsed));
        button.setAttribute('aria-label', label);
        button.title = label;
    }

    if (document.body.classList.contains('sidebar-open') && target === document.body) {
        document.body.classList.remove('sidebar-open');
        const button = document.querySelector('[data-sidebar-toggle]');
        button?.setAttribute('aria-expanded', 'false');
        button?.setAttribute('aria-label', 'Buka navigasi');
    }

    if (document.body.classList.contains('sidebar-open') && target.closest('.sidebar-nav a')) {
        document.body.classList.remove('sidebar-open');
        const button = document.querySelector('[data-sidebar-toggle]');
        button?.setAttribute('aria-expanded', 'false');
        button?.setAttribute('aria-label', 'Buka navigasi');
    }

    document.querySelectorAll('.header-popover[open]').forEach((popover) => {
        if (!popover.contains(target)) popover.removeAttribute('open');
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        const openDialog = document.querySelector('dialog[open]');
        if (openDialog instanceof HTMLDialogElement) {
            openDialog.close();
            return;
        }

        const wasOpen = document.body.classList.contains('sidebar-open');
        document.body.classList.remove('sidebar-open');
        const button = document.querySelector('[data-sidebar-toggle]');
        button?.setAttribute('aria-expanded', 'false');
        button?.setAttribute('aria-label', 'Buka navigasi');
        if (wasOpen) button?.focus();
    }
});
