@php
    $menuLocale = session('locale', 'ro');
    $catBaseUrl = route('locale.all_category', $menuLocale);
@endphp

<nav class="comp-nav-bar" id="compTopNav">
    <div class="comp-nav-inner">
        <!-- 1. Catalog Mega-Menu Button -->
        <div class="comp-catalog-wrap" id="compCatalogWrap">
            <button type="button" class="comp-catalog-btn" id="compCatalogToggle" aria-expanded="false" aria-controls="compCatalogDropdown">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                    <path fill-rule="evenodd" d="M2.5 12a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5zm0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5zm0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5z"/>
                </svg>
                <span>{{ $menuLocale === 'ru' ? 'Каталог' : 'Catalog' }}</span>
                <svg class="comp-caret" xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="currentColor" viewBox="0 0 16 16">
                    <path fill-rule="evenodd" d="M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z"/>
                </svg>
            </button>

            <!-- Mega Menu Dropdown -->
            <div class="comp-mega-menu" id="compCatalogDropdown">
                <!-- Desktop 2-Pane Mega Menu -->
                <div class="comp-mega-desktop">
                    <div class="comp-mega-roots">
                        @foreach($category as $idx => $cat)
                            @php
                                $catName = $menuLocale === 'ru' ? ($cat['name_ru'] ?: $cat['name']) : $cat['name'];
                            @endphp
                            <button type="button"
                                    class="comp-mega-root-item {{ $idx === 0 ? 'active' : '' }}"
                                    data-mega-root="{{ $cat['id'] }}">
                                <span>{{ $catName }}</span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="currentColor" viewBox="0 0 16 16">
                                    <path fill-rule="evenodd" d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708z"/>
                                </svg>
                            </button>
                        @endforeach
                    </div>

                    <div class="comp-mega-panels">
                        @foreach($category as $idx => $cat)
                            @php
                                $catName = $menuLocale === 'ru' ? ($cat['name_ru'] ?: $cat['name']) : $cat['name'];
                                $subs = $subcategory->where('subcat', $cat['id']);
                            @endphp
                            <div class="comp-mega-panel {{ $idx === 0 ? 'active' : '' }}" data-mega-panel="{{ $cat['id'] }}">
                                <div class="comp-mega-panel-head">
                                    <a href="{{ $catBaseUrl }}/{{ $cat['slug'] }}" class="comp-mega-panel-title">{{ $catName }}</a>
                                    <a href="{{ $catBaseUrl }}/{{ $cat['slug'] }}" class="comp-mega-all-link">
                                        @lang('main.all_cat') →
                                    </a>
                                </div>
                                @if($subs->count() > 0)
                                    <div class="comp-mega-subs-grid">
                                        @foreach($subs as $subc)
                                            @php
                                                $subName = $menuLocale === 'ru' ? ($subc['name_ru'] ?: $subc['name']) : $subc['name'];
                                                $subsubs = $subcategory->where('subcat', $subc['id']);
                                            @endphp
                                            <div class="comp-mega-sub-col">
                                                <a href="{{ $catBaseUrl }}/{{ $subc['slug'] }}" class="comp-mega-sub-link">{{ $subName }}</a>
                                                @if($subsubs->count() > 0)
                                                    <div class="comp-mega-subsubs">
                                                        @foreach($subsubs as $ss)
                                                            @php $ssName = $menuLocale === 'ru' ? ($ss['name_ru'] ?: $ss['name']) : $ss['name']; @endphp
                                                            <a href="{{ $catBaseUrl }}/{{ $ss['slug'] }}">{{ $ssName }}</a>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="text-muted small py-2">
                                        <a href="{{ $catBaseUrl }}/{{ $cat['slug'] }}" class="comp-mega-sub-link">@lang('main.all_cat')</a>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Mobile Vertical Accordion Menu -->
                <div class="comp-mega-mobile">
                    @foreach($category as $cat)
                        @php
                            $catName = $menuLocale === 'ru' ? ($cat['name_ru'] ?: $cat['name']) : $cat['name'];
                            $subs = $subcategory->where('subcat', $cat['id']);
                        @endphp
                        <div class="comp-mob-acc-item">
                            @if($subs->count() > 0)
                                <button type="button" class="comp-mob-acc-trigger" aria-expanded="false">
                                    <span class="comp-mob-acc-name">{{ $catName }}</span>
                                    <svg class="comp-mob-acc-chevron" xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
                                        <path fill-rule="evenodd" d="M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z"/>
                                    </svg>
                                </button>
                                <div class="comp-mob-acc-body">
                                    <a href="{{ $catBaseUrl }}/{{ $cat['slug'] }}" class="comp-mob-acc-all">
                                        @lang('main.all_cat') — {{ $catName }} →
                                    </a>
                                    <div class="comp-mob-acc-links">
                                        @foreach($subs as $subc)
                                            @php
                                                $subName = $menuLocale === 'ru' ? ($subc['name_ru'] ?: $subc['name']) : $subc['name'];
                                                $subsubs = $subcategory->where('subcat', $subc['id']);
                                            @endphp
                                            <a href="{{ $catBaseUrl }}/{{ $subc['slug'] }}" class="comp-mob-sub-link">{{ $subName }}</a>
                                            @if($subsubs->count() > 0)
                                                <div class="comp-mob-subsubs">
                                                    @foreach($subsubs as $ss)
                                                        @php $ssName = $menuLocale === 'ru' ? ($ss['name_ru'] ?: $ss['name']) : $ss['name']; @endphp
                                                        <a href="{{ $catBaseUrl }}/{{ $ss['slug'] }}">{{ $ssName }}</a>
                                                    @endforeach
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <a href="{{ $catBaseUrl }}/{{ $cat['slug'] }}" class="comp-mob-acc-trigger comp-mob-acc-direct">
                                    <span class="comp-mob-acc-name">{{ $catName }}</span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="currentColor" viewBox="0 0 16 16">
                                        <path fill-rule="evenodd" d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708z"/>
                                    </svg>
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- 2. Servicii Dropdown -->
        <div class="dropdown comp-services-drop">
            <button class="comp-nav-link dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span>{{ $menuLocale === 'ru' ? 'Услуги' : 'Servicii' }}</span>
            </button>
            <ul class="dropdown-menu comp-services-menu">
                <li><a class="dropdown-item" href="{{ route('locale.reparatii', $menuLocale) }}">
                    {{ $menuLocale === 'ru' ? 'Ремонт компьютеров' : 'Reparație calculatoare' }}
                </a></li>
                <li><a class="dropdown-item" href="{{ route('locale.reparatie_laptop', $menuLocale) }}">
                    {{ $menuLocale === 'ru' ? 'Ремонт ноутбуков' : 'Reparație laptopuri' }}
                </a></li>
                <li><a class="dropdown-item" href="{{ route('locale.reparatii_imprimate', $menuLocale) }}">
                    {{ $menuLocale === 'ru' ? 'Ремонт принтеров' : 'Reparație imprimante' }}
                </a></li>
                <li><a class="dropdown-item" href="{{ route('locale.reparatie_mfd', $menuLocale) }}">
                    {{ $menuLocale === 'ru' ? 'Ремонт МФУ и копиров' : 'Reparație MFD și copiatoare' }}
                </a></li>
                <li><a class="dropdown-item" href="{{ route('locale.reincarcare', $menuLocale) }}">
                    {{ $menuLocale === 'ru' ? 'Заправка картриджей' : 'Reîncărcare cartușe' }}
                </a></li>
                <li><a class="dropdown-item" href="{{ route('locale.reparatii_proiectoare', $menuLocale) }}">
                    {{ $menuLocale === 'ru' ? 'Ремонт проекторов' : 'Reparație proiectoare' }}
                </a></li>
                <li><a class="dropdown-item" href="{{ route('locale.reparatii_televizoare', $menuLocale) }}">
                    {{ $menuLocale === 'ru' ? 'Ремонт телевизоров' : 'Reparație televizoare' }}
                </a></li>
                <li><a class="dropdown-item" href="{{ route('locale.reparatii_console', $menuLocale) }}">
                    {{ $menuLocale === 'ru' ? 'Ремонт игровых консолей' : 'Reparație console gaming' }}
                </a></li>
                <li><a class="dropdown-item" href="{{ route('locale.reparatii_aspiratoare', $menuLocale) }}">
                    {{ $menuLocale === 'ru' ? 'Ремонт пылесосов' : 'Reparație aspiratoare' }}
                </a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="{{ route('locale.supraveghere_video', $menuLocale) }}">
                    {{ $menuLocale === 'ru' ? 'Системы видеонаблюдения' : 'Sisteme supraveghere video' }}
                </a></li>
                <li><a class="dropdown-item" href="{{ route('locale.specialist', $menuLocale) }}">
                    {{ $menuLocale === 'ru' ? 'Вызов IT-специалиста' : 'Chemare specialist IT' }}
                </a></li>
                <li><a class="dropdown-item" href="{{ route('locale.hosting', $menuLocale) }}">
                    {{ $menuLocale === 'ru' ? 'Хостинг и домены' : 'Hosting și domenii' }}
                </a></li>
            </ul>
        </div>

        <!-- 3. Search Bar -->
        <form class="comp-search-form" action="{{ route('locale.search', $menuLocale) }}" method="GET">
            <input class="comp-search-input" type="search" placeholder="@lang('main.search')..." aria-label="@lang('main.search')" name="search" value="{{ request('search', old('search')) }}" required>
            <button class="comp-search-btn" type="submit" aria-label="@lang('main.search')">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"/>
                </svg>
                <span class="d-none d-sm-inline">@lang('main.search')</span>
            </button>
        </form>
    </div>
