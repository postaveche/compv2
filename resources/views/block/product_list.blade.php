<div class="pcard-grid pcard-grid-4">
    @foreach($products as $product)
        @php
            $cardLocale = session('locale', 'ro');
            $thumb = \App\Http\Controllers\CategoryController::produs_thumb($product['id']);
            $thumbSrc = \App\Http\Controllers\CategoryController::product_img_url($thumb, '@300');
            $priceInfo = \App\Services\PricingService::resolveProductPrice($product);
            $priceMdl = $priceInfo['price_mdl'];
            $isPromo = !empty($priceInfo['is_promo']);
            $oldPriceMdl = $priceInfo['old_price_mdl'] ?? null;
            $discountPct = $priceInfo['discount_percent'] ?? null;
            $cardTitle = $cardLocale === 'ru'
                ? ($product['name_ru'] ?: $product['name'])
                : ($product['name_ro'] ?: $product['name']);
            $prodUrl = '/' . $cardLocale . '/product/' . $product['slug'];
            $isActive = (int) ($product['active'] ?? 1) === 1;
        @endphp
        <article class="pcard {{ !$isActive ? 'pcard-out' : '' }}">
            <div class="pcard-img-wrap">
                <a href="{{ $prodUrl }}" class="d-flex align-items-center justify-content-center w-100 h-100" title="{{ $cardTitle }}">
                    <img src="{{ $thumbSrc }}" alt="{{ $cardTitle }}" class="pcard-img" loading="lazy">
                </a>
                <span class="pcard-stock-badge {{ $isActive ? 'in' : 'out' }}">
                    {{ $isActive ? __('product.stoc') : __('product.nostoc') }}
                </span>
                @if(!empty($isWishlistPage))
                    <button type="button" class="pcard-wish-remove" data-wishlist-id="{{ $product['id'] }}" title="@lang('tools.remove')" aria-label="@lang('tools.remove')">&times;</button>
                @endif
                @if($isPromo)
                    <span class="pcard-promo-badge {{ !empty($isWishlistPage) ? 'with-remove' : '' }}">{{ $discountPct ? '-' . $discountPct . '%' : 'PROMO' }}</span>
                @endif
            </div>

            <div class="pcard-body">
                <div class="pcard-meta-line">
                    @if(!empty($product['sku']))
                        <span class="pcard-sku">{{ $product['sku'] }}</span>
                    @endif
                    @if(!empty($product['garantie']) && (int)$product['garantie'] > 0)
                        <span class="pcard-garantie">{{ (int)$product['garantie'] }} {{ $cardLocale === 'ru' ? 'мес.' : 'luni' }}</span>
                    @endif
                </div>

                <h3 class="pcard-title">
                    <a href="{{ $prodUrl }}" title="{{ $cardTitle }}">{{ $cardTitle }}</a>
                </h3>

                <div class="pcard-footer">
                    <div class="pcard-price">
                        @if($isPromo && $oldPriceMdl)
                            <div class="pcard-old-price">{{ number_format($oldPriceMdl, 0, '.', ' ') }} @lang('product.mdl')</div>
                        @endif
                        @if($priceMdl)
                            <div class="pcard-price-main">
                                <span class="pcard-price-val {{ $isPromo ? 'promo' : '' }}">{{ number_format($priceMdl, 0, '.', ' ') }}</span>
                                <span class="pcard-price-cur">@lang('product.mdl')</span>
                            </div>
                        @endif
                    </div>
                    <a href="{{ $prodUrl }}" class="pcard-go-btn">
                        <span>{{ $cardLocale === 'ru' ? 'Подробнее' : 'Detalii' }}</span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M4 8a.5.5 0 0 1 .5-.5h5.793L8.146 5.354a.5.5 0 1 1 .708-.708l3 3a.5.5 0 0 1 0 .708l-3 3a.5.5 0 0 1-.708-.708L10.293 8.5H4.5A.5.5 0 0 1 4 8z"/></svg>
                    </a>
                </div>

                <div class="pcard-bottom-tools">
                    <button type="button" class="pcard-tool-link wish" data-wishlist-id="{{ $product['id'] }}" title="@lang('tools.add_wishlist')">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="currentColor" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M8 1.314C12.438-3.248 23.534 4.735 8 15-7.534 4.736 3.562-3.248 8 1.314z"/></svg>
                        <span>@lang('tools.wishlist_short')</span>
                    </button>
                    <button type="button" class="pcard-tool-link cmp" data-compare-id="{{ $product['id'] }}" title="@lang('tools.add_compare')">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="currentColor" viewBox="0 0 16 16"><path d="M1 11a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1v-3zm5-4a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v7a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V7zm5-5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1V2z"/></svg>
                        <span>@lang('tools.compare_short')</span>
                    </button>
                </div>
            </div>
        </article>
    @endforeach
