@php
    $breadcrumbs = collect();
    $current = $cat ?? null;
    if ($current) {
        $breadcrumbs->prepend($current);
        $guard = 0;
        while ($current->subcat != '0' && $current->parent && $guard < 10) {
            $current = $current->parent;
            $breadcrumbs->prepend($current);
            $guard++;
        }
    }
    $locale = session('locale', 'ro');
    $hasProductCrumb = !empty($currentProductTitle);
@endphp
<nav class="breadcrumb-nav" aria-label="breadcrumb">
    <ol class="breadcrumb-list">
        <li class="breadcrumb-item">
            <a href="{{ route('locale.acasa', $locale) }}" title="Comp.MD">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16" style="vertical-align:-2px;">
                    <path d="M6.5 14.5v-3.505c0-.245.25-.495.5-.495h2c.25 0 .5.25.5.5v3.5a.5.5 0 0 0 .5.5h4a.5.5 0 0 0 .5-.5v-7a.5.5 0 0 0-.146-.354L13 5.793V2.5a.5.5 0 0 0-.5-.5h-1a.5.5 0 0 0-.5.5v1.293L8.354 1.146a.5.5 0 0 0-.708 0l-6 6A.5.5 0 0 0 2 7.5v7a.5.5 0 0 0 .5.5h4a.5.5 0 0 0 .5-.5z"/>
                </svg>
                @lang('breadcrumbs.home')
            </a>
        </li>
        @foreach($breadcrumbs as $crumb)
            @php $isLastCrumb = $loop->last && !$hasProductCrumb; @endphp
            <li class="breadcrumb-item {{ $isLastCrumb ? 'active' : '' }}">
                @if($isLastCrumb)
                    @if($locale == 'ru'){{ $crumb->name_ru ?? $crumb->name }}@else{{ $crumb->name }}@endif
                @else
                    <a href="/{{ $locale }}/category/{{ $crumb->slug }}">@if($locale == 'ru'){{ $crumb->name_ru ?? $crumb->name }}@else{{ $crumb->name }}@endif</a>
                @endif
            </li>
        @endforeach
        @if($hasProductCrumb)
            <li class="breadcrumb-item active" aria-current="page">{{ \Illuminate\Support\Str::limit($currentProductTitle, 65) }}</li>
        @endif
    </ol>
</nav>

<style>
.breadcrumb-nav { margin: 0 0 10px; }
.breadcrumb-list {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    list-style: none;
    padding: 0;
    margin: 0;
    font-size: 0.84rem;
}
.breadcrumb-item + .breadcrumb-item::before {
    content: "›";
    padding: 0 7px;
    color: #adb5bd;
    font-size: 1rem;
    line-height: 1;
}
.breadcrumb-item a {
    color: #51585e;
    text-decoration: none;
    transition: color 0.15s;
}
.breadcrumb-item a:hover { color: #ff6b35; }
.breadcrumb-item.active { color: #8c96a0; }
</style>
