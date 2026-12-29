// Dashboard UX polish: ensure revealable password toggle works immediately even before Alpine x-load finishes.
(() => {
    const toggle = (wrapper, reveal) => {
        const input = wrapper.querySelector('input.fi-revealable');
        if (!input) {
            return;
        }

        input.type = reveal ? 'text' : 'password';

        const showBtn = wrapper.querySelector('[x-ref="showPasswordAction"]');
        const hideBtn = wrapper.querySelector('[x-ref="hidePasswordAction"]');
        if (showBtn) {
            showBtn.style.display = reveal ? 'none' : '';
        }
        if (hideBtn) {
            hideBtn.removeAttribute('x-cloak');
            hideBtn.style.display = reveal ? '' : 'none';
        }
    };

    document.addEventListener('click', (event) => {
        const btn = event.target.closest('[x-ref="showPasswordAction"], [x-ref="hidePasswordAction"]');
        if (!btn) {
            return;
        }

        const wrapper = btn.closest('.fi-fo-text-input');
        if (!wrapper) {
            return;
        }

        // Let Filament's Alpine passwordRevealFormComponent handle clicks once mounted.
        const alpineData = wrapper._x_dataStack?.[0];
        if (alpineData && typeof alpineData.setPasswordRevealed === 'function') {
            return;
        }

        const reveal = btn.getAttribute('x-ref') === 'showPasswordAction';
        wrapper.dataset.hlPasswordRevealed = reveal ? '1' : '0';
        toggle(wrapper, reveal);
    });

    // If the user toggled visibility before Alpine's lazy x-load finished, preserve that state once mounted.
    const syncPending = () => {
        document.querySelectorAll('.fi-fo-text-input[data-hl-password-revealed]').forEach((wrapper) => {
            const alpineData = wrapper._x_dataStack?.[0];
            if (!alpineData || typeof alpineData.setPasswordRevealed !== 'function') {
                return;
            }
            const shouldReveal = wrapper.dataset.hlPasswordRevealed === '1';
            delete wrapper.dataset.hlPasswordRevealed;
            if (Boolean(alpineData.isPasswordRevealed) !== shouldReveal) {
                alpineData.setPasswordRevealed(shouldReveal);
            }
        });
    };

    document.addEventListener('alpine:initialized', () => {
        setTimeout(syncPending, 0);
        setTimeout(syncPending, 500);
        setTimeout(syncPending, 1500);
    });
})();