</div>

<style>
.pcard-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
}
.pcard-grid-4 {
    grid-template-columns: repeat(4, minmax(0, 1fr));
}
.pcard {
    background: #fff;
    border: 1px solid #e6eaf0;
    border-radius: 14px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}
.pcard:hover {
    transform: translateY(-4px);
    box-shadow: 0 14px 30px rgba(15, 23, 42, 0.09);
    border-color: rgba(255, 107, 53, 0.5);
}
.pcard-img-wrap {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    height: 245px;
    padding: 10px;
    background: #fff;
    border-bottom: 1px solid #f1f5f9;
    overflow: hidden;
    text-decoration: none;
}
.pcard-img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    transition: transform 0.28s ease;
}
.pcard:hover .pcard-img { transform: scale(1.06); }
.pcard-out .pcard-img { opacity: 0.52; filter: grayscale(40%); }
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
.pcard-stock-badge.in { background: rgba(236, 253, 245, 0.92); color: #059669; }
.pcard-stock-badge.out { background: rgba(241, 245, 249, 0.94); color: #64748b; }
.pcard-promo-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    font-size: 0.68rem;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 999px;
    background: #e11d48;
    color: #fff;
}
.pcard-promo-badge.with-remove {
    right: 44px;
}
.pcard-wish-remove {
    position: absolute;
    top: 8px;
    right: 8px;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    border: 1px solid #e2e8f0;
    background: rgba(255, 255, 255, 0.96);
    color: #64748b;
    font-size: 1.15rem;
    line-height: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 3;
    transition: all 0.15s;
}
.pcard-wish-remove:hover {
    background: #fef2f2;
    border-color: #ef4444;
    color: #dc2626;
}
.pcard-body {
    padding: 14px 16px 16px;
    display: flex;
    flex-direction: column;
    flex: 1;
}
.pcard-meta-line {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    margin-bottom: 5px;
    font-size: 0.72rem;
    color: #94a3b8;
}
.pcard-sku { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.pcard-garantie {
    flex-shrink: 0;
    color: #64748b;
    background: #f8fafc;
    border: 1px solid #eef1f4;
    border-radius: 5px;
    padding: 1px 6px;
    font-weight: 600;
}
.pcard-title {
    margin: 0 0 12px;
    font-size: 0.92rem;
    font-weight: 600;
    line-height: 1.38;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    min-height: 2.55em;
}
.pcard-title a { color: #1e293b; text-decoration: none; transition: color 0.15s; }
.pcard:hover .pcard-title a { color: #ff6b35; }
.pcard-out .pcard-title a { color: #64748b; }
.pcard-footer {
    margin-top: auto;
    padding-top: 11px;
    border-top: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
.pcard-price {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    line-height: 1.15;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    font-variant-numeric: tabular-nums;
}
.pcard-old-price {
    font-size: 0.78rem;
    color: #94a3b8;
    text-decoration: line-through;
    margin-bottom: 2px;
    font-weight: 500;
}
.pcard-price-main { display: flex; align-items: baseline; gap: 4px; }
.pcard-price-val { font-size: 1.26rem; font-weight: 700; color: #0f172a; letter-spacing: -0.015em; }
.pcard-price-val.promo { color: #0f172a; }
.pcard-price-cur { font-size: 0.78rem; font-weight: 600; color: #64748b; }
.pcard-go-btn {
    height: 34px;
    padding: 0 12px;
    border-radius: 9px;
    background: #fff7f4;
    border: 1px solid rgba(255, 107, 53, 0.35);
    color: #ff6b35 !important;
    font-size: 0.8rem;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    text-decoration: none !important;
    transition: all 0.15s;
    flex-shrink: 0;
}
.pcard:hover .pcard-go-btn { background: #ff6b35; border-color: #ff6b35; color: #fff !important; }
@media (max-width: 1199px) {
    .pcard-grid-4 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (max-width: 991px) {
    .pcard-grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 575px) {
    .pcard-grid, .pcard-grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .pcard-img-wrap { height: 185px; padding: 8px; }
    .pcard-body { padding: 10px 10px 12px; }
    .pcard-title { font-size: 0.82rem; }
    .pcard-price-val { font-size: 1.02rem; }
    .pcard-go-btn { padding: 0 8px; height: 30px; }
    .pcard-go-btn span { display: none; }
}
</style>
