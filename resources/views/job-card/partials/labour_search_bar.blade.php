<div class="col-12 mb-3">
    <div class="position-relative" id="labourSearchWrapper">
        <div class="d-flex flex-wrap align-items-center gap-2"
            style="border: 1.5px dashed #cbd5e1; border-radius: 8px; padding: 10px 14px; background: #fff;">
            <button type="button" id="btnFocusLabourSearch"
                class="btn btn-sm d-flex align-items-center justify-content-center"
                title="Search Labour Service"
                style="width: 34px; height: 34px; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; color: #475569;">
                <i class="fas fa-plus"></i>
            </button>

            <div class="position-relative flex-grow-1" style="min-width: 180px; max-width: 320px;">
                <input type="text" id="labourSearchInput" class="form-control form-control-sm pe-4"
                    placeholder="Search Labour Service..." autocomplete="off"
                    style="height: 34px; border-radius: 6px; border: 1px solid #cbd5e1;">
                <button type="button" id="btnClearLabourSearch" class="btn btn-sm p-0 d-none position-absolute top-50 end-0 translate-middle-y me-2"
                    style="color: #94a3b8; font-size: 14px; line-height: 1;" title="Clear">
                    &times;
                </button>
            </div>

            <button type="button" id="btnOpenCreateLabourModal" class="btn btn-sm btn-submit"
                style="height: 34px; border-radius: 6px; font-weight: 600;">
                <i class="fas fa-plus me-1"></i> Create Labour Service
            </button>
        </div>

        {{-- Floating Dropdown --}}
        <div id="labourSearchDropdown" class="d-none position-absolute start-0 mt-1 w-100"
            style="max-width: 460px; z-index: 1060; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 12px 28px rgba(15, 23, 42, 0.14);">
            <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom"
                style="background: #f8fafc; border-radius: 8px 8px 0 0;">
                <span id="labourDropdownCount" class="fw-bold text-uppercase" style="font-size: 11px; color: #64748b; letter-spacing: 0.4px;">
                    0 LABOUR SERVICES
                </span>
                <button type="button" id="btnCloseLabourDropdown" class="btn btn-sm p-0"
                    style="color: #64748b; font-size: 16px; line-height: 1;" title="Close">
                    &times;
                </button>
            </div>
            <div id="labourDropdownList" style="max-height: 270px; overflow-y: auto;"></div>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.__labourSearchBarInitialized) return;
        window.__labourSearchBarInitialized = true;

        function initLabourSearchBar() {
            const wrapper = document.getElementById('labourSearchWrapper');
            const selectEl = document.getElementById('labourSelect');
            const searchInput = document.getElementById('labourSearchInput');
            const clearBtn = document.getElementById('btnClearLabourSearch');
            const focusBtn = document.getElementById('btnFocusLabourSearch');
            const createBtn = document.getElementById('btnOpenCreateLabourModal');
            const dropdown = document.getElementById('labourSearchDropdown');
            const dropdownCount = document.getElementById('labourDropdownCount');
            const dropdownList = document.getElementById('labourDropdownList');
            const closeBtn = document.getElementById('btnCloseLabourDropdown');

            if (!wrapper || !selectEl || !searchInput || !dropdown) return;

            function getLabourItems() {
                const items = [];
                selectEl.querySelectorAll('option').forEach(function (opt) {
                    const val = (opt.value || '').trim();
                    if (!val) return;
                    const name = (opt.dataset.name || opt.textContent || '').trim();
                    const price = parseFloat(opt.dataset.price || 0) || 0;
                    const sac = (opt.dataset.sac || '').trim();
                    items.push({
                        value: val,
                        name: name,
                        price: price,
                        sac: sac,
                        selected: opt.selected
                    });
                });
                return items;
            }

            function renderDropdown(query) {
                const q = (query || '').trim().toLowerCase();
                const allItems = getLabourItems();
                const filtered = q
                    ? allItems.filter(item => item.name.toLowerCase().includes(q) || item.sac.toLowerCase().includes(q))
                    : allItems;

                dropdownCount.textContent = filtered.length + ' LABOUR SERVICE' + (filtered.length === 1 ? '' : 'S');
                dropdownList.innerHTML = '';

                if (filtered.length === 0) {
                    const emptyBox = document.createElement('div');
                    emptyBox.className = 'p-3 text-center';
                    emptyBox.innerHTML = '<div class="text-muted small mb-2">No labour service found.</div>';
                    if (q) {
                        const addQuickBtn = document.createElement('button');
                        addQuickBtn.type = 'button';
                        addQuickBtn.className = 'btn btn-sm btn-submit';
                        addQuickBtn.textContent = '+ Create "' + query.trim() + '"';
                        addQuickBtn.addEventListener('click', function () {
                            hideDropdown();
                            if (typeof window.openLabourModal === 'function') {
                                window.openLabourModal(query.trim());
                            } else {
                                createBtn.click();
                            }
                        });
                        emptyBox.appendChild(addQuickBtn);
                    }
                    dropdownList.appendChild(emptyBox);
                    return;
                }

                filtered.forEach(function (item) {
                    const row = document.createElement('div');
                    row.className = 'd-flex align-items-center justify-content-between px-3 py-2 border-bottom';
                    row.style.cssText = 'cursor: pointer; transition: background 0.15s;';
                    if (item.selected) {
                        row.style.background = '#fff7ed';
                    }

                    row.addEventListener('mouseenter', function () {
                        row.style.background = '#fff7ed';
                    });
                    row.addEventListener('mouseleave', function () {
                        row.style.background = item.selected ? '#fff7ed' : '#fff';
                    });

                    const left = document.createElement('div');
                    left.className = 'd-flex align-items-center gap-2';

                    const iconBox = document.createElement('div');
                    iconBox.className = 'd-flex align-items-center justify-content-center rounded';
                    iconBox.style.cssText = 'width: 34px; height: 34px; background: #f1f5f9; color: #64748b; flex-shrink: 0;';
                    iconBox.innerHTML = '<i class="fas fa-wrench"></i>';

                    const textWrap = document.createElement('div');
                    const titleEl = document.createElement('div');
                    titleEl.className = 'fw-semibold';
                    titleEl.style.cssText = 'font-size: 13px; color: #1e293b;';
                    titleEl.textContent = item.name;
                    textWrap.appendChild(titleEl);

                    if (item.selected) {
                        const addedBadge = document.createElement('span');
                        addedBadge.className = 'badge bg-success-subtle text-success';
                        addedBadge.style.cssText = 'font-size: 10px; background: #dcfce7; color: #15803d;';
                        addedBadge.textContent = 'Added';
                        textWrap.appendChild(addedBadge);
                    }

                    left.appendChild(iconBox);
                    left.appendChild(textWrap);

                    const priceEl = document.createElement('div');
                    priceEl.className = 'fw-bold text-end';
                    priceEl.style.cssText = 'font-size: 13px; color: #0f172a; white-space: nowrap;';
                    priceEl.textContent = '₹' + item.price.toFixed(2);

                    row.appendChild(left);
                    row.appendChild(priceEl);

                    row.addEventListener('click', function () {
                        const targetOption = selectEl.querySelector('option[value="' + CSS.escape(item.value) + '"]');
                        if (targetOption) {
                            targetOption.selected = true;
                            if (window.jQuery) {
                                window.jQuery(selectEl).trigger('change');
                            } else {
                                selectEl.dispatchEvent(new Event('change'));
                            }
                        }
                        searchInput.value = '';
                        clearBtn.classList.add('d-none');
                        hideDropdown();
                    });

                    dropdownList.appendChild(row);
                });
            }

            function showDropdown() {
                renderDropdown(searchInput.value);
                dropdown.classList.remove('d-none');
            }

            function hideDropdown() {
                dropdown.classList.add('d-none');
            }

            searchInput.addEventListener('focus', showDropdown);
            searchInput.addEventListener('input', function () {
                if (this.value.trim() !== '') {
                    clearBtn.classList.remove('d-none');
                } else {
                    clearBtn.classList.add('d-none');
                }
                showDropdown();
            });

            clearBtn.addEventListener('click', function () {
                searchInput.value = '';
                clearBtn.classList.add('d-none');
                searchInput.focus();
                showDropdown();
            });

            focusBtn.addEventListener('click', function () {
                searchInput.focus();
                showDropdown();
            });

            closeBtn.addEventListener('click', hideDropdown);

            createBtn.addEventListener('click', function () {
                hideDropdown();
                const typedName = searchInput.value.trim();
                if (typeof window.openLabourModal === 'function') {
                    window.openLabourModal(typedName);
                    return;
                }
                const nameInput = document.getElementById('labourName');
                const priceInput = document.getElementById('labourPrice');
                const mobileInput = document.getElementById('labourMobile');
                const modalEl = document.getElementById('labourModal');
                if (nameInput) nameInput.value = typedName;
                if (mobileInput) mobileInput.value = '';
                if (priceInput) priceInput.value = '';
                if (modalEl) {
                    if (window.jQuery && typeof window.jQuery(modalEl).modal === 'function') {
                        window.jQuery(modalEl).modal('show');
                    } else if (window.bootstrap && window.bootstrap.Modal) {
                        (window.bootstrap.Modal.getInstance(modalEl) || new window.bootstrap.Modal(modalEl)).show();
                    }
                }
            });

            document.addEventListener('click', function (e) {
                if (!wrapper.contains(e.target)) {
                    hideDropdown();
                }
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initLabourSearchBar);
        } else {
            initLabourSearchBar();
        }
    })();
</script>
