const admissionForm = document.querySelector('[data-admission-form]');

if (admissionForm) {
    const presentAddress = admissionForm.querySelector('#present_address');
    const permanentAddress = admissionForm.querySelector('#permanent_address');
    const sameAddress = admissionForm.querySelector('[name="same_address"]');

    const updatePermanentAddress = () => {
        permanentAddress.readOnly = sameAddress.checked;

        if (sameAddress.checked) {
            permanentAddress.value = presentAddress.value;
        }
    };

    presentAddress.addEventListener('input', updatePermanentAddress);
    sameAddress.addEventListener('change', updatePermanentAddress);
    updatePermanentAddress();

    for (const input of admissionForm.querySelectorAll('[data-admission-photo]')) {
        const preview = input.closest('label').querySelector('[data-photo-preview]');

        input.addEventListener('change', () => {
            if (preview.hasAttribute('src')) {
                URL.revokeObjectURL(preview.getAttribute('src'));
                preview.removeAttribute('src');
            }

            const photo = input.files[0];
            preview.hidden = true;

            if (photo?.type.startsWith('image/')) {
                preview.src = URL.createObjectURL(photo);
            }
        });

        preview.addEventListener('load', () => {
            preview.hidden = false;
        });
    }

    if ('IntersectionObserver' in window && window.matchMedia('(prefers-reduced-motion: no-preference)').matches) {
        const revealObserver = new IntersectionObserver((entries, observer) => {
            for (const { isIntersecting, target } of entries) {
                if (isIntersecting) {
                    if (!target.matches(':focus-within')) {
                        target.dataset.admissionReveal = 'entered';
                    }

                    observer.unobserve(target);
                }
            }
        });

        for (const section of admissionForm.querySelectorAll('[data-admission-reveal]')) {
            revealObserver.observe(section);
        }
    }
}

document.querySelector('[data-print-payment]')?.addEventListener('click', () => window.print());
