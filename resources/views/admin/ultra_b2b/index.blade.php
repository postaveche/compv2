@extends('admin.layouts.adminlayouts')
@section('title', 'Ultra B2B Import')

@section('content')
<style>
    .ultra-cat-list { max-height: 540px; overflow-y: auto; }
    .ultra-cat-item {
        padding: 7px 10px;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
        font-size: 0.86rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        transition: background 0.12s;
    }
    .ultra-cat-item:hover { background: #f8fafc; }
    .ultra-cat-item.active { background: #eff6ff; color: #1d4ed8; font-weight: 600; }
    .ultra-prod-thumb { width: 42px; height: 42px; object-fit: contain; border: 1px solid #e2e8f0; border-radius: 6px; background: #fff; }
    .ultra-group-hdr {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 9px 14px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 6px;
    }
    .ultra-group-hdr:hover { background: #f1f5f9; }
    .ultra-group-body { padding-left: 10px; margin-bottom: 12px; }
</style>

<div class="content-wrapper">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="row align-items-center mb-2">
                <div class="col-md-6">
                    <h1 class="m-0 font-weight-bold" style="font-size:1.5rem;color:#1e293b;">
                        <i class="fas fa-cubes text-info mr-2"></i>Ultra B2B Import
                        <span class="badge badge-info ml-1" style="font-size:0.72rem;vertical-align:middle;">API V1</span>
                    </h1>
                    <small class="text-muted">
                        Host: <code>{{ $status['base_url'] }}</code>
                        @if($status['configured'])
                            · Cont: <b>{{ $status['username_masked'] }}</b>
                        @endif
                    </small>
                </div>
                <div class="col-md-6 text-md-right mt-2 mt-md-0">
                    <button type="button" class="btn btn-outline-info btn-sm mr-1" id="btnUltraHealth">
                        <i class="fas fa-heartbeat mr-1"></i>Test API
                    </button>
                    <button type="button" class="btn btn-outline-primary btn-sm mr-1" id="btnUltraSyncInc">
                        <i class="fas fa-sync-alt mr-1"></i>Sync Modificări
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm mr-1" id="btnUltraSyncFull" title="Verifică toate produsele Ultra locale prin /api/product/batch">
                        <i class="fas fa-database mr-1"></i>Sync Complet
                    </button>
                    <button type="button" class="btn btn-outline-dark btn-sm" id="btnUltraRefreshCache" title="Resetează cache-ul categoriilor">
                        <i class="fas fa-broom"></i>
                    </button>
                </div>
            </div>

            @if(!$status['configured'])
                <div class="alert alert-warning py-2 px-3 small mb-2">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    <b>Credențialele Ultra B2B nu sunt setate în <code>.env</code>!</b> Adaugă următoarele variabile în fișierul <code>.env</code>:
                    <code class="d-block mt-1 p-2 bg-dark text-light rounded">ULTRA_B2B_URL=https://eshop.ultra.md/api<br>ULTRA_B2B_USERNAME=emailul_tau@domeniu.md<br>ULTRA_B2B_PASSWORD=parola_ta</code>
                </div>
            @endif

            <!-- Status Strip -->
            <div class="row mb-2">
                <div class="col-6 col-md-3 mb-2">
                    <div class="info-box mb-0 shadow-sm">
                        <span class="info-box-icon bg-info"><i class="fas fa-box-open"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text small">Produse Ultra locale</span>
                            <span class="info-box-number" id="stUltraCount">{{ $status['ultra_products_active'] }} <small class="text-muted font-weight-normal">/ {{ $status['ultra_products_count'] }} total</small></span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3 mb-2">
                    <div class="info-box mb-0 shadow-sm">
                        <span class="info-box-icon bg-warning"><i class="fas fa-tachometer-alt"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text small">Cotă API (ora curentă)</span>
                            <span class="info-box-number" id="stQuota">{{ $status['requests_this_hour'] }} / {{ $status['rate_limit_hourly'] }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3 mb-2">
                    <div class="info-box mb-0 shadow-sm">
                        <span class="info-box-icon bg-success"><i class="fas fa-link"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text small">Categorii mapate</span>
                            <span class="info-box-number" id="stMappedCount">{{ $mappings->count() }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3 mb-2">
                    <div class="info-box mb-0 shadow-sm">
                        <span class="info-box-icon bg-primary"><i class="fas fa-clock"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text small">Ultima sincronizare</span>
                            <span class="info-box-number" style="font-size:0.88rem;" id="stLastSync">{{ $status['last_sync_at'] ?: 'Niciodată' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div id="ultraAlertBox" class="alert d-none py-2 small"></div>

            <div class="card card-primary card-outline card-outline-tabs">
                <div class="card-header p-0 border-bottom-0">
                    <ul class="nav nav-tabs" id="ultraTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active font-weight-bold" id="tab-explorer-link" data-toggle="pill" href="#tab-explorer" role="tab">
                                <i class="fas fa-search mr-1"></i> Explorer &amp; Import Manual
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-mappings-link" data-toggle="pill" href="#tab-mappings" role="tab">
                                <i class="fas fa-sitemap mr-1"></i> Mapări Categorii &amp; Automatizare
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body">
                    <div class="tab-content">
                        <!-- TAB 1: EXPLORER -->
                        <div class="tab-pane fade show active" id="tab-explorer" role="tabpanel">
                            <div class="row">
                                <!-- Left: Ultra Categories -->
                                <div class="col-lg-4 mb-3">
                                    <div class="card mb-0 border">
                                        <div class="card-header py-2 d-flex justify-content-between align-items-center bg-light">
                                            <strong class="small"><i class="fas fa-folder-open text-info mr-1"></i>Categorii Ultra (<span id="ultraCatTotal">0</span>)</strong>
                                            <button type="button" class="btn btn-xs btn-outline-primary" id="btnLoadCategories">
                                                <i class="fas fa-sync-alt"></i> Încarcă
                                            </button>
                                        </div>
                                        <div class="p-2 border-bottom">
                                            <input type="text" id="ultraCatSearch" class="form-control form-control-sm" placeholder="Filtrează categorii Ultra...">
                                        </div>
                                        <div class="ultra-cat-list" id="ultraCatList">
                                            <div class="text-center text-muted small py-4">
                                                Apasă <b>Încarcă</b> pentru a prelua categoriile Ultra.
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Right: Products & Import Controls -->
                                <div class="col-lg-8">
                                    <!-- Direct Search -->
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" id="ultraSearchInput" class="form-control" placeholder="Caută direct un produs după ultra_code sau ultra_uuid (ex: PRD-001)...">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-secondary" id="btnUltraSearch">
                                                <i class="fas fa-search mr-1"></i>Caută
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Import Toolbar -->
                                    <div class="card bg-light border mb-2">
                                        <div class="card-body py-2 px-3">
                                            <div class="row align-items-end">
                                                <div class="col-md-6 mb-2 mb-md-0">
                                                    <label class="small font-weight-bold mb-1">Categorie destinație Comp.MD:</label>
                                                    <div class="input-group input-group-sm">
                                                        <select id="explorerLocalCat" class="form-control form-control-sm">
                                                            <option value="">— Alege categoria locală —</option>
                                                            @php
                                                                if (!function_exists('renderUltraLocalCatOpts')) {
                                                                    function renderUltraLocalCatOpts($cats, $parentId = '0', $prefix = '', &$visited = []) {
                                                                        $children = $cats->filter(fn ($c) => (string)$c->subcat === (string)$parentId)->sortBy('name');
                                                                        foreach ($children as $c) {
                                                                            if (isset($visited[$c->id])) continue;
                                                                            $visited[$c->id] = true;
                                                                            echo '<option value="' . $c->id . '">' . e($prefix . $c->name) . '</option>';
                                                                            renderUltraLocalCatOpts($cats, (string)$c->id, $prefix . '— ', $visited);
                                                                        }
                                                                        if ($parentId === '0') {
                                                                            foreach ($cats->sortBy('name') as $c) {
                                                                                if (!isset($visited[$c->id])) {
                                                                                    $visited[$c->id] = true;
                                                                                    echo '<option value="' . $c->id . '">' . e($c->name) . '</option>';
                                                                                }
                                                                            }
                                                                        }
                                                                    }
                                                                }
                                                                $ultraVisited1 = [];
                                                                renderUltraLocalCatOpts($categories, '0', '', $ultraVisited1);
                                                            @endphp
                                                        </select>
                                                        <div class="input-group-append">
                                                            <button type="button" class="btn btn-outline-success" id="btnQuickSaveMapping" title="Salvează această asociere pentru auto-import">
                                                                <i class="fas fa-link"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6 text-md-right">
                                                    <div class="mb-1 small">
                                                        <label class="mr-2 mb-0"><input type="checkbox" id="optInStockOnly" checked> Doar în stoc</label>
                                                        <label class="mr-2 mb-0"><input type="checkbox" id="optDlImages" checked> Poze</label>
                                                        <label class="mb-0"><input type="checkbox" id="optUpdateExisting" checked> Actualizează existente</label>
                                                    </div>
                                                    <button type="button" class="btn btn-sm btn-success font-weight-bold" id="btnImportSelected" disabled>
                                                        <i class="fas fa-download mr-1"></i>Importă selectate (<span id="selectedUltraCount">0</span>)
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Products Table -->
                                    <div class="card border mb-0">
                                        <div class="card-header py-2 bg-white d-flex justify-content-between align-items-center">
                                            <span class="small font-weight-bold" id="explorerProdHeader">Selectează o categorie din stânga</span>
                                            <div>
                                                <button type="button" class="btn btn-xs btn-outline-secondary mr-1" id="btnSelectNew">Selectează doar Noi</button>
                                                <button type="button" class="btn btn-xs btn-outline-secondary" id="btnSelectAll">Toate</button>
                                            </div>
                                        </div>
                                        <div class="table-responsive" style="max-height:460px;overflow-y:auto;">
                                            <table class="table table-sm table-hover mb-0 small">
                                                <thead class="thead-light">
                                                    <tr>
                                                        <th style="width:30px;"><input type="checkbox" id="chkAllProds"></th>
                                                        <th style="width:52px;">Foto</th>
                                                        <th>Produs / Cod</th>
                                                        <th class="text-center" style="width:70px;">Stoc</th>
                                                        <th class="text-right" style="width:115px;">Prețuri</th>
                                                        <th class="text-center" style="width:95px;">Local</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="explorerProdBody">
                                                    <tr><td colspan="6" class="text-center text-muted py-4">Niciun produs încărcat.</td></tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 2: MAPPINGS & AUTOMATION -->
                        <div class="tab-pane fade" id="tab-mappings" role="tabpanel">
                            <div class="row">
                                <!-- Left: Mappings -->
                                <div class="col-lg-7 mb-3">
                                    <div class="card border mb-3">
                                        <div class="card-header py-2 bg-light">
                                            <strong class="small"><i class="fas fa-plus-circle text-success mr-1"></i>Asociază categorie Ultra → Categorie Comp.MD</strong>
                                        </div>
                                        <div class="card-body py-2">
                                            <div class="row align-items-end">
                                                <div class="col-md-5 mb-2 mb-md-0">
                                                    <label class="small font-weight-bold mb-1">1. Categorie Comp.MD</label>
                                                    <select id="mapLocalCat" class="form-control form-control-sm">
                                                        <option value="">— Alege categoria locală —</option>
                                                        @php renderUltraLocalCatOpts($categories); @endphp
                                                    </select>
                                                </div>
                                                <div class="col-md-5 mb-2 mb-md-0">
                                                    <label class="small font-weight-bold mb-1">2. Categorie Ultra (nemapate)</label>
                                                    <select id="mapUltraCat" class="form-control form-control-sm">
                                                        <option value="">— Încarcă mai întâi categoriile Ultra —</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-2">
                                                    <button type="button" class="btn btn-sm btn-primary btn-block font-weight-bold" id="btnAddMapping">
                                                        <i class="fas fa-link"></i> Mapează
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card border">
                                        <div class="card-header py-2 bg-light d-flex justify-content-between align-items-center">
                                            <strong class="small"><i class="fas fa-sitemap text-primary mr-1"></i>Categorii mapate (grupate ierarhic)</strong>
                                            <button type="button" class="btn btn-xs btn-success font-weight-bold" id="btnRunAutoImport">
                                                <i class="fas fa-play mr-1"></i>Rulează Auto-Import acum
                                            </button>
                                        </div>
                                        <div class="card-body p-2" id="mappingsAccordionWrap">
                                            <div class="text-center text-muted small py-3">Se încarcă mapările...</div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Right: Automation Settings & Logs -->
                                <div class="col-lg-5">
                                    <div class="card border mb-3">
                                        <div class="card-header py-2 bg-light">
                                            <strong class="small"><i class="fas fa-robot text-info mr-1"></i>Setări automatizare (Cron)</strong>
                                        </div>
                                        <div class="card-body py-2 small">
                                            <div class="custom-control custom-switch mb-2">
                                                <input type="checkbox" class="custom-control-input" id="setAutoSync" {{ $automationSettings['auto_sync_enabled'] ? 'checked' : '' }}>
                                                <label class="custom-control-label" for="setAutoSync">Sincronizare automată stoc/preț (la oră + full zilnic)</label>
                                            </div>
                                            <div class="custom-control custom-switch mb-2">
                                                <input type="checkbox" class="custom-control-input" id="setAutoImport" {{ $automationSettings['auto_import_enabled'] ? 'checked' : '' }}>
                                                <label class="custom-control-label" for="setAutoImport">Auto-import produse noi din categoriile mapate (2×/zi)</label>
                                            </div>
                                            <div class="custom-control custom-switch mb-2">
                                                <input type="checkbox" class="custom-control-input" id="setOnlyInStock" {{ $automationSettings['import_only_in_stock'] ? 'checked' : '' }}>
                                                <label class="custom-control-label" for="setOnlyInStock">Importă doar produsele cu stoc &gt; 0</label>
                                            </div>
                                            <div class="custom-control custom-switch mb-2">
                                                <input type="checkbox" class="custom-control-input" id="setDlImages" {{ $automationSettings['download_images'] ? 'checked' : '' }}>
                                                <label class="custom-control-label" for="setDlImages">Descarcă automat imaginile HTTPS</label>
                                            </div>
                                            <div class="custom-control custom-switch mb-3">
                                                <input type="checkbox" class="custom-control-input" id="setTelegram" {{ $automationSettings['telegram_notify'] ? 'checked' : '' }}>
                                                <label class="custom-control-label" for="setTelegram">Notificări Telegram la sincronizare cron</label>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-primary" id="btnSaveSettings">
                                                <i class="fas fa-save mr-1"></i>Salvează setările
                                            </button>
                                        </div>
                                    </div>

                                    <div class="card border">
                                        <div class="card-header py-2 bg-light d-flex justify-content-between align-items-center">
                                            <strong class="small"><i class="fas fa-history text-secondary mr-1"></i>Istoric sincronizări</strong>
                                            <button type="button" class="btn btn-xs btn-outline-danger" id="btnClearLogs">Șterge loguri</button>
                                        </div>
                                        <div class="table-responsive" style="max-height:360px;overflow-y:auto;">
                                            <table class="table table-sm table-hover mb-0 small">
                                                <thead class="thead-light">
                                                    <tr>
                                                        <th>Tip</th>
                                                        <th>Rezumat</th>
                                                        <th class="text-right">Data</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="ultraLogsBody"></tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Log Details Modal -->
<div class="modal fade" id="ultraLogModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header py-2 bg-dark text-white">
                <h5 class="modal-title small font-weight-bold" id="ultraLogModalTitle">Detalii Log</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body small">
                <div id="ultraLogSummary" class="alert alert-light border py-2 mb-2"></div>
                <div class="table-responsive" style="max-height:420px;overflow-y:auto;">
                    <table class="table table-sm table-striped mb-0">
                        <thead>
                            <tr>
                                <th style="width:90px;">Status</th>
                                <th style="width:120px;">Cod Ultra / SKU</th>
                                <th>Produs</th>
                                <th>Detaliu</th>
                            </tr>
                        </thead>
                        <tbody id="ultraLogItemsBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const CSRF = @json(csrf_token());
    const URLS = {
        health: @json(route('ultra_b2b.api.health')),
        categories: @json(route('ultra_b2b.api.categories')),
        products: @json(route('ultra_b2b.api.products')),
        search: @json(route('ultra_b2b.api.search')),
        importBatch: @json(route('ultra_b2b.api.import_batch')),
        mapping: @json(route('ultra_b2b.api.mapping')),
        mappings: @json(route('ultra_b2b.api.mappings')),
        mappingToggle: @json(route('ultra_b2b.api.mapping_toggle')),
        settings: @json(route('ultra_b2b.api.settings')),
        autoImport: @json(route('ultra_b2b.api.auto_import')),
        sync: @json(route('ultra_b2b.api.sync')),
        logDetailsBase: @json(url('/admincp/ultra-b2b/api/logs')),
        clearLogs: @json(route('ultra_b2b.api.logs_clear')),
        refreshCache: @json(route('ultra_b2b.api.refresh_cache')),
    };

    const LOCAL_CATS = @json($categories->map(fn ($c) => ['id' => (int)$c->id, 'name' => $c->name, 'subcat' => (int)$c->subcat])->values());
    const LOCAL_CAT_MAP = {};
    LOCAL_CATS.forEach(c => { LOCAL_CAT_MAP[c.id] = c; });

    let ultraCategories = [];
    let currentMappings = [];
    let currentUltraCat = null;
    let currentProducts = [];
    let recentLogs = @json($recentLogs);

    function showAlert(msg, type = 'info') {
        const el = document.getElementById('ultraAlertBox');
        el.className = 'alert alert-' + type + ' py-2 small';
        el.innerHTML = msg;
        el.classList.remove('d-none');
    }

    function updateStatusUI(st) {
        if (!st) return;
        document.getElementById('stUltraCount').innerHTML = `${st.ultra_products_active} <small class="text-muted font-weight-normal">/ ${st.ultra_products_count} total</small>`;
        document.getElementById('stQuota').textContent = `${st.requests_this_hour} / ${st.rate_limit_hourly}`;
        if (st.last_sync_at) document.getElementById('stLastSync').textContent = st.last_sync_at;
    }

    async function apiCall(url, method = 'GET', body = null) {
        const opts = {
            method,
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF }
        };
        if (body !== null) {
            opts.headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(body);
        }
        const res = await fetch(url, opts);
        const data = await res.json().catch(() => ({ ok: false, message: 'Răspuns invalid de la server.' }));
        if (data.status) updateStatusUI(data.status);
        if (data.logs) { recentLogs = data.logs; renderLogs(); }
        if (!res.ok || !data.ok) {
            throw new Error(data.message || ('HTTP ' + res.status));
        }
        return data;
    }

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    // Build Ultra category tree paths
    function buildUltraCatTree(cats) {
        const byUuid = {};
        cats.forEach(c => { if (c.uuid) byUuid[c.uuid] = c; });
        return cats.map(c => {
            const chain = [c.name_ro];
            let p = c.parent_uuid ? byUuid[c.parent_uuid] : null;
            let guard = 0;
            while (p && guard++ < 8) {
                chain.unshift(p.name_ro);
                p = p.parent_uuid ? byUuid[p.parent_uuid] : null;
            }
            return Object.assign({}, c, { full_path: chain.join(' → '), depth: chain.length - 1 });
        }).sort((a, b) => a.full_path.localeCompare(b.full_path));
    }

    function renderUltraCategories() {
        const q = (document.getElementById('ultraCatSearch').value || '').trim().toLowerCase();
        const wrap = document.getElementById('ultraCatList');
        const filtered = ultraCategories.filter(c => !q || (c.full_path + ' ' + c.code + ' ' + c.name_ru).toLowerCase().includes(q));
        document.getElementById('ultraCatTotal').textContent = ultraCategories.length;

        if (!filtered.length) {
            wrap.innerHTML = '<div class="text-center text-muted small py-4">Nicio categorie găsită.</div>';
            return;
        }

        wrap.innerHTML = filtered.map(c => {
            const active = currentUltraCat && currentUltraCat.code === c.code ? 'active' : '';
            const mappedIcon = c.mapped_category_id ? '<i class="fas fa-link text-success ml-1" title="Mapată"></i>' : '';
            return `<div class="ultra-cat-item ${active}" data-code="${esc(c.code)}">
                <div class="text-truncate" title="${esc(c.full_path)}">
                    ${esc(c.full_path)} ${mappedIcon}
                </div>
                <span class="badge badge-light border">${c.product_count}</span>
            </div>`;
        }).join('');

        wrap.querySelectorAll('.ultra-cat-item').forEach(el => {
            el.addEventListener('click', () => {
                const code = el.getAttribute('data-code');
                const cat = ultraCategories.find(x => x.code === code);
                if (cat) loadCategoryProducts(cat);
            });
        });

        populateMappingUltraDropdown();
    }

    function populateMappingUltraDropdown() {
        const sel = document.getElementById('mapUltraCat');
        const mappedCodes = new Set(currentMappings.map(m => String(m.ultra_category_code)));
        const available = ultraCategories.filter(c => !mappedCodes.has(String(c.code)));

        sel.innerHTML = '<option value="">— Alege categoria Ultra (' + available.length + ' disponibile) —</option>' +
            available.map(c => `<option value="${esc(c.code)}" data-uuid="${esc(c.uuid)}" data-name="${esc(c.full_path)}">${esc(c.full_path)} (${c.product_count}) [${esc(c.code)}]</option>`).join('');

        if (window.jQuery && jQuery.fn.select2) {
            jQuery('#mapUltraCat').select2({ width: '100%', language: 'ro', placeholder: 'Caută categorie Ultra...' });
            jQuery('#mapLocalCat').select2({ width: '100%', language: 'ro', placeholder: 'Caută categorie locală...' });
        }
    }

    async function loadUltraCategories(force = false) {
        const btn = document.getElementById('btnLoadCategories');
        btn.disabled = true;
        try {
            const data = await apiCall(URLS.categories + (force ? '?refresh=1' : ''));
            ultraCategories = buildUltraCatTree(data.categories || []);
            renderUltraCategories();
        } catch (e) {
            showAlert('<b>Eroare categorii Ultra:</b> ' + esc(e.message), 'danger');
        } finally {
            btn.disabled = false;
        }
    }

    async function loadCategoryProducts(cat) {
        currentUltraCat = cat;
        renderUltraCategories();
        if (cat.mapped_category_id) {
            document.getElementById('explorerLocalCat').value = String(cat.mapped_category_id);
        }
        document.getElementById('explorerProdHeader').textContent = `Se încarcă produsele din ${cat.name_ro}...`;
        document.getElementById('explorerProdBody').innerHTML = '<tr><td colspan="6" class="text-center py-4"><i class="fas fa-spinner fa-spin mr-1"></i>Se încarcă...</td></tr>';

        try {
            const inStock = document.getElementById('optInStockOnly').checked ? '1' : '0';
            const idParam = encodeURIComponent(cat.uuid || cat.code);
            const data = await apiCall(`${URLS.products}?category=${idParam}&in_stock=${inStock}`);
            currentProducts = data.products || [];
            document.getElementById('explorerProdHeader').textContent = `${cat.name_ro} — ${currentProducts.length} produse`;
            renderExplorerProducts();
        } catch (e) {
            showAlert('<b>Eroare produse Ultra:</b> ' + esc(e.message), 'danger');
            document.getElementById('explorerProdBody').innerHTML = '<tr><td colspan="6" class="text-center text-danger py-3">' + esc(e.message) + '</td></tr>';
        }
    }

    function renderExplorerProducts() {
        const tbody = document.getElementById('explorerProdBody');
        if (!currentProducts.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Niciun produs găsit.</td></tr>';
            updateSelectedCount();
            return;
        }

        tbody.innerHTML = currentProducts.map(p => {
            const thumb = p.thumb_url
                ? `<img src="${esc(p.thumb_url)}" class="ultra-prod-thumb" loading="lazy">`
                : '<span class="text-muted">—</span>';
            const stockBadge = p.quantity > 0
                ? `<span class="badge badge-success">${p.quantity}</span>`
                : `<span class="badge badge-secondary">0</span>`;
            const priceHtml = [
                p.online_mdl ? `<div><b>${Math.round(p.online_mdl)} MDL</b></div>` : '',
                p.promo_mdl ? `<div class="text-danger font-weight-bold">Promo: ${Math.round(p.promo_mdl)} MDL</div>` : '',
                p.dealer_usd ? `<div class="text-muted">Dealer: $${Number(p.dealer_usd).toFixed(2)}</div>` : '',
            ].join('');
            const localHtml = p.local
                ? `<span class="badge badge-info">Importat</span><br><a href="/admincp/products/${p.local.id}/edit" target="_blank" class="small">#${p.local.id}</a>`
                : '<span class="badge badge-light border">Nou</span>';

            return `<tr>
                <td><input type="checkbox" class="ultra-prod-chk" value="${esc(p.ultra_code)}" data-is-new="${p.local ? '0' : '1'}"></td>
                <td>${thumb}</td>
                <td>
                    <div class="font-weight-bold">${esc(p.name_ro)}</div>
                    <div class="text-muted" style="font-size:0.75rem;">
                        Cod: <code>${esc(p.ultra_code)}</code>
                        ${p.article_code ? ' · Art: <code>' + esc(p.article_code) + '</code>' : ''}
                        ${p.brand ? ' · ' + esc(p.brand) : ''}
                    </div>
                </td>
                <td class="text-center">${stockBadge}</td>
                <td class="text-right">${priceHtml || '—'}</td>
                <td class="text-center">${localHtml}</td>
            </tr>`;
        }).join('');

        tbody.querySelectorAll('.ultra-prod-chk').forEach(chk => chk.addEventListener('change', updateSelectedCount));
        updateSelectedCount();
    }

    function updateSelectedCount() {
        const checked = document.querySelectorAll('.ultra-prod-chk:checked').length;
        document.getElementById('selectedUltraCount').textContent = checked;
        document.getElementById('btnImportSelected').disabled = checked === 0;
    }

    // Mappings Accordion (grouped by root local category)
    function getRootLocalCat(catId) {
        let cur = LOCAL_CAT_MAP[catId];
        let guard = 0;
        const chain = [];
        while (cur && guard++ < 10) {
            chain.unshift(cur.name);
            if (!cur.subcat || cur.subcat === 0 || !LOCAL_CAT_MAP[cur.subcat]) {
                return { rootId: cur.id, rootName: cur.name, fullPath: chain.join(' → ') };
            }
            cur = LOCAL_CAT_MAP[cur.subcat];
        }
        return { rootId: catId, rootName: '#' + catId, fullPath: '#' + catId };
    }

    async function loadMappings() {
        try {
            const data = await apiCall(URLS.mappings);
            currentMappings = data.mappings || [];
            document.getElementById('stMappedCount').textContent = currentMappings.length;
            renderMappingsAccordion();
            populateMappingUltraDropdown();
        } catch (e) {
            console.error(e);
        }
    }

    function renderMappingsAccordion() {
        const wrap = document.getElementById('mappingsAccordionWrap');
        if (!currentMappings.length) {
            wrap.innerHTML = '<div class="text-center text-muted small py-4">Nu există categorii Ultra mapate încă.</div>';
            return;
        }

        const groups = {};
        currentMappings.forEach(m => {
            const info = getRootLocalCat(m.category_id);
            if (!groups[info.rootId]) {
                groups[info.rootId] = { rootId: info.rootId, rootName: info.rootName, items: [] };
            }
            groups[info.rootId].items.push(Object.assign({}, m, { localPath: info.fullPath }));
        });

        const sortedGroups = Object.values(groups).sort((a, b) => a.rootName.localeCompare(b.rootName));
        wrap.innerHTML = sortedGroups.map((g, idx) => {
            const bodyId = 'ultraGrp_' + g.rootId;
            const rows = g.items.map(m => `
                <div class="d-flex flex-wrap align-items-center justify-content-between py-2 px-2 border-bottom small" style="gap:8px;">
                    <div>
                        <div class="font-weight-bold text-dark">${esc(m.localPath)}</div>
                        <div class="text-muted">
                            <i class="fas fa-cubes text-info mr-1"></i>${esc(m.ultra_category_name)} <code>[${esc(m.ultra_category_code)}]</code>
                            ${m.last_imported_at ? ' · Ultim import: ' + esc(m.last_imported_at) : ''}
                        </div>
                    </div>
                    <div class="d-flex align-items-center" style="gap:6px;">
                        <label class="mb-0 mr-1 small" title="Include în auto-import">
                            <input type="checkbox" class="chk-map-auto" data-code="${esc(m.ultra_category_code)}" ${m.auto_import ? 'checked' : ''}> Auto
                        </label>
                        <button type="button" class="btn btn-xs btn-outline-success btn-import-one-map" data-code="${esc(m.ultra_category_code)}" title="Importă acum această categorie">
                            <i class="fas fa-play"></i>
                        </button>
                        <button type="button" class="btn btn-xs btn-outline-danger btn-del-map" data-code="${esc(m.ultra_category_code)}" title="Șterge maparea">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            `).join('');

            return `
                <div class="ultra-group-hdr" data-toggle="collapse" data-target="#${bodyId}">
                    <span><i class="fas fa-folder text-primary mr-2"></i>${esc(g.rootName)}</span>
                    <span class="badge badge-info">${g.items.length}</span>
                </div>
                <div class="collapse ${idx === 0 ? 'show' : ''} ultra-group-body" id="${bodyId}">
                    ${rows}
                </div>
            `;
        }).join('');

        wrap.querySelectorAll('.chk-map-auto').forEach(chk => {
            chk.addEventListener('change', async function () {
                try {
                    await apiCall(URLS.mappingToggle, 'POST', { ultra_category_code: this.dataset.code, auto_import: this.checked });
                } catch (e) { showAlert(esc(e.message), 'danger'); }
            });
        });

        wrap.querySelectorAll('.btn-import-one-map').forEach(btn => {
            btn.addEventListener('click', async function () {
                this.disabled = true;
                try {
                    const data = await apiCall(URLS.autoImport, 'POST', { ultra_category_code: this.dataset.code });
                    showAlert('<b>Auto-import finalizat:</b> ' + esc(data.report.summary), 'success');
                    loadMappings();
                } catch (e) { showAlert(esc(e.message), 'danger'); }
                finally { this.disabled = false; }
            });
        });

        wrap.querySelectorAll('.btn-del-map').forEach(btn => {
            btn.addEventListener('click', async function () {
                if (!confirm('Ștergi această mapare?')) return;
                try {
                    await apiCall(URLS.mapping, 'POST', { ultra_category_code: this.dataset.code, category_id: null });
                    showAlert('Maparea a fost ștearsă.', 'info');
                    loadMappings();
                } catch (e) { showAlert(esc(e.message), 'danger'); }
            });
        });
    }

    function renderLogs() {
        const tbody = document.getElementById('ultraLogsBody');
        if (!recentLogs.length) {
            tbody.innerHTML = '<tr><td colspan="3" class="text-center text-muted py-3">Niciun log încă.</td></tr>';
            return;
        }
        tbody.innerHTML = recentLogs.map(l => {
            const badge = l.status === 'ok' ? 'badge-success' : 'badge-danger';
            return `<tr style="cursor:pointer;" data-log-id="${l.id}">
                <td><span class="badge ${badge}">${esc(l.type)}</span><br><small class="text-muted">${esc(l.trigger)}</small></td>
                <td>${esc(l.summary || '')}</td>
                <td class="text-right text-muted">${esc(l.created_at || '')}</td>
            </tr>`;
        }).join('');

        tbody.querySelectorAll('tr[data-log-id]').forEach(tr => {
            tr.addEventListener('click', () => openLogModal(tr.dataset.logId));
        });
    }

    async function openLogModal(id) {
        try {
            const data = await apiCall(URLS.logDetailsBase + '/' + id);
            const log = data.log;
            document.getElementById('ultraLogModalTitle').textContent = `Log #${log.id} — ${log.type} (${log.created_at})`;
            document.getElementById('ultraLogSummary').innerHTML = `<b>Rezumat:</b> ${esc(log.summary)} · Durată: <b>${(log.duration_ms / 1000).toFixed(1)}s</b>`;
            const items = (log.details && Array.isArray(log.details.items)) ? log.details.items : [];
            const tbody = document.getElementById('ultraLogItemsBody');
            tbody.innerHTML = items.length
                ? items.map(it => {
                    const cls = it.status === 'created' ? 'badge-success' : (it.status === 'updated' ? 'badge-info' : (it.status === 'error' ? 'badge-danger' : 'badge-secondary'));
                    return `<tr>
                        <td><span class="badge ${cls}">${esc(it.status)}</span></td>
                        <td><code>${esc(it.code)}</code><br><small class="text-muted">${esc(it.sku || '')}</small></td>
                        <td>${esc(it.name || '')}</td>
                        <td>${esc(it.reason || '')}</td>
                    </tr>`;
                }).join('')
                : '<tr><td colspan="4" class="text-center text-muted py-3">Fără detalii per produs.</td></tr>';
            jQuery('#ultraLogModal').modal('show');
        } catch (e) {
            showAlert(esc(e.message), 'danger');
        }
    }

    // Event bindings
    document.getElementById('btnLoadCategories').addEventListener('click', () => loadUltraCategories(false));
    document.getElementById('ultraCatSearch').addEventListener('input', renderUltraCategories);

    document.getElementById('btnUltraHealth').addEventListener('click', async function () {
        this.disabled = true;
        try {
            const data = await apiCall(URLS.health);
            showAlert('<b>Conexiune Ultra API OK!</b> ' + esc(JSON.stringify(data.health)), 'success');
        } catch (e) {
            showAlert('<b>Test Ultra API eșuat:</b> ' + esc(e.message), 'danger');
        } finally { this.disabled = false; }
    });

    document.getElementById('btnUltraSyncInc').addEventListener('click', async function () {
        this.disabled = true;
        try {
            const data = await apiCall(URLS.sync, 'POST', { full_sync: false });
            showAlert('<b>Sync incremental Ultra:</b> ' + esc(data.report.summary), 'success');
        } catch (e) { showAlert(esc(e.message), 'danger'); }
        finally { this.disabled = false; }
    });

    document.getElementById('btnUltraSyncFull').addEventListener('click', async function () {
        if (!confirm('Rulezi sincronizarea completă (batch) pentru toate produsele Ultra locale?')) return;
        this.disabled = true;
        try {
            const data = await apiCall(URLS.sync, 'POST', { full_sync: true });
            showAlert('<b>Sync complet Ultra:</b> ' + esc(data.report.summary), 'success');
        } catch (e) { showAlert(esc(e.message), 'danger'); }
        finally { this.disabled = false; }
    });

    document.getElementById('btnUltraRefreshCache').addEventListener('click', async function () {
        try {
            await apiCall(URLS.refreshCache, 'POST', { include_tokens: false });
            showAlert('Cache-ul categoriilor Ultra a fost resetat.', 'info');
            loadUltraCategories(true);
        } catch (e) { showAlert(esc(e.message), 'danger'); }
    });

    document.getElementById('btnUltraSearch').addEventListener('click', async function () {
        const q = document.getElementById('ultraSearchInput').value.trim();
        if (!q) return;
        this.disabled = true;
        try {
            const data = await apiCall(URLS.search, 'POST', { query: q });
            currentProducts = data.products || [];
            document.getElementById('explorerProdHeader').textContent = `Căutare "${q}" — ${currentProducts.length} rezultate`;
            renderExplorerProducts();
        } catch (e) { showAlert(esc(e.message), 'danger'); }
        finally { this.disabled = false; }
    });

    document.getElementById('chkAllProds').addEventListener('change', function () {
        document.querySelectorAll('.ultra-prod-chk').forEach(c => { c.checked = this.checked; });
        updateSelectedCount();
    });
    document.getElementById('btnSelectAll').addEventListener('click', () => {
        document.querySelectorAll('.ultra-prod-chk').forEach(c => { c.checked = true; });
        updateSelectedCount();
    });
    document.getElementById('btnSelectNew').addEventListener('click', () => {
        document.querySelectorAll('.ultra-prod-chk').forEach(c => { c.checked = c.dataset.isNew === '1'; });
        updateSelectedCount();
    });

    document.getElementById('btnImportSelected').addEventListener('click', async function () {
        const catId = parseInt(document.getElementById('explorerLocalCat').value, 10);
        if (!catId) { alert('Alege o categorie locală Comp.MD mai întâi!'); return; }
        const codes = Array.from(document.querySelectorAll('.ultra-prod-chk:checked')).map(c => c.value);
        if (!codes.length) return;

        this.disabled = true;
        showAlert(`Se importă ${codes.length} produse Ultra (batch)...`, 'info');
        try {
            const data = await apiCall(URLS.importBatch, 'POST', {
                codes,
                category_id: catId,
                download_images: document.getElementById('optDlImages').checked,
                update_existing: document.getElementById('optUpdateExisting').checked,
            });
            const created = (data.results || []).filter(r => r.status === 'created').length;
            const updated = (data.results || []).filter(r => r.status === 'updated').length;
            const errors = (data.results || []).filter(r => r.status === 'error').length;
            showAlert(`<b>Import finalizat!</b> Noi: <b>${created}</b> | Actualizate: <b>${updated}</b> | Erori: <b>${errors}</b>`, errors > 0 ? 'warning' : 'success');
            if (currentUltraCat) loadCategoryProducts(currentUltraCat);
        } catch (e) {
            showAlert('<b>Eroare import:</b> ' + esc(e.message), 'danger');
        } finally {
            this.disabled = false;
            updateSelectedCount();
        }
    });

    document.getElementById('btnQuickSaveMapping').addEventListener('click', async function () {
        const catId = parseInt(document.getElementById('explorerLocalCat').value, 10);
        if (!currentUltraCat || !catId) { alert('Selectează atât categoria Ultra cât și categoria locală.'); return; }
        try {
            await apiCall(URLS.mapping, 'POST', {
                ultra_category_code: currentUltraCat.code,
                ultra_category_uuid: currentUltraCat.uuid,
                ultra_category_name: currentUltraCat.full_path,
                category_id: catId,
                auto_import: true,
            });
            showAlert(`Mapare salvată: <b>${esc(currentUltraCat.name_ro)}</b>!`, 'success');
            loadMappings();
        } catch (e) { showAlert(esc(e.message), 'danger'); }
    });

    document.getElementById('btnAddMapping').addEventListener('click', async function () {
        const catId = parseInt(document.getElementById('mapLocalCat').value, 10);
        const sel = document.getElementById('mapUltraCat');
        const opt = sel.options[sel.selectedIndex];
        const ultraCode = sel.value;
        if (!catId || !ultraCode) { alert('Selectează ambele categorii!'); return; }

        try {
            await apiCall(URLS.mapping, 'POST', {
                ultra_category_code: ultraCode,
                ultra_category_uuid: opt ? opt.dataset.uuid : null,
                ultra_category_name: opt ? opt.dataset.name : ultraCode,
                category_id: catId,
                auto_import: true,
                prevent_duplicate: true,
            });
            showAlert('Mapare adăugată cu succes!', 'success');
            loadMappings();
        } catch (e) { showAlert(esc(e.message), 'danger'); }
    });

    document.getElementById('btnRunAutoImport').addEventListener('click', async function () {
        if (!confirm('Rulezi Auto-Import pentru toate categoriile Ultra mapate?')) return;
        this.disabled = true;
        try {
            const data = await apiCall(URLS.autoImport, 'POST', {});
            showAlert('<b>Auto-Import Ultra:</b> ' + esc(data.report.summary), 'success');
            loadMappings();
        } catch (e) { showAlert(esc(e.message), 'danger'); }
        finally { this.disabled = false; }
    });

    document.getElementById('btnSaveSettings').addEventListener('click', async function () {
        try {
            await apiCall(URLS.settings, 'POST', {
                auto_sync_enabled: document.getElementById('setAutoSync').checked,
                auto_import_enabled: document.getElementById('setAutoImport').checked,
                import_only_in_stock: document.getElementById('setOnlyInStock').checked,
                download_images: document.getElementById('setDlImages').checked,
                telegram_notify: document.getElementById('setTelegram').checked,
            });
            showAlert('Setările de automatizare Ultra au fost salvate.', 'success');
        } catch (e) { showAlert(esc(e.message), 'danger'); }
    });

    document.getElementById('btnClearLogs').addEventListener('click', async function () {
        if (!confirm('Ștergi tot istoricul de loguri Ultra?')) return;
        try {
            await apiCall(URLS.clearLogs, 'DELETE');
            recentLogs = [];
            renderLogs();
        } catch (e) { showAlert(esc(e.message), 'danger'); }
    });

    // Init
    renderLogs();
    loadMappings();
});
</script>
@endsection
