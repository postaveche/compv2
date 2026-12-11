@extends('layouts.layouts')

@section('title', __('tools.wishlist'))
@section('description', __('tools.wishlist'))
@section('keywords', 'wishlist, comp.md')

@section('content')
<div class="wrapper py-2" id="wishlistPageWrap">
    <div class="tools-page-head">
        <div>
            <h1 class="tools-page-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="#ef4444" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M8 1.314C12.438-3.248 23.534 4.735 8 15-7.534 4.736 3.562-3.248 8 1.314z"/></svg>
                <span>@lang('tools.wishlist')</span>
                <span class="tools-count-pill" id="wishlistPageCount">{{ $products->count() }}</span>
            </h1>
        </div>
        @if($products->count() > 0)
            <form action="{{ route('tools.wishlist.clear') }}" method="POST" onsubmit="return confirm('@lang('tools.clear_all')?')">
                @csrf
                <button type="submit" class="tools-clear-btn">@lang('tools.clear_all')</button>
            </form>
        @endif
    </div>

    @if($products->count() > 0)
        @include('block.product_list', ['products' => $products, 'isWishlistPage' => true])
    @else
        <div class="tools-empty-card">
            <div class="tools-empty-icon">♡</div>
            <h3>@lang('tools.empty_wishlist')</h3>
            <p>@lang('tools.empty_wishlist_sub')</p>
            <a href="/{{ session('locale', 'ro') }}" class="tools-primary-btn">@lang('tools.back_catalog')</a>
        </div>
    @endif
</div>

<style>
.tools-page-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 20px;
    padding-bottom: 12px;
    border-bottom: 2px solid #f0f2f5;
}
.tools-page-title {
    margin: 0;
    font-size: 1.45rem;
    font-weight: 700;
    color: #1e293b;
    display: flex;
    align-items: center;
    gap: 10px;
}
.tools-count-pill {
    font-size: 0.8rem;
    font-weight: 700;
    color: #ff6b35;
    background: rgba(255, 107, 53, 0.12);
    padding: 2px 10px;
    border-radius: 999px;
}
.tools-clear-btn {
    border: 1px solid #e2e8f0;
    background: #fff;
    color: #64748b;
    border-radius: 8px;
    padding: 6px 14px;
    font-size: 0.84rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s;
}
.tools-clear-btn:hover { border-color: #ef4444; color: #ef4444; }
.tools-empty-card {
    background: #fff;
    border: 1px solid #e6eaf0;
    border-radius: 14px;
    padding: 52px 24px;
    text-align: center;
}
.tools-empty-icon { font-size: 3rem; color: #cbd5e1; line-height: 1; margin-bottom: 12px; }
.tools-empty-card h3 { font-size: 1.15rem; font-weight: 700; color: #1e293b; margin-bottom: 6px; }
.tools-empty-card p { color: #64748b; font-size: 0.92rem; margin-bottom: 18px; }
.tools-primary-btn {
    display: inline-block;
    background: #ff6b35;
    color: #fff !important;
    text-decoration: none !important;
    padding: 10px 22px;
    border-radius: 9px;
    font-weight: 700;
    font-size: 0.9rem;
}
</style>
@endsection
