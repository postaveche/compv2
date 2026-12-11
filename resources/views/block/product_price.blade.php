<div class="product_price">
    @if(!is_null($price_mdl))
        <div class="price_main">
            <span class="price_amount">{{ number_format($price_mdl, 0, '.', ' ') }}</span>
            <span class="price_currency">@lang('product.mdl')</span>
        </div>
        <small class="price_small">≈ {{ number_format($price_usd, 0, '.', ' ') }} $ @lang('product.sau') ≈ {{ number_format($price_eur, 0, '.', ' ') }} &euro;</small>
    @endif
</div>
