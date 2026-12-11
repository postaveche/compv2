@extends('layouts.layouts')

@php
    $locale = session('locale', 'ro');
    $pageTitle = $locale == 'ru' ? ($product['name_ru'] ?? $product['name']) : ($product['name_ro'] ?? $product['name']);
    $pageDesc = $locale == 'ru' ? ($product['description_ru'] ?? $product['description']) : $product['description'];
    $imgList = is_array($product_img) ? array_values(array_filter($product_img)) : [];
    $mainImgUrl = !empty($imgList)
        ? \App\Http\Controllers\CategoryController::product_img_url($imgList[0], '@800')
        : '/logo.png';
    $fullImgUrl = \Illuminate\Support\Facades\URL::to($mainImgUrl);

    // Extract key specs (top 6) for highlight strip
    $keySpecs = [];
    if (isset($product_info) && is_array($product_info)) {
        $sortedSpecs = collect($product_info)->sortBy(fn ($i) => $i->sortOrder ?? 9999);
        foreach ($sortedSpecs as $sp) {
            $lbl = $locale === 'ru'
                ? trim((string) ($sp->propertyNameRus ?? $sp->propertyNameRom ?? ''))
                : trim((string) ($sp->propertyNameRom ?? $sp->propertyNameRus ?? ''));
            $val = $locale === 'ru'
                ? trim((string) ($sp->description ?? $sp->descriptionRom ?? ''))
                : trim((string) ($sp->descriptionRom ?? $sp->description ?? ''));
            if ($lbl !== '' && $val !== '') {
                $keySpecs[] = ['label' => $lbl, 'value' => $val];
            }
        }
    }
    $hasSpecs = count($keySpecs) > 0;
    $topSpecs = array_slice($keySpecs, 0, 6);

    $priceMdl = $priceData['price_mdl'] ?? null;
    $prefillText = __('product.chat_prefill') . ' ' . $pageTitle . ' (SKU: ' . $product['sku'] . ') ' . url()->current();
    $waHref = 'https://wa.me/37360229129?text=' . rawurlencode($prefillText);
    $tgHref = 'https://t.me/+37360229129?text=' . rawurlencode($prefillText);
    $vbHref = 'viber://chat?number=' . rawurlencode('+37360229129');

    // Schema.org JSON-LD
    $jsonLdProduct = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $pageTitle,
        'image' => [$fullImgUrl],
        'description' => strip_tags((string) $pageDesc),
        'sku' => (string) $product['sku'],
        'offers' => [
            '@type' => 'Offer',
            'url' => url()->current(),
            'priceCurrency' => 'MDL',
            'price' => $priceMdl ?: (float) $product['price'],
            'availability' => $product['active'] == '1'
                ? 'https://schema.org/InStock'
                : 'https://schema.org/OutOfStock',
        ],
    ];
@endphp

@section('title', $pageTitle)

@section('description', $pageDesc)

@section('keywords', $product['keywords'])

@section('img', $fullImgUrl)

