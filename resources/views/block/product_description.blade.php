@php
    $specLocale = session('locale', 'ro');
    $cleanSpecs = [];
    if (isset($product_info) && is_array($product_info)) {
        $sortedInfo = collect($product_info)->sortBy(fn ($i) => $i->sortOrder ?? 9999);
        foreach ($sortedInfo as $info) {
            if ($specLocale === 'ru') {
                $label = trim((string) ($info->propertyNameRus ?? $info->propertyNameRom ?? ''));
                $value = trim((string) ($info->description ?? $info->descriptionRom ?? ''));
            } else {
                $label = trim((string) ($info->propertyNameRom ?? $info->propertyNameRus ?? ''));
                $value = trim((string) ($info->descriptionRom ?? $info->description ?? ''));
            }
            if ($label !== '' && $value !== '') {
                $cleanSpecs[] = ['label' => $label, 'value' => $value];
            }
        }
    }
@endphp

@if(count($cleanSpecs) > 0)
<div class="specs-card">
    <div class="specs-header">
        <div class="specs-title">
            <span class="specs-accent-dot"></span>
            <span>@lang('product.specs')</span>
            <span class="specs-count">{{ count($cleanSpecs) }}</span>
        </div>
        @if(count($cleanSpecs) > 8)
            <div class="specs-search-wrap">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16" class="specs-search-icon">
                    <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"/>
                </svg>
                <input type="text" id="specsSearchInput" class="specs-search-input" placeholder="@lang('product.search_specs')">
            </div>
        @endif
    </div>

    <div class="specs-grid" id="specsGrid">
        @foreach($cleanSpecs as $spec)
            <div class="spec-row" data-spec-search="{{ mb_strtolower($spec['label'] . ' ' . $spec['value']) }}">
                <div class="spec-label">{{ $spec['label'] }}</div>
                <div class="spec-dots" aria-hidden="true"></div>
                <div class="spec-value">{{ $spec['value'] }}</div>
            </div>
        @endforeach
    </div>
</div>

<style>
.specs-card {
    background: #fff;
    border: 1px solid #e9ecef;
    border-top: 3px solid #ff6b35;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(44, 62, 80, 0.04);
}
.specs-header {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 20px;
    background: #fafbfc;
    border-bottom: 1px solid #eef1f4;
}
.specs-title {
    display: flex;
    align-items: center;
    gap: 9px;
    font-size: 1.02rem;
    font-weight: 700;
    color: #2c3e50;
}
.specs-accent-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #ff6b35;
    display: inline-block;
}
.specs-count {
    font-size: 0.75rem;
    font-weight: 600;
    color: #ff6b35;
    background: rgba(255, 107, 53, 0.1);
    padding: 2px 9px;
    border-radius: 999px;
}
.specs-search-wrap {
    position: relative;
    flex: 0 1 280px;
}
.specs-search-icon {
    position: absolute;
    left: 11px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    pointer-events: none;
}
.specs-search-input {
    width: 100%;
    height: 34px;
    padding: 0 12px 0 32px;
    border: 1px solid #dce2e8;
    border-radius: 999px;
    font-size: 0.84rem;
    color: #2c3e50;
    background: #fff;
    outline: none;
    transition: border-color 0.15s, box-shadow 0.15s;
}
.specs-search-input:focus {
    border-color: #ff6b35;
    box-shadow: 0 0 0 3px rgba(255, 107, 53, 0.12);
}
.specs-grid {
    padding: 6px 0;
}
.spec-row {
    display: grid;
    grid-template-columns: minmax(170px, 38%) 1fr minmax(200px, 54%);
    align-items: baseline;
    gap: 10px;
    padding: 10px 20px;
    border-bottom: 1px solid #f2f4f7;
    transition: background 0.12s;
}
.spec-row:last-child {
    border-bottom: none;
}
.spec-row:nth-child(even) {
    background: #fcfcfd;
}
.spec-row:hover {
    background: #fff7f4;
}
.spec-label {
    font-size: 0.88rem;
    font-weight: 600;
    color: #5c6b7a;
}
.spec-dots {
    border-bottom: 1px dotted #d7dee6;
    height: 1px;
    align-self: center;
    opacity: 0.7;
}
.spec-value {
    font-size: 0.9rem;
    font-weight: 500;
    color: #1e293b;
    word-break: break-word;
}
@media (max-width: 767px) {
    .specs-header {
        padding: 12px 14px;
    }
    .specs-search-wrap {
        flex: 1 1 100%;
    }
    .spec-row {
        grid-template-columns: 1fr;
        gap: 2px;
        padding: 9px 14px;
    }
    .spec-dots {
        display: none;
    }
    .spec-label {
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.02em;
        color: #7c8b99;
    }
    .spec-value {
        font-size: 0.92rem;
    }
}
</style>

@if(count($cleanSpecs) > 8)
<script>
(function() {
    var inp = document.getElementById('specsSearchInput');
    if (!inp) return;
    inp.addEventListener('input', function() {
        var q = (this.value || '').trim().toLowerCase();
        document.querySelectorAll('#specsGrid .spec-row').forEach(function(row) {
            var hay = row.getAttribute('data-spec-search') || '';
            row.style.display = (!q || hay.indexOf(q) !== -1) ? '' : 'none';
        });
    });
})();
</script>
@endif
@else
<div class="alert alert-light border text-muted small mb-0">@lang('product.no_specs')</div>
@endif
