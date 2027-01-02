@extends('admin.layouts.adminlayouts')
@section('title', 'Service Produse')
@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0 font-weight-bold" style="font-size:1.45rem;">
                        <i class="fas fa-tools text-primary mr-2"></i>Service Produse &amp; Operații în masă
                    </h1>
                </div>
                <div class="col-sm-6 text-right">
                    <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left mr-1"></i> Înapoi la produse
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @include('admin.block.messages')

            @if(isset($errors) && $errors->any())
                <div class="alert alert-danger py-2 small">
                    <ul class="mb-0 pl-3">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @php
                if (!function_exists('renderServiceCatOptsAll')) {
                    function renderServiceCatOptsAll($cats, $stats, $mode = 'total', $parentId = '0', $prefix = '', &$visited = []) {
                        $children = $cats->filter(fn ($c) => (string)$c->subcat === (string)$parentId)->sortBy('name');
                        foreach ($children as $c) {
                            if (isset($visited[$c->id])) continue;
                            $visited[$c->id] = true;
                            $st = $stats->get($c->id);
                            $cnt = 0;
                            $lbl = 'produse';
                            if ($st) {
                                if ($mode === 'active') { $cnt = (int)$st->active_cnt; $lbl = 'active'; }
                                elseif ($mode === 'inactive') { $cnt = (int)$st->inactive_cnt; $lbl = 'inactive'; }
                                else { $cnt = (int)$st->total; $lbl = 'produse'; }
                            }
                            echo '<option value="' . $c->id . '">' . e($prefix . $c->name . ' (' . $cnt . ' ' . $lbl . ')') . '</option>';
                            renderServiceCatOptsAll($cats, $stats, $mode, (string)$c->id, $prefix . '— ', $visited);
                        }
                        if ($parentId === '0') {
                            foreach ($cats->sortBy('name') as $c) {
                                if (!isset($visited[$c->id])) {
                                    $visited[$c->id] = true;
                                    $st = $stats->get($c->id);
                                    $cnt = 0;
                                    $lbl = 'produse';
                                    if ($st) {
                                        if ($mode === 'active') { $cnt = (int)$st->active_cnt; $lbl = 'active'; }
                                        elseif ($mode === 'inactive') { $cnt = (int)$st->inactive_cnt; $lbl = 'inactive'; }
                                        else { $cnt = (int)$st->total; $lbl = 'produse'; }
                                    }
                                    echo '<option value="' . $c->id . '">' . e($c->name . ' (' . $cnt . ' ' . $lbl . ')') . '</option>';
                                }
                            }
                        }
                    }
                }
            @endphp

            <!-- MOVE PRODUCTS BETWEEN CATEGORIES -->
            <div class="card card-primary card-outline mb-4">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold">
                        <i class="fas fa-exchange-alt text-primary mr-1"></i> Mută produse dintr-o categorie în alta
                    </h3>
                </div>
                <form action="{{ route('products.move-by-category') }}" method="POST"
                      onsubmit="return confirm('Sigur dorești să muți produsele conform selecției de mai sus?')">
                    @csrf
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="font-weight-bold small">1. Din categoria (sursă) <span class="text-danger">*</span></label>
                                <select name="from_category_id" id="moveFromCat" class="form-control select2-service" required>
                                    <option value="">— Alege categoria sursă —</option>
                                    @php renderServiceCatOptsAll($categories, $productStats, 'total'); @endphp
                                </select>
                                <div class="custom-control custom-checkbox mt-2">
                                    <input type="checkbox" class="custom-control-input" id="chkIncludeSubs" name="include_subcategories" value="1">
                                    <label class="custom-control-label small" for="chkIncludeSubs">
                                        Include și produsele din toate <b>subcategoriile</b> categoriei sursă
                                    </label>
                                </div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="font-weight-bold small">2. În categoria (destinație) <span class="text-danger">*</span></label>
                                <select name="to_category_id" id="moveToCat" class="form-control select2-service" required>
                                    <option value="">— Alege categoria destinație —</option>
                                    @php renderServiceCatOptsAll($categories, $productStats, 'total'); @endphp
                                </select>
                                <div class="custom-control custom-checkbox mt-2">
                                    <input type="checkbox" class="custom-control-input" id="chkMoveMappings" name="update_b2b_mappings" value="1" checked>
                                    <label class="custom-control-label small" for="chkMoveMappings">
                                        Mută automat și <b>mapările B2B (Accent V2 &amp; Ultra B2B)</b> pe noua categorie
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="row border-top pt-3">
                            <div class="col-md-4 mb-2 mb-md-0">
                                <label class="small font-weight-bold">Filtru furnizor (opțional)</label>
                                <select name="supplier" class="form-control form-control-sm">
                                    <option value="">Toți furnizorii</option>
                                    @foreach($suppliers as $sCode => $sLabel)
                                        <option value="{{ $sCode }}">{{ $sLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 mb-2 mb-md-0">
                                <label class="small font-weight-bold">Filtru status (opțional)</label>
                                <select name="status_filter" class="form-control form-control-sm">
                                    <option value="all">Toate (active + inactive)</option>
                                    <option value="1">Doar active</option>
                                    <option value="0">Doar inactive</option>
                                </select>
                            </div>
                            <div class="col-md-4 d-flex align-items-end justify-content-md-end">
                                <button type="submit" class="btn btn-primary font-weight-bold">
                                    <i class="fas fa-random mr-1"></i> Mută produsele acum
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- ACTIVATE / DEACTIVATE BY CATEGORY -->
            <div class="row">
                <div class="col-md-6">
                    <div class="card card-danger card-outline">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-ban text-danger mr-1"></i> Dezactivează produse după categorie</h3>
                        </div>
                        <form action="{{ route('products.deactivate-by-category') }}" method="POST"
                              onsubmit="return confirm('Ești sigur? Toate produsele active din această categorie vor fi dezactivate!')">
                            @csrf
                            <div class="card-body">
                                <label class="small font-weight-bold">Selectează categoria:</label>
                                <select name="category_id" class="form-control select2-service" required>
                                    <option value="">— Alege categoria —</option>
                                    @php renderServiceCatOptsAll($categories, $productStats, 'active'); @endphp
                                </select>
                                <small class="text-muted">Se vor dezactiva doar produsele din categoria selectată.</small>
                            </div>
                            <div class="card-footer bg-white">
                                <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-ban mr-1"></i> Dezactivează toate</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card card-success card-outline">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-check text-success mr-1"></i> Activează produse după categorie</h3>
                        </div>
                        <form action="{{ route('products.activate-by-category') }}" method="POST"
                              onsubmit="return confirm('Ești sigur? Toate produsele inactive din această categorie vor fi activate!')">
                            @csrf
                            <div class="card-body">
                                <label class="small font-weight-bold">Selectează categoria:</label>
                                <select name="category_id" class="form-control select2-service" required>
                                    <option value="">— Alege categoria —</option>
                                    @php renderServiceCatOptsAll($categories, $productStats, 'inactive'); @endphp
                                </select>
                                <small class="text-muted">Se vor activa doar produsele din categoria selectată.</small>
                            </div>
                            <div class="card-footer bg-white">
                                <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check mr-1"></i> Activează toate</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.jQuery && jQuery.fn.select2) {
        jQuery('.select2-service').select2({ width: '100%', language: 'ro' });
    }
});
</script>
@endsection