@section('content')
    <script type="application/ld+json">{!! json_encode($jsonLdProduct, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>

    <div class="wrapper product-page-wrap">
        @include('block.breadcrumbs', ['currentProductTitle' => $pageTitle])
        <h1 class="product-title">{{ $pageTitle }}</h1>

        <div class="row align-items-start">
            <!-- LEFT: GALLERY + KEY SPECS -->
            <div class="col-lg-8 mb-4">
                <div class="product-gallery">
                    <div class="product-main-image" id="mainImageWrap">
                        <img src="{{ $mainImgUrl }}"
                             class="product-main-img" id="mainImage" alt="{{ $pageTitle }}">
                        <img src="/logo.png" class="product-watermark" alt="">
                    </div>
                    @if(count($imgList) > 1)
                    <div class="product-thumbs">
                        @foreach($imgList as $idx => $img)
                        @php $imgUrl = \App\Http\Controllers\CategoryController::product_img_url($img, '@800'); @endphp
                        <div class="product-thumb {{ $idx == 0 ? 'active' : '' }}"
                             onclick="changeMainImage(this, '{{ $imgUrl }}')">
                            <img src="{{ $imgUrl }}" alt="{{ $pageTitle }} foto {{ $idx+1 }}">
                        </div>
                        @endforeach
                    </div>
                    @endif
                </div>

                @if(count($topSpecs) > 0)
                <div class="key-specs-box">
                    <div class="key-specs-heading">@lang('product.key_specs')</div>
                    <div class="key-specs-list">
                        @foreach($topSpecs as $ks)
                            <div class="key-spec-chip">
                                <span class="key-spec-lbl">{{ $ks['label'] }}:</span>
                                <span class="key-spec-val">{{ \Illuminate\Support\Str::limit($ks['value'], 48) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- TABS: SPECS / DESCRIPTION / DELIVERY -->
                <div class="prod-tabs-wrap">
                    <div class="prod-tabs-nav" role="tablist">
                        @if($hasSpecs)
                            <button type="button" class="prod-tab-btn active" data-prod-tab="tab-specs">
                                @lang('product.specs') <span class="prod-tab-badge">{{ count($keySpecs) }}</span>
                            </button>
                        @endif
                        <button type="button" class="prod-tab-btn {{ !$hasSpecs ? 'active' : '' }}" data-prod-tab="tab-desc">
                            @lang('product.desc')
                        </button>
                        <button type="button" class="prod-tab-btn" data-prod-tab="tab-delivery">
                            @lang('product.delivery_tab')
                        </button>
                    </div>

                    @if($hasSpecs)
                    <div class="prod-tab-pane active" id="tab-specs">
                        @include('block.product_description')
                    </div>
                    @endif

                    <div class="prod-tab-pane {{ !$hasSpecs ? 'active' : '' }}" id="tab-desc">
                        <div class="prod-desc-card">
                            @if($locale == 'ru')
                                {!! $product['text_ru'] ?: $product['text'] !!}
                            @else
                                {!! $product['text'] !!}
                            @endif
                        </div>
                    </div>

                    <div class="prod-tab-pane" id="tab-delivery">
                        <div class="prod-desc-card">
                            <ul class="prod-delivery-list">
                                <li><span class="deliv-dot"></span> @lang('product.delivery_info_1')</li>
                                <li><span class="deliv-dot"></span> @lang('product.delivery_info_2')</li>
                                <li><span class="deliv-dot"></span> @lang('product.delivery_info_3') ({{ $product['garantie'] }} @lang('product.luni'))</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT: STICKY BUY CARD -->
            <div class="col-lg-4">
                <div class="product_right product-sticky-card">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <button type="button" class="sku-copy-btn" id="copySkuBtn" data-sku="{{ $product['sku'] }}" title="@lang('product.articul') {{ $product['sku'] }}">
                            <span><b>@lang('product.articul')</b> {{ $product['sku'] }}</span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="currentColor" viewBox="0 0 16 16"><path d="M4 1.5H3a2 2 0 0 0-2 2V14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V3.5a2 2 0 0 0-2-2h-1v1h1a1 1 0 0 1 1 1V14a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V3.5a1 1 0 0 1 1-1h1v-1z"/><path d="M9.5 1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-3a.5.5 0 0 1-.5-.5v-1a.5.5 0 0 1 .5-.5h3zm-3-1A1.5 1.5 0 0 0 5 1.5v1A1.5 1.5 0 0 0 6.5 4h3A1.5 1.5 0 0 0 11 2.5v-1A1.5 1.5 0 0 0 9.5 0h-3z"/></svg>
                        </button>
                        <small class="text-muted"><b>@lang('product.cod')</b> #{{ $product['id'] }}</small>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        @if($product['active'] == '0')
                            <span class="stock-pill stock-out">● @lang('product.nostoc')</span>
                        @else
                            <span class="stock-pill stock-in">● @lang('product.stoc')</span>
                        @endif
                        <small class="text-muted">@lang('product.incltva')</small>
                    </div>

                    <div class="price-box-wrap">
                        {{ \App\Http\Controllers\ProductsController::price($product['price']) }}
                    </div>

                    <button type="button" class="btn-quick-order" onclick="openQuickOrderModal()">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16"><path d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .491.592l-1.5 8A.5.5 0 0 1 13 12H4a.5.5 0 0 1-.491-.408L2.01 3.607 1.61 2H.5a.5.5 0 0 1-.5-.5zM5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm-7 1a1 1 0 1 1 0 2 1 1 0 0 1 0-2zm7 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/></svg>
                        <span>@lang('product.quick_order')</span>
                    </button>

                    <!-- Direct Messenger Buttons with prefilled product -->
                    <div class="quick-chat-label">@lang('product.write_us')</div>
                    <div class="quick-chat-row">
                        <a href="{{ $tgHref }}" target="_blank" rel="noopener" class="quick-chat-btn tg" title="Telegram">Telegram</a>
                        <a href="{{ $waHref }}" target="_blank" rel="noopener" class="quick-chat-btn wa" title="WhatsApp">WhatsApp</a>
                        <a href="{{ $vbHref }}" class="quick-chat-btn vb" title="Viber">Viber</a>
                    </div>

                    <hr class="my-3">
                    @php $isOnline = \App\Models\WorkSchedule::isOnlineNow(); @endphp
                    <div class="product-phones">
                        <div class="product-phones-label">
                            <span class="status-dot {{ $isOnline ? 'online' : 'offline' }}"></span>
                            {{ $isOnline ? __('product.online') : __('product.offline') }}
                        </div>
                        <a href="#" class="product-phone-nr" onclick="event.preventDefault();openPhonePopup('060229129', '+37360229129')">
                            <span class="status-dot {{ $isOnline ? 'online' : 'offline' }}"></span>
                            060 229-129
                        </a>
                        <a href="#" class="product-phone-nr" onclick="event.preventDefault();openPhonePopup('067711444', '+37367711444')">
                            <span class="status-dot {{ $isOnline ? 'online' : 'offline' }}"></span>
                            067 711-444
                        </a>
                    </div>
                    <hr class="my-3">
                    <div class="product_info_icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M9.669.864 8 0 6.331.864l-1.858.282-.842 1.68-1.337 1.32L2.6 6l-.306 1.854 1.337 1.32.842 1.68 1.858.282L8 12l1.669-.864 1.858-.282.842-1.68 1.337-1.32L13.4 6l.306-1.854-1.337-1.32-.842-1.68L9.669.864zm1.196 1.193.684 1.365 1.086 1.072L12.387 6l.248 1.506-1.086 1.072-.684 1.365-1.51.229L8 10.874l-1.355-.702-1.51-.229-.684-1.365-1.086-1.072L3.614 6l-.25-1.506 1.087-1.072.684-1.365 1.51-.229L8 1.126l1.356.702 1.509.229z"/>
                            <path d="M4 11.794V16l4-1 4 1v-4.206l-2.018.306L8 13.126 6.018 12.1 4 11.794z"/>
                        </svg>
                        <span><strong>@lang('product.garant'):</strong> {{ $product['garantie'] }} @lang('product.luni')</span>
                    </div>
                    <div class="product_info_icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M0 3.5A1.5 1.5 0 0 1 1.5 2h9A1.5 1.5 0 0 1 12 3.5V5h1.02a1.5 1.5 0 0 1 1.17.563l1.481 1.85a1.5 1.5 0 0 1 .329.938V10.5a1.5 1.5 0 0 1-1.5 1.5H14a2 2 0 1 1-4 0H5a2 2 0 1 1-3.998-.085A1.5 1.5 0 0 1 0 10.5v-7zm1.294 7.456A1.999 1.999 0 0 1 4.732 11h5.536a2.01 2.01 0 0 1 .732-.732V3.5a.5.5 0 0 0-.5-.5h-9a.5.5 0 0 0-.5.5v7a.5.5 0 0 0 .294.456zM12 10a2 2 0 0 1 1.732 1h.768a.5.5 0 0 0 .5-.5V8.35a.5.5 0 0 0-.11-.312l-1.48-1.85A.5.5 0 0 0 13.02 6H12v4zm-9 1a1 1 0 1 0 0 2 1 1 0 0 0 0-2zm9 0a1 1 0 1 0 0 2 1 1 0 0 0 0-2z"/>
                        </svg>
                        <span><strong>@lang('product.livrare')</strong></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- SIMILAR PRODUCTS -->
        <div class="similar-section mt-4">
            <h3 class="similar-heading">@lang('product.similar')</h3>
            {{ \App\Http\Controllers\ProductsController::recomandat($product['category_id'], $product['id']) }}
        </div>
        <hr>
        <div>
            {{ \App\Http\Controllers\MainController::HomeBanners() }}
        </div>
    </div>

    <!-- Lightbox -->
    <div class="product-lightbox" id="lightbox" onclick="closeLightbox()">
        <button class="lightbox-close" onclick="closeLightbox()">&times;</button>
        <button class="lightbox-prev" onclick="event.stopPropagation();lightboxNav(-1)">&#10094;</button>
        <div class="lightbox-img-wrap" onclick="event.stopPropagation()">
            <img src="" id="lightboxImg" class="lightbox-img">
            <img src="/logo.png" class="lightbox-watermark">
        </div>
        <button class="lightbox-next" onclick="event.stopPropagation();lightboxNav(1)">&#10095;</button>
        <div class="lightbox-counter" id="lightboxCounter"></div>
    </div>

    <!-- Phone popup -->
    <div class="phone-popup-overlay" id="phonePopup" onclick="closePhonePopup()">
        <div class="phone-popup" onclick="event.stopPropagation()">
            <div class="phone-popup-title" id="phonePopupNumber"></div>
            <div class="phone-popup-options">
                <a href="#" id="popupCall" class="phone-option"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M1.885.511a1.745 1.745 0 0 1 2.61.163L6.29 2.98c.329.423.445.974.315 1.494l-.547 2.19a.678.678 0 0 0 .178.643l2.457 2.457a.678.678 0 0 0 .644.178l2.189-.547a1.745 1.745 0 0 1 1.494.315l2.306 1.794c.829.645.905 1.87.163 2.611l-1.034 1.034c-.74.74-1.846 1.065-2.877.702a18.634 18.634 0 0 1-7.01-4.42 18.634 18.634 0 0 1-4.42-7.009c-.362-1.03-.037-2.137.703-2.877L1.885.511z"/></svg><span>@lang('product.apel')</span></a>
                <a href="#" id="popupTelegram" target="_blank" class="phone-option tg"><span>Telegram</span></a>
                <a href="#" id="popupViber" class="phone-option vb"><span>Viber</span></a>
                <a href="#" id="popupWhatsapp" target="_blank" class="phone-option wa"><span>WhatsApp</span></a>
            </div>
            <button class="phone-popup-close" onclick="closePhonePopup()">@lang('product.inchide')</button>
        </div>
    </div>

    <!-- Quick Order Modal -->
    <div class="phone-popup-overlay" id="quickOrderModal" onclick="closeQuickOrderModal()">
        <div class="quick-order-box" onclick="event.stopPropagation()">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h4 class="m-0" style="font-size:1.15rem;font-weight:700;color:#2c3e50;">@lang('product.quick_order')</h4>
                <button type="button" class="qo-close-x" onclick="closeQuickOrderModal()">&times;</button>
            </div>
            <p class="text-muted small mb-3">@lang('product.quick_order_sub')</p>
            <div class="qo-product-mini mb-3">
                <strong>{{ \Illuminate\Support\Str::limit($pageTitle, 75) }}</strong>
                <div class="small text-muted">SKU: {{ $product['sku'] }} @if($priceMdl) • <b style="color:#ff6b35;">{{ number_format($priceMdl, 0, '.', ' ') }} @lang('product.mdl')</b>@endif</div>
            </div>
            <div id="qoAlert" style="display:none;" class="mb-2"></div>
            <form id="quickOrderForm">
                <div class="mb-2">
                    <input type="tel" id="qoPhone" class="qo-input" placeholder="@lang('product.your_phone')" required>
                </div>
                <div class="mb-2">
                    <input type="text" id="qoName" class="qo-input" placeholder="@lang('product.your_name')">
                </div>
                <div class="mb-3">
                    <textarea id="qoComment" class="qo-input" rows="2" placeholder="@lang('product.your_comment')" style="height:auto;padding-top:8px;"></textarea>
                </div>
                <button type="submit" class="btn-quick-order" id="qoSubmitBtn">@lang('product.send_order')</button>
            </form>
        </div>
    </div>

    <!-- Mobile Sticky Bottom Bar -->
    <div class="mobile-sticky-bar">
        <div>
            @if($priceMdl)
                <div class="msb-price">{{ number_format($priceMdl, 0, '.', ' ') }} @lang('product.mdl')</div>
            @endif
            <div class="msb-stock">{{ $product['active'] == '1' ? __('product.stoc') : __('product.nostoc') }}</div>
        </div>
        <button type="button" class="msb-btn" onclick="openQuickOrderModal()">@lang('product.quick_order')</button>
    </div>

    <style>
    .product-page-wrap { padding-bottom: 30px; }
    .product-title {
        font-size: 1.45rem;
        font-weight: 700;
        color: #2c3e50;
        margin-bottom: 18px;
        padding-bottom: 12px;
        border-bottom: 2px solid #f0f2f5;
        line-height: 1.3;
    }
    .product-gallery { margin-bottom: 18px; }
    .product-main-image {
        position: relative;
        overflow: hidden;
        border: 1px solid #eaedf0;
        border-radius: 12px;
        background: #fff;
        cursor: zoom-in;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 12px;
    }
    .product-main-img {
        max-width: 100%;
        max-height: 52vh;
        object-fit: contain;
        transition: transform 0.3s ease;
    }
    .product-main-image:hover .product-main-img { transform: scale(1.04); }
    .product-watermark {
        position: absolute;
        bottom: 10px;
        right: 10px;
        height: 24px;
        opacity: 0.38;
        pointer-events: none;
    }
    .product-thumbs {
        display: flex;
        gap: 8px;
        margin-top: 10px;
        overflow-x: auto;
        padding-bottom: 4px;
    }
    .product-thumb {
        width: 72px;
        height: 72px;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        overflow: hidden;
        cursor: pointer;
        flex-shrink: 0;
        background: #fff;
        transition: border-color 0.2s, transform 0.15s;
    }
    .product-thumb:hover, .product-thumb.active { border-color: #ff6b35; }
    .product-thumb img { width: 100%; height: 100%; object-fit: contain; padding: 3px; }

    /* Key Specs Strip */
    .key-specs-box {
        background: #fafbfc;
        border: 1px solid #e9ecef;
        border-radius: 12px;
        padding: 14px 16px;
        margin-bottom: 20px;
    }
    .key-specs-heading {
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #7c8b99;
        margin-bottom: 10px;
    }
    .key-specs-list {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .key-spec-chip {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 6px 11px;
        font-size: 0.83rem;
        line-height: 1.3;
    }
    .key-spec-lbl { color: #64748b; margin-right: 4px; }
    .key-spec-val { color: #1e293b; font-weight: 600; }

    /* Modern Tabs */
    .prod-tabs-wrap { margin-top: 10px; }
    .prod-tabs-nav {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 14px;
        border-bottom: 2px solid #eef1f4;
        padding-bottom: 10px;
    }
    .prod-tab-btn {
        border: 1px solid #e2e8f0;
        background: #fff;
        color: #475569;
        font-size: 0.9rem;
        font-weight: 600;
        padding: 8px 16px;
        border-radius: 999px;
        cursor: pointer;
        transition: all 0.15s;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .prod-tab-btn:hover { border-color: #ff6b35; color: #ff6b35; }
    .prod-tab-btn.active {
        background: #ff6b35;
        border-color: #ff6b35;
        color: #fff;
        box-shadow: 0 4px 10px rgba(255, 107, 53, 0.25);
    }
    .prod-tab-badge {
        font-size: 0.72rem;
        padding: 1px 7px;
        border-radius: 999px;
        background: rgba(0,0,0,0.08);
    }
    .prod-tab-btn.active .prod-tab-badge { background: rgba(255,255,255,0.25); color: #fff; }
    .prod-tab-pane { display: none; }
    .prod-tab-pane.active { display: block; }
    .prod-desc-card {
        background: #fff;
        border: 1px solid #e9ecef;
        border-radius: 12px;
        padding: 18px 20px;
        line-height: 1.65;
        color: #334155;
        font-size: 0.94rem;
    }
    .prod-delivery-list { list-style: none; padding: 0; margin: 0; }
    .prod-delivery-list li {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 0;
        border-bottom: 1px solid #f1f5f9;
    }
    .prod-delivery-list li:last-child { border-bottom: none; }
    .deliv-dot { width: 8px; height: 8px; border-radius: 50%; background: #ff6b35; flex-shrink: 0; }

    /* Sticky Right Card */
    .product-sticky-card {
        position: sticky;
        top: 20px;
        background: #fff;
        border: 1px solid #e9ecef;
        border-top: 3px solid #ff6b35;
        border-radius: 14px;
        padding: 20px;
        box-shadow: 0 4px 18px rgba(44, 62, 80, 0.06);
    }
    .sku-copy-btn {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 3px 8px;
        font-size: 0.78rem;
        color: #475569;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.15s;
    }
    .sku-copy-btn:hover { border-color: #ff6b35; color: #ff6b35; }
    .stock-pill {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 700;
    }
    .stock-in { background: #ecfdf5; color: #059669; }
    .stock-out { background: #fef2f2; color: #dc2626; }
    .price-box-wrap { margin-bottom: 14px; }
    .product_price { color: #ff6b35 !important; }
    .product_price .price_main { font-size: 1.75rem; font-weight: 800; line-height: 1.15; }
    .product_price .price_currency { font-size: 1.05rem; font-weight: 700; }
    .product_price .price_small { color: #7c8b99 !important; font-size: 0.84rem; display: block; margin-top: 2px; }

    .btn-quick-order {
        width: 100%;
        height: 46px;
        border: none;
        border-radius: 10px;
        background: linear-gradient(135deg, #ff6b35 0%, #f9571e 100%);
        color: #fff;
        font-size: 0.98rem;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-shadow: 0 6px 14px rgba(255, 107, 53, 0.28);
        transition: transform 0.12s, box-shadow 0.15s;
    }
    .btn-quick-order:hover { transform: translateY(-1px); box-shadow: 0 9px 20px rgba(255, 107, 53, 0.35); }
    .quick-chat-label {
        font-size: 0.75rem;
        color: #7c8b99;
        text-align: center;
        margin: 12px 0 6px;
    }
    .quick-chat-row {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 6px;
    }
    .quick-chat-btn {
        text-align: center;
        padding: 7px 6px;
        border-radius: 8px;
        font-size: 0.8rem;
        font-weight: 600;
        color: #fff !important;
        text-decoration: none !important;
        transition: opacity 0.15s, transform 0.12s;
    }
    .quick-chat-btn:hover { opacity: 0.92; transform: translateY(-1px); }
    .quick-chat-btn.tg { background: #0088cc; }
    .quick-chat-btn.wa { background: #25d366; }
    .quick-chat-btn.vb { background: #7360f2; }

    .product-phones { text-align: center; }
    .product-phones-label { font-size: 0.78rem; color: #ff6b35; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.06em; font-weight: 600; display: flex; align-items: center; justify-content: center; gap: 6px; }
    .product-phone-nr {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        font-size: 1.22rem;
        font-weight: 700;
        color: #2c3e50;
        text-decoration: none;
        line-height: 1.55;
    }
    .product-phone-nr:hover { color: #ff6b35; }
    .product_info_icon {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 6px 0;
        font-size: 0.88rem;
        color: #334155;
    }
    .product_info_icon svg { color: #ff6b35; fill: #ff6b35; flex-shrink: 0; }
    .status-dot { display: inline-block; width: 9px; height: 9px; border-radius: 50%; flex-shrink: 0; }
    .status-dot.online { background: #2ecc71; box-shadow: 0 0 6px rgba(46, 204, 113, 0.6); animation: pulse-green 2s infinite; }
    .status-dot.offline { background: #e74c3c; }
    @keyframes pulse-green {
        0% { box-shadow: 0 0 0 0 rgba(46, 204, 113, 0.5); }
        70% { box-shadow: 0 0 0 6px rgba(46, 204, 113, 0); }
        100% { box-shadow: 0 0 0 0 rgba(46, 204, 113, 0); }
    }
    .similar-heading {
        font-size: 1.2rem;
        font-weight: 700;
        color: #2c3e50;
        margin-bottom: 14px;
        padding-left: 10px;
        border-left: 3px solid #ff6b35;
    }

    /* Lightbox & Popups */
    .product-lightbox { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.9); z-index: 9999; align-items: center; justify-content: center; }
    .product-lightbox.open { display: flex; }
    .lightbox-img { max-width: 90%; max-height: 90vh; object-fit: contain; border-radius: 4px; display: block; }
    .lightbox-img-wrap { position: relative; max-width: 90%; max-height: 90vh; line-height: 0; }
    .lightbox-img-wrap .lightbox-img { max-width: 100%; max-height: 90vh; }
    .lightbox-close { position: absolute; top: 15px; right: 25px; color: #fff; font-size: 35px; cursor: pointer; background: none; border: none; z-index: 10; }
    .lightbox-prev, .lightbox-next { position: absolute; top: 50%; transform: translateY(-50%); color: #fff; font-size: 30px; cursor: pointer; background: rgba(255,255,255,0.15); border: none; padding: 15px 12px; border-radius: 4px; }
    .lightbox-prev { left: 15px; }
    .lightbox-next { right: 15px; }
    .lightbox-counter { position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%); color: #ccc; font-size: 14px; }
    .lightbox-watermark { position: absolute; bottom: 8px; right: 8px; height: 25px; opacity: 0.4; pointer-events: none; }

    .phone-popup-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(15,23,42,0.55); z-index: 9999; align-items: center; justify-content: center; padding: 16px; }
    .phone-popup-overlay.open { display: flex; }
    .phone-popup { background: #fff; border-radius: 16px; padding: 26px; width: 320px; text-align: center; box-shadow: 0 20px 60px rgba(0,0,0,0.3); }
    .phone-popup-title { font-size: 1.35rem; font-weight: 700; color: #2c3e50; margin-bottom: 18px; }
    .phone-popup-options { display: flex; flex-direction: column; gap: 10px; }
    .phone-option { display: flex; align-items: center; justify-content: center; gap: 10px; padding: 11px 16px; border-radius: 10px; text-decoration: none; font-size: 0.96rem; font-weight: 600; color: #fff !important; background: #2c3e50; }
    .phone-option.tg { background: #0088cc; }
    .phone-option.vb { background: #7360f2; }
    .phone-option.wa { background: #25d366; }
    .phone-popup-close { margin-top: 14px; background: none; border: none; color: #94a3b8; font-size: 0.9rem; cursor: pointer; }

    .quick-order-box { background: #fff; border-radius: 16px; padding: 24px; width: 100%; max-width: 410px; box-shadow: 0 20px 60px rgba(0,0,0,0.28); }
    .qo-close-x { background: none; border: none; font-size: 1.6rem; line-height: 1; color: #94a3b8; cursor: pointer; }
    .qo-product-mini { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 12px; font-size: 0.86rem; color: #2c3e50; }
    .qo-input { width: 100%; height: 42px; padding: 0 12px; border: 1.5px solid #dce2e8; border-radius: 9px; font-size: 0.92rem; outline: none; }
    .qo-input:focus { border-color: #ff6b35; box-shadow: 0 0 0 3px rgba(255,107,53,0.12); }

    /* Mobile Sticky Bar */
    .mobile-sticky-bar { display: none; }
    @media (max-width: 767px) {
        .product-page-wrap { padding-bottom: 84px; }
        .product-title { font-size: 1.15rem; }
        .product-thumb { width: 56px; height: 56px; }
        .product-main-img { max-height: 42vh; }
        .product-sticky-card { position: static; }
        .mobile-sticky-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: fixed;
            left: 0; right: 0; bottom: 0;
            background: #fff;
            border-top: 1px solid #e2e8f0;
            padding: 10px 16px;
            z-index: 990;
            box-shadow: 0 -4px 16px rgba(0,0,0,0.08);
        }
        .msb-price { font-size: 1.15rem; font-weight: 800; color: #ff6b35; line-height: 1.1; }
        .msb-stock { font-size: 0.72rem; color: #64748b; }
        .msb-btn {
            background: #ff6b35;
            color: #fff;
            border: none;
            border-radius: 9px;
            padding: 10px 18px;
            font-weight: 700;
            font-size: 0.9rem;
            cursor: pointer;
        }
    }
    </style>

    <script>
    var productImages = @json(collect($imgList)->map(function($img) { return \App\Http\Controllers\CategoryController::product_img_url($img, '@800'); })->values());
    var currentLightboxIdx = 0;

    function changeMainImage(thumb, src) {
        document.getElementById('mainImage').src = src;
        document.querySelectorAll('.product-thumb').forEach(function(t) { t.classList.remove('active'); });
        thumb.classList.add('active');
    }

    document.getElementById('mainImageWrap').addEventListener('click', function() {
        if (!productImages.length) return;
        var currentSrc = document.getElementById('mainImage').src;
        currentLightboxIdx = productImages.findIndex(function(s) { return currentSrc.indexOf(s.split('/').pop()) !== -1; });
        if (currentLightboxIdx < 0) currentLightboxIdx = 0;
        openLightbox(currentLightboxIdx);
    });

    function openLightbox(idx) {
        currentLightboxIdx = idx;
        document.getElementById('lightboxImg').src = productImages[idx];
        document.getElementById('lightboxCounter').textContent = (idx + 1) + ' / ' + productImages.length;
        document.getElementById('lightbox').classList.add('open');
        document.body.style.overflow = 'hidden';
    }
    function closeLightbox() {
        document.getElementById('lightbox').classList.remove('open');
        document.body.style.overflow = '';
    }
    function lightboxNav(dir) {
        currentLightboxIdx += dir;
        if (currentLightboxIdx < 0) currentLightboxIdx = productImages.length - 1;
        if (currentLightboxIdx >= productImages.length) currentLightboxIdx = 0;
        document.getElementById('lightboxImg').src = productImages[currentLightboxIdx];
        document.getElementById('lightboxCounter').textContent = (currentLightboxIdx + 1) + ' / ' + productImages.length;
    }

    var prefillChatMsg = @json($prefillText);
    function openPhonePopup(local, intl) {
        document.getElementById('phonePopupNumber').textContent = local.replace(/(\d{3})(\d{3})(\d{3})/, '$1 $2-$3');
        document.getElementById('popupCall').href = 'tel:' + local;
        document.getElementById('popupTelegram').href = 'https://t.me/' + intl + '?text=' + encodeURIComponent(prefillChatMsg);
        document.getElementById('popupViber').href = 'viber://chat?number=' + encodeURIComponent(intl);
        document.getElementById('popupWhatsapp').href = 'https://wa.me/' + intl.replace('+', '') + '?text=' + encodeURIComponent(prefillChatMsg);
        document.getElementById('phonePopup').classList.add('open');
    }
    function closePhonePopup() { document.getElementById('phonePopup').classList.remove('open'); }

    function openQuickOrderModal() {
        document.getElementById('quickOrderModal').classList.add('open');
        document.getElementById('qoPhone').focus();
    }
    function closeQuickOrderModal() { document.getElementById('quickOrderModal').classList.remove('open'); }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') { closeLightbox(); closePhonePopup(); closeQuickOrderModal(); }
        if (document.getElementById('lightbox').classList.contains('open')) {
            if (e.key === 'ArrowLeft') lightboxNav(-1);
            if (e.key === 'ArrowRight') lightboxNav(1);
        }
    });

    // Tabs switching
    document.querySelectorAll('.prod-tab-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var targetId = this.getAttribute('data-prod-tab');
            document.querySelectorAll('.prod-tab-btn').forEach(function(b) { b.classList.remove('active'); });
            document.querySelectorAll('.prod-tab-pane').forEach(function(p) { p.classList.remove('active'); });
            this.classList.add('active');
            var pane = document.getElementById(targetId);
            if (pane) pane.classList.add('active');
        });
    });

    // Copy SKU
    var copySkuBtn = document.getElementById('copySkuBtn');
    if (copySkuBtn) {
        copySkuBtn.addEventListener('click', function() {
            var sku = this.getAttribute('data-sku');
            if (navigator.clipboard) navigator.clipboard.writeText(sku);
            var orig = this.innerHTML;
            this.innerHTML = '<span>✓ @lang("product.copied")</span>';
            var self = this;
            setTimeout(function() { self.innerHTML = orig; }, 1400);
        });
    }

    // Quick Order AJAX submit
    document.getElementById('quickOrderForm').addEventListener('submit', function(e) {
        e.preventDefault();
        var btn = document.getElementById('qoSubmitBtn');
        var alertEl = document.getElementById('qoAlert');
        btn.disabled = true;
        btn.textContent = @json(__('product.sending'));

        fetch(@json(route('product.quick_order')), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': @json(csrf_token())
            },
            body: JSON.stringify({
                product_id: {{ (int) $product['id'] }},
                phone: document.getElementById('qoPhone').value.trim(),
                name: document.getElementById('qoName').value.trim(),
                comment: document.getElementById('qoComment').value.trim(),
                url: window.location.href
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            alertEl.style.display = 'block';
            if (data.ok) {
                alertEl.className = 'alert alert-success py-2 small mb-2';
                alertEl.textContent = data.message;
                document.getElementById('quickOrderForm').reset();
            } else {
                alertEl.className = 'alert alert-danger py-2 small mb-2';
                alertEl.textContent = data.message || @json(__('product.order_error'));
            }
            btn.disabled = false;
            btn.textContent = @json(__('product.send_order'));
        })
        .catch(function() {
            alertEl.style.display = 'block';
            alertEl.className = 'alert alert-danger py-2 small mb-2';
            alertEl.textContent = @json(__('product.order_error'));
            btn.disabled = false;
            btn.textContent = @json(__('product.send_order'));
        });
    });
    </script>
@endsection
