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
    $vbHref = 'viber://chat?number=' . rawurlencode('+37367711444');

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

        <div class="product-layout-grid">
            <!-- 1. GALLERY (Left Top on Desktop, 1st on Mobile) -->
            <div class="product-grid-gallery">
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
            </div>

            <!-- 2. STICKY BUY CARD (Right Column on Desktop, 2nd right after Gallery on Mobile) -->
            <div class="product-grid-buy">
                <div class="buy-card">
                    <!-- Top Meta: Stock + Copyable SKU -->
                    <div class="buy-meta-row">
                        @if($product['active'] == '0')
                            <span class="stock-pill stock-out"><span class="stock-dot"></span>@lang('product.nostoc')</span>
                        @else
                            <span class="stock-pill stock-in"><span class="stock-dot"></span>@lang('product.stoc')</span>
                        @endif
                        <button type="button" class="sku-copy-btn" id="copySkuBtn" data-sku="{{ $product['sku'] }}" title="@lang('product.articul') {{ $product['sku'] }}">
                            <span>{{ $product['sku'] }}</span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="currentColor" viewBox="0 0 16 16"><path d="M4 1.5H3a2 2 0 0 0-2 2V14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V3.5a2 2 0 0 0-2-2h-1v1h1a1 1 0 0 1 1 1V14a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V3.5a1 1 0 0 1 1-1h1v-1z"/><path d="M9.5 1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-3a.5.5 0 0 1-.5-.5v-1a.5.5 0 0 1 .5-.5h3zm-3-1A1.5 1.5 0 0 0 5 1.5v1A1.5 1.5 0 0 0 6.5 4h3A1.5 1.5 0 0 0 11 2.5v-1A1.5 1.5 0 0 0 9.5 0h-3z"/></svg>
                        </button>
                    </div>

                    <!-- Clean Price Block -->
                    <div class="buy-price-block">
                        @if(!is_null($priceMdl))
                            @if(!empty($priceData['is_promo']))
                                <div class="buy-promo-row">
                                    <span class="buy-promo-badge">
                                        PROMO{{ !empty($priceData['discount_percent']) ? ' -' . $priceData['discount_percent'] . '%' : '' }}
                                    </span>
                                    @if(!empty($priceData['old_price_mdl']))
                                        <span class="buy-old-price">{{ number_format($priceData['old_price_mdl'], 0, '.', ' ') }} @lang('product.mdl')</span>
                                    @endif
                                </div>
                            @endif
                            <div class="buy-price-row">
                                <span class="buy-price-val {{ !empty($priceData['is_promo']) ? 'promo' : '' }}">{{ number_format($priceMdl, 0, '.', ' ') }}</span>
                                <span class="buy-price-cur">@lang('product.mdl')</span>
                                <span class="buy-price-vat">@lang('product.incltva')</span>
                            </div>
                            <div class="buy-price-alt">
                                ≈ {{ number_format($priceData['price_usd'], 0, '.', ' ') }} $ &middot; ≈ {{ number_format($priceData['price_eur'], 0, '.', ' ') }} &euro;
                            </div>
                        @endif
                    </div>

                    <!-- Primary CTA -->
                    <button type="button" class="btn-quick-order" onclick="openQuickOrderModal()">
                        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="currentColor" viewBox="0 0 16 16"><path d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .491.592l-1.5 8A.5.5 0 0 1 13 12H4a.5.5 0 0 1-.491-.408L2.01 3.607 1.61 2H.5a.5.5 0 0 1-.5-.5zM5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm-7 1a1 1 0 1 1 0 2 1 1 0 0 1 0-2zm7 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/></svg>
                        <span>@lang('product.quick_order')</span>
                    </button>

                    <!-- Subtle Messenger Pills -->
                    <div class="buy-chat-row">
                        <a href="{{ $tgHref }}" target="_blank" rel="noopener" class="buy-chat-pill tg" title="Telegram">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16"><path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zM8.287 5.906c-.778.324-2.334.994-4.666 2.01-.378.15-.577.298-.595.442-.03.243.275.339.69.47l.175.055c.408.133.958.288 1.243.294.26.006.549-.1.868-.32 2.179-1.471 3.304-2.214 3.374-2.23.05-.012.12-.026.166.016.047.041.042.12.037.141-.03.129-1.227 1.241-1.846 1.817-.193.18-.33.307-.358.336a8.154 8.154 0 0 1-.188.186c-.38.366-.664.64.015 1.088.327.216.589.393.85.571.284.194.568.387.936.629.094.06.183.125.27.187.331.236.619.441.956.401.196-.023.399-.202.501-.764.241-1.33.715-4.215.826-5.39a2.015 2.015 0 0 0-.02-.317.721.721 0 0 0-.244-.448c-.15-.118-.353-.14-.443-.14-.423.008-.966.253-1.29.41z"/></svg>
                            <span>Telegram</span>
                        </a>
                        <a href="{{ $waHref }}" target="_blank" rel="noopener" class="buy-chat-pill wa" title="WhatsApp">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16"><path d="M13.601 2.326A7.854 7.854 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.933 7.933 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.898 7.898 0 0 0 13.6 2.326zM7.994 14.521a6.573 6.573 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.557 6.557 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592zm3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.729.729 0 0 0-.529.247c-.182.198-.691.677-.691 1.654 0 .977.71 1.916.81 2.049.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232z"/></svg>
                            <span>WhatsApp</span>
                        </a>
                        <a href="{{ $vbHref }}" class="buy-chat-pill vb" title="Viber">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16"><path d="M11.176 14.429c-2.665 0-4.826-1.8-4.826-4.018 0-2.22 2.159-4.02 4.826-4.02S16 8.191 16 10.411c0 1.21-.65 2.301-1.666 3.036a.324.324 0 0 0-.12.366l.218.81a.616.616 0 0 1 .029.117.166.166 0 0 1-.162.162.2.2 0 0 1-.092-.03l-1.057-.61a.519.519 0 0 0-.256-.074.509.509 0 0 0-.142.021 5.668 5.668 0 0 1-1.576.22z"/><path d="M0 6.826c0 1.455.781 2.765 2.001 3.656a.385.385 0 0 1 .143.439l-.161.6-.1.373a.499.499 0 0 0-.032.14.192.192 0 0 0 .193.193c.039 0 .077-.01.111-.029l1.268-.733a.622.622 0 0 1 .308-.088c.058 0 .116.009.171.025a6.83 6.83 0 0 0 1.625.26 4.45 4.45 0 0 1-.177-1.251c0-2.936 2.785-5.02 5.824-5.02.05 0 .1 0 .15.002C10.587 3.429 8.392 2 5.796 2 2.596 2 0 4.16 0 6.826z"/></svg>
                            <span>Viber</span>
                        </a>
                    </div>

                    <!-- Wishlist & Compare Actions -->
                    <div class="buy-tools-row">
                        <button type="button" class="buy-tool-btn wish" data-wishlist-id="{{ $product['id'] }}">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M8 1.314C12.438-3.248 23.534 4.735 8 15-7.534 4.736 3.562-3.248 8 1.314z"/></svg>
                            <span>@lang('tools.wishlist_short')</span>
                        </button>
                        <button type="button" class="buy-tool-btn cmp" data-compare-id="{{ $product['id'] }}">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16"><path d="M1 11a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1v-3zm5-4a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v7a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V7zm5-5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1V2z"/></svg>
                            <span>@lang('tools.compare_short')</span>
                        </button>
                    </div>

                    <!-- Compact Phones Box -->
                    @php $isOnline = \App\Models\WorkSchedule::isOnlineNow(); @endphp
                    <div class="buy-phones-box">
                        <div class="buy-online-status">
                            <span class="status-dot {{ $isOnline ? 'online' : 'offline' }}"></span>
                            <span>{{ $isOnline ? __('product.online') : __('product.offline') }}</span>
                        </div>
                        <div class="buy-phones-grid">
                            <a href="#" class="buy-phone-link" onclick="event.preventDefault();openPhonePopup('060229129', '+37360229129')">060 229-129</a>
                            <a href="#" class="buy-phone-link" onclick="event.preventDefault();openPhonePopup('067711444', '+37367711444')">067 711-444</a>
                        </div>
                    </div>

                    <!-- Clean Trust Benefits -->
                    <div class="buy-benefits">
                        <div class="buy-benefit-item">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M9.669.864 8 0 6.331.864l-1.858.282-.842 1.68-1.337 1.32L2.6 6l-.306 1.854 1.337 1.32.842 1.68 1.858.282L8 12l1.669-.864 1.858-.282.842-1.68 1.337-1.32L13.4 6l.306-1.854-1.337-1.32-.842-1.68L9.669.864z"/><path d="M4 11.794V16l4-1 4 1v-4.206l-2.018.306L8 13.126 6.018 12.1 4 11.794z"/></svg>
                            <span>@lang('product.garant'): <strong>{{ $product['garantie'] }} @lang('product.luni')</strong></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. KEY SPECS & TABS (Left Bottom on Desktop, 3rd after Buy Card on Mobile) -->
            <div class="product-grid-details">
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
                                <li><span class="deliv-dot"></span> @lang('product.delivery_info_2')</li>
                                <li><span class="deliv-dot"></span> @lang('product.delivery_info_3') ({{ $product['garantie'] }} @lang('product.luni'))</li>
                            </ul>
                        </div>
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
                <input type="text" id="qoWebsite" name="website" value="" autocomplete="off" tabindex="-1" style="position:absolute;left:-9999px;opacity:0;height:0;width:0;" aria-hidden="true">
                <input type="hidden" id="qoFormTs" value="0">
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
    .product-layout-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 360px;
        column-gap: 24px;
        row-gap: 0;
        align-items: stretch;
    }
    .product-grid-gallery { grid-column: 1; grid-row: 1; min-width: 0; max-width: 100%; }
    .product-grid-details { grid-column: 1; grid-row: 2; min-width: 0; max-width: 100%; }
    .product-grid-buy { grid-column: 2; grid-row: 1 / span 2; min-width: 0; max-width: 100%; }
    @media (max-width: 991px) {
        .product-layout-grid {
            grid-template-columns: minmax(0, 1fr);
            row-gap: 18px;
        }
        .product-grid-gallery { grid-column: 1; grid-row: 1; }
        .product-grid-buy { grid-column: 1; grid-row: 2; }
        .product-grid-details { grid-column: 1; grid-row: 3; }
        .buy-card { position: static; }
    }
    .product-title {
        font-size: 1.45rem;
        font-weight: 700;
        color: #2c3e50;
        margin-bottom: 18px;
        padding-bottom: 12px;
        border-bottom: 2px solid #f0f2f5;
        line-height: 1.3;
        overflow-wrap: anywhere;
        word-break: break-word;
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
        height: 440px;
        padding: 16px;
    }
    .product-main-img {
        max-width: 100%;
        max-height: 100%;
        width: auto;
        height: auto;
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
        overflow-wrap: anywhere;
        overflow-x: auto;
    }
    .prod-desc-card img,
    .prod-desc-card iframe,
    .prod-desc-card table {
        max-width: 100%;
        height: auto;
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

    /* Clean Scoped Sticky Buy Card (isolated from legacy main.css) */
    .buy-card {
        position: -webkit-sticky;
        position: sticky;
        top: 20px;
        background: #fff;
        border: 1px solid #e6eaf0;
        border-radius: 14px;
        padding: 20px 22px;
        box-shadow: 0 6px 24px rgba(15, 23, 42, 0.05);
    }
    .buy-meta-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 16px;
    }
    .stock-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 600;
    }
    .stock-dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
    .stock-in { background: #ecfdf5; color: #059669; }
    .stock-out { background: #fef2f2; color: #dc2626; }
    .sku-copy-btn {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 7px;
        padding: 4px 9px;
        font-size: 0.76rem;
        font-weight: 500;
        color: #64748b;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.15s;
    }
    .sku-copy-btn:hover { border-color: #ff6b35; color: #ff6b35; background: #fff7f4; }

    .buy-price-block {
        margin-bottom: 16px;
        padding-bottom: 16px;
        border-bottom: 1px solid #f1f5f9;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        font-variant-numeric: tabular-nums;
    }
    .buy-promo-row {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 6px;
    }
    .buy-promo-badge {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        border-radius: 999px;
        background: #e11d48;
        color: #fff;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.03em;
    }
    .buy-old-price {
        font-size: 0.96rem;
        color: #94a3b8;
        text-decoration: line-through;
        font-weight: 500;
    }
    .buy-price-row {
        display: flex;
        align-items: baseline;
        flex-wrap: wrap;
        gap: 6px;
    }
    .buy-price-val {
        font-size: 2rem;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.015em;
        line-height: 1.1;
    }
    .buy-price-val.promo { color: #0f172a; }
    .buy-price-cur {
        font-size: 0.98rem;
        font-weight: 600;
        color: #64748b;
    }
    .buy-price-vat {
        margin-left: auto;
        font-size: 0.74rem;
        color: #94a3b8;
    }
    .buy-price-alt {
        margin-top: 5px;
        font-size: 0.84rem;
        color: #64748b;
    }

    .btn-quick-order {
        width: 100%;
        height: 46px;
        border: none;
        border-radius: 10px;
        background: linear-gradient(135deg, #ff6b35 0%, #f2551d 100%);
        color: #fff;
        font-size: 0.95rem;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-shadow: 0 6px 16px rgba(255, 107, 53, 0.25);
        transition: transform 0.12s, box-shadow 0.15s;
    }
    .btn-quick-order:hover { transform: translateY(-1px); box-shadow: 0 9px 20px rgba(255, 107, 53, 0.34); }

    .buy-chat-row {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 7px;
        margin-top: 10px;
    }
    .buy-chat-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        height: 36px;
        border-radius: 9px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        font-size: 0.78rem;
        font-weight: 600;
        color: #334155 !important;
        text-decoration: none !important;
        transition: all 0.15s;
    }
    .buy-chat-pill.tg svg { color: #0088cc; }
    .buy-chat-pill.wa svg { color: #25d366; }
    .buy-chat-pill.vb svg { color: #7360f2; }
    .buy-chat-pill.tg:hover { border-color: #0088cc; background: rgba(0,136,204,0.07); color: #0088cc !important; }
    .buy-chat-pill.wa:hover { border-color: #25d366; background: rgba(37,211,102,0.08); color: #16a34a !important; }
    .buy-chat-pill.vb:hover { border-color: #7360f2; background: rgba(115,96,242,0.08); color: #7360f2 !important; }

    .buy-phones-box {
        margin-top: 14px;
        padding: 12px 14px;
        background: #f8fafc;
        border: 1px solid #eef2f6;
        border-radius: 10px;
    }
    .buy-online-status {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        font-size: 0.74rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 8px;
    }
    .buy-phones-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
    }
    .buy-phone-link {
        text-align: center;
        padding: 6px 8px;
        border-radius: 7px;
        background: #fff;
        border: 1px solid #e2e8f0;
        font-size: 0.9rem;
        font-weight: 700;
        color: #1e293b !important;
        text-decoration: none !important;
        transition: border-color 0.15s, color 0.15s;
    }
    .buy-phone-link:hover { border-color: #ff6b35; color: #ff6b35 !important; }

    .buy-benefits {
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid #f1f5f9;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .buy-benefit-item {
        display: flex;
        align-items: center;
        gap: 9px;
        font-size: 0.84rem;
        color: #475569;
    }
    .buy-benefit-item svg { color: #ff6b35; flex-shrink: 0; }
    .status-dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
    .status-dot.online { background: #10b981; box-shadow: 0 0 6px rgba(16, 185, 129, 0.55); animation: pulse-green 2s infinite; }
    .status-dot.offline { background: #ef4444; }
    @keyframes pulse-green {
        0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.5); }
        70% { box-shadow: 0 0 0 5px rgba(16, 185, 129, 0); }
        100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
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
        .product-title { font-size: 1.15rem; padding-left: 0; }
        .product-thumb { width: 56px; height: 56px; }
        .product-main-image { height: 270px; padding: 12px; }
        .product-main-img { max-height: 100%; }
        .buy-card { position: static; padding: 16px; }
        .buy-meta-row { flex-wrap: wrap; }
        .buy-chat-pill { font-size: 0.74rem; gap: 4px; padding: 0 4px; }
        .buy-phone-link { font-size: 0.84rem; padding: 6px 4px; }
        .prod-tab-btn { font-size: 0.82rem; padding: 7px 12px; }
        .prod-desc-card { padding: 14px; font-size: 0.9rem; }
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
        .msb-price { font-size: 1.15rem; font-weight: 700; color: #0f172a; line-height: 1.1; font-variant-numeric: tabular-nums; }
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
        document.getElementById('qoFormTs').value = Math.floor(Date.now() / 1000);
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
                website: document.getElementById('qoWebsite').value,
                form_ts: parseInt(document.getElementById('qoFormTs').value || '0', 10),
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
