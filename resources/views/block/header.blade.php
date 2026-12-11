<header>
    <div class="top_header">
        <div class="top_link">
            <form action="{{ route('set.language')}}" method="GET">
                @csrf
                <select name="locale" onchange="this.form.submit()">
                    <option value="ro" {{ session('locale') === 'ro' ? 'selected' : '' }}>RO</option>
                    <option value="ru" {{ session('locale') === 'ru' ? 'selected' : '' }}>RU</option>
                </select>
            </form>
        </div>
        <div class="top_link">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-geo-alt" viewBox="0 0 16 16">
                <path d="M12.166 8.94c-.524 1.062-1.234 2.12-1.96 3.07A31.493 31.493 0 0 1 8 14.58a31.481 31.481 0 0 1-2.206-2.57c-.726-.95-1.436-2.008-1.96-3.07C3.304 7.867 3 6.862 3 6a5 5 0 0 1 10 0c0 .862-.305 1.867-.834 2.94zM8 16s6-5.686 6-10A6 6 0 0 0 2 6c0 4.314 6 10 6 10z"/>
                <path d="M8 8a2 2 0 1 1 0-4 2 2 0 0 1 0 4zm0 1a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"/>
            </svg>
            <a href="{{ route('locale.contacte', session('locale')) }}"> @lang('main.contact')</a>
        </div>
        <div class="top_title d-none d-lg-block">
            Comp.md - @lang('main.slogan')
        </div>
    </div>
    @php
        $hdrLoc = session('locale', 'ro');
        $hdrWishCount = count(\App\Http\Controllers\UserToolsController::getIds(\App\Http\Controllers\UserToolsController::COOKIE_WISHLIST));
        $hdrCmpCount = count(\App\Http\Controllers\UserToolsController::getIds(\App\Http\Controllers\UserToolsController::COOKIE_COMPARE));
    @endphp
    <div class="container header-main-row">
        <div class="logo">
            <a href="/{{session('locale')}}" title="CompMD"><img src="/logo.png" alt="Comp.MD"></a>
        </div>
        <div class="header-tools-links">
            <a href="{{ route('locale.compare', $hdrLoc) }}" class="header-tool-pill cmp" title="@lang('tools.compare')">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M1 11a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1v-3zm5-4a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v7a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V7zm5-5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1V2z"/></svg>
                <span class="ht-label">@lang('tools.compare_short')</span>
                <span class="header-tool-badge {{ $hdrCmpCount === 0 ? 'zero' : '' }}" id="headerCompareBadge">{{ $hdrCmpCount }}</span>
            </a>
            <a href="{{ route('locale.wishlist', $hdrLoc) }}" class="header-tool-pill wish" title="@lang('tools.wishlist')">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M8 1.314C12.438-3.248 23.534 4.735 8 15-7.534 4.736 3.562-3.248 8 1.314z"/></svg>
                <span class="ht-label">@lang('tools.wishlist_short')</span>
                <span class="header-tool-badge {{ $hdrWishCount === 0 ? 'zero' : '' }}" id="headerWishlistBadge">{{ $hdrWishCount }}</span>
            </a>
        </div>
    </div>
</header>
