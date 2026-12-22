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
        reviewState: null,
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

    // =========================================================================
    // 5. Avaliações Secretas do Casal e Revelação Simultânea (TEL-07 — Fase 4)
    // =========================================================================
    const reviewSection = workspace.querySelector('[data-visit-review-section]');
    if (reviewSection && state.reviewState) {
        const reviewContainer = reviewSection.querySelector('[data-visit-review-container]');

        const criteriaMeta = [
            { key: 'food', label: 'Comida', hint: 'Sabor, preparo, temperatura e apresentação' },
            { key: 'environment', label: 'Ambiente', hint: 'Conforto, decoração, acústica e atmosfera' },
            { key: 'service', label: 'Atendimento', hint: 'Cordialidade, atenção e tempo de serviço' },
            {
                key: 'value_for_money',
                label: 'Custo-benefício',
                hint: '10 = excelente relação entre preço e experiência (não significa preço alto)',
            },
        ];

        let isEditingCompleted = false;
        let isSubmittingReview = false;
        let inlineFeedbackMsg = '';

        const buildDraftFromMyReview = () => {
            const my = state.reviewState?.my_review ?? {};
            return {
                food: my.food !== null && my.food !== undefined ? Number(my.food) : null,
                environment: my.environment !== null && my.environment !== undefined ? Number(my.environment) : null,
                service: my.service !== null && my.service !== undefined ? Number(my.service) : null,
                value_for_money:
                    my.value_for_money !== null && my.value_for_money !== undefined ? Number(my.value_for_money) : null,
                comment: my.comment ?? '',
            };
        };

        let draft = buildDraftFromMyReview();

        const computeDraftAverageFormatted = () => {
            const scores = criteriaMeta.map((c) => draft[c.key]).filter((v) => Number.isInteger(v));
            if (scores.length === 0) {
                return null;
            }
            const avg = scores.reduce((acc, n) => acc + n, 0) / scores.length;
            return avg.toFixed(1).replace('.', ',');
        };

        const renderIndividualCard = (title, reviewObj, showEditBtn = false) => {
            const rowsHtml = criteriaMeta
                .map((criterion) => {
                    const score = Number(reviewObj[criterion.key] ?? 0);
                    const pct = Math.min(100, Math.max(0, score * 10));
                    return `
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="text-secondary">${escapeHtml(criterion.label)}</span>
                                <span class="font-bold text-on-surface">${escapeHtml(score)}/10</span>
                            </div>
                            <div class="w-full h-1.5 bg-surface-variant rounded-full overflow-hidden">
                                <div class="h-full bg-primary rounded-full" style="width: ${pct}%;"></div>
                            </div>
                        </div>
                    `;
                })
                .join('');

            const commentHtml = reviewObj.comment
                ? `<p class="mt-4 pt-3.5 border-t border-outline-variant/30 text-sm text-on-surface whitespace-pre-line leading-relaxed">${escapeHtml(reviewObj.comment)}</p>`
                : `<p class="mt-4 pt-3.5 border-t border-outline-variant/30 text-xs italic text-outline">Sem comentário registrado.</p>`;

            const editButtonHtml = showEditBtn
                ? `
                    <button
                        type="button"
                        data-review-start-edit
                        aria-label="Editar minha avaliação"
                        title="Editar minha avaliação"
                        class="min-h-[38px] px-3 py-1.5 rounded-lg bg-surface-container-lowest border border-outline-variant/70 text-xs font-semibold text-on-surface hover:text-primary hover:border-primary/50 transition-colors inline-flex items-center gap-1.5 cursor-pointer"
                    >
                        <span class="material-symbols-outlined text-[16px] text-primary">edit</span>
                        <span>Editar</span>
                    </button>
                `
                : '';

            return `
                <article class="rounded-2xl bg-surface-container-low/70 border border-outline-variant/35 p-4 sm:p-5 flex flex-col">
                    <div class="flex items-center justify-between gap-2 mb-4">
                        <div>
                            <h3 class="font-display text-base sm:text-lg font-semibold text-on-surface">${escapeHtml(title)}</h3>
                            ${
                                reviewObj.formatted_average
                                    ? `<span class="inline-flex items-center gap-1 text-xs font-bold text-primary mt-0.5">
                                           <span class="material-symbols-outlined text-[15px]" style="font-variation-settings: 'FILL' 1;">star</span>
                                           Média ${escapeHtml(reviewObj.formatted_average)} / 10
                                       </span>`
                                    : ''
                            }
                        </div>
                        ${editButtonHtml}
                    </div>

                    <div class="space-y-3">
                        ${rowsHtml}
                    </div>

                    ${commentHtml}
                </article>
            `;
        };

        const renderReviewEditor = () => {
            const rs = state.reviewState;
            const partnerFirst = rs.partner?.first_name || 'Parceiro(a)';
            const isCompleted = rs.my_review?.status === 'COMPLETED';
            const partialAvg = computeDraftAverageFormatted();

            let topNoticeHtml = '';
            if (isEditingCompleted && rs.is_revealed) {
                topNoticeHtml = `
                    <div class="mb-5 rounded-xl bg-primary-fixed/40 border border-primary/20 px-4 py-3 text-xs sm:text-sm text-on-surface flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-primary text-[18px] mt-0.5 shrink-0">edit_note</span>
                        <span>Você está editando uma avaliação já revelada. Ao salvar, as médias serão recalculadas imediatamente sem reativar o sigilo.</span>
                    </div>
                `;
            } else if (isEditingCompleted && !rs.is_revealed) {
                topNoticeHtml = `
                    <div class="mb-5 rounded-xl bg-secondary-container/70 border border-outline-variant/60 px-4 py-3 text-xs sm:text-sm text-on-surface flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-primary text-[18px] mt-0.5 shrink-0">lock</span>
                        <span>Suas alterações continuarão em sigilo absoluto até que ${escapeHtml(partnerFirst)} também conclua a avaliação.</span>
                    </div>
                `;
            } else if (rs.partner?.has_completed) {
                topNoticeHtml = `
                    <div class="mb-5 rounded-xl bg-primary-fixed/55 border border-primary/30 px-4 py-3 text-xs sm:text-sm text-on-surface flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-primary text-[20px] mt-0.5 shrink-0">auto_awesome</span>
                        <span><strong>${escapeHtml(partnerFirst)}</strong> já concluiu a avaliação (conteúdo oculto)! Conclua a sua agora para revelar as duas simultaneamente.</span>
                    </div>
                `;
            } else {
                topNoticeHtml = `
                    <div class="mb-5 rounded-xl bg-surface-container-low border border-outline-variant/40 px-4 py-3 text-xs sm:text-sm text-on-surface-variant flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-primary text-[18px] mt-0.5 shrink-0">lock</span>
                        <span>Sigilo garantido: suas notas e seu comentário nunca são exibidos para ${escapeHtml(partnerFirst)} antes que ambos concluam.</span>
                    </div>
                `;
            }

            const criteriaBlocksHtml = criteriaMeta
                .map((criterion) => {
                    const currentVal = draft[criterion.key];
                    const scoreBadge = Number.isInteger(currentVal)
                        ? `<span data-criterion-badge="${criterion.key}" class="px-2.5 py-0.5 rounded-full bg-primary-fixed/60 text-primary text-xs font-bold">${currentVal} / 10</span>`
                        : `<span data-criterion-badge="${criterion.key}" class="px-2.5 py-0.5 rounded-full bg-surface-container text-outline text-xs font-medium">Selecione</span>`;

                    const buttonsHtml = Array.from({ length: 11 }, (_, num) => {
                        const isSelected = currentVal === num;
                        const activeCls = isSelected
                            ? 'bg-primary text-on-primary border-primary font-bold shadow-xs'
                            : 'bg-surface-container-lowest text-on-surface border-outline-variant/80 hover:border-primary/60 hover:text-primary font-medium';

                        return `
                            <button
                                type="button"
                                data-score-btn
                                data-criterion="${criterion.key}"
                                data-score="${num}"
                                aria-pressed="${isSelected ? 'true' : 'false'}"
                                class="min-h-[44px] rounded-lg border text-sm transition-colors flex items-center justify-center cursor-pointer ${activeCls}"
                            >
                                ${num}
                            </button>
                        `;
                    }).join('');

                    return `
                        <div data-criterion-box="${criterion.key}" class="rounded-xl bg-surface-container-low/60 border border-outline-variant/40 p-3.5 sm:p-4 transition-colors">
                            <div class="flex items-start justify-between gap-2 mb-1">
                                <div>
                                    <h3 class="text-sm font-semibold text-on-surface">${escapeHtml(criterion.label)}</h3>
                                    <p class="text-[11px] text-on-surface-variant">${escapeHtml(criterion.hint)}</p>
                                </div>
                                ${scoreBadge}
                            </div>

                            <div class="mt-3 grid grid-cols-6 sm:grid-cols-11 gap-1.5">
                                ${buttonsHtml}
                            </div>

                            <p data-review-error="${criterion.key}" class="mt-2 text-xs text-error hidden" role="alert"></p>
                        </div>
                    `;
                })
                .join('');

            const feedbackBannerHtml = inlineFeedbackMsg
                ? `<div role="status" class="mb-4 rounded-xl bg-primary-fixed/45 border border-primary/25 px-4 py-2.5 text-xs font-semibold text-on-primary-fixed">${escapeHtml(inlineFeedbackMsg)}</div>`
                : '';

            const buttonsFooterHtml = isCompleted
                ? `
                    <button
                        type="button"
                        data-review-cancel-edit
                        class="min-h-[44px] px-5 py-2.5 rounded-xl bg-surface-container text-on-surface text-xs sm:text-sm font-semibold hover:bg-surface-container-high transition-colors cursor-pointer"
                    >
                        Cancelar
                    </button>
                    <button
                        type="button"
                        data-review-complete
                        class="min-h-[44px] px-6 py-2.5 rounded-xl bg-primary text-on-primary text-xs sm:text-sm font-semibold hover:bg-primary-container transition-colors inline-flex items-center justify-center gap-2 cursor-pointer"
                    >
                        <span class="material-symbols-outlined text-[18px]">check</span>
                        Salvar alterações
                    </button>
                `
                : `
                    <button
                        type="button"
                        data-review-save-draft
                        class="min-h-[44px] px-5 py-2.5 rounded-xl bg-surface-container text-on-surface text-xs sm:text-sm font-semibold border border-outline-variant/80 hover:bg-surface-container-high transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer"
                    >
                        <span class="material-symbols-outlined text-[18px]">save</span>
                        Salvar rascunho
                    </button>
                    <button
                        type="button"
                        data-review-complete
                        class="min-h-[44px] px-6 py-2.5 rounded-xl bg-primary text-on-primary text-xs sm:text-sm font-semibold hover:bg-primary-container transition-colors inline-flex items-center justify-center gap-2 cursor-pointer"
                    >
                        <span class="material-symbols-outlined text-[18px]">lock</span>
                        Concluir avaliação
                    </button>
                `;

            return `
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <span class="w-10 h-10 rounded-full bg-primary-fixed text-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">${rs.is_revealed ? 'lock_open' : 'lock'}</span>
                        </span>
                        <div>
                            <h2 class="font-display text-lg sm:text-xl font-semibold text-on-surface">
                                Avaliações secretas do casal
                            </h2>
                            <p class="text-xs text-on-surface-variant">
                                ${
                                    rs.my_review?.status === 'DRAFT'
                                        ? 'Rascunho salvo — conclua para registrar sua nota final'
                                        : 'Avalie os 4 critérios de 0 a 10'
                                }
                            </p>
                        </div>
                    </div>

                    <span data-review-partial-avg class="px-3 py-1 rounded-full bg-surface-container text-xs font-semibold text-on-surface-variant ${partialAvg ? '' : 'hidden'}">
                        Sua média: ${partialAvg ?? ''} / 10
                    </span>
                </div>

                ${topNoticeHtml}
                ${feedbackBannerHtml}

                <div class="space-y-3.5">
                    ${criteriaBlocksHtml}

                    <div>
                        <label for="visit-review-comment" class="block text-xs font-medium text-on-surface-variant mb-1.5">
                            Seu comentário individual <span class="text-outline font-normal">(opcional)</span>
                        </label>
                        <textarea
                            id="visit-review-comment"
                            data-review-comment
                            rows="3"
                            maxlength="2000"
                            autocomplete="off"
                            placeholder="Conte o que achou dos pratos, do clima ou o que pediria novamente..."
                            class="w-full bg-surface-container-lowest border border-outline-variant rounded-xl px-4 py-2.5 text-sm text-on-surface placeholder:text-outline/70 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors resize-y"
                        >${escapeHtml(draft.comment)}</textarea>
                        <p data-review-error="comment" class="mt-1.5 text-xs text-error hidden" role="alert"></p>
                    </div>
                </div>

                <p data-review-error="review" class="mt-3 text-xs text-error hidden" role="alert"></p>

                <div class="mt-5 pt-4 border-t border-outline-variant/25 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                    ${buttonsFooterHtml}
                </div>
            `;
        };

        const renderReviewSection = () => {
            if (!reviewContainer || !state.reviewState) {
                return;
            }

            const rs = state.reviewState;
            const partnerFirst = rs.partner?.first_name || 'Parceiro(a)';

            // Visita histórica encerrada sem nunca ter sido revelada
            if (!rs.can_review && !rs.is_revealed) {
                reviewContainer.innerHTML = `
                    <div class="flex items-start gap-3">
                        <span class="w-10 h-10 rounded-full bg-surface-container text-secondary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">lock</span>
                        </span>
                        <div>
                            <h2 class="font-display text-lg font-semibold text-on-surface">Avaliações não reveladas</h2>
                            <p class="text-xs sm:text-sm text-on-surface-variant mt-1">
                                Esta visita pertence a um grupo encerrado no qual as duas avaliações não foram concluídas antes da desvinculação.
                            </p>
                        </div>
                    </div>
                `;
                return;
            }

            // Modo Editor: pendente/rascunho OU edição explícita
            if (rs.can_review && (rs.state === 'PENDING' || isEditingCompleted)) {
                reviewContainer.innerHTML = renderReviewEditor();
                return;
            }

            // Modo Aguardando Parceiro (RF-AVA-006 / RF-AVA-011)
            if (rs.state === 'WAITING_PARTNER') {
                reviewContainer.innerHTML = `
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                        <div class="flex items-center gap-2.5">
                            <span class="w-10 h-10 rounded-full bg-primary-fixed text-primary flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[20px]">hourglass_top</span>
                            </span>
                            <div>
                                <h2 class="font-display text-lg sm:text-xl font-semibold text-on-surface">
                                    Aguardando ${escapeHtml(partnerFirst)}
                                </h2>
                                <p class="text-xs text-on-surface-variant">
                                    Sua avaliação está concluída e guardada a sete chaves até ${escapeHtml(partnerFirst)} concluir.
                                </p>
                            </div>
                        </div>

                        <span class="px-3 py-1 rounded-full bg-secondary-container text-on-secondary-container text-xs font-semibold inline-flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px]">lock</span>
                            Sigilo ativo
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        ${renderIndividualCard('Minha avaliação', rs.my_review, rs.can_review)}

                        <article class="rounded-2xl bg-surface-container-low/40 border border-dashed border-outline-variant/70 p-6 flex flex-col items-center justify-center text-center">
                            <span class="w-12 h-12 rounded-full bg-surface-container text-outline flex items-center justify-center mb-3">
                                <span class="material-symbols-outlined text-[24px]">visibility_off</span>
                            </span>
                            <h3 class="font-display text-base font-semibold text-on-surface">
                                Avaliação de ${escapeHtml(partnerFirst)}
                            </h3>
                            <p class="text-xs text-on-surface-variant mt-1 max-w-xs leading-relaxed">
                                Ainda não concluída. Assim que ${escapeHtml(partnerFirst)} finalizar, as duas avaliações serão reveladas juntas aqui!
                            </p>
                        </article>
                    </div>
                `;
                return;
            }

            // Modo Revelada Simultaneamente (RF-AVA-008 / RF-AVA-009 / CT-007)
            if (rs.state === 'REVEALED' && rs.averages) {
                const criteriaPillsHtml = criteriaMeta
                    .map((criterion) => {
                        const avgObj = rs.averages.criteria?.[criterion.key];
                        return `
                            <div class="rounded-xl bg-surface-container-lowest/85 border border-outline-variant/35 px-3 py-2 text-center">
                                <span class="block text-[11px] text-secondary">${escapeHtml(criterion.label)}</span>
                                <span class="font-display text-base font-bold text-on-surface">${escapeHtml(avgObj?.formatted ?? '-')}</span>
                            </div>
                        `;
                    })
                    .join('');

                reviewContainer.innerHTML = `
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                        <div class="flex items-center gap-2.5">
                            <span class="w-10 h-10 rounded-full bg-primary-fixed text-primary flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[20px]">lock_open</span>
                            </span>
                            <div>
                                <h2 class="font-display text-lg sm:text-xl font-semibold text-on-surface">
                                    Avaliações reveladas!
                                </h2>
                                <p class="text-xs text-on-surface-variant">
                                    Notas e comentários individuais do casal para esta visita.
                                </p>
                            </div>
                        </div>

                        <span class="px-3.5 py-1.5 rounded-full bg-primary text-on-primary text-xs font-bold inline-flex items-center gap-1.5 shadow-xs">
                            <span class="material-symbols-outlined text-[15px]" style="font-variation-settings: 'FILL' 1;">star</span>
                            Média da visita: ${escapeHtml(rs.averages.formatted_overall)} / 10
                        </span>
                    </div>

                    <div class="mb-5 grid grid-cols-2 sm:grid-cols-4 gap-2.5 p-3.5 rounded-2xl bg-primary-fixed/35 border border-primary/15">
                        ${criteriaPillsHtml}
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        ${renderIndividualCard('Minha avaliação', rs.my_review, rs.can_review)}
                        ${
                            rs.partner
                                ? renderIndividualCard(`Avaliação de ${rs.partner.first_name}`, rs.partner, false)
                                : ''
                        }
                    </div>
                `;
            }
        };

        const clearCriterionError = (criterionKey) => {
            const box = reviewContainer?.querySelector(`[data-criterion-box="${CSS.escape(criterionKey)}"]`);
            box?.classList.remove('border-error');
            box?.classList.add('border-outline-variant/40');

            const err = reviewContainer?.querySelector(`[data-review-error="${CSS.escape(criterionKey)}"]`);
            if (err) {
                err.textContent = '';
                err.classList.add('hidden');
            }
        };

        const showCriterionError = (criterionKey, message) => {
            const box = reviewContainer?.querySelector(`[data-criterion-box="${CSS.escape(criterionKey)}"]`);
            box?.classList.remove('border-outline-variant/40');
            box?.classList.add('border-error');

            const err = reviewContainer?.querySelector(`[data-review-error="${CSS.escape(criterionKey)}"]`);
            if (err) {
                err.textContent = message;
                err.classList.remove('hidden');
            }
        };

        const submitReviewAction = async (mode) => {
            if (isSubmittingReview || !state.reviewState?.can_review) {
                return;
            }

            inlineFeedbackMsg = '';
            const commentEl = reviewContainer?.querySelector('[data-review-comment]');
            if (commentEl) {
                draft.comment = commentEl.value;
            }

            criteriaMeta.forEach((c) => clearCriterionError(c.key));
            const generalErr = reviewContainer?.querySelector('[data-review-error="review"]');
            generalErr?.classList.add('hidden');

            if (mode === 'complete') {
                let missingAny = false;
                criteriaMeta.forEach((c) => {
                    if (!Number.isInteger(draft[c.key])) {
                        showCriterionError(c.key, `Selecione uma nota de 0 a 10 para ${c.label}.`);
                        missingAny = true;
                    }
                });

                if (missingAny) {
                    return;
                }
            }

            isSubmittingReview = true;
            const url = mode === 'complete' ? state.reviewState.complete_url : state.reviewState.save_url;
            const httpMethod = mode === 'complete' ? 'POST' : 'PUT';

            try {
                const response = await fetch(url, {
                    method: httpMethod,
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        food: draft.food,
                        environment: draft.environment,
                        service: draft.service,
                        value_for_money: draft.value_for_money,
                        comment: draft.comment,
                    }),
                    credentials: 'same-origin',
                });

                const payload = await response.json().catch(() => null);

                if (response.status === 422 && payload?.errors) {
                    Object.entries(payload.errors).forEach(([field, messages]) => {
                        const msg = Array.isArray(messages) ? messages[0] : String(messages);
                        const errTarget = reviewContainer?.querySelector(`[data-review-error="${CSS.escape(field)}"]`);
                        if (errTarget) {
                            showCriterionError(field, msg);
                        } else if (generalErr) {
                            generalErr.textContent = msg;
                            generalErr.classList.remove('hidden');
                        }
                    });
                    return;
                }

                if (response.ok && payload?.review_state) {
                    state.reviewState = payload.review_state;
                    draft = buildDraftFromMyReview();

                    if (mode === 'complete') {
                        isEditingCompleted = false;
                    } else {
                        inlineFeedbackMsg = payload.message || 'Rascunho salvo com sigilo!';
                    }

                    renderReviewSection();
                }
            } finally {
                isSubmittingReview = false;
            }
        };

        reviewContainer?.addEventListener('click', (event) => {
            const scoreBtn = event.target.closest('[data-score-btn]');
            if (scoreBtn) {
                const criterion = scoreBtn.dataset.criterion;
                const score = Number(scoreBtn.dataset.score);
                if (!criterion || Number.isNaN(score)) {
                    return;
                }

                draft[criterion] = score;
                clearCriterionError(criterion);

                const commentEl = reviewContainer.querySelector('[data-review-comment]');
                if (commentEl) {
                    draft.comment = commentEl.value;
                }

                // Atualiza os botões apenas dentro do bloco clicado sem perder foco/scroll
                const box = reviewContainer.querySelector(`[data-criterion-box="${CSS.escape(criterion)}"]`);
                box?.querySelectorAll('[data-score-btn]').forEach((btn) => {
                    const isSelected = Number(btn.dataset.score) === score;
                    btn.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
                    btn.classList.toggle('bg-primary', isSelected);
                    btn.classList.toggle('text-on-primary', isSelected);
                    btn.classList.toggle('border-primary', isSelected);
                    btn.classList.toggle('font-bold', isSelected);
                    btn.classList.toggle('shadow-xs', isSelected);
                    btn.classList.toggle('bg-surface-container-lowest', !isSelected);
                    btn.classList.toggle('text-on-surface', !isSelected);
                    btn.classList.toggle('border-outline-variant/80', !isSelected);
                    btn.classList.toggle('hover:border-primary/60', !isSelected);
                    btn.classList.toggle('hover:text-primary', !isSelected);
                    btn.classList.toggle('font-medium', !isSelected);
                });

                const badge = box?.querySelector(`[data-criterion-badge="${CSS.escape(criterion)}"]`);
                if (badge) {
                    badge.textContent = `${score} / 10`;
                    badge.className = 'px-2.5 py-0.5 rounded-full bg-primary-fixed/60 text-primary text-xs font-bold';
                }

                const partialEl = reviewContainer.querySelector('[data-review-partial-avg]');
                const avgFormatted = computeDraftAverageFormatted();
                if (partialEl && avgFormatted) {
                    partialEl.textContent = `Sua média: ${avgFormatted} / 10`;
                    partialEl.classList.remove('hidden');
                }
                return;
            }

            if (event.target.closest('[data-review-save-draft]')) {
                submitReviewAction('save');
                return;
            }

            if (event.target.closest('[data-review-complete]')) {
                submitReviewAction('complete');
                return;
            }

            if (event.target.closest('[data-review-start-edit]')) {
                inlineFeedbackMsg = '';
                draft = buildDraftFromMyReview();
                isEditingCompleted = true;
                renderReviewSection();
                return;
            }

            if (event.target.closest('[data-review-cancel-edit]')) {
                inlineFeedbackMsg = '';
                draft = buildDraftFromMyReview();
                isEditingCompleted = false;
                renderReviewSection();
            }
        });

        renderReviewSection();
    }
}
