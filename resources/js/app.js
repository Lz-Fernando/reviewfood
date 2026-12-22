import { initVisitWorkspace } from './visit-workspace';

document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

    const defaultBorderClasses = ['border-outline-variant', 'focus:border-primary', 'focus:ring-primary'];
    const errorBorderClasses = ['border-error', 'focus:border-error', 'focus:ring-error'];
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const allowedImageTypes = ['image/jpeg', 'image/png', 'image/webp'];
    const maxImageBytes = 5 * 1024 * 1024; // 5 MB (RNF-SEG-006)
    const targetCompressedBytes = 500 * 1024; // 500 KB (RNF-PER-003)
    const maxImageDimension = 1600; // Lado maior máximo 1600px (RNF-PER-003)

    const passwordChecks = {
        length: (value) => value.length >= 8,
        upper: (value) => /[A-Z]/.test(value),
        lower: (value) => /[a-z]/.test(value),
        number: (value) => /[0-9]/.test(value),
        symbol: (value) => /[^A-Za-z0-9]/.test(value),
    };

    const formatBytes = (bytes) => {
        if (bytes < 1024) {
            return `${bytes} B`;
        }
        if (bytes < 1024 * 1024) {
            return `${Math.max(1, Math.round(bytes / 1024))} KB`;
        }
        return `${(bytes / (1024 * 1024)).toFixed(2).replace('.', ',')} MB`;
    };

    const loadImageFromFile = (file) =>
        new Promise((resolve, reject) => {
            const objectUrl = URL.createObjectURL(file);
            const img = new Image();
            img.onload = () => {
                URL.revokeObjectURL(objectUrl);
                resolve(img);
            };
            img.onerror = () => {
                URL.revokeObjectURL(objectUrl);
                reject(new Error('Não foi possível processar a imagem selecionada.'));
            };
            img.src = objectUrl;
        });

    const canvasToBlob = (canvas, mimeType, quality) =>
        new Promise((resolve) => {
            canvas.toBlob((blob) => resolve(blob), mimeType, quality);
        });

    /**
     * Redimensiona e comprime imagens via <canvas> no navegador (RNF-PER-003):
     * lado maior <= 1600px, formato WebP (fallback JPEG) e alvo < 500 KB.
     */
    const compressImageFile = async (file) => {
        if (!allowedImageTypes.includes(file.type)) {
            throw new Error('Selecione uma imagem nos formatos JPEG, PNG ou WebP.');
        }

        const img = await loadImageFromFile(file);
        const naturalWidth = img.naturalWidth || img.width;
        const naturalHeight = img.naturalHeight || img.height;

        let targetWidth = naturalWidth;
        let targetHeight = naturalHeight;

        if (targetWidth > maxImageDimension || targetHeight > maxImageDimension) {
            const ratio = Math.min(maxImageDimension / targetWidth, maxImageDimension / targetHeight);
            targetWidth = Math.max(1, Math.round(targetWidth * ratio));
            targetHeight = Math.max(1, Math.round(targetHeight * ratio));
        }

        const wasResized = targetWidth !== naturalWidth || targetHeight !== naturalHeight;

        if (!wasResized && file.size <= targetCompressedBytes) {
            return file;
        }

        const canvas = document.createElement('canvas');
        canvas.width = targetWidth;
        canvas.height = targetHeight;

        const context = canvas.getContext('2d');
        if (!context) {
            return file;
        }

        context.imageSmoothingEnabled = true;
        context.imageSmoothingQuality = 'high';
        context.drawImage(img, 0, 0, targetWidth, targetHeight);

        let outputMime = 'image/webp';
        let blob = await canvasToBlob(canvas, outputMime, 0.82);

        if (!blob || blob.type !== 'image/webp') {
            outputMime = 'image/jpeg';
            blob = await canvasToBlob(canvas, outputMime, 0.82);
        }

        if (blob && blob.size > targetCompressedBytes) {
            const secondPass = await canvasToBlob(canvas, outputMime, 0.68);
            if (secondPass && secondPass.size < blob.size) {
                blob = secondPass;
            }
        }

        if (!blob) {
            return file;
        }

        if (!wasResized && blob.size >= file.size) {
            return file;
        }

        const extension = blob.type === 'image/webp' ? 'webp' : 'jpg';
        const baseName = file.name.replace(/\.[^/.]+$/, '') || 'photo';

        return new File([blob], `${baseName}.${extension}`, {
            type: blob.type,
            lastModified: Date.now(),
        });
    };

    const setInputBorderError = (input, isError) => {
        if (!input) {
            return;
        }

        const visualTarget =
            input.closest('[data-custom-select]')?.querySelector('[data-custom-select-trigger]') ||
            input.closest('[data-photo-dropzone]') ||
            input;

        if (isError) {
            visualTarget.classList.remove(...defaultBorderClasses);
            visualTarget.classList.add(...errorBorderClasses);
            input.setAttribute('aria-invalid', 'true');
        } else {
            visualTarget.classList.remove(...errorBorderClasses);
            visualTarget.classList.add(...defaultBorderClasses);
            input.removeAttribute('aria-invalid');
        }
    };

    const focusInputTarget = (input) => {
        if (!input) {
            return;
        }
        const customTrigger = input.closest('[data-custom-select]')?.querySelector('[data-custom-select-trigger]');
        (customTrigger || input).focus();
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

    const normalizeSearchText = (text) =>
        String(text || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .trim();

    // Select customizado do Design System (substitui o popup nativo do navegador)
    const customSelects = Array.from(document.querySelectorAll('[data-custom-select]'));

    const closeCustomSelect = (container) => {
        const menu = container.querySelector('[data-custom-select-menu]');
        const trigger = container.querySelector('[data-custom-select-trigger]');
        const chevron = container.querySelector('[data-custom-select-chevron]');
        if (!menu || menu.classList.contains('hidden')) {
            return;
        }
        menu.classList.add('hidden');
        trigger?.setAttribute('aria-expanded', 'false');
        chevron?.classList.remove('rotate-180');
    };

    customSelects.forEach((container) => {
        const hiddenInput = container.querySelector('[data-custom-select-input]');
        const trigger = container.querySelector('[data-custom-select-trigger]');
        const labelEl = container.querySelector('[data-custom-select-label]');
        const chevron = container.querySelector('[data-custom-select-chevron]');
        const menu = container.querySelector('[data-custom-select-menu]');
        const searchInput = container.querySelector('[data-custom-select-search]');
        const emptyEl = container.querySelector('[data-custom-select-empty]');
        const options = Array.from(container.querySelectorAll('[data-custom-select-option]'));

        const filterOptions = (query) => {
            const needle = normalizeSearchText(query);
            let visibleCount = 0;

            options.forEach((opt) => {
                const text = normalizeSearchText(opt.dataset.optionLabel || opt.textContent);
                const matches = needle === '' || text.includes(needle);
                opt.classList.toggle('hidden', !matches);
                if (matches) {
                    visibleCount += 1;
                }
            });

            if (emptyEl) {
                emptyEl.classList.toggle('hidden', visibleCount > 0);
            }
        };

        const selectOption = (selectedOpt) => {
            if (!hiddenInput || !selectedOpt) {
                return;
            }

            const newValue = selectedOpt.dataset.value ?? '';
            const newLabel = selectedOpt.dataset.optionLabel ?? selectedOpt.textContent.trim();

            hiddenInput.value = newValue;

            if (labelEl) {
                labelEl.textContent = newLabel || labelEl.dataset.placeholder || '';
                labelEl.classList.remove('text-outline/70');
                labelEl.classList.add('text-on-surface');
            }

            options.forEach((opt) => {
                const isSelected = opt === selectedOpt;
                opt.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                opt.classList.toggle('bg-primary-fixed/45', isSelected);
                opt.classList.toggle('text-primary', isSelected);
                opt.classList.toggle('font-semibold', isSelected);
                opt.classList.toggle('text-on-surface', !isSelected);
                opt.classList.toggle('hover:bg-surface-container-low', !isSelected);

                const checkIcon = opt.querySelector('[data-custom-select-check]');
                checkIcon?.classList.toggle('hidden', !isSelected);
            });

            closeCustomSelect(container);
            hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));

            if (hiddenInput.dataset.submitOnChange === 'true') {
                const parentForm = container.closest('form');
                if (parentForm) {
                    if (typeof parentForm.requestSubmit === 'function') {
                        parentForm.requestSubmit();
                    } else {
                        parentForm.submit();
                    }
                }
            } else {
                trigger?.focus();
            }
        };

        trigger?.addEventListener('click', () => {
            if (!menu) {
                return;
            }

            const isOpening = menu.classList.contains('hidden');

            customSelects.forEach((other) => {
                if (other !== container) {
                    closeCustomSelect(other);
                }
            });

            if (isOpening) {
                if (searchInput) {
                    searchInput.value = '';
                    filterOptions('');
                }
                menu.classList.remove('hidden');
                trigger.setAttribute('aria-expanded', 'true');
                chevron?.classList.add('rotate-180');

                if (searchInput) {
                    requestAnimationFrame(() => searchInput.focus());
                }
            } else {
                closeCustomSelect(container);
            }
        });

        searchInput?.addEventListener('input', () => {
            filterOptions(searchInput.value);
        });

        searchInput?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                const firstVisible = options.find((opt) => !opt.classList.contains('hidden'));
                if (firstVisible) {
                    selectOption(firstVisible);
                }
            }
        });

        options.forEach((opt) => {
            opt.addEventListener('click', () => selectOption(opt));
        });
    });

    document.addEventListener('click', (event) => {
        customSelects.forEach((container) => {
            if (!container.contains(event.target)) {
                closeCustomSelect(container);
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            customSelects.forEach((container) => closeCustomSelect(container));
        }
    });

    // Inicializa uploaders de foto com compressão <canvas> e pré-visualização instantânea
    document.querySelectorAll('[data-photo-uploader]').forEach((uploader) => {
        const form = uploader.closest('form');
        const fileInput = uploader.querySelector('input[type="file"][data-compress-image]');
        const previewWrapper = uploader.querySelector('[data-photo-preview-wrapper]');
        const previewImg = uploader.querySelector('[data-photo-preview]');
        const emptyState = uploader.querySelector('[data-photo-empty]');
        const metaBadge = uploader.querySelector('[data-photo-meta]');
        const clearBtn = uploader.querySelector('[data-clear-photo]');
        const removeInput = uploader.querySelector('[data-remove-photo-input]');

        let currentObjectUrl = null;

        const revokePreviewUrl = () => {
            if (currentObjectUrl) {
                URL.revokeObjectURL(currentObjectUrl);
                currentObjectUrl = null;
            }
        };

        const showEmptyUploader = () => {
            revokePreviewUrl();
            if (previewImg) {
                previewImg.removeAttribute('src');
            }
            previewWrapper?.classList.add('hidden');
            emptyState?.classList.remove('hidden');
            if (metaBadge) {
                metaBadge.textContent = '';
                metaBadge.classList.add('hidden');
            }
        };

        fileInput?.addEventListener('change', () => {
            const rawFile = fileInput.files?.[0];

            if (!rawFile) {
                return;
            }

            if (form) {
                clearFieldError(form, fileInput);
            }

            if (!allowedImageTypes.includes(rawFile.type)) {
                fileInput.value = '';
                if (form) {
                    showFieldError(form, fileInput, 'Selecione uma imagem nos formatos JPEG, PNG ou WebP.');
                }
                return;
            }

            if (metaBadge) {
                metaBadge.textContent = 'Otimizando imagem...';
                metaBadge.classList.remove('hidden');
            }

            const compressionTask = (async () => {
                try {
                    const optimizedFile = await compressImageFile(rawFile);

                    if (optimizedFile.size > maxImageBytes) {
                        fileInput.value = '';
                        showEmptyUploader();
                        if (form) {
                            showFieldError(form, fileInput, 'A imagem otimizada ainda ultrapassa o limite de 5 MB.');
                        }
                        return;
                    }

                    if (optimizedFile !== rawFile && typeof DataTransfer !== 'undefined') {
                        const transfer = new DataTransfer();
                        transfer.items.add(optimizedFile);
                        fileInput.files = transfer.files;
                    }

                    if (removeInput) {
                        removeInput.value = '0';
                    }

                    revokePreviewUrl();
                    currentObjectUrl = URL.createObjectURL(optimizedFile);

                    if (previewImg) {
                        previewImg.src = currentObjectUrl;
                    }
                    emptyState?.classList.add('hidden');
                    previewWrapper?.classList.remove('hidden');

                    if (metaBadge) {
                        metaBadge.textContent = `Foto pronta · ${formatBytes(optimizedFile.size)}`;
                        metaBadge.classList.remove('hidden');
                    }
                } catch (error) {
                    fileInput.value = '';
                    showEmptyUploader();
                    if (form) {
                        showFieldError(
                            form,
                            fileInput,
                            error instanceof Error ? error.message : 'Não foi possível processar a imagem.'
                        );
                    }
                } finally {
                    fileInput._compressionPromise = null;
                }
            })();

            fileInput._compressionPromise = compressionTask;
        });

        clearBtn?.addEventListener('click', (event) => {
            event.preventDefault();
            if (fileInput) {
                fileInput.value = '';
                if (form) {
                    clearFieldError(form, fileInput);
                }
            }
            if (removeInput) {
                removeInput.value = '1';
            }
            showEmptyUploader();
        });
    });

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

            const label = getFieldLabel(form, input);

            if (input.type === 'file') {
                const selectedFile = input.files?.[0];
                if (input.hasAttribute('required') && !selectedFile) {
                    showFieldError(form, input, `O campo ${label} é obrigatório.`);
                    return false;
                }
                if (selectedFile) {
                    if (!allowedImageTypes.includes(selectedFile.type)) {
                        showFieldError(form, input, 'Selecione uma imagem nos formatos JPEG, PNG ou WebP.');
                        return false;
                    }
                    if (selectedFile.size > maxImageBytes) {
                        showFieldError(form, input, 'A imagem não pode ultrapassar 5 MB.');
                        return false;
                    }
                }
                clearFieldError(form, input);
                return true;
            }

            const value = input.value.trim();
            const isRequired = input.hasAttribute('required') || input.dataset.required === 'true';

            if (isRequired && value === '') {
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
            form.querySelectorAll(
                'input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([data-custom-select-search]), input[data-custom-select-input], textarea, select'
            )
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

            const clearEventName =
                input.tagName === 'SELECT' || input.type === 'file' || input.hasAttribute('data-custom-select-input')
                    ? 'change'
                    : 'input';
            input.addEventListener(clearEventName, () => {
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

            // Aguarda qualquer compressão <canvas> em andamento antes de validar/enviar
            const pendingCompressions = fields
                .filter((input) => input.type === 'file' && input._compressionPromise)
                .map((input) => input._compressionPromise);

            if (pendingCompressions.length > 0) {
                await Promise.allSettled(pendingCompressions);
            }

            let firstInvalidField = null;

            fields.forEach((input) => {
                const isValid = validateSingleInput(input, true);
                if (!isValid && !firstInvalidField) {
                    firstInvalidField = input;
                }
            });

            if (firstInvalidField) {
                focusInputTarget(firstInvalidField);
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
                        focusInputTarget(firstServerInvalid);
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

    // Modal global personalizado de confirmação (substitui window.confirm nativo em formulários e ações dinâmicas)
    const confirmModal = document.getElementById('app-confirm-modal');
    let openConfirmDialog = ({ message, onConfirm }) => {
        if (window.confirm(message)) {
            onConfirm?.();
        }
    };

    if (confirmModal) {
        const titleEl = confirmModal.querySelector('[data-confirm-title-el]');
        const messageEl = confirmModal.querySelector('[data-confirm-message-el]');
        const iconEl = confirmModal.querySelector('[data-confirm-icon]');
        const acceptBtn = confirmModal.querySelector('[data-confirm-accept]');
        const cancelBtn = confirmModal.querySelector('[data-confirm-cancel]');
        const backdropEl = confirmModal.querySelector('[data-confirm-backdrop]');

        let pendingCallback = null;
        let lastFocusedTrigger = null;

        const closeConfirmModal = () => {
            confirmModal.classList.add('hidden');
            confirmModal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
            pendingCallback = null;
            if (lastFocusedTrigger) {
                lastFocusedTrigger.focus();
                lastFocusedTrigger = null;
            }
        };

        openConfirmDialog = ({ title, message, buttonText, icon, onConfirm }) => {
            pendingCallback = onConfirm;
            lastFocusedTrigger = document.activeElement instanceof HTMLElement ? document.activeElement : null;

            if (titleEl) {
                titleEl.textContent = title || 'Confirmar ação';
            }
            if (messageEl) {
                messageEl.textContent = message || 'Tem certeza que deseja continuar?';
            }
            if (acceptBtn) {
                acceptBtn.textContent = buttonText || 'Confirmar';
            }
            if (iconEl) {
                iconEl.textContent = icon || 'delete';
            }

            confirmModal.classList.remove('hidden');
            confirmModal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
            cancelBtn?.focus();
        };

        document.addEventListener(
            'submit',
            (event) => {
                const form = event.target instanceof HTMLFormElement ? event.target : null;
                if (!form || !form.hasAttribute('data-confirm-message')) {
                    return;
                }

                if (form.dataset.confirmed === 'true') {
                    delete form.dataset.confirmed;
                    return;
                }

                event.preventDefault();
                event.stopImmediatePropagation();

                openConfirmDialog({
                    title: form.dataset.confirmTitle,
                    message: form.dataset.confirmMessage,
                    buttonText: form.dataset.confirmButton,
                    icon: form.dataset.confirmIcon,
                    onConfirm: () => {
                        form.dataset.confirmed = 'true';
                        if (typeof form.requestSubmit === 'function') {
                            form.requestSubmit();
                        } else {
                            form.submit();
                        }
                    },
                });
            },
            true
        );

        acceptBtn?.addEventListener('click', () => {
            if (!pendingCallback) {
                return;
            }

            const action = pendingCallback;
            closeConfirmModal();
            action();
        });

        cancelBtn?.addEventListener('click', closeConfirmModal);
        backdropEl?.addEventListener('click', closeConfirmModal);

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !confirmModal.classList.contains('hidden')) {
                closeConfirmModal();
            }
        });
    }

    initVisitWorkspace({
        csrfToken,
        compressImageFile,
        allowedImageTypes,
        maxImageBytes,
        openConfirmDialog,
    });

    // Preferências individuais sem reload (Favorito / Não voltaria — RN-011)
    document.querySelectorAll('[data-preference-group]').forEach((groupEl) => {
        const endpoint = groupEl.dataset.preferenceUrl;
        const favBtn = groupEl.querySelector('[data-preference-toggle="favorite"]');
        const noReturnBtn = groupEl.querySelector('[data-preference-toggle="would_not_return"]');

        if (!endpoint || !favBtn || !noReturnBtn) {
            return;
        }

        const applyPreferenceVisuals = (isFavorite, isWouldNotReturn) => {
            favBtn.setAttribute('aria-pressed', isFavorite ? 'true' : 'false');
            favBtn.classList.toggle('bg-primary-fixed', isFavorite);
            favBtn.classList.toggle('text-primary', isFavorite);
            favBtn.classList.toggle('border-primary/40', isFavorite);
            favBtn.classList.toggle('font-semibold', isFavorite);
            favBtn.classList.toggle('bg-surface-container-lowest', !isFavorite);
            favBtn.classList.toggle('text-on-surface-variant', !isFavorite);
            favBtn.classList.toggle('border-outline-variant/70', !isFavorite);
            favBtn.classList.toggle('hover:border-primary/50', !isFavorite);
            favBtn.classList.toggle('hover:text-primary', !isFavorite);
            favBtn.classList.toggle('font-medium', !isFavorite);

            const favIcon = favBtn.querySelector('[data-preference-icon]');
            if (favIcon) {
                favIcon.style.fontVariationSettings = `'FILL' ${isFavorite ? 1 : 0}`;
            }

            noReturnBtn.setAttribute('aria-pressed', isWouldNotReturn ? 'true' : 'false');
            noReturnBtn.classList.toggle('bg-error-container', isWouldNotReturn);
            noReturnBtn.classList.toggle('text-on-error-container', isWouldNotReturn);
            noReturnBtn.classList.toggle('border-error/40', isWouldNotReturn);
            noReturnBtn.classList.toggle('font-semibold', isWouldNotReturn);
            noReturnBtn.classList.toggle('bg-surface-container-lowest', !isWouldNotReturn);
            noReturnBtn.classList.toggle('text-on-surface-variant', !isWouldNotReturn);
            noReturnBtn.classList.toggle('border-outline-variant/70', !isWouldNotReturn);
            noReturnBtn.classList.toggle('hover:border-error/50', !isWouldNotReturn);
            noReturnBtn.classList.toggle('hover:text-error', !isWouldNotReturn);
            noReturnBtn.classList.toggle('font-medium', !isWouldNotReturn);

            const noReturnIcon = noReturnBtn.querySelector('[data-preference-icon]');
            if (noReturnIcon) {
                noReturnIcon.style.fontVariationSettings = `'FILL' ${isWouldNotReturn ? 1 : 0}`;
            }
        };

        let isUpdatingPreference = false;

        [favBtn, noReturnBtn].forEach((button) => {
            button.closest('form')?.addEventListener('submit', async (event) => {
                event.preventDefault();

                if (isUpdatingPreference) {
                    return;
                }

                isUpdatingPreference = true;
                const preference = button.dataset.preferenceToggle;

                try {
                    const response = await fetch(endpoint, {
                        method: 'PUT',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ preference }),
                        credentials: 'same-origin',
                    });

                    if (response.ok) {
                        const payload = await response.json();
                        applyPreferenceVisuals(Boolean(payload.favorite), Boolean(payload.would_not_return));
                    }
                } finally {
                    isUpdatingPreference = false;
                }
            });
        });
    });
});
