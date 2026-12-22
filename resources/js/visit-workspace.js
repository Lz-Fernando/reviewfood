/**
 * Controlador dinâmico sem reload da Tela Única de Visita (TEL-06 — Seção 10.2 / ADR-016).
 * Opera exclusivamente sobre rotas web autenticadas por sessão + X-CSRF-TOKEN.
 */
export function initVisitWorkspace({
    csrfToken,
    compressImageFile,
    allowedImageTypes,
    maxImageBytes,
    openConfirmDialog,
}) {
    const workspace = document.querySelector('[data-visit-workspace]');
    if (!workspace) {
        return;
    }

    const canEdit = workspace.dataset.canEdit === 'true';
    const initialStateEl = document.getElementById('visit-initial-state');
    let state = {
        summary: {
            has_items: false,
            participants_count: 2,
            formatted_total: 'Não informado',
            formatted_per_person: 'Não informado',
            items: [],
        },
        photos: [],
        selectedTagIds: [],
        groupTags: [],
    };

    if (initialStateEl?.textContent) {
        try {
            state = { ...state, ...JSON.parse(initialStateEl.textContent) };
        } catch {
            // Mantém estado padrão caso o JSON inicial esteja ausente
        }
    }

    const defaultBorder = ['border-outline-variant', 'focus:border-primary', 'focus:ring-primary'];
    const errorBorder = ['border-error', 'focus:border-error', 'focus:ring-error'];

    const setFieldError = (container, input, errorKey, message) => {
        if (input) {
            input.classList.remove(...defaultBorder);
            input.classList.add(...errorBorder);
            input.setAttribute('aria-invalid', 'true');
        }
        const errEl = container.querySelector(`[data-field-error="${CSS.escape(errorKey)}"]`);
        if (errEl) {
            errEl.textContent = message;
            errEl.classList.remove('hidden');
        }
    };

    const clearFieldError = (container, input, errorKey) => {
        if (input) {
            input.classList.remove(...errorBorder);
            input.classList.add(...defaultBorder);
            input.removeAttribute('aria-invalid');
        }
        const errEl = container.querySelector(`[data-field-error="${CSS.escape(errorKey)}"]`);
        if (errEl) {
            errEl.textContent = '';
            errEl.classList.add('hidden');
        }
    };

    const escapeHtml = (unsafe) =>
        String(unsafe ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');

    const parseDecimalInput = (rawValue) => {
        const cleaned = String(rawValue ?? '').trim().replace(/R\$\s*/gi, '').replace(/\s+/g, '');
        if (cleaned === '') {
            return Number.NaN;
        }
        let normalized = cleaned;
        if (normalized.includes(',') && normalized.includes('.')) {
            normalized = normalized.replaceAll('.', '').replace(',', '.');
        } else if (normalized.includes(',')) {
            normalized = normalized.replace(',', '.');
        }
        return Number(normalized);
    };

    // =========================================================================
    // 1. Atualização de data da visita sem recarregar (PATCH /visits/{visit})
    // =========================================================================
    const dateForm = workspace.querySelector('[data-visit-date-form]');
    if (dateForm && canEdit) {
        const dateInput = dateForm.querySelector('input[name="visit_date"]');
        const dateFeedback = dateForm.querySelector('[data-date-feedback]');
        const headerBadges = document.querySelectorAll('[data-visit-date-badge]');

        dateInput?.addEventListener('input', () => {
            clearFieldError(dateForm, dateInput, 'visit_date');
            dateFeedback?.classList.add('hidden');
        });

        dateForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearFieldError(dateForm, dateInput, 'visit_date');
            dateFeedback?.classList.add('hidden');

            const value = dateInput?.value?.trim() ?? '';
            const maxDate = dateInput?.getAttribute('max') ?? '';

            if (!value) {
                setFieldError(dateForm, dateInput, 'visit_date', 'O campo data da visita é obrigatório.');
                dateInput?.focus();
                return;
            }

            if (maxDate && value > maxDate) {
                setFieldError(dateForm, dateInput, 'visit_date', 'A data da visita não pode ser uma data futura.');
                dateInput?.focus();
                return;
            }

            const submitBtn = dateForm.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-70');
            }

            try {
                const response = await fetch(dateForm.action, {
                    method: 'PATCH',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ visit_date: value }),
                    credentials: 'same-origin',
                });

                const payload = await response.json().catch(() => null);

                if (response.status === 422 && payload?.errors?.visit_date) {
                    setFieldError(dateForm, dateInput, 'visit_date', payload.errors.visit_date[0]);
                    dateInput?.focus();
                    return;
                }

                if (response.ok && payload) {
                    headerBadges.forEach((el) => {
                        el.textContent = payload.formatted_date;
                    });
                    if (dateFeedback) {
                        dateFeedback.textContent = 'Data atualizada!';
                        dateFeedback.classList.remove('hidden');
                    }
                }
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('opacity-70');
                }
            }
        });
    }

    // =========================================================================
    // 2. Tags dinâmicas (alternar e criar nova tag sem reload — PUT /visits/{visit}/tags)
    // =========================================================================
    const tagsSection = workspace.querySelector('[data-visit-tags-section]');
    if (tagsSection) {
        const syncUrl = tagsSection.dataset.syncUrl;
        const tagsListEl = tagsSection.querySelector('[data-visit-tags-list]');
        const newTagForm = tagsSection.querySelector('[data-visit-new-tag-form]');
        const newTagInput = newTagForm?.querySelector('input[name="new_tag_name"]');
        let isSyncingTags = false;

        const renderTags = () => {
            if (!tagsListEl) {
                return;
            }

            if (!state.groupTags || state.groupTags.length === 0) {
                tagsListEl.innerHTML = `
                    <p class="text-xs text-on-surface-variant">
                        Nenhuma tag cadastrada ainda no grupo. Crie a primeira abaixo para marcar ocasiões especiais.
                    </p>
                `;
                return;
            }

            tagsListEl.innerHTML = state.groupTags
                .map((tag) => {
                    const isSelected = state.selectedTagIds.includes(tag.id);
                    if (!canEdit) {
                        if (!isSelected) {
                            return '';
                        }
                        return `
                            <span class="px-3 py-1.5 rounded-full bg-primary-fixed/60 text-primary text-xs font-semibold inline-flex items-center gap-1">
                                <span class="material-symbols-outlined text-[15px]">sell</span>
                                ${escapeHtml(tag.name)}
                            </span>
                        `;
                    }

                    const btnClasses = isSelected
                        ? 'bg-primary text-on-primary border-primary font-semibold'
                        : 'bg-surface-container-low text-on-surface-variant border-outline-variant/80 hover:border-primary/60 hover:text-primary font-medium';

                    const iconName = isSelected ? 'check' : 'add';

                    return `
                        <button
                            type="button"
                            data-tag-chip="${escapeHtml(tag.id)}"
                            aria-pressed="${isSelected ? 'true' : 'false'}"
                            class="min-h-[38px] px-3.5 py-1.5 rounded-full border text-xs transition-colors inline-flex items-center gap-1.5 cursor-pointer ${btnClasses}"
                        >
                            <span class="material-symbols-outlined text-[15px]">${iconName}</span>
                            <span>${escapeHtml(tag.name)}</span>
                        </button>
                    `;
                })
                .join('');
        };

        const syncTagsRequest = async (nextSelectedIds, newTagName = null) => {
            if (!syncUrl || isSyncingTags || !canEdit) {
                return false;
            }

            isSyncingTags = true;

            try {
                const response = await fetch(syncUrl, {
                    method: 'PUT',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        tag_ids: nextSelectedIds,
                        new_tag_name: newTagName,
                    }),
                    credentials: 'same-origin',
                });

                const payload = await response.json().catch(() => null);

                if (response.status === 422 && payload?.errors) {
                    const msg =
                        payload.errors.new_tag_name?.[0] ||
                        payload.errors.tag_ids?.[0] ||
                        Object.values(payload.errors)[0]?.[0] ||
                        'Não foi possível atualizar as tags.';
                    if (newTagForm && newTagInput) {
                        setFieldError(newTagForm, newTagInput, 'new_tag_name', msg);
                    }
                    return false;
                }

                if (response.ok && payload) {
                    state.selectedTagIds = payload.selected_tag_ids || [];
                    state.groupTags = payload.group_tags || [];
                    renderTags();
                    return true;
                }
            } finally {
                isSyncingTags = false;
            }

            return false;
        };

        tagsListEl?.addEventListener('click', (event) => {
            const chip = event.target.closest('[data-tag-chip]');
            if (!chip || !canEdit) {
                return;
            }

            const tagId = chip.dataset.tagChip;
            const exists = state.selectedTagIds.includes(tagId);
            const nextIds = exists
                ? state.selectedTagIds.filter((id) => id !== tagId)
                : [...state.selectedTagIds, tagId];

            syncTagsRequest(nextIds, null);
        });

        if (newTagForm && canEdit) {
            newTagInput?.addEventListener('input', () => {
                clearFieldError(newTagForm, newTagInput, 'new_tag_name');
            });

            newTagForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                clearFieldError(newTagForm, newTagInput, 'new_tag_name');

                const name = newTagInput?.value?.trim() ?? '';
                if (!name) {
                    setFieldError(newTagForm, newTagInput, 'new_tag_name', 'Informe o nome da tag para criar.');
                    newTagInput?.focus();
                    return;
                }

                if (name.length > 80) {
                    setFieldError(newTagForm, newTagInput, 'new_tag_name', 'A tag não pode ter mais de 80 caracteres.');
                    newTagInput?.focus();
                    return;
                }

                const ok = await syncTagsRequest(state.selectedTagIds, name);
                if (ok && newTagInput) {
                    newTagInput.value = '';
                }
            });
        }

        renderTags();
    }

    // =========================================================================
    // 3. Itens financeiros e cálculo imediato de subtotais/totais (CT-005 / RN-023)
    // =========================================================================
    const itemsSection = workspace.querySelector('[data-visit-items-section]');
    if (itemsSection) {
        const totalEl = itemsSection.querySelector('[data-visit-total]');
        const perPersonEl = itemsSection.querySelector('[data-visit-per-person]');
        const itemsListEl = itemsSection.querySelector('[data-visit-items-list]');
        const addItemForm = itemsSection.querySelector('[data-visit-add-item-form]');

        const renderSummaryAndItems = () => {
            if (totalEl) {
                totalEl.textContent = state.summary.formatted_total;
            }
            if (perPersonEl) {
                perPersonEl.textContent = state.summary.formatted_per_person;
            }
            if (!itemsListEl) {
                return;
            }

            if (!state.summary.items || state.summary.items.length === 0) {
                itemsListEl.innerHTML = `
                    <div class="rounded-xl bg-surface-container-low/70 border border-dashed border-outline-variant/60 px-4 py-5 text-center">
                        <p class="text-sm text-on-surface-variant">
                            Nenhum item lançado nesta visita. Os itens são opcionais — quando não informados, o ticket permanece como <strong>Não informado</strong>.
                        </p>
                    </div>
                `;
                return;
            }

            itemsListEl.innerHTML = `
                <ul class="divide-y divide-outline-variant/30">
                    ${state.summary.items
                        .map((item) => {
                            const formattedPriceInput = Number(item.unit_price).toFixed(2).replace('.', ',');
                            const actionsHtml = canEdit
                                ? `
                                    <div class="flex items-center gap-1 shrink-0">
                                        <button
                                            type="button"
                                            data-edit-item-btn="${escapeHtml(item.id)}"
                                            aria-label="Editar item ${escapeHtml(item.name)}"
                                            title="Editar item"
                                            class="min-h-[40px] min-w-[40px] rounded-lg text-on-surface-variant hover:text-primary hover:bg-surface-container-low transition-colors inline-flex items-center justify-center cursor-pointer"
                                        >
                                            <span class="material-symbols-outlined text-[20px]">edit</span>
                                        </button>
                                        <button
                                            type="button"
                                            data-delete-item-btn="${escapeHtml(item.id)}"
                                            data-delete-url="${escapeHtml(item.delete_url)}"
                                            data-item-name="${escapeHtml(item.name)}"
                                            aria-label="Remover item ${escapeHtml(item.name)}"
                                            title="Remover item"
                                            class="min-h-[40px] min-w-[40px] rounded-lg text-error hover:bg-error-container/50 transition-colors inline-flex items-center justify-center cursor-pointer"
                                        >
                                            <span class="material-symbols-outlined text-[20px]">delete</span>
                                        </button>
                                    </div>
                                `
                                : '';

                            const editPanelHtml = canEdit
                                ? `
                                    <div data-item-edit-panel="${escapeHtml(item.id)}" class="hidden mt-3 pt-3 border-t border-outline-variant/25">
                                        <form data-update-item-form="${escapeHtml(item.id)}" action="${escapeHtml(item.update_url)}" novalidate autocomplete="off" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-start">
                                            <div class="sm:col-span-6">
                                                <label class="block text-[11px] font-medium text-on-surface-variant mb-1">Nome do item</label>
                                                <input type="text" name="name" maxlength="180" autocomplete="off" value="${escapeHtml(item.name)}" class="w-full min-h-[40px] bg-surface-container-lowest border border-outline-variant rounded-lg px-3 py-1.5 text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary" />
                                                <p data-field-error="name" class="mt-1 text-xs text-error hidden" role="alert"></p>
                                            </div>
                                            <div class="sm:col-span-2">
                                                <label class="block text-[11px] font-medium text-on-surface-variant mb-1">Qtd.</label>
                                                <input type="number" name="quantity" min="1" max="999" autocomplete="off" value="${escapeHtml(item.quantity)}" class="w-full min-h-[40px] bg-surface-container-lowest border border-outline-variant rounded-lg px-3 py-1.5 text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary" />
                                                <p data-field-error="quantity" class="mt-1 text-xs text-error hidden" role="alert"></p>
                                            </div>
                                            <div class="sm:col-span-4">
                                                <label class="block text-[11px] font-medium text-on-surface-variant mb-1">Valor unit. (R$)</label>
                                                <input type="text" inputmode="decimal" name="unit_price" autocomplete="off" value="${escapeHtml(formattedPriceInput)}" class="w-full min-h-[40px] bg-surface-container-lowest border border-outline-variant rounded-lg px-3 py-1.5 text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary" />
                                                <p data-field-error="unit_price" class="mt-1 text-xs text-error hidden" role="alert"></p>
                                            </div>
                                            <div class="sm:col-span-12 flex justify-end gap-2 pt-1">
                                                <button type="button" data-cancel-item-edit="${escapeHtml(item.id)}" class="min-h-[38px] px-3.5 py-1.5 rounded-lg bg-surface-container text-on-surface text-xs font-semibold hover:bg-surface-container-high transition-colors cursor-pointer">
                                                    Cancelar
                                                </button>
                                                <button type="submit" class="min-h-[38px] px-4 py-1.5 rounded-lg bg-primary text-on-primary text-xs font-semibold hover:bg-primary-container transition-colors cursor-pointer">
                                                    Salvar
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                `
                                : '';

                            return `
                                <li class="py-3.5 first:pt-0 last:pb-0">
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-sm font-semibold text-on-surface truncate">${escapeHtml(item.name)}</p>
                                            <p class="text-xs text-on-surface-variant mt-0.5">
                                                ${escapeHtml(item.quantity)} × ${escapeHtml(item.formatted_unit_price)}
                                            </p>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <span class="text-sm font-bold text-primary whitespace-nowrap">
                                                ${escapeHtml(item.formatted_subtotal)}
                                            </span>
                                            ${actionsHtml}
                                        </div>
                                    </div>
                                    ${editPanelHtml}
                                </li>
                            `;
                        })
                        .join('')}
                </ul>
            `;
        };

        const validateItemForm = (formEl) => {
            const nameInput = formEl.querySelector('input[name="name"]');
            const qtyInput = formEl.querySelector('input[name="quantity"]');
            const priceInput = formEl.querySelector('input[name="unit_price"]');

            clearFieldError(formEl, nameInput, 'name');
            clearFieldError(formEl, qtyInput, 'quantity');
            clearFieldError(formEl, priceInput, 'unit_price');

            let valid = true;
            const name = nameInput?.value?.trim() ?? '';
            const qty = Number(qtyInput?.value);
            const price = parseDecimalInput(priceInput?.value);

            if (!name) {
                setFieldError(formEl, nameInput, 'name', 'Informe o nome do item.');
                valid = false;
            }

            if (!Number.isInteger(qty) || qty < 1) {
                setFieldError(formEl, qtyInput, 'quantity', 'A quantidade deve ser pelo menos 1.');
                valid = false;
            }

            if (Number.isNaN(price) || price < 0) {
                setFieldError(formEl, priceInput, 'unit_price', 'Informe um valor válido (ex.: 49,90).');
                valid = false;
            }

            return {
                valid,
                payload: {
                    name,
                    quantity: qty,
                    unit_price: priceInput?.value?.trim() ?? '',
                },
            };
        };

        if (addItemForm && canEdit) {
            ['name', 'quantity', 'unit_price'].forEach((fieldName) => {
                const input = addItemForm.querySelector(`input[name="${fieldName}"]`);
                input?.addEventListener('input', () => clearFieldError(addItemForm, input, fieldName));
            });

            addItemForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                const { valid, payload } = validateItemForm(addItemForm);
                if (!valid) {
                    return;
                }

                const submitBtn = addItemForm.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.classList.add('opacity-70');
                }

                try {
                    const response = await fetch(addItemForm.action, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify(payload),
                        credentials: 'same-origin',
                    });

                    const data = await response.json().catch(() => null);

                    if (response.status === 422 && data?.errors) {
                        Object.entries(data.errors).forEach(([field, msgs]) => {
                            const input = addItemForm.querySelector(`input[name="${CSS.escape(field)}"]`);
                            setFieldError(addItemForm, input, field, msgs[0]);
                        });
                        return;
                    }

                    if (response.ok && data?.summary) {
                        state.summary = data.summary;
                        addItemForm.reset();
                        const qtyInput = addItemForm.querySelector('input[name="quantity"]');
                        if (qtyInput) {
                            qtyInput.value = '1';
                        }
                        renderSummaryAndItems();
                    }
                } finally {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.classList.remove('opacity-70');
                    }
                }
            });
        }

        itemsListEl?.addEventListener('click', (event) => {
            if (!canEdit) {
                return;
            }

            const editBtn = event.target.closest('[data-edit-item-btn]');
            if (editBtn) {
                const itemId = editBtn.dataset.editItemBtn;
                const panel = itemsListEl.querySelector(`[data-item-edit-panel="${CSS.escape(itemId)}"]`);
                panel?.classList.toggle('hidden');
                return;
            }

            const cancelBtn = event.target.closest('[data-cancel-item-edit]');
            if (cancelBtn) {
                renderSummaryAndItems();
                return;
            }

            const deleteBtn = event.target.closest('[data-delete-item-btn]');
            if (deleteBtn) {
                const deleteUrl = deleteBtn.dataset.deleteUrl;
                const itemName = deleteBtn.dataset.itemName || 'este item';

                openConfirmDialog({
                    title: 'Remover item',
                    message: `Deseja remover «${itemName}» desta visita?`,
                    buttonText: 'Remover',
                    icon: 'delete',
                    onConfirm: async () => {
                        const response = await fetch(deleteUrl, {
                            method: 'DELETE',
                            headers: {
                                Accept: 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            credentials: 'same-origin',
                        });

                        const data = await response.json().catch(() => null);
                        if (response.ok && data?.summary) {
                            state.summary = data.summary;
                            renderSummaryAndItems();
                        }
                    },
                });
            }
        });

        itemsListEl?.addEventListener('submit', async (event) => {
            const updateForm = event.target.closest('[data-update-item-form]');
            if (!updateForm || !canEdit) {
                return;
            }

            event.preventDefault();
            const { valid, payload } = validateItemForm(updateForm);
            if (!valid) {
                return;
            }

            const response = await fetch(updateForm.action, {
                method: 'PATCH',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
                credentials: 'same-origin',
            });

            const data = await response.json().catch(() => null);

            if (response.status === 422 && data?.errors) {
                Object.entries(data.errors).forEach(([field, msgs]) => {
                    const input = updateForm.querySelector(`input[name="${CSS.escape(field)}"]`);
                    setFieldError(updateForm, input, field, msgs[0]);
                });
                return;
            }

            if (response.ok && data?.summary) {
                state.summary = data.summary;
                renderSummaryAndItems();
            }
        });

        renderSummaryAndItems();
    }

    // =========================================================================
    // 4. Galeria e Upload Múltiplo de Fotos com Compressão <canvas> (RNF-PER-003)
    // =========================================================================
    const photosSection = workspace.querySelector('[data-visit-photos-section]');
    if (photosSection) {
        const uploadUrl = photosSection.dataset.uploadUrl;
        const photoInput = photosSection.querySelector('[data-visit-photo-input]');
        const uploadStatusEl = photosSection.querySelector('[data-photo-upload-status]');
        const photosGridEl = photosSection.querySelector('[data-visit-photos-grid]');
        const photosCountEl = photosSection.querySelector('[data-visit-photos-count]');

        const renderPhotos = () => {
            if (photosCountEl) {
                photosCountEl.textContent = `${state.photos.length} ${state.photos.length === 1 ? 'foto' : 'fotos'}`;
            }

            if (!photosGridEl) {
                return;
            }

            if (!state.photos || state.photos.length === 0) {
                photosGridEl.innerHTML = `
                    <div class="col-span-full rounded-xl bg-surface-container-low/70 border border-dashed border-outline-variant/60 px-4 py-6 text-center">
                        <span class="material-symbols-outlined text-outline text-[32px] mb-1">photo_library</span>
                        <p class="text-sm text-on-surface-variant">
                            Nenhuma foto adicionada ainda nesta visita.
                        </p>
                    </div>
                `;
                return;
            }

            photosGridEl.innerHTML = state.photos
                .map((photo) => {
                    const deleteBtnHtml = canEdit
                        ? `
                            <button
                                type="button"
                                data-delete-photo-btn="${escapeHtml(photo.id)}"
                                data-delete-url="${escapeHtml(photo.delete_url)}"
                                aria-label="Remover foto"
                                title="Remover foto"
                                class="absolute top-2 right-2 w-9 h-9 rounded-full bg-inverse-surface/80 text-inverse-on-surface backdrop-blur-sm hover:bg-error transition-colors inline-flex items-center justify-center cursor-pointer"
                            >
                                <span class="material-symbols-outlined text-[18px]">delete</span>
                            </button>
                        `
                        : '';

                    return `
                        <figure class="relative rounded-2xl overflow-hidden bg-surface-container aspect-square border border-outline-variant/30 group">
                            <img
                                src="${escapeHtml(photo.url)}"
                                alt="Foto da visita enviada por ${escapeHtml(photo.uploader_name)}"
                                loading="lazy"
                                class="w-full h-full object-cover"
                            />
                            <figcaption class="absolute inset-x-0 bottom-0 px-3 py-2 bg-gradient-to-t from-black/75 via-black/35 to-transparent text-[11px] text-white font-medium truncate">
                                Por ${escapeHtml(photo.uploader_name)}
                            </figcaption>
                            ${deleteBtnHtml}
                        </figure>
                    `;
                })
                .join('');
        };

        photoInput?.addEventListener('change', async () => {
            if (!canEdit || !uploadUrl) {
                return;
            }

            clearFieldError(photosSection, null, 'photos');
            const selectedFiles = Array.from(photoInput.files || []);
            photoInput.value = '';

            if (selectedFiles.length === 0) {
                return;
            }

            if (selectedFiles.length > 10) {
                setFieldError(photosSection, null, 'photos', 'Selecione no máximo 10 fotos por envio.');
                return;
            }

            for (const rawFile of selectedFiles) {
                if (!allowedImageTypes.includes(rawFile.type)) {
                    setFieldError(photosSection, null, 'photos', 'Envie apenas imagens nos formatos JPEG, PNG ou WebP.');
                    return;
                }
            }

            if (uploadStatusEl) {
                uploadStatusEl.textContent = `Otimizando e enviando ${selectedFiles.length} foto(s)...`;
                uploadStatusEl.classList.remove('hidden');
            }

            try {
                const formData = new FormData();

                for (const rawFile of selectedFiles) {
                    const optimized = await compressImageFile(rawFile);
                    if (optimized.size > maxImageBytes) {
                        setFieldError(photosSection, null, 'photos', 'Uma das fotos ultrapassa o limite máximo de 5 MB.');
                        return;
                    }
                    formData.append('photos[]', optimized, optimized.name);
                }

                const response = await fetch(uploadUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: formData,
                    credentials: 'same-origin',
                });

                const payload = await response.json().catch(() => null);

                if (response.status === 422 && payload?.errors) {
                    const firstMsg = Object.values(payload.errors)[0]?.[0] || 'Falha ao validar as fotos enviadas.';
                    setFieldError(photosSection, null, 'photos', firstMsg);
                    return;
                }

                if (response.ok && payload?.photos) {
                    state.photos = [...state.photos, ...payload.photos];
                    renderPhotos();
                }
            } catch (error) {
                setFieldError(
                    photosSection,
                    null,
                    'photos',
                    error instanceof Error ? error.message : 'Não foi possível enviar as fotos no momento.'
                );
            } finally {
                uploadStatusEl?.classList.add('hidden');
            }
        });

        photosGridEl?.addEventListener('click', (event) => {
            if (!canEdit) {
                return;
            }

            const deleteBtn = event.target.closest('[data-delete-photo-btn]');
            if (!deleteBtn) {
                return;
            }

            const photoId = deleteBtn.dataset.deletePhotoBtn;
            const deleteUrl = deleteBtn.dataset.deleteUrl;

            openConfirmDialog({
                title: 'Remover foto',
                message: 'Deseja remover permanentemente esta foto da visita?',
                buttonText: 'Remover',
                icon: 'delete',
                onConfirm: async () => {
                    const response = await fetch(deleteUrl, {
                        method: 'DELETE',
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        credentials: 'same-origin',
                    });

                    if (response.ok) {
                        state.photos = state.photos.filter((p) => p.id !== photoId);
                        renderPhotos();
                    }
                },
            });
        });

        renderPhotos();
    }
}