</nav>

<style>
.comp-nav-bar {
    position: relative;
    z-index: 1020;
    background: #fff;
    border: 1px solid #e6eaf0;
    border-radius: 12px;
    padding: 8px 10px;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
}
.comp-nav-inner {
    display: flex;
    align-items: center;
    gap: 10px;
}
.comp-catalog-wrap {
    position: relative;
    flex-shrink: 0;
}
.comp-catalog-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 40px;
    padding: 0 16px;
    border: none;
    border-radius: 9px;
    background: #ff6b35;
    color: #fff;
    font-size: 0.92rem;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.15s, box-shadow 0.15s;
}
.comp-catalog-btn:hover,
.comp-catalog-wrap.open .comp-catalog-btn {
    background: #ea580c;
    box-shadow: 0 4px 12px rgba(255, 107, 53, 0.28);
}
.comp-catalog-wrap.open .comp-caret {
    transform: rotate(180deg);
}
.comp-caret {
    transition: transform 0.18s;
}

/* Mega Menu Dropdown */
.comp-mega-menu {
    display: none;
    position: absolute;
    top: calc(100% + 10px);
    left: 0;
    width: min(860px, calc(100vw - 32px));
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 20px 48px rgba(15, 23, 42, 0.16);
    overflow: hidden;
    z-index: 1050;
}
.comp-catalog-wrap.open .comp-mega-menu {
    display: block;
}
.comp-mega-desktop {
    display: grid;
    grid-template-columns: 260px minmax(0, 1fr);
}
.comp-mega-mobile {
    display: none;
}
.comp-mega-roots {
    background: #f8fafc;
    border-right: 1px solid #e2e8f0;
    padding: 8px;
    max-height: 480px;
    overflow-y: auto;
}
.comp-mega-root-item {
    width: 100%;
    text-align: left;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 9px 12px;
    border: none;
    border-radius: 8px;
    background: transparent;
    color: #1e293b;
    font-size: 0.88rem;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.12s, color 0.12s;
}
.comp-mega-root-item:hover,
.comp-mega-root-item.active {
    background: #fff;
    color: #ff6b35;
    box-shadow: 0 1px 4px rgba(15, 23, 42, 0.06);
}
.comp-mega-panels {
    padding: 16px 20px;
    max-height: 480px;
    overflow-y: auto;
}
.comp-mega-panel { display: none; }
.comp-mega-panel.active { display: block; }
.comp-mega-panel-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding-bottom: 10px;
    margin-bottom: 12px;
    border-bottom: 1px solid #f1f5f9;
}
.comp-mega-panel-title {
    font-size: 1.05rem;
    font-weight: 700;
    color: #0f172a !important;
    text-decoration: none !important;
}
.comp-mega-panel-title:hover { color: #ff6b35 !important; }
.comp-mega-all-link {
    font-size: 0.8rem;
    font-weight: 600;
    color: #ff6b35 !important;
    text-decoration: none !important;
    white-space: nowrap;
}
.comp-mega-subs-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px 18px;
}
.comp-mega-sub-col {
    display: flex;
    flex-direction: column;
    gap: 3px;
}
.comp-mega-sub-link {
    font-size: 0.88rem;
    font-weight: 600;
    color: #334155 !important;
    text-decoration: none !important;
    padding: 4px 6px;
    border-radius: 6px;
    transition: background 0.12s, color 0.12s;
}
.comp-mega-sub-link:hover {
    background: #fff7f4;
    color: #ff6b35 !important;
}
.comp-mega-subsubs {
    display: flex;
    flex-direction: column;
    padding-left: 10px;
    gap: 2px;
}
.comp-mega-subsubs a {
    font-size: 0.8rem;
    color: #64748b !important;
    text-decoration: none !important;
    padding: 2px 4px;
}
.comp-mega-subsubs a:hover { color: #ff6b35 !important; }

/* Servicii button */
.comp-services-drop { flex-shrink: 0; }
.comp-nav-link {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    height: 40px;
    padding: 0 14px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    background: #f8fafc;
    color: #1e293b;
    font-size: 0.88rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s;
}
.comp-nav-link:hover {
    border-color: #ff6b35;
    color: #ff6b35;
    background: #fff7f4;
}
.comp-services-menu {
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 12px 32px rgba(15, 23, 42, 0.12);
    padding: 6px;
}
.comp-services-menu .dropdown-item {
    border-radius: 7px;
    font-size: 0.86rem;
    padding: 7px 12px;
}
.comp-services-menu .dropdown-item:hover {
    background: #fff7f4;
    color: #ff6b35;
}

/* Search Bar */
.comp-search-form {
    display: flex;
    align-items: center;
    flex: 1 1 auto;
    min-width: 0;
    margin-left: auto;
    max-width: 520px;
}
.comp-search-input {
    width: 100%;
    height: 40px;
    padding: 0 14px;
    border: 1px solid #dce2e8;
    border-right: none;
    border-radius: 9px 0 0 9px;
    font-size: 0.88rem;
    color: #1e293b;
    outline: none;
    background: #f8fafc;
    transition: background 0.15s, border-color 0.15s;
}
.comp-search-input:focus {
    background: #fff;
    border-color: #ff6b35;
}
.comp-search-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    height: 40px;
    padding: 0 16px;
    border: 1px solid #0f172a;
    border-radius: 0 9px 9px 0;
    background: #0f172a;
    color: #fff;
    font-size: 0.86rem;
    font-weight: 600;
    cursor: pointer;
    flex-shrink: 0;
    transition: background 0.15s;
}
.comp-search-btn:hover { background: #1e293b; }

/* Mobile Responsive */
@media (max-width: 767px) {
    .comp-nav-inner {
        flex-wrap: wrap;
        gap: 8px;
    }
    .comp-catalog-wrap {
        position: static;
    }
    .comp-catalog-btn {
        padding: 0 13px;
        height: 38px;
        font-size: 0.86rem;
    }
    .comp-nav-link {
        height: 38px;
        padding: 0 11px;
        font-size: 0.84rem;
    }
    .comp-search-form {
        order: 3;
        flex: 1 1 100%;
        max-width: 100%;
    }
    .comp-search-input, .comp-search-btn { height: 38px; }
    .comp-mega-menu {
        top: calc(100% + 6px);
        left: 0;
        right: 0;
        width: 100%;
        max-height: 75vh;
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
        border-radius: 12px;
    }
    .comp-mega-desktop {
        display: none;
    }
    .comp-mega-mobile {
        display: block;
        padding: 6px 0;
    }
    .comp-mob-acc-item {
        border-bottom: 1px solid #f1f5f9;
    }
    .comp-mob-acc-item:last-child {
        border-bottom: none;
    }
    .comp-mob-acc-trigger {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 12px 16px;
        border: none;
        background: #fff;
        color: #0f172a !important;
        font-size: 0.94rem;
        font-weight: 700;
        text-align: left;
        text-decoration: none !important;
        cursor: pointer;
        transition: background 0.12s, color 0.12s;
    }
    .comp-mob-acc-item.is-open > .comp-mob-acc-trigger {
        background: #fff7f4;
        color: #ff6b35 !important;
    }
    .comp-mob-acc-chevron {
        flex-shrink: 0;
        color: #64748b;
        transition: transform 0.18s ease, color 0.18s ease;
    }
    .comp-mob-acc-item.is-open > .comp-mob-acc-trigger .comp-mob-acc-chevron {
        transform: rotate(180deg);
        color: #ff6b35;
    }
    .comp-mob-acc-body {
        display: none;
        background: #f8fafc;
        padding: 8px 14px 12px 18px;
        border-top: 1px solid #eef2f6;
    }
    .comp-mob-acc-item.is-open > .comp-mob-acc-body {
        display: block;
    }
    .comp-mob-acc-all {
        display: inline-block;
        font-size: 0.82rem;
        font-weight: 700;
        color: #ff6b35 !important;
        text-decoration: none !important;
        padding: 4px 0 8px;
    }
    .comp-mob-acc-links {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .comp-mob-sub-link {
        display: block;
        padding: 7px 8px;
        border-radius: 7px;
        font-size: 0.88rem;
        font-weight: 600;
        color: #334155 !important;
        text-decoration: none !important;
    }
    .comp-mob-sub-link:active,
    .comp-mob-sub-link:hover {
        background: #fff;
        color: #ff6b35 !important;
    }
    .comp-mob-subsubs {
        display: flex;
        flex-direction: column;
        padding-left: 14px;
        margin-bottom: 4px;
        border-left: 2px solid #e2e8f0;
    }
    .comp-mob-subsubs a {
        padding: 5px 8px;
        font-size: 0.82rem;
        color: #64748b !important;
        text-decoration: none !important;
    }
}
</style>

<script>
(function () {
    var wrap = document.getElementById('compCatalogWrap');
    var btn = document.getElementById('compCatalogToggle');
    if (!wrap || !btn) return;

    function setOpen(open) {
        wrap.classList.toggle('open', open);
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    btn.addEventListener('click', function (e) {
        e.stopPropagation();
        setOpen(!wrap.classList.contains('open'));
    });

    document.addEventListener('click', function (e) {
        if (!wrap.contains(e.target)) setOpen(false);
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') setOpen(false);
    });

    function activateRoot(id) {
        wrap.querySelectorAll('.comp-mega-root-item').forEach(function (el) {
            el.classList.toggle('active', el.getAttribute('data-mega-root') === id);
        });
        wrap.querySelectorAll('.comp-mega-panel').forEach(function (el) {
            el.classList.toggle('active', el.getAttribute('data-mega-panel') === id);
        });
    }

    wrap.querySelectorAll('.comp-mega-root-item').forEach(function (el) {
        el.addEventListener('mouseenter', function () {
            if (window.innerWidth >= 768) activateRoot(this.getAttribute('data-mega-root'));
        });
        el.addEventListener('click', function () {
            activateRoot(this.getAttribute('data-mega-root'));
        });
    });

    // Mobile Accordion toggle
    wrap.querySelectorAll('.comp-mob-acc-trigger').forEach(function (trigger) {
        if (trigger.tagName.toLowerCase() !== 'button') return;
        trigger.addEventListener('click', function (e) {
            e.stopPropagation();
            var item = this.closest('.comp-mob-acc-item');
            if (!item) return;
            var wasOpen = item.classList.contains('is-open');
            wrap.querySelectorAll('.comp-mob-acc-item.is-open').forEach(function (other) {
                other.classList.remove('is-open');
                var otherBtn = other.querySelector('.comp-mob-acc-trigger');
                if (otherBtn) otherBtn.setAttribute('aria-expanded', 'false');
            });
            if (!wasOpen) {
                item.classList.add('is-open');
                this.setAttribute('aria-expanded', 'true');
            }
        });
    });
})();
</script>
