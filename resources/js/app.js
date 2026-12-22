document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

    const defaultBorderClasses = ['border-outline-variant', 'focus:border-primary', 'focus:ring-primary'];
    const errorBorderClasses = ['border-error', 'focus:border-error', 'focus:ring-error'];
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    const passwordChecks = {
        length: (value) => value.length >= 8,
        upper: (value) => /[A-Z]/.test(value),
        lower: (value) => /[a-z]/.test(value),
        number: (value) => /[0-9]/.test(value),
        symbol: (value) => /[^A-Za-z0-9]/.test(value),
    };

    const setInputBorderError = (input, isError) => {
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

    const getFieldLabel = (form, input) => {
        if (input.dataset.label) {
            return input.dataset.label;
        }

        if (input.id) {
            const label = form.querySelector(`label[for="${CSS.escape(input.id)}"]`);
            if (label) {
                return label.textContent.trim().toLowerCase();
            }
        }

        return input.name.replaceAll('_', ' ');
    };

    const findErrorElement = (form, fieldName) => {
        return form.querySelector(`[data-field-error="${CSS.escape(fieldName)}"]`);
    };

    const showFieldError = (form, input, message) => {
        setInputBorderError(input, true);

        const serverMsg = form.querySelector(`[data-server-error-for="${CSS.escape(input.name)}"]`);
        if (serverMsg) {
            serverMsg.classList.add('hidden');
        }

        const errorEl = findErrorElement(form, input.name);
        if (errorEl) {
            errorEl.textContent = message;
            errorEl.classList.remove('hidden');
        }
    };

    const clearFieldError = (form, input) => {
        setInputBorderError(input, false);

        const serverMsg = form.querySelector(`[data-server-error-for="${CSS.escape(input.name)}"]`);
        if (serverMsg) {
            serverMsg.classList.add('hidden');
        }

        const errorEl = findErrorElement(form, input.name);
        if (errorEl) {
            errorEl.textContent = '';
            errorEl.classList.add('hidden');
        }
    };

    const forms = document.querySelectorAll('form[data-ajax-form]');

    forms.forEach((form) => {
        const hasPasswordValidation = form.hasAttribute('data-password-validation');
        const passwordInput = form.querySelector('[data-password-input]');
        const confirmInput = form.querySelector('[data-password-confirm]');
        const confirmSuccessEl = form.querySelector('[data-password-confirm-success]');
        const ruleElements = form.querySelectorAll('[data-password-rule]');
        const statusBanner = form.querySelector('[data-form-status]');
        const generalErrorBanner = form.querySelector('[data-form-general-error]');

        let passwordTouched = false;
        let confirmTouched = false;

        const hideBanners = () => {
            if (statusBanner) {
                statusBanner.textContent = '';
                statusBanner.classList.add('hidden');
            }
            if (generalErrorBanner) {
                generalErrorBanner.textContent = '';
                generalErrorBanner.classList.add('hidden');
            }
        };

        const evaluatePasswordRules = (showErrorOnEmpty = false) => {
            if (!hasPasswordValidation || !passwordInput) {
                return true;
            }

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

            if (value.length === 0) {
                if (showErrorOnEmpty) {
                    showFieldError(form, passwordInput, `O campo ${getFieldLabel(form, passwordInput)} é obrigatório.`);
                } else {
                    clearFieldError(form, passwordInput);
                }
                return false;
            }

            if (!allPassed) {
                const errorEl = findErrorElement(form, passwordInput.name);
                if (errorEl) {
                    errorEl.textContent = '';
                    errorEl.classList.add('hidden');
                }

                if (passwordTouched || showErrorOnEmpty) {
                    setInputBorderError(passwordInput, true);
                }
                return false;
            }

            clearFieldError(form, passwordInput);
            return true;
        };

        const evaluatePasswordConfirmation = (showErrorOnEmpty = false) => {
            if (!hasPasswordValidation || !passwordInput || !confirmInput) {
                return true;
            }

            const passwordValue = passwordInput.value;
            const confirmValue = confirmInput.value;

            if (confirmValue.length === 0) {
                if (confirmSuccessEl) {
                    confirmSuccessEl.classList.add('hidden');
                }
                if (showErrorOnEmpty) {
                    showFieldError(form, confirmInput, 'Confirme sua senha.');
                } else {
                    clearFieldError(form, confirmInput);
                }
                return false;
            }

            if (passwordValue !== confirmValue) {
                if (confirmSuccessEl) {
                    confirmSuccessEl.classList.add('hidden');
                }
                showFieldError(form, confirmInput, 'As senhas não conferem.');
                return false;
            }

            clearFieldError(form, confirmInput);
            if (confirmSuccessEl) {
                confirmSuccessEl.classList.remove('hidden');
            }
            return true;
        };

        const validateSingleInput = (input, isSubmitting = false) => {
            if (hasPasswordValidation && input === passwordInput) {
                return evaluatePasswordRules(isSubmitting);
            }

            if (hasPasswordValidation && input === confirmInput) {
                return evaluatePasswordConfirmation(isSubmitting);
            }

            const value = input.value.trim();
            const label = getFieldLabel(form, input);

            if (input.hasAttribute('required') && value === '') {
                showFieldError(form, input, `O campo ${label} é obrigatório.`);
                return false;
            }

            if (input.type === 'email' && value !== '' && !emailRegex.test(value)) {
                showFieldError(form, input, 'Informe um endereço de e-mail válido.');
                return false;
            }

            const maxLength = input.getAttribute('maxlength');
            if (maxLength && value.length > Number(maxLength)) {
                showFieldError(form, input, `O campo ${label} não pode ter mais de ${maxLength} caracteres.`);
                return false;
            }

            clearFieldError(form, input);
            return true;
        };

        const fields = Array.from(
            form.querySelectorAll('input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]):not([type="submit"]), textarea, select')
        );

        fields.forEach((input) => {
            if (hasPasswordValidation && input === passwordInput) {
                input.addEventListener('input', () => {
                    evaluatePasswordRules(false);
                    if (confirmTouched || (confirmInput && confirmInput.value.length > 0)) {
                        evaluatePasswordConfirmation(false);
                    }
                });
                input.addEventListener('blur', () => {
                    passwordTouched = true;
                    evaluatePasswordRules(false);
                });
                return;
            }

            if (hasPasswordValidation && input === confirmInput) {
                input.addEventListener('input', () => {
                    confirmTouched = true;
                    evaluatePasswordConfirmation(false);
                });
                input.addEventListener('blur', () => {
                    confirmTouched = true;
                    evaluatePasswordConfirmation(false);
                });
                return;
            }

            input.addEventListener('input', () => {
                if (input.getAttribute('aria-invalid') === 'true') {
                    validateSingleInput(input, true);
                }
            });
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            hideBanners();

            passwordTouched = true;
            confirmTouched = true;

            let firstInvalidField = null;

            fields.forEach((input) => {
                const isValid = validateSingleInput(input, true);
                if (!isValid && !firstInvalidField) {
                    firstInvalidField = input;
                }
            });

            if (firstInvalidField) {
                firstInvalidField.focus();
                return;
            }

            const submitButton = form.querySelector('button[type="submit"]');
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.classList.add('opacity-70', 'cursor-wait');
            }

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: new FormData(form),
                    credentials: 'same-origin',
                });

                const contentType = response.headers.get('content-type') || '';
                const payload = contentType.includes('application/json') ? await response.json() : null;

                if (response.status === 422 && payload?.errors) {
                    let firstServerInvalid = null;

                    Object.entries(payload.errors).forEach(([fieldName, messages]) => {
                        const message = Array.isArray(messages) ? messages[0] : String(messages);
                        const targetInput = form.querySelector(`[name="${CSS.escape(fieldName)}"]`);

                        if (targetInput) {
                            showFieldError(form, targetInput, message);
                            if (!firstServerInvalid) {
                                firstServerInvalid = targetInput;
                            }
                        } else if (generalErrorBanner) {
                            generalErrorBanner.textContent = message;
                            generalErrorBanner.classList.remove('hidden');
                        }
                    });

                    if (firstServerInvalid) {
                        firstServerInvalid.focus();
                    }
                    return;
                }

                if (response.status === 429) {
                    const throttleMsg = payload?.message || 'Muitas tentativas. Aguarde alguns instantes e tente novamente.';
                    const firstInput = fields[0];
                    if (firstInput) {
                        showFieldError(form, firstInput, throttleMsg);
                        firstInput.focus();
                    } else if (generalErrorBanner) {
                        generalErrorBanner.textContent = throttleMsg;
                        generalErrorBanner.classList.remove('hidden');
                    }
                    return;
                }

                if (response.status === 419) {
                    if (generalErrorBanner) {
                        generalErrorBanner.textContent = 'Sua sessão expirou. Recarregue a página e tente novamente.';
                        generalErrorBanner.classList.remove('hidden');
                    }
                    return;
                }

                if (response.ok) {
                    if (payload?.redirect) {
                        window.location.href = payload.redirect;
                        return;
                    }

                    if (form.dataset.successRedirect) {
                        window.location.href = form.dataset.successRedirect;
                        return;
                    }

                    if (response.redirected && response.url) {
                        window.location.href = response.url;
                        return;
                    }

                    if (statusBanner) {
                        statusBanner.textContent = payload?.message || form.dataset.successMessage || 'Alterações salvas com sucesso!';
                        statusBanner.classList.remove('hidden');
                    }

                    if (form.hasAttribute('data-reset-on-success')) {
                        form.reset();
                        passwordTouched = false;
                        confirmTouched = false;
                        evaluatePasswordRules(false);
                        if (confirmSuccessEl) {
                            confirmSuccessEl.classList.add('hidden');
                        }
                    }

                    return;
                }

                if (generalErrorBanner) {
                    generalErrorBanner.textContent = payload?.message || 'Ocorreu um erro inesperado. Tente novamente.';
                    generalErrorBanner.classList.remove('hidden');
                }
            } catch {
                if (generalErrorBanner) {
                    generalErrorBanner.textContent = 'Não foi possível conectar ao servidor. Verifique sua conexão e tente novamente.';
                    generalErrorBanner.classList.remove('hidden');
                }
            } finally {
                if (submitButton) {
                    submitButton.disabled = false;
                    submitButton.classList.remove('opacity-70', 'cursor-wait');
                }
            }
        });
    });

    // Painel inline de edição (ícone de lápis ao lado do excluir)
    const closeEditPanel = (panel) => {
        if (!panel) {
            return;
        }
        panel.classList.add('hidden');
        const input = panel.querySelector('input[data-original-value]');
        if (input) {
            input.value = input.dataset.originalValue;
            const form = panel.querySelector('form');
            if (form) {
                clearFieldError(form, input);
            }
        }
    };

    document.querySelectorAll('[data-toggle-edit]').forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.dataset.toggleEdit;
            const targetPanel = targetId ? document.getElementById(targetId) : null;
            if (!targetPanel) {
                return;
            }

            const isOpening = targetPanel.classList.contains('hidden');

            document.querySelectorAll('[data-edit-panel]').forEach((panel) => {
                if (panel !== targetPanel) {
                    closeEditPanel(panel);
                }
            });

            if (isOpening) {
                targetPanel.classList.remove('hidden');
                const input = targetPanel.querySelector('input:not([type="hidden"])');
                if (input) {
                    input.focus();
                    input.select();
                }
            } else {
                closeEditPanel(targetPanel);
            }
        });
    });

    document.querySelectorAll('[data-cancel-edit]').forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.dataset.cancelEdit;
            const targetPanel = targetId ? document.getElementById(targetId) : null;
            closeEditPanel(targetPanel);
        });
    });

    // Modal global personalizado de confirmação (substitui window.confirm nativo)
    const confirmModal = document.getElementById('app-confirm-modal');
    if (confirmModal) {
        const titleEl = confirmModal.querySelector('[data-confirm-title-el]');
        const messageEl = confirmModal.querySelector('[data-confirm-message-el]');
        const iconEl = confirmModal.querySelector('[data-confirm-icon]');
        const acceptBtn = confirmModal.querySelector('[data-confirm-accept]');
        const cancelBtn = confirmModal.querySelector('[data-confirm-cancel]');
        const backdropEl = confirmModal.querySelector('[data-confirm-backdrop]');

        let pendingForm = null;
        let lastFocusedTrigger = null;

        const closeConfirmModal = () => {
            confirmModal.classList.add('hidden');
            confirmModal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
            pendingForm = null;
            if (lastFocusedTrigger) {
                lastFocusedTrigger.focus();
                lastFocusedTrigger = null;
            }
        };

        const openConfirmModal = (form) => {
            pendingForm = form;
            lastFocusedTrigger = document.activeElement instanceof HTMLElement ? document.activeElement : null;

            if (titleEl) {
                titleEl.textContent = form.dataset.confirmTitle || 'Confirmar ação';
            }
            if (messageEl) {
                messageEl.textContent = form.dataset.confirmMessage || 'Tem certeza que deseja continuar?';
            }
            if (acceptBtn) {
                acceptBtn.textContent = form.dataset.confirmButton || 'Confirmar';
            }
            if (iconEl) {
                iconEl.textContent = form.dataset.confirmIcon || 'delete';
            }

            confirmModal.classList.remove('hidden');
            confirmModal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
            cancelBtn?.focus();
        };

        document.querySelectorAll('form[data-confirm-message]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (form.dataset.confirmed === 'true') {
                    delete form.dataset.confirmed;
                    return;
                }

                event.preventDefault();
                event.stopImmediatePropagation();
                openConfirmModal(form);
            }, true);
        });

        acceptBtn?.addEventListener('click', () => {
            if (!pendingForm) {
                return;
            }

            const formToSubmit = pendingForm;
            closeConfirmModal();
            formToSubmit.dataset.confirmed = 'true';

            if (typeof formToSubmit.requestSubmit === 'function') {
                formToSubmit.requestSubmit();
            } else {
                formToSubmit.submit();
            }
        });

        cancelBtn?.addEventListener('click', closeConfirmModal);
        backdropEl?.addEventListener('click', closeConfirmModal);

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !confirmModal.classList.contains('hidden')) {
                closeConfirmModal();
            }
        });
    }
});
