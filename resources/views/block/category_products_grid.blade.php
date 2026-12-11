@if($products->count() > 0)
    <div class="pcard-grid">
        @foreach($products as $product)
            @php
                $cardLocale = session('locale', 'ro');
                $thumb = \App\Http\Controllers\CategoryController::produs_thumb($product['id']);
                $thumbSrc = \App\Http\Controllers\CategoryController::product_img_url($thumb, '@300');
                $priceMdl = \App\Http\Controllers\CategoryController::category_price($product['price']);
                $cardTitle = $cardLocale === 'ru'
                    ? ($product->name_ru ?: $product->name)
                    : ($product->name_ro ?: $product->name);
                $prodUrl = '/' . $cardLocale . '/product/' . $product['slug'];
                $isActive = (int) $product->active === 1;
            @endphp
            <article class="pcard {{ !$isActive ? 'pcard-out' : '' }}">
                <a href="{{ $prodUrl }}" class="pcard-img-wrap" title="{{ $cardTitle }}">
                    <img src="{{ $thumbSrc }}" alt="{{ $cardTitle }}" class="pcard-img" loading="lazy">
                    <span class="pcard-stock-badge {{ $isActive ? 'in' : 'out' }}">
                        {{ $isActive ? __('product.stoc') : __('product.nostoc') }}
                    </span>
                    @if(!empty($product->special_price))
                        <span class="pcard-promo-badge">PROMO</span>
                    @endif
                </a>

                <div class="pcard-body">
                    @if(!empty($product->sku))
                        <div class="pcard-sku">{{ $product->sku }}</div>
                    @endif

                    <h3 class="pcard-title">
                        <a href="{{ $prodUrl }}" title="{{ $cardTitle }}">{{ $cardTitle }}</a>
                    </h3>

                    <div class="pcard-footer">
                        <div class="pcard-price">
                            @if($priceMdl)
                                <span class="pcard-price-val">{{ number_format($priceMdl, 0, '.', ' ') }}</span>
                                <span class="pcard-price-cur">@lang('product.mdl')</span>
                            @endif
                        </div>
                        <a href="{{ $prodUrl }}" class="pcard-go-btn" aria-label="{{ $cardTitle }}">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M4 8a.5.5 0 0 1 .5-.5h5.793L8.146 5.354a.5.5 0 1 1 .708-.708l3 3a.5.5 0 0 1 0 .708l-3 3a.5.5 0 0 1-.708-.708L10.293 8.5H4.5A.5.5 0 0 1 4 8z"/></svg>
                        </a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    <div class="d-flex justify-content-center cat-pagination-wrap" style="padding-top: 18px;">
        {{ $products->links('pagination::bootstrap-4') }}
    </div>
@else
    <div class="cat-empty-state">
        <div class="cat-empty-icon">🔍</div>
        <div class="cat-empty-text">@lang('filters.no_results')</div>
        <button type="button" class="cat-reset-inline-btn" onclick="window.resetCategoryFilters && window.resetCategoryFilters()">
            @lang('filters.reset')
        </button>
    </div>
@endif

<style>
.pcard-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
.pcard {
    background: #fff;
    border: 1px solid #e8ecf1;
    border-radius: 14px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
}
.pcard:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 26px rgba(15, 23, 42, 0.08);
    border-color: rgba(255, 107, 53, 0.45);
}
.pcard-img-wrap {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    height: 205px;
    padding: 16px;
    background: #fff;
    border-bottom: 1px solid #f2f4f7;
    overflow: hidden;
    text-decoration: none;
}
.pcard-img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    transition: transform 0.25s ease;
}
.pcard:hover .pcard-img {
    transform: scale(1.05);
}
.pcard-out .pcard-img {
    opacity: 0.55;
    filter: grayscale(40%);
}
.pcard-stock-badge {
    position: absolute;
    top: 10px;
    left: 10px;
    font-size: 0.7rem;
    font-weight: 700;
    padding: 3px 9px;
    border-radius: 999px;
    line-height: 1.2;
}
.pcard-stock-badge.in {
    background: #ecfdf5;
    color: #059669;
}
.pcard-stock-badge.out {
    background: #f1f5f9;
    color: #64748b;
}
.pcard-promo-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    font-size: 0.68rem;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 999px;
    background: #ff6b35;
    color: #fff;
}
.pcard-body {
    padding: 13px 15px 15px;
    display: flex;
    flex-direction: column;
    flex: 1;
}
.pcard-sku {
    font-size: 0.72rem;
    color: #94a3b8;
    margin-bottom: 4px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.pcard-title {
    margin: 0 0 12px;
    font-size: 0.88rem;
    font-weight: 600;
    line-height: 1.38;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    min-height: 2.45em;
}
.pcard-title a {
    color: #1e293b;
    text-decoration: none;
    transition: color 0.15s;
}
.pcard:hover .pcard-title a {
    color: #ff6b35;
}
.pcard-out .pcard-title a {
    color: #64748b;
}
.pcard-footer {
    margin-top: auto;
    padding-top: 10px;
    border-top: 1px solid #f2f4f7;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
.pcard-price {
    display: flex;
    align-items: baseline;
    gap: 4px;
}
.pcard-price-val {
    font-size: 1.15rem;
    font-weight: 800;
    color: #1e293b;
    letter-spacing: -0.02em;
}
.pcard-price-cur {
    font-size: 0.78rem;
    font-weight: 700;
    color: #ff6b35;
}
.pcard-go-btn {
    width: 34px;
    height: 34px;
    border-radius: 9px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    color: #475569;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    transition: all 0.15s;
    flex-shrink: 0;
}
.pcard:hover .pcard-go-btn {
    background: #ff6b35;
    border-color: #ff6b35;
    color: #fff;
}
@media (max-width: 1199px) {
    .pcard-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 575px) {
    .pcard-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .pcard-img-wrap { height: 150px; padding: 10px; }
    .pcard-body { padding: 10px 10px 11px; }
    .pcard-title { font-size: 0.8rem; }
    .pcard-price-val { font-size: 0.98rem; }
    .pcard-go-btn { width: 28px; height: 28px; }
}
</style>
