@extends('layouts.layouts')

@section('title', $title ?? 'Toate categoriile de produse')

@section('description', $description ?? 'Toate categoriile de produse')

@section('keywords', $keywords ?? '')

@section('content')
    @include('block.category_link')

    @php
        $groups = $availableFilters['groups'] ?? [];
        $priceMinDefault = $availableFilters['price_min_mdl'] ?? 0;
        $priceMaxDefault = $availableFilters['price_max_mdl'] ?? 0;
        $selAttrs = $activeFilters['selected_attrs'] ?? [];
        $activeCount = ($activeFilters['in_stock'] ? 1 : 0)
            + ($activeFilters['price_min'] !== null ? 1 : 0)
            + ($activeFilters['price_max'] !== null ? 1 : 0)
            + collect($selAttrs)->flatten()->count();
    @endphp

    <div class="wrapper cat-page-wrap">
        <!-- Mobile Filter Backdrop -->
        <div class="cat-drawer-backdrop" id="catDrawerBackdrop" onclick="closeFilterDrawer()"></div>

        <div class="cat-layout-grid">
            <!-- LEFT SIDEBAR: INTERACTIVE FILTERS -->
            <aside class="cat-filter-sidebar" id="catFilterSidebar">
                <div class="cat-filter-mobile-head">
                    <strong>@lang('filters.title')</strong>
                    <button type="button" class="cat-drawer-close" onclick="closeFilterDrawer()">&times;</button>
                </div>

                <form id="categoryFilterForm" method="GET" action="{{ url()->current() }}">
                    <input type="hidden" name="sort" id="filterSortHidden" value="{{ $activeFilters['sort'] ?? 'default' }}">

                    <div class="cat-filter-card">
                        <div class="cat-filter-card-head">
                            <span>@lang('filters.title')</span>
                            <button type="button" class="cat-clear-link" id="btnResetFilters" style="display:{{ $activeCount > 0 ? 'inline' : 'none' }};">
                                @lang('filters.reset')
                            </button>
                        </div>

                        <!-- In Stock Toggle -->
                        <div class="cat-filter-section">
                            <label class="cat-switch-row">
                                <span>@lang('filters.in_stock')</span>
                                <input type="checkbox" name="in_stock" value="1" class="cat-auto-submit" {{ !empty($activeFilters['in_stock']) ? 'checked' : '' }}>
                            </label>
                        </div>

                        <!-- Price MDL Range -->
                        @if($priceMaxDefault > 0)
                        <div class="cat-filter-section">
                            <div class="cat-group-toggle open" data-toggle-group="grp-price">
                                <span>@lang('filters.price')</span>
                                <span class="cat-chevron">▾</span>
                            </div>
                            <div class="cat-group-body" id="grp-price">
                                <div class="cat-price-inputs">
                                    <input type="number" name="price_min" id="filterPriceMin" class="cat-price-input"
                                           placeholder="{{ $priceMinDefault }}" value="{{ $activeFilters['price_min'] ?? '' }}" min="0">
                                    <span class="cat-price-dash">—</span>
                                    <input type="number" name="price_max" id="filterPriceMax" class="cat-price-input"
                                           placeholder="{{ $priceMaxDefault }}" value="{{ $activeFilters['price_max'] ?? '' }}" min="0">
                                </div>
                                <button type="submit" class="cat-price-apply">@lang('filters.apply')</button>
                            </div>
                        </div>
                        @endif

                        <!-- Auto-Extracted Dynamic Filter Groups -->
                        @foreach($groups as $gIdx => $group)
                            @php
                                $gSelected = $selAttrs[$group['key']] ?? [];
                                $isOpen = $gIdx < 4 || count($gSelected) > 0;
                            @endphp
                            <div class="cat-filter-section">
                                <div class="cat-group-toggle {{ $isOpen ? 'open' : '' }}" data-toggle-group="grp-{{ $group['key'] }}">
                                    <span>{{ $group['label'] }}</span>
                                    <span class="cat-chevron">▾</span>
                                </div>
                                <div class="cat-group-body" id="grp-{{ $group['key'] }}" style="{{ $isOpen ? '' : 'display:none;' }}">
                                    @foreach($group['options'] as $oIdx => $opt)
                                        @php $isChecked = in_array($opt['value'], $gSelected, true); @endphp
                                        <label class="cat-opt-row {{ $oIdx >= 6 && !$isChecked ? 'cat-opt-extra' : '' }}" data-group-extra="grp-{{ $group['key'] }}">
                                            <input type="checkbox"
                                                   name="f[{{ $group['key'] }}][]"
                                                   value="{{ $opt['value'] }}"
                                                   data-label="{{ $group['label'] }}: {{ $opt['label'] }}"
                                                   class="cat-auto-submit"
                                                   {{ $isChecked ? 'checked' : '' }}>
                                            <span class="cat-opt-label">{{ $opt['label'] }}</span>
                                            <span class="cat-opt-count">{{ $opt['count'] }}</span>
                                        </label>
                                    @endforeach
                                    @if(count($group['options']) > 6)
                                        <button type="button" class="cat-more-btn" data-expand-group="grp-{{ $group['key'] }}">
                                            + @lang('filters.show_more') ({{ count($group['options']) - 6 }})
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </form>
            </aside>

            <!-- RIGHT CONTENT: TOOLBAR + PRODUCTS GRID -->
            <div class="cat-main-area">
                <div class="cat-toolbar">
                    <div class="cat-toolbar-left">
                        <button type="button" class="cat-mobile-filter-btn" onclick="openFilterDrawer()">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" viewBox="0 0 16 16"><path d="M1.5 1.5A.5.5 0 0 1 2 1h12a.5.5 0 0 1 .5.5v2a.5.5 0 0 1-.128.334L10 8.692V13.5a.5.5 0 0 1-.342.474l-3 1A.5.5 0 0 1 6 14.5V8.692L1.628 3.834A.5.5 0 0 1 1.5 3.5v-2z"/></svg>
                            <span>@lang('filters.title')</span>
                            <span class="cat-mobile-badge" id="mobileFilterBadge" style="display:{{ $activeCount > 0 ? 'inline-block' : 'none' }};">{{ $activeCount }}</span>
                        </button>
                        <span class="cat-total-count"><strong id="catTotalNumber">{{ $products->total() }}</strong> @lang('filters.products_found')</span>
                    </div>

                    <div class="cat-toolbar-right">
                        <select id="catSortSelect" class="cat-sort-select" aria-label="Sort">
                            <option value="default" {{ ($activeFilters['sort'] ?? 'default') === 'default' ? 'selected' : '' }}>@lang('filters.sort_default')</option>
                            <option value="price_asc" {{ ($activeFilters['sort'] ?? '') === 'price_asc' ? 'selected' : '' }}>@lang('filters.sort_price_asc')</option>
                            <option value="price_desc" {{ ($activeFilters['sort'] ?? '') === 'price_desc' ? 'selected' : '' }}>@lang('filters.sort_price_desc')</option>
                            <option value="newest" {{ ($activeFilters['sort'] ?? '') === 'newest' ? 'selected' : '' }}>@lang('filters.sort_newest')</option>
                        </select>
                    </div>
                </div>

                <!-- Active Filter Chips -->
                <div class="cat-active-chips" id="catActiveChips"></div>

                <!-- Products Grid Container (updated via AJAX) -->
                <div id="catProductsContainer" class="cat-products-container">
                    @include('block.category_products_grid')
                </div>

                @if(!empty($full_desc))
                    <div class="cat-full-desc mt-4">
                        {!! $full_desc !!}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <style>
    .cat-page-wrap { padding-top: 10px; padding-bottom: 30px; }
    .cat-layout-grid {
        display: grid;
        grid-template-columns: 260px minmax(0, 1fr);
        gap: 22px;
        align-items: start;
    }
    .cat-filter-sidebar {
        position: -webkit-sticky;
        position: sticky;
        top: 16px;
    }
    .cat-filter-mobile-head { display: none; }
    .cat-drawer-backdrop { display: none; }

    .cat-filter-card {
        background: #fff;
        border: 1px solid #e6eaf0;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }
    .cat-filter-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 13px 16px;
        background: #fafbfc;
        border-bottom: 1px solid #eef1f4;
        font-weight: 700;
        font-size: 0.94rem;
        color: #1e293b;
    }
    .cat-clear-link {
        background: none;
        border: none;
        color: #ff6b35;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        padding: 0;
    }
    .cat-clear-link:hover { text-decoration: underline; }

    .cat-filter-section {
        padding: 12px 16px;
        border-bottom: 1px solid #f1f5f9;
    }
    .cat-filter-section:last-child { border-bottom: none; }

    .cat-switch-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin: 0;
        font-size: 0.88rem;
        font-weight: 600;
        color: #2c3e50;
        cursor: pointer;
    }
    .cat-switch-row input {
        width: 17px;
        height: 17px;
        accent-color: #ff6b35;
        cursor: pointer;
    }

    .cat-group-toggle {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.86rem;
        font-weight: 700;
        color: #2c3e50;
        cursor: pointer;
        user-select: none;
    }
    .cat-chevron {
        font-size: 0.8rem;
        color: #94a3b8;
        transition: transform 0.15s;
    }
    .cat-group-toggle:not(.open) .cat-chevron { transform: rotate(-90deg); }
    .cat-group-body { margin-top: 10px; }

    .cat-price-inputs {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 8px;
    }
    .cat-price-input {
        width: 100%;
        height: 34px;
        padding: 0 8px;
        border: 1px solid #dce2e8;
        border-radius: 7px;
        font-size: 0.84rem;
        outline: none;
    }
    .cat-price-input:focus { border-color: #ff6b35; }
    .cat-price-dash { color: #94a3b8; }
    .cat-price-apply {
        width: 100%;
        height: 32px;
        border: 1px solid #ff6b35;
        background: #fff;
        color: #ff6b35;
        border-radius: 7px;
        font-size: 0.82rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s;
    }
    .cat-price-apply:hover { background: #ff6b35; color: #fff; }

    .cat-opt-row {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 4px 0;
        margin: 0;
        font-size: 0.84rem;
        color: #334155;
        cursor: pointer;
    }
    .cat-opt-row:hover { color: #ff6b35; }
    .cat-opt-row input {
        width: 15px;
        height: 15px;
        accent-color: #ff6b35;
        flex-shrink: 0;
        cursor: pointer;
    }
    .cat-opt-label { flex: 1; line-height: 1.25; word-break: break-word; }
    .cat-opt-count {
        font-size: 0.74rem;
        color: #94a3b8;
        background: #f1f5f9;
        padding: 1px 6px;
        border-radius: 999px;
        flex-shrink: 0;
    }
    .cat-opt-extra { display: none; }
    .cat-more-btn {
        background: none;
        border: none;
        color: #ff6b35;
        font-size: 0.78rem;
        font-weight: 600;
        padding: 4px 0 0;
        cursor: pointer;
    }

    /* Toolbar & Active Chips */
    .cat-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        background: #fff;
        border: 1px solid #e6eaf0;
        border-radius: 10px;
        padding: 10px 14px;
        margin-bottom: 12px;
    }
    .cat-toolbar-left { display: flex; align-items: center; gap: 10px; }
    .cat-total-count { font-size: 0.88rem; color: #64748b; }
    .cat-total-count strong { color: #1e293b; }
    .cat-sort-select {
        height: 34px;
        padding: 0 10px;
        border: 1px solid #dce2e8;
        border-radius: 8px;
        font-size: 0.84rem;
        color: #1e293b;
        background: #fff;
        outline: none;
        cursor: pointer;
    }
    .cat-sort-select:focus { border-color: #ff6b35; }
    .cat-mobile-filter-btn { display: none; }

    .cat-active-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 12px;
    }
    .cat-active-chips:empty { display: none; }
    .cat-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #fff7f4;
        border: 1px solid rgba(255, 107, 53, 0.35);
        color: #c2410c;
        border-radius: 999px;
        padding: 4px 10px;
        font-size: 0.78rem;
        font-weight: 600;
    }
    .cat-chip button {
        background: none;
        border: none;
        color: #ff6b35;
        font-weight: 700;
        cursor: pointer;
        padding: 0 2px;
        line-height: 1;
    }

    .cat-products-container { transition: opacity 0.18s; }
    .cat-products-container.loading { opacity: 0.45; pointer-events: none; }

    .cat-empty-state {
        text-align: center;
        background: #fff;
        border: 1px solid #e6eaf0;
        border-radius: 12px;
        padding: 44px 20px;
    }
    .cat-empty-icon { font-size: 2.2rem; margin-bottom: 8px; }
    .cat-empty-text { color: #64748b; margin-bottom: 14px; font-size: 0.96rem; }
    .cat-reset-inline-btn {
        background: #ff6b35;
        color: #fff;
        border: none;
        border-radius: 8px;
        padding: 8px 18px;
        font-weight: 600;
        font-size: 0.88rem;
        cursor: pointer;
    }

    /* Mobile Drawer */
    @media (max-width: 991px) {
        .cat-layout-grid { grid-template-columns: 1fr; }
        .cat-mobile-filter-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 34px;
            padding: 0 12px;
            border: 1px solid #ff6b35;
            background: #fff7f4;
            color: #ff6b35;
            border-radius: 8px;
            font-size: 0.84rem;
            font-weight: 700;
            cursor: pointer;
        }
        .cat-mobile-badge {
            background: #ff6b35;
            color: #fff;
            border-radius: 999px;
            padding: 1px 6px;
            font-size: 0.72rem;
        }
        .cat-drawer-backdrop.open {
            display: block;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.5);
            z-index: 9990;
        }
        .cat-filter-sidebar {
            position: fixed;
            top: 0; left: 0; bottom: 0;
            width: 300px;
            max-width: 86vw;
            background: #fff;
            z-index: 9995;
            overflow-y: auto;
            transform: translateX(-105%);
            transition: transform 0.22s ease;
            box-shadow: 4px 0 24px rgba(0,0,0,0.18);
        }
        .cat-filter-sidebar.open { transform: translateX(0); }
        .cat-filter-mobile-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 16px;
            border-bottom: 1px solid #eef1f4;
            font-size: 1rem;
            color: #1e293b;
        }
        .cat-drawer-close {
            background: none;
            border: none;
            font-size: 1.6rem;
            line-height: 1;
            color: #64748b;
            cursor: pointer;
        }
        .cat-filter-card { border: none; border-radius: 0; box-shadow: none; }
    }
    </style>

    <script>
    (function() {
        var form = document.getElementById('categoryFilterForm');
        var container = document.getElementById('catProductsContainer');
        var sortSelect = document.getElementById('catSortSelect');
        var sortHidden = document.getElementById('filterSortHidden');
        var chipsBox = document.getElementById('catActiveChips');
        var resetBtn = document.getElementById('btnResetFilters');
        var mobileBadge = document.getElementById('mobileFilterBadge');
        var baseUrl = @json(url()->current());

        window.openFilterDrawer = function() {
            document.getElementById('catFilterSidebar').classList.add('open');
            document.getElementById('catDrawerBackdrop').classList.add('open');
            document.body.style.overflow = 'hidden';
        };
        window.closeFilterDrawer = function() {
            document.getElementById('catFilterSidebar').classList.remove('open');
            document.getElementById('catDrawerBackdrop').classList.remove('open');
            document.body.style.overflow = '';
        };

        // Collapse / Expand filter groups
        document.querySelectorAll('.cat-group-toggle').forEach(function(hdr) {
            hdr.addEventListener('click', function() {
                var target = document.getElementById(this.getAttribute('data-toggle-group'));
                if (!target) return;
                var isOpen = this.classList.toggle('open');
                target.style.display = isOpen ? '' : 'none';
            });
        });

        // Show more / less options inside a group
        document.querySelectorAll('.cat-more-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var grp = this.getAttribute('data-expand-group');
                var extras = document.querySelectorAll('.cat-opt-row[data-group-extra="' + grp + '"].cat-opt-extra');
                extras.forEach(function(el) { el.classList.remove('cat-opt-extra'); });
                this.style.display = 'none';
            });
        });

        function buildQueryString(page) {
            var fd = new FormData(form);
            var params = new URLSearchParams();
            fd.forEach(function(val, key) {
                if (val !== '' && !(key === 'sort' && val === 'default')) {
                    params.append(key, val);
                }
            });
            if (page && page > 1) {
                params.set('page', page);
            }
            return params.toString();
        }

        function renderChips() {
            var html = '';
            var count = 0;

            var inStockEl = form.querySelector('input[name="in_stock"]');
            if (inStockEl && inStockEl.checked) {
                count++;
                html += '<span class="cat-chip">@lang("filters.in_stock") <button type="button" data-clear-field="in_stock">&times;</button></span>';
            }
            var pMin = document.getElementById('filterPriceMin');
            if (pMin && pMin.value) {
                var minInt = parseInt(pMin.value, 10);
                if (!isNaN(minInt) && minInt >= 0) {
                    count++;
                    html += '<span class="cat-chip">@lang("filters.from") ' + minInt + ' MDL <button type="button" data-clear-field="price_min">&times;</button></span>';
                }
            }
            var pMax = document.getElementById('filterPriceMax');
            if (pMax && pMax.value) {
                var maxInt = parseInt(pMax.value, 10);
                if (!isNaN(maxInt) && maxInt >= 0) {
                    count++;
                    html += '<span class="cat-chip">@lang("filters.to") ' + maxInt + ' MDL <button type="button" data-clear-field="price_max">&times;</button></span>';
                }
            }
            form.querySelectorAll('input[type="checkbox"][name^="f["]:checked').forEach(function(chk) {
                count++;
                var lbl = chk.getAttribute('data-label') || chk.value;
                html += '<span class="cat-chip">' + lbl.replace(/</g, '&lt;') +
                    ' <button type="button" data-clear-attr="' + chk.name.replace(/"/g, '&quot;') + '" data-clear-val="' + chk.value.replace(/"/g, '&quot;') + '">&times;</button></span>';
            });

            chipsBox.innerHTML = html;
            if (resetBtn) resetBtn.style.display = count > 0 ? 'inline' : 'none';
            if (mobileBadge) {
                mobileBadge.textContent = count;
                mobileBadge.style.display = count > 0 ? 'inline-block' : 'none';
            }
        }

        function fetchFiltered(page) {
            var qs = buildQueryString(page);
            var cleanUrl = qs ? (baseUrl + '?' + qs) : baseUrl;
            var ajaxUrl = cleanUrl + (qs ? '&ajax=1' : '?ajax=1');

            container.classList.add('loading');
            renderChips();

            fetch(ajaxUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data && data.ok) {
                        container.innerHTML = data.html;
                        if (window.syncCompToolsUI) window.syncCompToolsUI();
                        var numEl = document.getElementById('catTotalNumber');
                        if (numEl) numEl.textContent = data.total;
                        if (window.history && window.history.replaceState) {
                            window.history.replaceState({}, '', cleanUrl);
                        }
                    }
                    container.classList.remove('loading');
                })
                .catch(function() {
                    container.classList.remove('loading');
                    window.location.href = cleanUrl;
                });
        }

        window.resetCategoryFilters = function() {
            form.querySelectorAll('input[type="checkbox"]').forEach(function(c) { c.checked = false; });
            var pMin = document.getElementById('filterPriceMin');
            var pMax = document.getElementById('filterPriceMax');
            if (pMin) pMin.value = '';
            if (pMax) pMax.value = '';
            sortSelect.value = 'default';
            sortHidden.value = 'default';
            fetchFiltered(1);
        };

        if (resetBtn) resetBtn.addEventListener('click', window.resetCategoryFilters);

        form.addEventListener('submit', function(e) {
            e.preventDefault();
            fetchFiltered(1);
            if (window.innerWidth < 992) closeFilterDrawer();
        });

        form.querySelectorAll('.cat-auto-submit').forEach(function(el) {
            el.addEventListener('change', function() { fetchFiltered(1); });
        });

        sortSelect.addEventListener('change', function() {
            sortHidden.value = this.value;
            fetchFiltered(1);
        });

        chipsBox.addEventListener('click', function(e) {
            var btn = e.target.closest('button');
            if (!btn) return;
            var field = btn.getAttribute('data-clear-field');
            if (field === 'in_stock') {
                var el = form.querySelector('input[name="in_stock"]');
                if (el) el.checked = false;
            } else if (field === 'price_min') {
                document.getElementById('filterPriceMin').value = '';
            } else if (field === 'price_max') {
                document.getElementById('filterPriceMax').value = '';
            } else {
                var attrName = btn.getAttribute('data-clear-attr');
                var attrVal = btn.getAttribute('data-clear-val');
                form.querySelectorAll('input[type="checkbox"]').forEach(function(c) {
                    if (c.name === attrName && c.value === attrVal) c.checked = false;
                });
            }
            fetchFiltered(1);
        });

        // AJAX pagination inside grid
        container.addEventListener('click', function(e) {
            var link = e.target.closest('.pagination a');
            if (!link) return;
            e.preventDefault();
            var urlObj = new URL(link.href, window.location.origin);
            var p = parseInt(urlObj.searchParams.get('page') || '1', 10);
            fetchFiltered(p);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });

        renderChips();
    })();
    </script>
@endsection
