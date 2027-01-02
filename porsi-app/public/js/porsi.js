(function () {
    'use strict';

    // Accessible native <dialog> triggers with focus restoration
    const openers = document.querySelectorAll('[data-dialog-open]');
    openers.forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-dialog-open');
            const dialog = targetId ? document.getElementById(targetId) : null;
            if (!dialog || typeof dialog.showModal !== 'function') return;

            dialog.dataset.returnFocusId = btn.id || '';
            dialog._triggerEl = btn;
            dialog.showModal();
        });
    });

    document.querySelectorAll('dialog.porsi-dialog').forEach((dialog) => {
        dialog.querySelectorAll('[data-dialog-close]').forEach((closeBtn) => {
            closeBtn.addEventListener('click', () => dialog.close());
        });

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });

        dialog.addEventListener('close', () => {
            if (dialog._triggerEl && dialog._triggerEl.isConnected) {
                dialog._triggerEl.focus();
            }
        });
    });

    // Accessible tablet navigation drawer with focus trap and Escape handling
    const drawer = document.getElementById('porsi-nav-drawer');
    const drawerBackdrop = document.getElementById('porsi-nav-backdrop');
    const drawerOpenBtn = document.querySelector('[data-drawer-open]');
    const drawerCloseBtns = document.querySelectorAll('[data-drawer-close]');
    let drawerKeyHandler = null;

    function openDrawer() {
        if (!drawer || !drawerBackdrop) return;
        drawer.hidden = false;
        drawerBackdrop.hidden = false;
        if (drawerOpenBtn) drawerOpenBtn.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';

        const focusables = drawer.querySelectorAll(
            'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])'
        );
        const first = focusables[0];
        const last = focusables[focusables.length - 1];
        if (first) first.focus();

        drawerKeyHandler = (e) => {
            if (e.key === 'Escape') {
                closeDrawer();
                return;
            }
            if (e.key !== 'Tab' || focusables.length === 0) return;
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        };
        document.addEventListener('keydown', drawerKeyHandler);
    }

    function closeDrawer() {
        if (!drawer || !drawerBackdrop) return;
        drawer.hidden = true;
        drawerBackdrop.hidden = true;
        if (drawerOpenBtn) {
            drawerOpenBtn.setAttribute('aria-expanded', 'false');
            drawerOpenBtn.focus();
        }
        document.body.style.overflow = '';
        if (drawerKeyHandler) {
            document.removeEventListener('keydown', drawerKeyHandler);
            drawerKeyHandler = null;
        }
    }

    if (drawerOpenBtn) {
        drawerOpenBtn.addEventListener('click', openDrawer);
    }
    drawerCloseBtns.forEach((btn) => btn.addEventListener('click', closeDrawer));
    if (drawerBackdrop) {
        drawerBackdrop.addEventListener('click', closeDrawer);
    }

    // Form submit loading states (R-27: clear in-progress feedback & double-submit guard)
    document.querySelectorAll('form[data-loading-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            const submitBtn = form.querySelector('[data-loading-btn]');
            if (!submitBtn || submitBtn.disabled) return;
            const loadingText = submitBtn.getAttribute('data-loading-text') || 'Memproses...';
            submitBtn.disabled = true;
            submitBtn.setAttribute('aria-busy', 'true');
            const labelEl = submitBtn.querySelector('[data-btn-label]');
            if (labelEl) {
                labelEl.textContent = loadingText;
            } else {
                submitBtn.textContent = loadingText;
            }
        });
    });

    // Reusable confirmation dialog for destructive forms (replaces native confirm())
    const confirmDialog = document.getElementById('porsi-confirm-dialog');
    if (confirmDialog && typeof confirmDialog.showModal === 'function') {
        const titleEl = confirmDialog.querySelector('[data-confirm-title]');
        const bodyEl = confirmDialog.querySelector('[data-confirm-body]');
        const submitActionBtn = confirmDialog.querySelector('[data-confirm-submit]');
        let pendingForm = null;
        let triggerBtn = null;

        document.querySelectorAll('form[data-confirm-message]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (form.dataset.confirmed === 'true') {
                    return;
                }
                event.preventDefault();
                pendingForm = form;
                triggerBtn = document.activeElement;
                if (titleEl) {
                    titleEl.textContent = form.getAttribute('data-confirm-title') || 'Konfirmasi tindakan';
                }
                if (bodyEl) {
                    bodyEl.textContent = form.getAttribute('data-confirm-message') || '';
                }
                if (submitActionBtn) {
                    submitActionBtn.textContent = form.getAttribute('data-confirm-cta') || 'Ya, lanjutkan';
                }
                confirmDialog.showModal();
            });
        });

        if (submitActionBtn) {
            submitActionBtn.addEventListener('click', () => {
                if (!pendingForm) return;
                pendingForm.dataset.confirmed = 'true';
                confirmDialog.close();
                pendingForm.submit();
                pendingForm = null;
            });
        }

        confirmDialog.addEventListener('close', () => {
            if (triggerBtn && triggerBtn.isConnected) {
                triggerBtn.focus();
            }
            triggerBtn = null;
        });
    }
})();
