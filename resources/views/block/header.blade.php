@php
    $hdrLoc = session('locale', 'ro');
    $hdrWishCount = count(\App\Http\Controllers\UserToolsController::getIds(\App\Http\Controllers\UserToolsController::COOKIE_WISHLIST));
    $hdrCmpCount = count(\App\Http\Controllers\UserToolsController::getIds(\App\Http\Controllers\UserToolsController::COOKIE_COMPARE));
    $hdrHolidayEnv = env('HOLIDAY_THEME', null);
    if ($hdrHolidayEnv !== null && $hdrHolidayEnv !== '') {
        $hdrHolidayActive = filter_var($hdrHolidayEnv, FILTER_VALIDATE_BOOLEAN);
    } else {
        $hdrMd = (int) date('md');
        $hdrHolidayActive = ($hdrMd >= 1220 || $hdrMd <= 115);
    }
    $hdrLogoSrc = ($hdrHolidayActive && file_exists(public_path('logo-holiday.png'))) ? '/logo-holiday.png' : '/logo.png';
@endphp
<header class="site-header-modern">
    <div class="container header-main-row">
        <div class="header-brand-wrap">
            <div class="logo">
                <a href="/{{ $hdrLoc }}" title="CompMD"><img src="{{ $hdrLogoSrc }}" alt="Comp.MD"></a>
            </div>
            <div class="header-tagline d-none d-xl-block">
                Comp.md — @lang('main.slogan')
            </div>
        </div>

        <!-- Centered Desktop Search Bar -->
        <form class="header-search-form d-none d-lg-flex" action="{{ route('locale.search', $hdrLoc) }}" method="GET">
            <input class="header-search-input" type="search" placeholder="@lang('main.search')..." aria-label="@lang('main.search')" name="search" value="{{ request('search', old('search')) }}" required>
            <button class="header-search-btn" type="submit" aria-label="@lang('main.search')">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"/>
                </svg>
            </button>
        </form>

        <div class="header-right-actions">
            <a href="{{ route('locale.contacte', $hdrLoc) }}" class="header-contact-link" title="@lang('main.contact')" aria-label="@lang('main.contact')">
                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M12.166 8.94c-.524 1.062-1.234 2.12-1.96 3.07A31.493 31.493 0 0 1 8 14.58a31.481 31.481 0 0 1-2.206-2.57c-.726-.95-1.436-2.008-1.96-3.07C3.304 7.867 3 6.862 3 6a5 5 0 0 1 10 0c0 .862-.305 1.867-.834 2.94zM8 16s6-5.686 6-10A6 6 0 0 0 2 6c0 4.314 6 10 6 10z"/>
                    <path d="M8 8a2 2 0 1 1 0-4 2 2 0 0 1 0 4zm0 1a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"/>
                </svg>
                <span class="hc-label">@lang('main.contact')</span>
            </a>

            <div class="header-lang-switch" aria-label="Language">
                <a href="{{ route('set.language', ['locale' => 'ro']) }}" class="header-lang-opt {{ $hdrLoc === 'ro' ? 'active' : '' }}">RO</a>
                <a href="{{ route('set.language', ['locale' => 'ru']) }}" class="header-lang-opt {{ $hdrLoc === 'ru' ? 'active' : '' }}">RU</a>
            </div>

            <div class="header-tools-links">
                <a href="{{ route('locale.compare', $hdrLoc) }}" class="header-tool-icon cmp" title="@lang('tools.compare')" aria-label="@lang('tools.compare')">
                    <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" fill="currentColor" viewBox="0 0 16 16"><path d="M1 11a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1v-3zm5-4a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v7a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V7zm5-5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1V2z"/></svg>
                    <span class="header-tool-badge {{ $hdrCmpCount === 0 ? 'zero' : '' }}" id="headerCompareBadge">{{ $hdrCmpCount }}</span>
                </a>
                <a href="{{ route('locale.wishlist', $hdrLoc) }}" class="header-tool-icon wish" title="@lang('tools.wishlist')" aria-label="@lang('tools.wishlist')">
                    <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" fill="currentColor" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M8 1.314C12.438-3.248 23.534 4.735 8 15-7.534 4.736 3.562-3.248 8 1.314z"/></svg>
                    <span class="header-tool-badge {{ $hdrWishCount === 0 ? 'zero' : '' }}" id="headerWishlistBadge">{{ $hdrWishCount }}</span>
                </a>
            </div>
        </div>
    </div>
</header>
