@extends('layouts.layouts')

@section('title', __('tools.compare'))
@section('description', __('tools.compare'))
@section('keywords', 'compare, comp.md')

@section('content')
@php $loc = session('locale', 'ro'); @endphp
<div class="wrapper py-2">
    <div class="tools-page-head">
        <div>
            <h1 class="tools-page-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="#ff6b35" viewBox="0 0 16 16"><path d="M1 11a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1v-3zm5-4a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v7a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V7zm5-5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1V2z"/></svg>
                <span>@lang('tools.compare')</span>
                <span class="tools-count-pill">{{ $products->count() }} / 4</span>
            </h1>
        </div>
        @if($products->count() > 0)
            <div class="d-flex align-items-center" style="gap:12px;">
                @if($products->count() > 1)
                    <label class="cmp-diff-toggle">
                        <input type="checkbox" id="cmpOnlyDiff">
                        <span>@lang('tools.only_diff')</span>
                    </label>
                @endif
                <form action="{{ route('tools.compare.clear') }}" method="POST" onsubmit="return confirm('@lang('tools.clear_all')?')">
                    @csrf
                    <button type="submit" class="tools-clear-btn">@lang('tools.clear_all')</button>
                </form>
            </div>
        @endif
    </div>

    @if($products->count() > 0)
        <div class="cmp-table-wrap">
            <table class="cmp-table">
                <thead>
                    <tr>
                        <th class="cmp-label-col">@lang('tools.compare_short')</th>
                        @foreach($products as $p)
                            @php
                                $thumb = \App\Http\Controllers\CategoryController::produs_thumb($p->id);
                                $thumbSrc = \App\Http\Controllers\CategoryController::product_img_url($thumb, '@300');
                                $priceInfo = \App\Services\PricingService::resolveProductPrice($p);
                                $priceMdl = $priceInfo['price_mdl'];
                                $isPromo = !empty($priceInfo['is_promo']);
                                $oldPriceMdl = $priceInfo['old_price_mdl'] ?? null;
                                $pName = $loc === 'ru' ? ($p->name_ru ?: $p->name) : ($p->name_ro ?: $p->name);
                                $pUrl = '/' . $loc . '/product/' . $p->slug;
                            @endphp
                            <th class="cmp-prod-col">
                                <button type="button" class="cmp-remove-btn" data-remove-compare="{{ $p->id }}" title="@lang('tools.remove')">&times;</button>
                                <a href="{{ $pUrl }}" class="cmp-img-link">
                                    <img src="{{ $thumbSrc }}" alt="{{ $pName }}">
                                </a>
                                <a href="{{ $pUrl }}" class="cmp-prod-name">{{ $pName }}</a>
                                <div class="cmp-prod-price" style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;font-variant-numeric:tabular-nums;">
                                    @if($isPromo && $oldPriceMdl)
                                        <div style="font-size:0.76rem;color:#94a3b8;text-decoration:line-through;font-weight:500;">
                                            {{ number_format($oldPriceMdl, 0, '.', ' ') }} @lang('product.mdl')
                                        </div>
                                    @endif
                                    @if($priceMdl)
                                        <span style="font-weight:700;color:{{ $isPromo ? '#ea580c' : '#0f172a' }};">{{ number_format($priceMdl, 0, '.', ' ') }}</span> <span style="font-size:0.8rem;font-weight:600;color:#64748b;">@lang('product.mdl')</span>
                                    @endif
                                </div>
                                <a href="{{ $pUrl }}" class="cmp-view-btn">{{ $loc === 'ru' ? 'Открыть' : 'Vezi produsul' }}</a>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <!-- Standard Rows -->
                    <tr class="cmp-row" data-diff="1">
                        <td class="cmp-label-col">@lang('tools.availability')</td>
                        @foreach($products as $p)
                            <td>
                                @if((int)$p->active === 1)
                                    <span class="cmp-badge-in">@lang('product.stoc')</span>
                                @else
                                    <span class="cmp-badge-out">@lang('product.nostoc')</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                    <tr class="cmp-row" data-diff="1">
                        <td class="cmp-label-col">@lang('tools.sku')</td>
                        @foreach($products as $p)
                            <td><code>{{ $p->sku }}</code></td>
                        @endforeach
                    </tr>
                    <tr class="cmp-row" data-diff="1">
                        <td class="cmp-label-col">@lang('tools.warranty')</td>
                        @foreach($products as $p)
                            <td>{{ (int)$p->garantie }} @lang('product.luni')</td>
                        @endforeach
                    </tr>

                    <!-- Dynamic Spec Rows -->
                    @foreach($specRows as $row)
                        <tr class="cmp-row {{ $row['diff'] && $products->count() > 1 ? 'cmp-row-diff' : '' }}" data-diff="{{ $row['diff'] ? '1' : '0' }}">
                            <td class="cmp-label-col">{{ $row['label'] }}</td>
                            @foreach($products as $p)
                                <td>{{ $row['values'][$p->id] ?? '—' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="tools-empty-card">
            <div class="tools-empty-icon">⚖</div>
            <h3>@lang('tools.empty_compare')</h3>
            <p>@lang('tools.empty_compare_sub')</p>
            <a href="/{{ $loc }}" class="tools-primary-btn">@lang('tools.back_catalog')</a>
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
.cmp-diff-toggle {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    margin: 0;
    font-size: 0.86rem;
    font-weight: 600;
    color: #334155;
    cursor: pointer;
    background: #fff;
    border: 1px solid #e2e8f0;
    padding: 6px 12px;
    border-radius: 8px;
}
.cmp-diff-toggle input { width: 15px; height: 15px; accent-color: #ff6b35; cursor: pointer; }
.tools-clear-btn {
    border: 1px solid #e2e8f0;
    background: #fff;
    color: #64748b;
    border-radius: 8px;
    padding: 6px 14px;
    font-size: 0.84rem;
    font-weight: 600;
    cursor: pointer;
}
.tools-clear-btn:hover { border-color: #ef4444; color: #ef4444; }

.cmp-table-wrap {
    overflow-x: auto;
    background: #fff;
    border: 1px solid #e6eaf0;
    border-top: 3px solid #ff6b35;
    border-radius: 14px;
    box-shadow: 0 4px 18px rgba(15, 23, 42, 0.05);
}
.cmp-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 640px;
}
.cmp-table th, .cmp-table td {
    padding: 12px 16px;
    border-bottom: 1px solid #f1f5f9;
    border-right: 1px solid #f1f5f9;
    vertical-align: top;
    font-size: 0.88rem;
}
.cmp-table th:last-child, .cmp-table td:last-child { border-right: none; }
.cmp-label-col {
    width: 220px;
    min-width: 180px;
    background: #fafbfc;
    font-weight: 600;
    color: #475569;
}
.cmp-prod-col {
    position: relative;
    text-align: center;
    background: #fff;
    min-width: 210px;
    padding-top: 18px !important;
}
.cmp-remove-btn {
    position: absolute;
    top: 8px;
    right: 8px;
    width: 26px;
    height: 26px;
    border-radius: 50%;
    border: 1px solid #e2e8f0;
    background: #fff;
    color: #94a3b8;
    font-size: 1.1rem;
    line-height: 1;
    cursor: pointer;
}
.cmp-remove-btn:hover { border-color: #ef4444; color: #ef4444; background: #fef2f2; }
.cmp-img-link {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 140px;
    margin-bottom: 10px;
}
.cmp-img-link img { max-width: 100%; max-height: 100%; object-fit: contain; }
.cmp-prod-name {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    font-size: 0.88rem;
    font-weight: 600;
    color: #1e293b;
    text-decoration: none;
    min-height: 2.5em;
    margin-bottom: 8px;
}
.cmp-prod-name:hover { color: #ff6b35; }
.cmp-prod-price {
    font-size: 1.18rem;
    font-weight: 800;
    color: #1e293b;
    margin-bottom: 10px;
}
.cmp-prod-price span { font-size: 0.78rem; color: #ff6b35; }
.cmp-view-btn {
    display: inline-block;
    padding: 6px 14px;
    border-radius: 8px;
    background: #fff7f4;
    border: 1px solid rgba(255, 107, 53, 0.35);
    color: #ff6b35 !important;
    font-size: 0.8rem;
    font-weight: 700;
    text-decoration: none !important;
}
.cmp-view-btn:hover { background: #ff6b35; color: #fff !important; }
.cmp-row-diff { background: #fffaf7; }
.cmp-row-diff .cmp-label-col { color: #c2410c; background: #fff5f0; }
.cmp-badge-in { background: #ecfdf5; color: #059669; padding: 2px 9px; border-radius: 999px; font-size: 0.76rem; font-weight: 700; }
.cmp-badge-out { background: #f1f5f9; color: #64748b; padding: 2px 9px; border-radius: 999px; font-size: 0.76rem; font-weight: 700; }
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

<script>
(function() {
    var onlyDiff = document.getElementById('cmpOnlyDiff');
    if (onlyDiff) {
        onlyDiff.addEventListener('change', function() {
            var hideSame = this.checked;
            document.querySelectorAll('.cmp-row').forEach(function(tr) {
                var isDiff = tr.getAttribute('data-diff') === '1';
                tr.style.display = (hideSame && !isDiff) ? 'none' : '';
            });
        });
    }

    document.querySelectorAll('[data-remove-compare]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var id = parseInt(this.getAttribute('data-remove-compare'), 10);
            fetch(@json(route('tools.compare.toggle')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': @json(csrf_token())
                },
                body: JSON.stringify({ id: id })
            }).then(function() { window.location.reload(); });
        });
    });
})();
</script>
@endsection
