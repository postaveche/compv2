@extends('admin.layouts.adminlayouts')
@section('title', 'Categorii de produse')

@section('content')
<style>
    .cat-stat-card {
        background: #fff;
        border: 1px solid #e5e9f0;
        border-radius: 10px;
        padding: 14px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .cat-stat-val {
        font-size: 1.45rem;
        font-weight: 700;
        line-height: 1.1;
        color: #1e293b;
    }
    .cat-stat-lbl {
        font-size: 0.78rem;
        color: #64748b;
        margin-top: 2px;
    }
    .cat-stat-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
    }
    .cat-main-card {
        border: 1px solid #e5e9f0;
        border-radius: 10px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .cat-table thead th {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        padding: 10px 12px;
    }
    .cat-table tbody td {
        vertical-align: middle;
        padding: 10px 12px;
        border-top: 1px solid #f1f5f9;
    }
    .cat-row-root {
        background: #f8fbff;
    }
    .cat-tree-indent {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .cat-tree-branch {
        color: #cbd5e1;
        font-family: monospace;
        font-size: 0.9rem;
    }
    .cat-pill {
        border-radius: 999px;
        padding: 4px 10px;
        font-weight: 600;
        font-size: 0.74rem;
    }
    .cat-filter-pill {
        border-radius: 999px;
        padding: 4px 12px;
        font-size: 0.8rem;
        border: 1px solid #cbd5e1;
        background: #fff;
        color: #475569;
        cursor: pointer;
        transition: all 0.15s;
    }
    .cat-filter-pill.active,
    .cat-filter-pill:hover {
        background: #007bff;
        color: #fff;
        border-color: #007bff;
    }
</style>

<div class="content-wrapper">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="row align-items-center mb-3">
                <div class="col-md-6">
                    <h1 class="m-0 font-weight-bold" style="font-size:1.5rem;color:#1e293b;">
                        <i class="fas fa-layer-group text-primary mr-2"></i>Categorii de produse
                    </h1>
                    <small class="text-muted">Structura ierarhică locală, produse asociate și conexiuni B2B</small>
                </div>
                <div class="col-md-6 text-md-right mt-2 mt-md-0">
                    @if(Route::has('b2b_v2.index'))
                        <a class="btn btn-outline-info btn-sm mr-1" href="{{ route('b2b_v2.index') }}">
                            <i class="fas fa-bolt mr-1"></i> Mapări B2B V2
                        </a>
                    @endif
                    <a class="btn btn-primary btn-sm font-weight-bold" href="{{ route('category.create') }}">
                        <i class="fas fa-plus mr-1"></i> Adaugă categorie
                    </a>
                </div>
            </div>

            <!-- KPI Stats -->
            <div class="row">
                <div class="col-6 col-md-3 mb-2">
                    <div class="cat-stat-card">
                        <div>
                            <div class="cat-stat-val">{{ $stats['total'] }}</div>
                            <div class="cat-stat-lbl">Total categorii</div>
                        </div>
                        <span class="cat-stat-icon" style="background:#eff6ff;color:#2563eb;"><i class="fas fa-folder-tree fas fa-sitemap"></i></span>
                    </div>
                </div>
                <div class="col-6 col-md-3 mb-2">
                    <div class="cat-stat-card">
                        <div>
                            <div class="cat-stat-val">{{ $stats['roots'] }}</div>
                            <div class="cat-stat-lbl">Categorii principale</div>
                        </div>
                        <span class="cat-stat-icon" style="background:#f0fdf4;color:#16a34a;"><i class="fas fa-folder"></i></span>
                    </div>
                </div>
                <div class="col-6 col-md-3 mb-2">
                    <div class="cat-stat-card">
                        <div>
                            <div class="cat-stat-val text-success">{{ $stats['active'] }} <small class="text-muted font-weight-normal" style="font-size:0.8rem;">/ {{ $stats['inactive'] }} inact.</small></div>
                            <div class="cat-stat-lbl">Active pe site</div>
                        </div>
                        <span class="cat-stat-icon" style="background:#ecfdf5;color:#059669;"><i class="fas fa-check-circle"></i></span>
                    </div>
                </div>
                <div class="col-6 col-md-3 mb-2">
                    <div class="cat-stat-card">
                        <div>
                            <div class="cat-stat-val text-info">{{ $stats['mapped_b2b'] }}</div>
                            <div class="cat-stat-lbl">Categorii mapate B2B V2</div>
                        </div>
                        <span class="cat-stat-icon" style="background:#ecfeff;color:#0891b2;"><i class="fas fa-link"></i></span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @include('admin.block.messages')

            <div class="card cat-main-card">
                <div class="card-header bg-white py-3 border-bottom">
                    <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap:10px;">
                        <div class="input-group input-group-sm" style="max-width:320px;">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white border-right-0"><i class="fas fa-search text-muted"></i></span>
                            </div>
                            <input type="text" class="form-control border-left-0" id="catSearchInput" placeholder="Caută după nume (RO/RU), slug sau ID...">
                        </div>
                        <div class="d-flex flex-wrap align-items-center" style="gap:6px;" id="catFilterPills">
                            <button type="button" class="cat-filter-pill active" data-filter="all">Toate</button>
                            <button type="button" class="cat-filter-pill" data-filter="active">Active</button>
                            <button type="button" class="cat-filter-pill" data-filter="inactive">Inactive</button>
                            <button type="button" class="cat-filter-pill" data-filter="b2b">Mapate B2B</button>
                        </div>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover cat-table mb-0" id="categoriesTable">
                            <thead>
                                <tr>
                                    <th style="width:55px;">ID</th>
                                    <th>Denumire &amp; Slug</th>
                                    <th class="text-center" style="width:110px;">Produse</th>
                                    <th class="text-center" style="width:145px;">Regulă Preț</th>
                                    <th class="d-none d-lg-table-cell" style="width:220px;">Asociere B2B</th>
                                    <th class="text-center" style="width:95px;">Status</th>
                                    <th class="text-right" style="width:135px;">Acțiuni</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($categories as $cat)
                                    @php
                                        $isMain = $cat->_level == 0 && empty($cat->_orphan);
                                        $hasB2b = ($cat->_b2b_mappings && $cat->_b2b_mappings->count() > 0) || !empty($cat->b2b_code);
                                        $searchHay = mb_strtolower($cat->id . ' ' . $cat->name . ' ' . $cat->name_ru . ' ' . $cat->slug);
                                    @endphp
                                    <tr class="cat-row {{ $isMain ? 'cat-row-root' : '' }}"
                                        data-search="{{ $searchHay }}"
                                        data-active="{{ $cat->active == 1 ? '1' : '0' }}"
                                        data-b2b="{{ $hasB2b ? '1' : '0' }}">
                                        <td class="text-muted font-weight-bold">#{{ $cat->id }}</td>
                                        <td>
                                            <div class="cat-tree-indent" style="padding-left:{{ $cat->_level * 22 }}px;">
                                                @if($cat->_level > 0)
                                                    <span class="cat-tree-branch">└─</span>
                                                @endif
                                                @if(!empty($cat->_orphan))
                                                    <i class="fas fa-exclamation-triangle text-warning" title="Părinte lipsă (subcat={{ $cat->subcat }})"></i>
                                                @elseif($isMain)
                                                    <i class="fas fa-folder text-primary"></i>
                                                @else
                                                    <i class="fas fa-{{ $cat->_level == 1 ? 'folder-open text-info' : 'tag text-secondary' }}"></i>
                                                @endif
                                                <div>
                                                    <div class="{{ $isMain ? 'font-weight-bold text-dark' : 'font-weight-medium' }}">
                                                        {{ $cat->name }}
                                                        @if($cat->name_ru)
                                                            <small class="text-muted ml-1">({{ $cat->name_ru }})</small>
                                                        @endif
                                                    </div>
                                                    <div class="small">
                                                        <a href="/ro/category/{{ $cat->slug }}" target="_blank" class="text-muted" title="Deschide pe site">
                                                            /{{ $cat->slug }} <i class="fas fa-external-link-alt" style="font-size:0.65rem;"></i>
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            @if($cat->_products_total > 0)
                                                <span class="badge badge-light border" title="Active / Total produse în această categorie">
                                                    <span class="text-success font-weight-bold">{{ $cat->_products_active }}</span>
                                                    <span class="text-muted">/ {{ $cat->_products_total }}</span>
                                                </span>
                                            @else
                                                <span class="text-muted small">0</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @php $pi = $cat->_price_info ?? ['percent' => null, 'inherited' => false, 'source_category_name' => null]; @endphp
                                            @if($pi['percent'] !== null && !$pi['inherited'])
                                                <span class="badge badge-primary cat-pill" title="Procent setat direct pe această categorie (se aplică și subcategoriilor fără procent propriu)">
                                                    +{{ rtrim(rtrim(number_format($pi['percent'], 2, '.', ''), '0'), '.') }}%
                                                </span>
                                            @elseif($pi['percent'] !== null && $pi['inherited'])
                                                <span class="badge badge-light border text-primary cat-pill" title="Moștenit recursiv din categoria: {{ $pi['source_category_name'] }}">
                                                    +{{ rtrim(rtrim(number_format($pi['percent'], 2, '.', ''), '0'), '.') }}%
                                                    <i class="fas fa-level-up-alt ml-1" style="font-size:0.65rem;"></i>
                                                </span>
                                            @else
                                                <span class="badge badge-success cat-pill" style="background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;" title="Fără procent setat — se afișează automat Prețul Online Recomandat B2B (MDL)">
                                                    Online B2B
                                                </span>
                                            @endif
                                        </td>
                                        <td class="d-none d-lg-table-cell">
                                            @if($cat->_b2b_mappings && $cat->_b2b_mappings->count() > 0)
                                                @foreach($cat->_b2b_mappings->take(2) as $m)
                                                    <span class="badge badge-info mb-1" title="B2B Folder #{{ $m->b2b_folder_code }}">
                                                        <i class="fas fa-link mr-1"></i>{{ \Illuminate\Support\Str::limit($m->b2b_folder_name ?: ('#' . $m->b2b_folder_code), 22) }}
                                                    </span>
                                                @endforeach
                                                @if($cat->_b2b_mappings->count() > 2)
                                                    <span class="badge badge-light border">+{{ $cat->_b2b_mappings->count() - 2 }}</span>
                                                @endif
                                            @elseif($cat->b2b_code)
                                                <span class="badge badge-secondary">V1 #{{ $cat->b2b_code }}</span>
                                            @else
                                                <span class="text-muted small">—</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if($cat->active == 1)
                                                <span class="badge badge-success cat-pill">Activ</span>
                                            @else
                                                <span class="badge badge-secondary cat-pill">Inactiv</span>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            <a class="btn btn-sm btn-outline-primary" href="{{ route('category.edit', $cat->id) }}" title="Editează categoria">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form action="{{ route('category.destroy', $cat->id) }}" method="POST" style="display:inline" onsubmit="return confirm('Sigur ștergi categoria „{{ addslashes($cat->name) }}”?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Șterge categoria">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-5">
                                            <i class="fas fa-folder-open fa-2x mb-2"></i>
                                            <div>Nu există categorii create încă.</div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
(function() {
    let activeFilter = 'all';
    const searchInput = document.getElementById('catSearchInput');
    const rows = document.querySelectorAll('#categoriesTable tbody .cat-row');

    function applyFilter() {
        const q = (searchInput.value || '').trim().toLowerCase();
        rows.forEach(row => {
            const hay = row.getAttribute('data-search') || '';
            const isAct = row.getAttribute('data-active') === '1';
            const isB2b = row.getAttribute('data-b2b') === '1';

            let visible = true;
            if (q && !hay.includes(q)) visible = false;
            if (activeFilter === 'active' && !isAct) visible = false;
            if (activeFilter === 'inactive' && isAct) visible = false;
            if (activeFilter === 'b2b' && !isB2b) visible = false;

            row.style.display = visible ? '' : 'none';
        });
    }

    searchInput.addEventListener('input', applyFilter);
    document.querySelectorAll('#catFilterPills .cat-filter-pill').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('#catFilterPills .cat-filter-pill').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            activeFilter = this.getAttribute('data-filter');
            applyFilter();
        });
    });
})();
</script>
@endsection
