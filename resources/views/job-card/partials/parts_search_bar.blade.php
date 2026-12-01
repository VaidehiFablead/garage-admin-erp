<div class="col-12 mb-3">
    <div class="position-relative" id="partsSearchWrapper">
        <div class="d-flex flex-wrap align-items-center gap-2"
            style="border: 1.5px dashed #cbd5e1; border-radius: 8px; padding: 10px 14px; background: #fff;">
            <button type="button" id="btnFocusPartsSearch"
                class="btn btn-sm d-flex align-items-center justify-content-center"
                title="Search Items"
                style="width: 34px; height: 34px; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; color: #475569;">
                <i class="fas fa-plus"></i>
            </button>

            <div class="position-relative flex-grow-1" style="min-width: 180px; max-width: 320px;">
                <input type="text" id="partsSearchInput" class="form-control form-control-sm pe-4"
                    placeholder="Search Items..." autocomplete="off"
                    style="height: 34px; border-radius: 6px; border: 1px solid #cbd5e1;">
                <button type="button" id="btnClearPartsSearch" class="btn btn-sm p-0 d-none position-absolute top-50 end-0 translate-middle-y me-2"
                    style="color: #94a3b8; font-size: 14px; line-height: 1;" title="Clear">
                    &times;
                </button>
            </div>

            <button type="button" id="btnOpenCreatePartsModal" class="btn btn-sm btn-submit"
                style="height: 34px; border-radius: 6px; font-weight: 600;">
                <i class="fas fa-plus me-1"></i> Create Item
            </button>
        </div>

        {{-- Floating Dropdown --}}
        <div id="partsSearchDropdown" class="d-none position-absolute start-0 mt-1 w-100"
            style="max-width: 460px; z-index: 1060; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 12px 28px rgba(15, 23, 42, 0.14);">
            <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom"
                style="background: #f8fafc; border-radius: 8px 8px 0 0;">
                <span id="partsDropdownCount" class="fw-bold text-uppercase" style="font-size: 11px; color: #64748b; letter-spacing: 0.4px;">
                    0 ITEMS
                </span>
                <button type="button" id="btnClosePartsDropdown" class="btn btn-sm p-0"
                    style="color: #64748b; font-size: 16px; line-height: 1;" title="Close">
                    &times;
                </button>
            </div>
            <div id="partsDropdownList" style="max-height: 270px; overflow-y: auto;"></div>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.__partsSearchBarInitialized) return;
        window.__partsSearchBarInitialized = true;

        function initPartsSearchBar() {
            const wrapper = document.getElementById('partsSearchWrapper');
            const selectEl = document.getElementById('partsSelect');
            const searchInput = document.getElementById('partsSearchInput');
            const clearBtn = document.getElementById('btnClearPartsSearch');
            const focusBtn = document.getElementById('btnFocusPartsSearch');
            const createBtn = document.getElementById('btnOpenCreatePartsModal');
            const dropdown = document.getElementById('partsSearchDropdown');
            const dropdownCount = document.getElementById('partsDropdownCount');
            const dropdownList = document.getElementById('partsDropdownList');
            const closeBtn = document.getElementById('btnClosePartsDropdown');

            if (!wrapper || !selectEl || !searchInput || !dropdown) return;

            let debounceTimer = null;

            function isAlreadySelected(id) {
                const opt = selectEl.querySelector('option[value="' + CSS.escape(String(id)) + '"]');
                return !!(opt && opt.selected);
            }

            function renderItems(items, query) {
                dropdownCount.textContent = items.length + ' ITEM' + (items.length === 1 ? '' : 'S');
                dropdownList.innerHTML = '';

                if (items.length === 0) {
                    const emptyBox = document.createElement('div');
                    emptyBox.className = 'p-3 text-center';
                    emptyBox.innerHTML = '<div class="text-muted small mb-2">No item found.</div>';
                    const q = (query || '').trim();
                    if (q) {
                        const addQuickBtn = document.createElement('button');
                        addQuickBtn.type = 'button';
                        addQuickBtn.className = 'btn btn-sm btn-submit';
                        addQuickBtn.textContent = '+ Create "' + q + '"';
                        addQuickBtn.addEventListener('click', function () {
                            hideDropdown();
                            openCreateParts(q);
                        });
                        emptyBox.appendChild(addQuickBtn);
                    }
                    dropdownList.appendChild(emptyBox);
                    return;
                }

                items.forEach(function (item) {
                    const selected = isAlreadySelected(item.id);
                    const price = parseFloat(item.price || 0) || 0;
                    const name = (item.name || item.text || '').trim();

                    const row = document.createElement('div');
                    row.className = 'd-flex align-items-center justify-content-between px-3 py-2 border-bottom';
                    row.style.cssText = 'cursor: pointer; transition: background 0.15s;';
                    row.style.background = selected ? '#fff7ed' : '#fff';

                    row.addEventListener('mouseenter', function () {
                        row.style.background = '#fff7ed';
                    });
                    row.addEventListener('mouseleave', function () {
                        row.style.background = selected ? '#fff7ed' : '#fff';
                    });

                    const left = document.createElement('div');
                    left.className = 'd-flex align-items-center gap-2';

                    const iconBox = document.createElement('div');
                    iconBox.className = 'd-flex align-items-center justify-content-center rounded';
                    iconBox.style.cssText = 'width: 34px; height: 34px; background: #f1f5f9; color: #64748b; flex-shrink: 0;';
                    iconBox.innerHTML = '<i class="fas fa-box-open"></i>';

                    const textWrap = document.createElement('div');
                    const titleEl = document.createElement('div');
                    titleEl.className = 'fw-semibold';
                    titleEl.style.cssText = 'font-size: 13px; color: #1e293b;';
                    titleEl.textContent = name;
                    textWrap.appendChild(titleEl);

                    if (selected) {
                        const addedBadge = document.createElement('span');
                        addedBadge.className = 'badge';
                        addedBadge.style.cssText = 'font-size: 10px; background: #dcfce7; color: #15803d;';
                        addedBadge.textContent = 'Added';
                        textWrap.appendChild(addedBadge);
                    }

                    left.appendChild(iconBox);
                    left.appendChild(textWrap);

                    const priceEl = document.createElement('div');
                    priceEl.className = 'fw-bold text-end';
                    priceEl.style.cssText = 'font-size: 13px; color: #0f172a; white-space: nowrap;';
                    priceEl.textContent = '₹' + price.toFixed(2);

                    row.appendChild(left);
                    row.appendChild(priceEl);

                    row.addEventListener('click', function () {
                        if (window.jQuery) {
                            const $select = window.jQuery(selectEl);
                            let $opt = $select.find('option[value="' + item.id + '"]');
                            if ($opt.length === 0) {
                                $opt = window.jQuery(new Option(name, item.id, true, true));
                                $select.append($opt);
                            }
                            $opt.text(name)
                                .prop('selected', true)
                                .attr('data-name', name)
                                .attr('data-price', price)
                                .attr('data-product-gst', item.product_gst || '')
                                .data('name', name)
                                .data('price', price)
                                .data('product-gst', item.product_gst || '');
                            $select.trigger('change');
                        }
                        searchInput.value = '';
                        clearBtn.classList.add('d-none');
                        hideDropdown();
                    });

                    dropdownList.appendChild(row);
                });
            }

            function fetchAndRender(query) {
                dropdownCount.textContent = 'LOADING...';
                dropdownList.innerHTML = '<div class="p-3 text-center text-muted small">Loading items...</div>';
                dropdown.classList.remove('d-none');

                if (window.jQuery) {
                    window.jQuery.ajax({
                        url: "{{ route('job_card.get_parts') }}",
                        type: 'GET',
                        dataType: 'json',
                        data: { q: query || '', page: 1 },
                        success: function (res) {
                            const items = Array.isArray(res && res.data) ? res.data : [];
                            renderItems(items, query);
                        },
                        error: function () {
                            dropdownCount.textContent = '0 ITEMS';
                            dropdownList.innerHTML = '<div class="p-3 text-center text-danger small">Could not load items.</div>';
                        }
                    });
                }
            }

            function hideDropdown() {
                dropdown.classList.add('d-none');
            }

            function openCreateParts(prefillName) {
                hideDropdown();
                if (typeof window.openPartsModal === 'function') {
                    window.openPartsModal(prefillName || '');
                    return;
                }
                const modalEl = document.getElementById('partsModal');
                const nameInput = document.getElementById('partsName');
                if (nameInput) nameInput.value = prefillName || '';
                if (modalEl) {
                    if (window.jQuery && typeof window.jQuery(modalEl).modal === 'function') {
                        window.jQuery(modalEl).modal('show');
                    } else if (window.bootstrap && window.bootstrap.Modal) {
                        (window.bootstrap.Modal.getInstance(modalEl) || new window.bootstrap.Modal(modalEl)).show();
                    }
                }
            }

            searchInput.addEventListener('focus', function () {
                fetchAndRender(this.value);
            });

            searchInput.addEventListener('input', function () {
                const val = this.value;
                if (val.trim() !== '') {
                    clearBtn.classList.remove('d-none');
                } else {
                    clearBtn.classList.add('d-none');
                }
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function () {
                    fetchAndRender(val);
                }, 220);
            });

            clearBtn.addEventListener('click', function () {
                searchInput.value = '';
                clearBtn.classList.add('d-none');
                searchInput.focus();
                fetchAndRender('');
            });

            focusBtn.addEventListener('click', function () {
                searchInput.focus();
                fetchAndRender(searchInput.value);
            });

            closeBtn.addEventListener('click', hideDropdown);

            createBtn.addEventListener('click', function () {
                openCreateParts(searchInput.value.trim());
            });

            document.addEventListener('click', function (e) {
                if (!wrapper.contains(e.target)) {
                    hideDropdown();
                }
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initPartsSearchBar);
        } else {
            initPartsSearchBar();
        }
    })();
</script>
