@php
    $menuLocale = session('locale', 'ro');
    $catBaseUrl = route('locale.all_category', $menuLocale);
@endphp

<nav class="comp-nav-bar" id="compTopNav">
    <!-- DESKTOP: Categorii direct în bară + Servicii + Căutare -->
    <div class="comp-desktop-nav d-none d-lg-flex">
        <ul class="comp-desk-list">
            @foreach($category as $cat)
                @php
                    $catName = $menuLocale === 'ru' ? ($cat['name_ru'] ?: $cat['name']) : $cat['name'];
                    $subs = $subcategory->where('subcat', $cat['id']);
                @endphp
                <li class="comp-desk-item dropdown">
                    <a class="comp-desk-link dropdown-toggle" href="{{ $catBaseUrl }}/{{ $cat['slug'] }}"
                       role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        {{ $catName }}
                    </a>
                    <ul class="dropdown-menu comp-desk-drop">
                        @foreach($subs as $subc)
                            @php
                                $subName = $menuLocale === 'ru' ? ($subc['name_ru'] ?: $subc['name']) : $subc['name'];
                                $subsubs = $subcategory->where('subcat', $subc['id']);
                            @endphp
                            @if($subsubs->count() > 0)
                                <li class="dropdown-submenu">
                                    <a class="dropdown-item dropdown-toggle-sub" href="{{ $catBaseUrl }}/{{ $subc['slug'] }}">
                                        {{ $subName }}
                                    </a>
                                    <ul class="dropdown-menu dropdown-submenu-menu comp-desk-drop">
                                        @foreach($subsubs as $subsub)
                                            @php $ssName = $menuLocale === 'ru' ? ($subsub['name_ru'] ?: $subsub['name']) : $subsub['name']; @endphp
                                            <li><a class="dropdown-item" href="{{ $catBaseUrl }}/{{ $subsub['slug'] }}">{{ $ssName }}</a></li>
                                        @endforeach
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item" href="{{ $catBaseUrl }}/{{ $subc['slug'] }}"><small>@lang('main.all_cat')</small></a></li>
                                    </ul>
                                </li>
                            @else
                                <li><a class="dropdown-item" href="{{ $catBaseUrl }}/{{ $subc['slug'] }}">{{ $subName }}</a></li>
                            @endif
                        @endforeach
                        @if($subs->count() > 0)
                            <li><hr class="dropdown-divider"></li>
                        @endif
                        <li><a class="dropdown-item fw-semibold text-primary" href="{{ $catBaseUrl }}/{{ $cat['slug'] }}">@lang('main.all_cat')</a></li>
                    </ul>
                </li>
            @endforeach

            <!-- Servicii pe desktop -->
            <li class="comp-desk-item dropdown">
                <a class="comp-desk-link comp-desk-link-srv dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    {{ $menuLocale === 'ru' ? 'Услуги' : 'Servicii' }}
                </a>
                <ul class="dropdown-menu dropdown-menu-end comp-desk-drop">
                    <li><a class="dropdown-item" href="{{ route('locale.reparatii', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Ремонт компьютеров' : 'Reparație calculatoare' }}</a></li>
                    <li><a class="dropdown-item" href="{{ route('locale.reparatie_laptop', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Ремонт ноутбуков' : 'Reparație laptopuri' }}</a></li>
                    <li><a class="dropdown-item" href="{{ route('locale.reparatii_imprimate', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Ремонт принтеров' : 'Reparație imprimante' }}</a></li>
                    <li><a class="dropdown-item" href="{{ route('locale.reparatie_mfd', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Ремонт МФУ и копиров' : 'Reparație MFD și copiatoare' }}</a></li>
                    <li><a class="dropdown-item" href="{{ route('locale.reincarcare', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Заправка картриджей' : 'Reîncărcare cartușe' }}</a></li>
                    <li><a class="dropdown-item" href="{{ route('locale.reparatii_proiectoare', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Ремонт проекторов' : 'Reparație proiectoare' }}</a></li>
                    <li><a class="dropdown-item" href="{{ route('locale.reparatii_televizoare', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Ремонт телевизоров' : 'Reparație televizoare' }}</a></li>
                    <li><a class="dropdown-item" href="{{ route('locale.reparatii_console', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Ремонт игровых консолей' : 'Reparație console gaming' }}</a></li>
                    <li><a class="dropdown-item" href="{{ route('locale.reparatii_aspiratoare', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Ремонт пылесосов' : 'Reparație aspiratoare' }}</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="{{ route('locale.supraveghere_video', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Системы видеонаблюдения' : 'Sisteme supraveghere video' }}</a></li>
                    <li><a class="dropdown-item" href="{{ route('locale.specialist', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Вызов IT-специалиста' : 'Chemare specialist IT' }}</a></li>
                    <li><a class="dropdown-item" href="{{ route('locale.hosting', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Хостинг и домены' : 'Hosting și domenii' }}</a></li>
                </ul>
            </li>
        </ul>

        <form class="comp-desk-search" action="{{ route('locale.search', $menuLocale) }}" method="GET">
            <input class="comp-search-input" type="search" placeholder="@lang('main.search')..." aria-label="@lang('main.search')" name="search" value="{{ request('search', old('search')) }}" required>
            <button class="comp-search-btn" type="submit" aria-label="@lang('main.search')">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"/>
                </svg>
            </button>
        </form>
    </div>

    <!-- MOBILE (< 992px): Buton Catalog pliabil + Servicii + Căutare -->
    <div class="comp-mobile-nav d-flex d-lg-none">
        <div class="comp-catalog-wrap" id="compCatalogWrap">
            <button type="button" class="comp-catalog-btn" id="compCatalogToggle" aria-expanded="false" aria-controls="compCatalogDropdown">
                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="currentColor" viewBox="0 0 16 16">
                    <path fill-rule="evenodd" d="M2.5 12a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5zm0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5zm0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5z"/>
                </svg>
                <span>{{ $menuLocale === 'ru' ? 'Каталог' : 'Catalog' }}</span>
                <svg class="comp-caret" xmlns="http://www.w3.org/2000/svg" width="11" height="11" fill="currentColor" viewBox="0 0 16 16">
                    <path fill-rule="evenodd" d="M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z"/>
                </svg>
            </button>

            <div class="comp-mega-menu" id="compCatalogDropdown">
                <div class="comp-mega-roots">
                    @foreach($category as $idx => $cat)
                        @php $catName = $menuLocale === 'ru' ? ($cat['name_ru'] ?: $cat['name']) : $cat['name']; @endphp
                        <button type="button" class="comp-mega-root-item {{ $idx === 0 ? 'active' : '' }}" data-mega-root="{{ $cat['id'] }}">
                            <span>{{ $catName }}</span>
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
                                <a href="{{ $catBaseUrl }}/{{ $cat['slug'] }}" class="comp-mega-all-link">@lang('main.all_cat') →</a>
                            </div>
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
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="dropdown comp-services-drop">
            <button class="comp-nav-link dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span>{{ $menuLocale === 'ru' ? 'Услуги' : 'Servicii' }}</span>
            </button>
            <ul class="dropdown-menu comp-desk-drop">
                <li><a class="dropdown-item" href="{{ route('locale.reparatii', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Ремонт компьютеров' : 'Reparație calculatoare' }}</a></li>
                <li><a class="dropdown-item" href="{{ route('locale.reparatie_laptop', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Ремонт ноутбуков' : 'Reparație laptopuri' }}</a></li>
                <li><a class="dropdown-item" href="{{ route('locale.reparatii_imprimate', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Ремонт принтеров' : 'Reparație imprimante' }}</a></li>
                <li><a class="dropdown-item" href="{{ route('locale.reparatie_mfd', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Ремонт МФУ и копиров' : 'Reparație MFD și copiatoare' }}</a></li>
                <li><a class="dropdown-item" href="{{ route('locale.reincarcare', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Заправка картриджей' : 'Reîncărcare cartușe' }}</a></li>
                <li><a class="dropdown-item" href="{{ route('locale.reparatii_proiectoare', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Ремонт проекторов' : 'Reparație proiectoare' }}</a></li>
                <li><a class="dropdown-item" href="{{ route('locale.reparatii_televizoare', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Ремонт телевизоров' : 'Reparație televizoare' }}</a></li>
                <li><a class="dropdown-item" href="{{ route('locale.reparatii_console', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Ремонт игровых консолей' : 'Reparație console gaming' }}</a></li>
                <li><a class="dropdown-item" href="{{ route('locale.reparatii_aspiratoare', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Ремонт пылесосов' : 'Reparație aspiratoare' }}</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="{{ route('locale.supraveghere_video', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Системы видеонаблюдения' : 'Sisteme supraveghere video' }}</a></li>
                <li><a class="dropdown-item" href="{{ route('locale.specialist', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Вызов IT-специалиста' : 'Chemare specialist IT' }}</a></li>
                <li><a class="dropdown-item" href="{{ route('locale.hosting', $menuLocale) }}">{{ $menuLocale === 'ru' ? 'Хостинг и домены' : 'Hosting și domenii' }}</a></li>
            </ul>
        </div>

        <form class="comp-search-form" action="{{ route('locale.search', $menuLocale) }}" method="GET">
            <input class="comp-search-input" type="search" placeholder="@lang('main.search')..." aria-label="@lang('main.search')" name="search" value="{{ request('search', old('search')) }}" required>
            <button class="comp-search-btn" type="submit" aria-label="@lang('main.search')">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"/>
                </svg>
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
    padding: 6px 10px;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
}

/* Desktop Horizontal Menu */
.comp-desktop-nav {
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}
.comp-desk-list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 2px;
    flex: 1 1 auto;
    min-width: 0;
}
.comp-desk-link {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 7px 9px;
    border-radius: 8px;
    font-size: 0.83rem;
    font-weight: 700;
    color: #1e293b !important;
    text-decoration: none !important;
    white-space: nowrap;
    transition: background 0.14s, color 0.14s;
}
.comp-desk-link:hover,
.comp-desk-link[aria-expanded="true"] {
    background: #fff7f4;
    color: #ff6b35 !important;
}
.comp-desk-link-srv {
    color: #0f172a !important;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    margin-left: 4px;
}
.comp-desk-drop {
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 12px 32px rgba(15, 23, 42, 0.12);
    padding: 6px;
    min-width: 220px;
}
.comp-desk-drop .dropdown-item {
    border-radius: 7px;
    font-size: 0.85rem;
    padding: 6px 12px;
}
.comp-desk-drop .dropdown-item:hover {
    background: #fff7f4;
    color: #ff6b35;
}
.dropdown-submenu { position: relative; }
.dropdown-submenu .dropdown-submenu-menu {
    display: none;
    position: absolute;
    left: 100%;
    top: -6px;
    min-width: 200px;
}
.dropdown-submenu:hover > .dropdown-submenu-menu { display: block; }
.dropdown-toggle-sub::after {
    content: "▸";
    float: right;
    margin-left: 10px;
}
.comp-desk-search {
    display: flex;
    align-items: center;
    flex: 0 0 210px;
}

/* Search inputs (shared) */
.comp-search-input {
    width: 100%;
    height: 36px;
    padding: 0 12px;
    border: 1px solid #dce2e8;
    border-right: none;
    border-radius: 8px 0 0 8px;
    font-size: 0.85rem;
    color: #1e293b;
    outline: none;
    background: #f8fafc;
}
.comp-search-input:focus { background: #fff; border-color: #ff6b35; }
.comp-search-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 36px;
    padding: 0 12px;
    border: 1px solid #0f172a;
    border-radius: 0 8px 8px 0;
    background: #0f172a;
    color: #fff;
    cursor: pointer;
    flex-shrink: 0;
}
.comp-search-btn:hover { background: #1e293b; }

/* Mobile Bar + Collapsible Catalog */
.comp-mobile-nav {
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
}
.comp-catalog-wrap { position: relative; flex-shrink: 0; }
.comp-catalog-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    height: 38px;
    padding: 0 14px;
    border: none;
    border-radius: 9px;
    background: #ff6b35;
    color: #fff;
    font-size: 0.88rem;
    font-weight: 700;
    cursor: pointer;
}
.comp-catalog-wrap.open .comp-caret { transform: rotate(180deg); }
.comp-caret { transition: transform 0.18s; }
.comp-nav-link {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    height: 38px;
    padding: 0 12px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    background: #f8fafc;
    color: #1e293b;
    font-size: 0.85rem;
    font-weight: 600;
    cursor: pointer;
}
.comp-search-form {
    display: flex;
    align-items: center;
    flex: 1 1 100%;
}
.comp-mega-menu {
    display: none;
    position: absolute;
    top: calc(100% + 8px);
    left: 0;
    width: calc(100vw - 32px);
    max-width: 520px;
    max-height: 72vh;
    overflow-y: auto;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 18px 42px rgba(15, 23, 42, 0.18);
    z-index: 1050;
}
.comp-catalog-wrap.open .comp-mega-menu { display: block; }
.comp-mega-roots {
    display: flex;
    flex-wrap: nowrap;
    overflow-x: auto;
    gap: 6px;
    padding: 8px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}
.comp-mega-root-item {
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: #fff;
    color: #334155;
    padding: 6px 11px;
    font-size: 0.82rem;
    font-weight: 600;
    white-space: nowrap;
    flex-shrink: 0;
    cursor: pointer;
}
.comp-mega-root-item.active {
    background: #ff6b35;
    border-color: #ff6b35;
    color: #fff;
}
.comp-mega-panels { padding: 12px 14px; }
.comp-mega-panel { display: none; }
.comp-mega-panel.active { display: block; }
.comp-mega-panel-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 8px;
    margin-bottom: 10px;
    border-bottom: 1px solid #f1f5f9;
}
.comp-mega-panel-title { font-size: 0.98rem; font-weight: 700; color: #0f172a !important; text-decoration: none !important; }
.comp-mega-all-link { font-size: 0.8rem; font-weight: 600; color: #ff6b35 !important; text-decoration: none !important; }
.comp-mega-subs-grid { display: flex; flex-direction: column; gap: 4px; }
.comp-mega-sub-col { display: flex; flex-direction: column; gap: 2px; }
.comp-mega-sub-link {
    font-size: 0.88rem;
    font-weight: 600;
    color: #334155 !important;
    text-decoration: none !important;
    padding: 5px 6px;
    border-radius: 6px;
}
.comp-mega-sub-link:hover { background: #fff7f4; color: #ff6b35 !important; }
.comp-mega-subsubs { display: flex; flex-direction: column; padding-left: 12px; gap: 2px; }
.comp-mega-subsubs a { font-size: 0.8rem; color: #64748b !important; text-decoration: none !important; padding: 2px 4px; }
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

    wrap.querySelectorAll('.comp-mega-root-item').forEach(function (el) {
        el.addEventListener('click', function () {
            var id = this.getAttribute('data-mega-root');
            wrap.querySelectorAll('.comp-mega-root-item').forEach(function (r) {
                r.classList.toggle('active', r.getAttribute('data-mega-root') === id);
            });
            wrap.querySelectorAll('.comp-mega-panel').forEach(function (p) {
                p.classList.toggle('active', p.getAttribute('data-mega-panel') === id);
            });
        });
    });
})();
</script>
