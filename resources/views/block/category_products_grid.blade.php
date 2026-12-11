@if($products->count() > 0)
    <div class="produse row justify-content-center">
        @foreach($products as $product)
            @php
                $thumb = \App\Http\Controllers\CategoryController::produs_thumb($product['id']);
                $thumbSrc = \App\Http\Controllers\CategoryController::product_img_url($thumb, '@300');
                $priceMdl = \App\Http\Controllers\CategoryController::category_price($product['price']);
            @endphp
            <div class="product">
                <div class="img_thumb {{ $product->active == 0 ? 'out-of-stock' : '' }}">
                    <a href="/{{ session('locale', 'ro') }}/product/{{ $product['slug'] }}">
                        <img class="img-fluid img_thumb" src="{{ $thumbSrc }}" alt="{{ $product['name'] }}" loading="lazy">
                    </a>
                    @if($product->active == 0)
                        <div class="stock-label">@lang('product.nostoc')</div>
                    @endif
                    @if(isset($product->special_price))
                        <div class="reducere">Reducere 10%</div>
                    @endif
                    @if(isset($product['gift']))
                        <div class="gift"></div>
                    @endif
                </div>
                <div class="prod_title d-flex justify-content-center">
                    <a href="/{{ session('locale', 'ro') }}/product/{{ $product['slug'] }}" title="{{ $product['name'] }}">{{ $product['name'] }}</a>
                </div>
                <div class="price">
                    {{ $priceMdl ? number_format($priceMdl, 0, '.', ' ') : '' }} @lang('product.mdl')
                </div>
            </div>
        @endforeach
    </div>
    <div class="d-flex justify-content-center cat-pagination-wrap" style="padding-top: 14px;">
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
