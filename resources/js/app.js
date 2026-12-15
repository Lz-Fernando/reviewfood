document.addEventListener('DOMContentLoaded', () => {
    const forms = document.querySelectorAll('form[data-password-validation]');

    const defaultBorderClasses = ['border-outline-variant', 'focus:border-primary', 'focus:ring-primary'];
    const errorBorderClasses = ['border-error', 'focus:border-error', 'focus:ring-error'];

    const setFieldErrorState = (input, isError) => {
        if (!input) {
            return;
        }

        if (isError) {
            input.classList.remove(...defaultBorderClasses);
            input.classList.add(...errorBorderClasses);
            input.setAttribute('aria-invalid', 'true');
        } else {
            input.classList.remove(...errorBorderClasses);
            input.classList.add(...defaultBorderClasses);
            input.removeAttribute('aria-invalid');
        }
    };

    const passwordChecks = {
        length: (value) => value.length >= 8,
        upper: (value) => /[A-Z]/.test(value),
        lower: (value) => /[a-z]/.test(value),
        number: (value) => /[0-9]/.test(value),
        symbol: (value) => /[^A-Za-z0-9]/.test(value),
    };

    forms.forEach((form) => {
        const passwordInput = form.querySelector('[data-password-input]');
        const confirmInput = form.querySelector('[data-password-confirm]');
        const passwordErrorEl = form.querySelector('[data-password-client-error]');
        const confirmErrorEl = form.querySelector('[data-password-confirm-error]');
        const confirmSuccessEl = form.querySelector('[data-password-confirm-success]');
        const ruleElements = form.querySelectorAll('[data-password-rule]');

        if (!passwordInput || !confirmInput) {
            return;
        }

        let passwordTouched = false;
        let confirmTouched = false;

        const evaluatePassword = (showErrorIfEmpty = false) => {
            const value = passwordInput.value;
            let allPassed = true;

            ruleElements.forEach((el) => {
                const ruleKey = el.dataset.passwordRule;
                const check = passwordChecks[ruleKey];
                const passed = check ? check(value) : false;

                if (!passed) {
                    allPassed = false;
                }

                const icon = el.querySelector('[data-rule-icon]');
                if (value.length === 0) {
                    el.classList.remove('text-emerald-700', 'text-error');
                    el.classList.add('text-on-surface-variant');
                    if (icon) icon.textContent = 'radio_button_unchecked';
                } else if (passed) {
                    el.classList.remove('text-on-surface-variant', 'text-error');
                    el.classList.add('text-emerald-700');
                    if (icon) icon.textContent = 'check_circle';
                } else {
                    el.classList.remove('text-on-surface-variant', 'text-emerald-700');
                    el.classList.add('text-error');
                    if (icon) icon.textContent = 'cancel';
                }
            });

            const shouldShowError = (passwordTouched && value.length > 0 && !allPassed)
                || (showErrorIfEmpty && !allPassed);

            if (shouldShowError) {
                setFieldErrorState(passwordInput, true);
                if (passwordErrorEl) {
                    passwordErrorEl.textContent = 'A senha deve ter no mínimo 8 caracteres, com maiúscula, minúscula, número e caractere especial.';
                    passwordErrorEl.classList.remove('hidden');
                }
            } else {
                if (!passwordInput.dataset.serverError || value.length > 0) {
                    setFieldErrorState(passwordInput, false);
                }
                if (passwordErrorEl) {
                    passwordErrorEl.textContent = '';
                    passwordErrorEl.classList.add('hidden');
                }
            }

            return allPassed;
        };

        const evaluateConfirmation = (showErrorIfEmpty = false) => {
            const passwordValue = passwordInput.value;
            const confirmValue = confirmInput.value;

            if (confirmValue.length === 0) {
                if (showErrorIfEmpty) {
                    setFieldErrorState(confirmInput, true);
                    if (confirmErrorEl) {
                        confirmErrorEl.textContent = 'Confirme sua senha.';
                        confirmErrorEl.classList.remove('hidden');
                    }
                } else {
                    setFieldErrorState(confirmInput, false);
                    if (confirmErrorEl) {
                        confirmErrorEl.textContent = '';
                        confirmErrorEl.classList.add('hidden');
                    }
                }
                if (confirmSuccessEl) {
                    confirmSuccessEl.classList.add('hidden');
                }
                return false;
            }

            const matches = passwordValue === confirmValue;

            if (!matches) {
                setFieldErrorState(confirmInput, true);
                if (confirmErrorEl) {
                    confirmErrorEl.textContent = 'As senhas não conferem.';
                    confirmErrorEl.classList.remove('hidden');
                }
                if (confirmSuccessEl) {
                    confirmSuccessEl.classList.add('hidden');
                }
                return false;
            }

            setFieldErrorState(confirmInput, false);
            if (confirmErrorEl) {
                confirmErrorEl.textContent = '';
                confirmErrorEl.classList.add('hidden');
            }
            if (confirmSuccessEl) {
                confirmSuccessEl.classList.remove('hidden');
            }
            return true;
        };

        passwordInput.addEventListener('input', () => {
            evaluatePassword(false);
            if (confirmTouched || confirmInput.value.length > 0) {
                evaluateConfirmation(false);
            }
        });

        passwordInput.addEventListener('blur', () => {
            passwordTouched = true;
            evaluatePassword(false);
        });

        confirmInput.addEventListener('input', () => {
            confirmTouched = true;
            evaluateConfirmation(false);
        });

        confirmInput.addEventListener('blur', () => {
            confirmTouched = true;
            evaluateConfirmation(false);
        });

        form.addEventListener('submit', (event) => {
            const otherRequiredInputs = Array.from(
                form.querySelectorAll('input[required]:not([data-password-input]):not([data-password-confirm])')
            );
            const hasOtherEmptyRequired = otherRequiredInputs.some((input) => input.value.trim() === '');

            // Se faltam outros campos obrigatórios (ex.: Nome ou E-mail), deixa o Laravel
            // validar todos os campos de uma vez e exibir borda vermelha + erro abaixo de cada um.
            if (hasOtherEmptyRequired) {
                return;
            }

            passwordTouched = true;
            confirmTouched = true;

            const isPasswordValid = evaluatePassword(true);
            const isConfirmValid = evaluateConfirmation(true);

            if (!isPasswordValid || !isConfirmValid) {
                event.preventDefault();
                if (!isPasswordValid) {
                    passwordInput.focus();
                } else {
                    confirmInput.focus();
                }
            }
        });
    });
});
