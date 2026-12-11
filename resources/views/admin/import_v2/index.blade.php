@extends('admin.layouts.adminlayouts')
@section('title', 'B2B Accent Import V2')

@section('content')
<style>
    .b2b-v2-tree-wrap {
        max-height: 70vh;
        overflow-y: auto;
        font-size: 0.88rem;
    }
    .b2b-node-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 5px 8px;
        border-radius: 4px;
        cursor: pointer;
        transition: background 0.12s;
        gap: 6px;
    }
    .b2b-node-row:hover {
        background: #eef3f8;
    }
    .b2b-node-row.active {
        background: #007bff;
        color: #fff;
    }
    .b2b-node-row.active .text-muted,
    .b2b-node-row.active .b2b-node-code {
        color: rgba(255,255,255,0.85) !important;
    }
    .b2b-node-row.active .badge-light {
        background: rgba(255,255,255,0.2);
        color: #fff;
        border-color: transparent !important;
    }
    .b2b-node-left {
        display: flex;
        align-items: center;
        min-width: 0;
        flex: 1;
        gap: 5px;
    }
    .b2b-toggle-btn {
        width: 18px;
        height: 18px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: none;
        background: transparent;
        color: inherit;
        padding: 0;
        flex-shrink: 0;
        cursor: pointer;
    }
    .b2b-node-name {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .b2b-node-children {
        padding-left: 14px;
        border-left: 1px dashed #d6dce3;
        margin-left: 9px;
    }
    .b2b-products-table-wrap {
        max-height: 55vh;
        overflow-y: auto;
    }
    .b2b-products-table th {
        position: sticky;
        top: 0;
        background: #f4f6f9;
        z-index: 2;
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.02em;
    }
    .b2b-products-table td {
        vertical-align: middle;
        font-size: 0.85rem;
    }
    .b2b-log-box {
        max-height: 200px;
        overflow-y: auto;
        font-family: monospace;
        font-size: 0.8rem;
        background: #1e242b;
        color: #e2e8f0;
        border-radius: 4px;
        padding: 8px 10px;
    }
    .b2b-log-created { color: #68d391; }
    .b2b-log-updated { color: #63b3ed; }
    .b2b-log-skipped { color: #f6e05e; }
    .b2b-log-error { color: #fc8181; }
    .b2b-stat-box {
        border-radius: 6px;
        padding: 10px 14px;
        background: #fff;
        border: 1px solid #e3e6ea;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .b2b-stat-val {
        font-size: 1.25rem;
        font-weight: 700;
        line-height: 1.1;
    }
    .b2b-stat-lbl {
        font-size: 0.78rem;
        color: #6c757d;
    }
</style>

<div class="content-wrapper">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="row align-items-center mb-2">
                <div class="col-md-6">
                    <h1 class="m-0">
                        <i class="fas fa-bolt text-warning mr-1"></i> B2B Accent — Import V2
                        <small class="text-muted" style="font-size: 0.9rem;">(mod nou, izolat)</small>
                    </h1>
                </div>
                <div class="col-md-6 text-md-right mt-2 mt-md-0">
                    <button type="button" class="btn btn-success btn-sm" data-toggle="modal" data-target="#syncModal">
                        <i class="fas fa-sync-alt mr-1"></i> Sincronizare Prețuri &amp; Stoc
                    </button>
                    <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#searchModal">
                        <i class="fas fa-search mr-1"></i> Caută Produs (SKU / ID)
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnRefreshCache" title="Reîmprospătează cache-ul categoriilor și stocurilor">
                        <i class="fas fa-redo mr-1"></i> Cache API
                    </button>
                    <a href="{{ route('b2b_folders') }}" class="btn btn-outline-dark btn-sm" title="Înapoi la versiunea veche">
                        V1
                    </a>
                </div>
            </div>

            <!-- Stats Row -->
            <div class="row mt-2">
                <div class="col-6 col-md-3 mb-2">
                    <div class="b2b-stat-box">
                        <div>
                            <div class="b2b-stat-val text-primary" id="statTotalB2b">{{ $stats['total_b2b'] }}</div>
                            <div class="b2b-stat-lbl">Produse B2B în site</div>
                        </div>
                        <i class="fas fa-boxes fa-lg text-primary opacity-50"></i>
                    </div>
                </div>
                <div class="col-6 col-md-3 mb-2">
                    <div class="b2b-stat-box">
                        <div>
                            <div class="b2b-stat-val text-success" id="statActiveB2b">{{ $stats['active_b2b'] }}</div>
                            <div class="b2b-stat-lbl">Active / În stoc (<span id="statInactiveB2b">{{ $stats['inactive_b2b'] }}</span> inactive)</div>
                        </div>
                        <i class="fas fa-check-circle fa-lg text-success"></i>
                    </div>
                </div>
                <div class="col-6 col-md-3 mb-2">
                    <div class="b2b-stat-box">
                        <div>
                            <div class="b2b-stat-val text-info" id="statMapped">{{ $stats['mapped_folders'] }}</div>
                            <div class="b2b-stat-lbl">Categorii B2B mapate</div>
                        </div>
                        <i class="fas fa-link fa-lg text-info"></i>
                    </div>
                </div>
                <div class="col-6 col-md-3 mb-2">
                    <div class="b2b-stat-box">
                        <div style="min-width:0;">
                            <div class="b2b-stat-val text-dark" style="font-size:0.95rem;" id="statLastTx">
                                TX #{{ $status['last_transaction_id'] ?: '0' }}
                            </div>
                            <div class="b2b-stat-lbl text-truncate" id="statLastSync" title="{{ $status['last_sync_summary'] ?? '' }}">
                                {{ $status['last_sync_at'] ? ('Sync: ' . $status['last_sync_at']) : 'Nesincronizat încă' }}
                            </div>
                        </div>
                        <span class="badge {{ $status['guid_cached'] ? 'badge-success' : 'badge-secondary' }}" id="statGuidBadge" title="Token GUID (valabil 9 ore)">
                            {{ $status['guid_cached'] ? 'GUID OK' : 'GUID' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div id="globalAlertArea"></div>

            <!-- Navigation Tabs -->
            <ul class="nav nav-tabs mb-3" id="b2bV2Tabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active font-weight-bold" id="tab-explorer-link" data-toggle="tab" href="#tab-explorer" role="tab">
                        <i class="fas fa-sitemap mr-1"></i> Explorer B2B &amp; Import Manual
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold" id="tab-mappings-link" data-toggle="tab" href="#tab-mappings" role="tab">
                        <i class="fas fa-robot mr-1 text-success"></i> Mapări Categorii &amp; Automatizare
                        <span class="badge badge-info ml-1" id="tabMappedBadge">{{ $stats['mapped_folders'] }}</span>
                    </a>
                </li>
            </ul>

            <div class="tab-content">
            <!-- TAB 1: EXPLORER -->
            <div class="tab-pane fade show active" id="tab-explorer" role="tabpanel">
            <div class="row">
                <!-- LEFT PANE: B2B FOLDERS TREE -->
                <div class="col-lg-4 mb-3">
                    <div class="card card-outline card-primary mb-0">
                        <div class="card-header py-2">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h3 class="card-title font-weight-bold mb-0">
                                    <i class="fas fa-sitemap mr-1"></i> Categorii B2B
                                    <span class="badge badge-secondary ml-1" id="folderCountBadge">...</span>
                                </h3>
                                <div>
                                    <button type="button" class="btn btn-xs btn-outline-secondary" id="btnExpandAll" title="Deschide toate">
                                        <i class="fas fa-expand-arrows-alt"></i>
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary" id="btnCollapseAll" title="Închide toate">
                                        <i class="fas fa-compress-arrows-alt"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="input-group input-group-sm mb-2">
                                <input type="text" class="form-control" id="folderSearchInput" placeholder="Caută categorie B2B (nume / cod)...">
                                <div class="input-group-append">
                                    <button class="btn btn-outline-secondary" type="button" id="btnClearFolderSearch"><i class="fas fa-times"></i></button>
                                </div>
                            </div>
                            <div class="btn-group btn-group-xs btn-group-toggle w-100" data-toggle="buttons">
                                <label class="btn btn-outline-secondary active">
                                    <input type="radio" name="folderFilter" value="all" checked> Toate
                                </label>
                                <label class="btn btn-outline-secondary">
                                    <input type="radio" name="folderFilter" value="mapped"> Mapate
                                </label>
                                <label class="btn btn-outline-secondary">
                                    <input type="radio" name="folderFilter" value="imported"> Cu produse
                                </label>
                            </div>
                        </div>
                        <div class="card-body p-2 b2b-v2-tree-wrap" id="folderTreeContainer">
                            <div class="text-center text-muted py-5">
                                <i class="fas fa-spinner fa-spin fa-2x mb-2"></i>
                                <div>Se încarcă categoriile din B2B Accent...</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RIGHT PANE: PRODUCTS PREVIEW & BATCH IMPORT -->
                <div class="col-lg-8 mb-3">
                    <div class="card card-outline card-info mb-0">
                        <div class="card-header py-2">
                            <div class="d-flex flex-wrap justify-content-between align-items-center">
                                <div>
                                    <h3 class="card-title font-weight-bold mb-0" id="selectedFolderTitle">
                                        <i class="fas fa-folder-open text-info mr-1"></i> Selectați o categorie B2B din stânga
                                    </h3>
                                    <small class="text-muted d-block" id="selectedFolderSub"></small>
                                </div>
                                <div class="mt-1 mt-md-0" id="folderHeaderActions" style="display:none;">
                                    <button type="button" class="btn btn-xs btn-outline-info" id="btnReloadFolder">
                                        <i class="fas fa-sync"></i> Reîncarcă produse
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="card-body p-3" id="rightPaneEmpty">
                            <div class="text-center text-muted py-5">
                                <i class="fas fa-hand-point-left fa-3x mb-3 text-info"></i>
                                <h5>Alegeți o categorie B2B pentru previzualizare</h5>
                                <p class="mb-0">
                                    Puteți inspecta produsele, stocul live (<code>qty</code> / <code>oqty</code>) și prețurile <strong>înainte</strong> de import,
                                    să selectați exact ce doriți să importați și să salvați maparea către categoria locală.
                                </p>
                            </div>
                        </div>

                        <div class="card-body p-3" id="rightPaneContent" style="display:none;">
                            <!-- Local Category Mapping Bar -->
                            <div class="bg-light border rounded p-2 mb-2">
                                <div class="row align-items-center">
                                    <div class="col-md-7 mb-2 mb-md-0">
                                        <label class="small font-weight-bold mb-1">Categoria destinație pe site (comp.md):</label>
                                        <select class="form-control form-control-sm" id="localCategorySelect">
                                            <option value="">— Alegeți categoria locală —</option>
                                            @foreach($localCategories as $cat)
                                                <option value="{{ $cat['id'] }}">{{ $cat['label'] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-5 text-md-right">
                                        <label class="small d-none d-md-block mb-1">&nbsp;</label>
                                        <button type="button" class="btn btn-sm btn-outline-primary" id="btnSaveMapping">
                                            <i class="fas fa-save mr-1"></i> Salvează maparea
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-toggle="collapse" data-target="#importOptionsCollapse">
                                            <i class="fas fa-sliders-h mr-1"></i> Opțiuni
                                        </button>
                                    </div>
                                </div>

                                <!-- Collapsible Import Options -->
                                <div class="collapse mt-2 pt-2 border-top" id="importOptionsCollapse">
                                    <div class="row small">
                                        <div class="col-md-4 mb-2">
                                            <label class="font-weight-bold mb-1">Sursă preț (USD):</label>
                                            <select class="form-control form-control-sm" id="optPriceField">
                                                <option value="dprice1" selected>dprice1 (Preț B — ca în V1)</option>
                                                <option value="price1">price1 (Preț A)</option>
                                                <option value="price">price (Preț client)</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4 mb-2">
                                            <label class="font-weight-bold mb-1">Regulă activare produs:</label>
                                            <select class="form-control form-control-sm" id="optActiveMode">
                                                <option value="stock_or_order" selected>În stoc sau la comandă (qty &gt; 0 sau oqty &gt; 0)</option>
                                                <option value="stock_only">Doar în stoc depozit (qty &gt; 0)</option>
                                                <option value="inpricelist">După inpricelist (ca în V1)</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4 mb-2">
                                            <label class="font-weight-bold mb-1">Dimensiune lot AJAX:</label>
                                            <select class="form-control form-control-sm" id="optBatchSize">
                                                <option value="3" selected>3 produse / cerere (sigur)</option>
                                                <option value="5">5 produse / cerere (rapid)</option>
                                                <option value="1">1 produs / cerere (maxim control)</option>
                                            </select>
                                        </div>
                                        <div class="col-12 mt-1">
                                            <div class="custom-control custom-checkbox custom-control-inline">
                                                <input type="checkbox" class="custom-control-input" id="optDownloadImages" checked>
                                                <label class="custom-control-label" for="optDownloadImages">Descarcă imagini FTP (sare peste cele existente)</label>
                                            </div>
                                            <div class="custom-control custom-checkbox custom-control-inline">
                                                <input type="checkbox" class="custom-control-input" id="optFetchProperties" checked>
                                                <label class="custom-control-label" for="optFetchProperties">Importă caracteristici (<code>hardproperty</code>)</label>
                                            </div>
                                            <div class="custom-control custom-checkbox custom-control-inline">
                                                <input type="checkbox" class="custom-control-input" id="optUpdateExisting" checked>
                                                <label class="custom-control-label" for="optUpdateExisting">Actualizează produsele existente</label>
                                            </div>
                                            <div class="custom-control custom-checkbox custom-control-inline">
                                                <input type="checkbox" class="custom-control-input" id="optUpdateCategory">
                                                <label class="custom-control-label" for="optUpdateCategory">Mută existente în categoria aleasă</label>
                                            </div>
                                            <div class="custom-control custom-checkbox custom-control-inline">
                                                <input type="checkbox" class="custom-control-input" id="optForceImages">
                                                <label class="custom-control-label" for="optForceImages">Re-descarcă forțat imaginile</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Filter & Selection Toolbar -->
                            <div class="d-flex flex-wrap align-items-center justify-content-between mb-2" style="gap:6px;">
                                <div class="d-flex flex-wrap align-items-center" style="gap:6px;">
                                    <input type="text" class="form-control form-control-sm" id="productSearchInput" style="width:190px;" placeholder="Filtrează după nume / SKU...">
                                    <select class="form-control form-control-sm" id="productFilterSelect" style="width:165px;">
                                        <option value="all">Toate produsele</option>
                                        <option value="new">Doar noi (neimportate)</option>
                                        <option value="existing">Doar existente în site</option>
                                        <option value="instock">Doar în stoc (qty &gt; 0)</option>
                                        <option value="available">Disponibile (qty/oqty &gt; 0)</option>
                                    </select>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-secondary" id="btnSelectVisible" title="Selectează toate produsele vizibile">Toate</button>
                                        <button type="button" class="btn btn-outline-secondary" id="btnSelectNew" title="Selectează doar produsele noi vizibile">Doar noi</button>
                                        <button type="button" class="btn btn-outline-secondary" id="btnSelectInStock" title="Selectează doar produsele cu stoc > 0">În stoc</button>
                                        <button type="button" class="btn btn-outline-secondary" id="btnSelectNone" title="Deselectează tot">Nimic</button>
                                    </div>
                                </div>
                                <div>
                                    <button type="button" class="btn btn-info btn-sm font-weight-bold" id="btnStartImport" disabled>
                                        <i class="fas fa-download mr-1"></i> Importă selectate (<span id="selectedCount">0</span>)
                                    </button>
                                    <button type="button" class="btn btn-danger btn-sm" id="btnStopImport" style="display:none;">
                                        <i class="fas fa-stop mr-1"></i> Oprește
                                    </button>
                                </div>
                            </div>

                            <!-- Import Progress & Live Log -->
                            <div id="importProgressWrap" class="mb-2" style="display:none;">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span id="importProgressText">Pregătire import...</span>
                                    <span>
                                        <span class="badge badge-success">Noi: <span id="cntCreated">0</span></span>
                                        <span class="badge badge-info">Actualizate: <span id="cntUpdated">0</span></span>
                                        <span class="badge badge-warning">Sărite: <span id="cntSkipped">0</span></span>
                                        <span class="badge badge-danger">Erori: <span id="cntErrors">0</span></span>
                                    </span>
                                </div>
                                <div class="progress progress-sm mb-2">
                                    <div class="progress-bar bg-info progress-bar-striped progress-bar-animated" id="importProgressBar" style="width: 0%"></div>
                                </div>
                                <div class="b2b-log-box" id="importLogBox"></div>
                            </div>

                            <!-- Products Table -->
                            <div id="productsLoading" class="text-center py-5" style="display:none;">
                                <i class="fas fa-spinner fa-spin fa-2x text-info mb-2"></i>
                                <div>Se încarcă produsele și stocurile live din B2B...</div>
                            </div>

                            <div class="table-responsive b2b-products-table-wrap border rounded" id="productsTableWrap">
                                <table class="table table-sm table-hover b2b-products-table mb-0">
                                    <thead>
                                        <tr>
                                            <th style="width:32px;" class="text-center">
                                                <input type="checkbox" id="chkMaster">
                                            </th>
                                            <th style="width:110px;">Cod / SKU</th>
                                            <th>Produs</th>
                                            <th style="width:95px;" class="text-center">Stoc</th>
                                            <th style="width:115px;" class="text-right">Preț B2B</th>
                                            <th style="width:120px;" class="text-center">Status Site</th>
                                        </tr>
                                    </thead>
                                    <tbody id="productsTableBody"></tbody>
                                </table>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2 small text-muted">
                                <span id="productsSummaryLine">0 produse</span>
                                <span>* Stoc: <b>qty=6</b> înseamnă &gt;5 buc în depozit; <b>oqty</b> = disponibil la comandă (1-5 zile)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            </div><!-- /#tab-explorer -->

            <!-- TAB 2: MAPPINGS & AUTOMATION -->
            <div class="tab-pane fade" id="tab-mappings" role="tabpanel">
                <div class="alert alert-info py-2 small">
                    <i class="fas fa-info-circle mr-1"></i>
                    <strong>Regulă automatizare:</strong> Se importă automat <u>doar</u> categoriile B2B care au alocată o categorie locală de pe <code>comp.md</code> (și au <strong>Auto-import ON</strong>).
                    Orice categorie B2B fără asociere locală este <strong>ignorată complet</strong>.
                </div>

                <div class="row">
                    <!-- MAPPINGS LIST & QUICK ADD -->
                    <div class="col-lg-8 mb-3">
                        <div class="card card-outline card-primary">
                            <div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center" style="gap:6px;">
                                <h3 class="card-title font-weight-bold mb-0">
                                    <i class="fas fa-link mr-1"></i> Categorii Locale ↔ Categorii B2B Asociate
                                </h3>
                                <div>
                                    <button type="button" class="btn btn-outline-secondary btn-xs" id="btnExpandMapGroups" title="Deschide toate categoriile">
                                        <i class="fas fa-expand-arrows-alt"></i> Deschide toate
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-xs mr-1" id="btnCollapseMapGroups" title="Închide toate categoriile">
                                        <i class="fas fa-compress-arrows-alt"></i> Închide toate
                                    </button>
                                    <button type="button" class="btn btn-success btn-xs" id="btnRunAutoImportAll">
                                        <i class="fas fa-play mr-1"></i> Rulează Auto-Import acum
                                    </button>
                                </div>
                            </div>
                            <div class="card-body p-3">
                                <!-- Quick Add Mapping -->
                                <div class="bg-light border rounded p-2 mb-3">
                                    <div class="small font-weight-bold mb-2"><i class="fas fa-plus-circle text-primary mr-1"></i> Asociază rapid o categorie B2B unei categorii locale:</div>
                                    <div class="row align-items-center">
                                        <div class="col-md-5 mb-2 mb-md-0">
                                            <select class="form-control form-control-sm" id="quickMapLocalCat">
                                                <option value="">— 1. Alege categoria locală (comp.md) —</option>
                                                @foreach($localCategories as $cat)
                                                    <option value="{{ $cat['id'] }}">{{ $cat['label'] }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-5 mb-2 mb-md-0">
                                            <select class="form-control form-control-sm" id="quickMapB2bFolder">
                                                <option value="">— 2. Alege categoria B2B Accent —</option>
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <button type="button" class="btn btn-primary btn-sm btn-block" id="btnQuickAddMapping">
                                                <i class="fas fa-link"></i> Alocă
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div id="autoImportResultBox" class="mb-2" style="display:none;"></div>

                                <div id="mappingsAccordionContainer">
                                    <div class="text-center text-muted py-4 small">Se încarcă mapările...</div>
                                </div>
                            </div>
                        </div>

                        <!-- RECENT LOGS -->
                        <div class="card card-outline card-secondary">
                            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                                <h3 class="card-title font-weight-bold mb-0">
                                    <i class="fas fa-history mr-1"></i> Istoric Sincronizări &amp; Importuri
                                </h3>
                                <div>
                                    <button type="button" class="btn btn-xs btn-outline-danger mr-1" id="btnClearLogs" title="Șterge istoricul">
                                        <i class="fas fa-trash"></i> Curăță
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary" id="btnReloadMappings">
                                        <i class="fas fa-sync"></i> Reîncarcă
                                    </button>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive" style="max-height:320px;overflow-y:auto;">
                                    <table class="table table-sm table-hover mb-0 small">
                                        <thead class="thead-light">
                                            <tr>
                                                <th style="width:130px;">Data</th>
                                                <th style="width:105px;">Tip</th>
                                                <th>Rezumat &amp; Contoare</th>
                                                <th class="text-right" style="width:65px;">Durată</th>
                                                <th class="text-right" style="width:85px;">Detalii</th>
                                            </tr>
                                        </thead>
                                        <tbody id="syncLogsBody">
                                            <tr><td colspan="5" class="text-center text-muted py-3">Încă nu există rulări înregistrate.</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- AUTOMATION SETTINGS -->
                    <div class="col-lg-4 mb-3">
                        <div class="card card-outline card-success">
                            <div class="card-header py-2">
                                <h3 class="card-title font-weight-bold mb-0">
                                    <i class="fas fa-cogs mr-1"></i> Setări Automatizare (Cron)
                                </h3>
                            </div>
                            <div class="card-body p-3 small">
                                <div class="custom-control custom-switch mb-2">
                                    <input type="checkbox" class="custom-control-input" id="setAutoSyncEnabled" {{ !empty($automationSettings['auto_sync_enabled']) ? 'checked' : '' }}>
                                    <label class="custom-control-label font-weight-bold" for="setAutoSyncEnabled">
                                        Sincronizare automată Preț/Stoc (orar + complet 04:00)
                                    </label>
                                </div>
                                <div class="custom-control custom-switch mb-3">
                                    <input type="checkbox" class="custom-control-input" id="setAutoImportEnabled" {{ !empty($automationSettings['auto_import_enabled']) ? 'checked' : '' }}>
                                    <label class="custom-control-label font-weight-bold" for="setAutoImportEnabled">
                                        Auto-import produse noi (05:00 &amp; 14:00)
                                    </label>
                                </div>

                                <hr class="my-2">

                                <div class="form-group mb-2">
                                    <label class="font-weight-bold mb-1">Sursă preț (USD):</label>
                                    <select class="form-control form-control-sm" id="setPriceField">
                                        <option value="dprice1" {{ ($automationSettings['price_field'] ?? 'dprice1') === 'dprice1' ? 'selected' : '' }}>dprice1 (Preț B)</option>
                                        <option value="price1" {{ ($automationSettings['price_field'] ?? '') === 'price1' ? 'selected' : '' }}>price1 (Preț A)</option>
                                        <option value="price" {{ ($automationSettings['price_field'] ?? '') === 'price' ? 'selected' : '' }}>price (Preț client)</option>
                                    </select>
                                </div>

                                <div class="form-group mb-2">
                                    <label class="font-weight-bold mb-1">Regulă activare produs:</label>
                                    <select class="form-control form-control-sm" id="setActiveMode">
                                        <option value="stock_or_order" {{ ($automationSettings['active_mode'] ?? 'stock_or_order') === 'stock_or_order' ? 'selected' : '' }}>Stoc sau la comandă (qty/oqty &gt; 0)</option>
                                        <option value="stock_only" {{ ($automationSettings['active_mode'] ?? '') === 'stock_only' ? 'selected' : '' }}>Doar în stoc depozit (qty &gt; 0)</option>
                                        <option value="inpricelist" {{ ($automationSettings['active_mode'] ?? '') === 'inpricelist' ? 'selected' : '' }}>După inpricelist</option>
                                    </select>
                                </div>

                                <div class="custom-control custom-checkbox mb-1">
                                    <input type="checkbox" class="custom-control-input" id="setImportOnlyAvailable" {{ !empty($automationSettings['import_only_available']) ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="setImportOnlyAvailable">Importă produse noi doar dacă au stoc sau la comandă</label>
                                </div>
                                <div class="custom-control custom-checkbox mb-1">
                                    <input type="checkbox" class="custom-control-input" id="setDownloadImages" {{ !empty($automationSettings['download_images']) ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="setDownloadImages">Descarcă imagini FTP automat</label>
                                </div>
                                <div class="custom-control custom-checkbox mb-1">
                                    <input type="checkbox" class="custom-control-input" id="setFetchProperties" {{ !empty($automationSettings['fetch_properties']) ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="setFetchProperties">Importă caracteristici (<code>hardproperty</code>)</label>
                                </div>
                                <div class="custom-control custom-checkbox mb-3">
                                    <input type="checkbox" class="custom-control-input" id="setTelegramNotify" {{ !empty($automationSettings['telegram_notify']) ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="setTelegramNotify">Notificare pe Telegram la modificări / erori</label>
                                </div>

                                <button type="button" class="btn btn-success btn-sm btn-block" id="btnSaveAutomationSettings">
                                    <i class="fas fa-save mr-1"></i> Salvează setările de automatizare
                                </button>

                                <hr class="my-3">
                                <div class="text-muted" style="font-size:0.78rem;">
                                    <strong>Comenzi CLI / Cron server:</strong>
                                    <div class="bg-dark text-light p-2 rounded mt-1" style="font-family:monospace;font-size:0.73rem;">
                                        php artisan b2b:sync-stock<br>
                                        php artisan b2b:auto-import
                                    </div>
                                    <div class="mt-1">Programate automat în <code>app/Console/Kernel.php</code> (necesită cron-ul Laravel <code>schedule:run</code> activ pe server).</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div><!-- /#tab-mappings -->
            </div><!-- /.tab-content -->
        </div>
    </section>
</div>

<!-- MODAL 1: INCREMENTAL SYNC -->
<div class="modal fade" id="syncModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white py-2">
                <h5 class="modal-title"><i class="fas fa-sync-alt mr-1"></i> Sincronizare Prețuri &amp; Stoc (catalogandstock)</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3">
                    Folosește metoda oficială <code>/hard/{guid}/catalogandstock/{last_transaction_id}</code> din documentația B2B Accent
                    pentru a actualiza rapid prețurile și disponibilitatea tuturor produselor deja importate în site, într-o singură cerere API.
                </p>
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <label class="small font-weight-bold">Tip sincronizare:</label>
                        <select class="form-control form-control-sm" id="syncMode">
                            <option value="incremental" selected>Incremental (de la ultimul TX)</option>
                            <option value="full">Complet (toate produsele, TX = 0)</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="small font-weight-bold">Sursă preț:</label>
                        <select class="form-control form-control-sm" id="syncPriceField">
                            <option value="dprice1" selected>dprice1 (Preț B)</option>
                            <option value="price1">price1 (Preț A)</option>
                            <option value="price">price (Preț client)</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="small font-weight-bold">Regulă activare:</label>
                        <select class="form-control form-control-sm" id="syncActiveMode">
                            <option value="stock_or_order" selected>Stoc sau la comandă</option>
                            <option value="stock_only">Doar în stoc depozit (qty &gt; 0)</option>
                            <option value="inpricelist">După inpricelist</option>
                        </select>
                    </div>
                </div>

                <div id="syncResultWrap" class="mt-3" style="display:none;">
                    <div class="alert alert-info py-2 small mb-2" id="syncResultSummary"></div>
                    <div class="table-responsive" style="max-height:280px;overflow-y:auto;">
                        <table class="table table-sm table-bordered mb-0 small">
                            <thead class="thead-light">
                                <tr>
                                    <th>SKU / Cod</th>
                                    <th>Produs</th>
                                    <th class="text-right">Preț vechi → nou</th>
                                    <th class="text-center">Activ</th>
                                    <th class="text-center">Stoc (qty/oqty)</th>
                                </tr>
                            </thead>
                            <tbody id="syncChangesBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Închide</button>
                <button type="button" class="btn btn-success btn-sm" id="btnRunSync">
                    <i class="fas fa-play mr-1"></i> Pornește sincronizarea
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 2: DIRECT PRODUCT SEARCH -->
<div class="modal fade" id="searchModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white py-2">
                <h5 class="modal-title"><i class="fas fa-search mr-1"></i> Căutare directă în B2B Accent</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="row mb-2">
                    <div class="col-md-3 mb-2">
                        <select class="form-control form-control-sm" id="b2bSearchType">
                            <option value="articul" selected>După Articul (SKU)</option>
                            <option value="id">După Cod B2B (ID)</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-2">
                        <input type="text" class="form-control form-control-sm" id="b2bSearchQuery" placeholder="Ex: KA272EBI sau 100391">
                    </div>
                    <div class="col-md-3 mb-2">
                        <button type="button" class="btn btn-primary btn-sm btn-block" id="btnDoB2bSearch">
                            <i class="fas fa-search mr-1"></i> Caută
                        </button>
                    </div>
                </div>
                <div class="form-group mb-2">
                    <label class="small font-weight-bold mb-1">Categoria locală pentru import rapid:</label>
                    <select class="form-control form-control-sm" id="searchLocalCategory">
                        <option value="">— Alegeți categoria locală —</option>
                        @foreach($localCategories as $cat)
                            <option value="{{ $cat['id'] }}">{{ $cat['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="searchResultsArea" class="mt-2"></div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Închide</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 3: LOG DETAILS -->
<div class="modal fade" id="logDetailModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2">
                <h5 class="modal-title" id="logDetailTitle"><i class="fas fa-list-alt mr-1"></i> Detalii Sincronizare / Import</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-3">
                <div id="logDetailSummary" class="alert alert-light border py-2 small mb-2"></div>
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap:6px;">
                    <div class="btn-group btn-group-sm" id="logFilterBtns">
                        <button type="button" class="btn btn-secondary active" data-log-filter="all">Toate</button>
                        <button type="button" class="btn btn-outline-success" data-log-filter="created">Noi</button>
                        <button type="button" class="btn btn-outline-info" data-log-filter="updated">Actualizate</button>
                        <button type="button" class="btn btn-outline-warning" data-log-filter="skipped">Sărite</button>
                        <button type="button" class="btn btn-outline-danger" data-log-filter="error">Erori</button>
                    </div>
                    <input type="text" class="form-control form-control-sm" id="logDetailSearch" style="max-width:260px;" placeholder="Caută SKU, produs sau motiv...">
                </div>
                <div class="table-responsive border rounded" style="max-height:55vh;overflow-y:auto;">
                    <table class="table table-sm table-hover mb-0 small">
                        <thead class="thead-light" style="position:sticky;top:0;z-index:2;">
                            <tr>
                                <th style="width:95px;">Status</th>
                                <th style="width:130px;">SKU / Cod B2B</th>
                                <th>Produs</th>
                                <th>Detaliu / Motiv (De ce)</th>
                            </tr>
                        </thead>
                        <tbody id="logDetailTableBody">
                            <tr><td colspan="4" class="text-center text-muted py-4">Se încarcă...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Închide</button>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const CSRF = @json(csrf_token());
    const URLS = {
        folders: @json(route('b2b_v2.api.folders')),
        folderProducts: @json(route('b2b_v2.api.folder_products', ['folderCode' => '__CODE__'])),
        mapping: @json(route('b2b_v2.api.mapping')),
        mappings: @json(route('b2b_v2.api.mappings')),
        mappingToggle: @json(route('b2b_v2.api.mapping_toggle')),
        settings: @json(route('b2b_v2.api.settings')),
        autoImport: @json(route('b2b_v2.api.auto_import')),
        logDetails: @json(route('b2b_v2.api.log_details', ['id' => '__ID__'])),
        logsClear: @json(route('b2b_v2.api.logs_clear')),
        importBatch: @json(route('b2b_v2.api.import_batch')),
        search: @json(route('b2b_v2.api.search')),
        sync: @json(route('b2b_v2.api.sync')),
        refreshCache: @json(route('b2b_v2.api.refresh_cache')),
        productEditBase: @json(url('/admincp/products')),
    };

    let allFolders = [];
    let folderMap = {};
    let selectedFolder = null;
    let folderProducts = [];
    let selectedCodes = new Set();
    let isImporting = false;
    let stopRequested = false;

    function esc(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function showGlobalAlert(type, text) {
        const area = document.getElementById('globalAlertArea');
        area.innerHTML = `<div class="alert alert-${type} alert-dismissible fade show py-2 small" role="alert">
            ${esc(text)}
            <button type="button" class="close py-1" data-dismiss="alert"><span>&times;</span></button>
        </div>`;
    }

    async function apiFetch(url, options = {}) {
        const headers = Object.assign({
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CSRF,
        }, options.headers || {});
        if (options.body && typeof options.body === 'object') {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(options.body);
        }
        const res = await fetch(url, Object.assign({}, options, { headers }));
        const data = await res.json().catch(() => ({ ok: false, message: 'Răspuns invalid de la server (HTTP ' + res.status + ').' }));
        if (!res.ok && data.ok === undefined) {
            data.ok = false;
        }
        return data;
    }

    // ==================== FOLDERS TREE ====================

    async function loadFolders(refresh = false) {
        const container = document.getElementById('folderTreeContainer');
        container.innerHTML = `<div class="text-center text-muted py-5">
            <i class="fas fa-spinner fa-spin fa-2x mb-2"></i>
            <div>Se încarcă categoriile B2B...</div>
        </div>`;

        const data = await apiFetch(URLS.folders + (refresh ? '?refresh=1' : ''));
        if (!data.ok) {
            container.innerHTML = `<div class="alert alert-danger m-2 small">${esc(data.message || 'Eroare la încărcarea categoriilor.')}</div>`;
            return;
        }

        allFolders = data.folders || [];
        folderMap = {};
        allFolders.forEach(f => { folderMap[f.code] = f; });

        document.getElementById('folderCountBadge').textContent = allFolders.length;
        updateStatusHeader(data.status);
        renderFolderTree();
        populateQuickMapFolders();
    }

    function updateStatusHeader(status) {
        if (!status) return;
        const badge = document.getElementById('statGuidBadge');
        if (status.guid_cached) {
            badge.className = 'badge badge-success';
            badge.textContent = 'GUID OK';
            badge.title = 'Token obținut la: ' + (status.guid_obtained_at || '');
        } else {
            badge.className = 'badge badge-secondary';
            badge.textContent = 'GUID';
        }
        if (status.last_transaction_id !== undefined) {
            document.getElementById('statLastTx').textContent = 'TX #' + (status.last_transaction_id || 0);
        }
        if (status.last_sync_at) {
            const el = document.getElementById('statLastSync');
            el.textContent = 'Sync: ' + status.last_sync_at;
            el.title = status.last_sync_summary || '';
        }
    }

    function renderFolderTree() {
        const container = document.getElementById('folderTreeContainer');
        const search = (document.getElementById('folderSearchInput').value || '').trim().toLowerCase();
        const filterMode = document.querySelector('input[name="folderFilter"]:checked')?.value || 'all';

        // Build parent -> children map
        const childrenByParent = {};
        allFolders.forEach(f => {
            const p = f.parentcode === null || !folderMap[f.parentcode] ? 0 : f.parentcode;
            if (!childrenByParent[p]) childrenByParent[p] = [];
            childrenByParent[p].push(f);
        });
        Object.keys(childrenByParent).forEach(k => {
            childrenByParent[k].sort((a, b) => (a.hardname || '').localeCompare(b.hardname || ''));
        });

        // Determine matching nodes (include ancestors if child matches)
        const visibleSet = new Set();
        const autoExpand = new Set();

        function matchesDirect(f) {
            if (filterMode === 'mapped' && !f.mapped_category_id) return false;
            if (filterMode === 'imported' && !(f.imported_total > 0)) return false;
            if (search !== '') {
                const hay = [f.code, f.hardname, f.hardshortnameRom, f.hardshortnameRus, f.mapped_category_name]
                    .filter(Boolean).join(' ').toLowerCase();
                if (!hay.includes(search)) return false;
            }
            return true;
        }

        function markTree(code) {
            const kids = childrenByParent[code] || [];
            let anyChildVisible = false;
            kids.forEach(child => {
                const childSub = markTree(child.code);
                const direct = matchesDirect(child);
                if (direct || childSub) {
                    visibleSet.add(child.code);
                    anyChildVisible = true;
                    if (childSub && (search !== '' || filterMode !== 'all')) {
                        autoExpand.add(child.code);
                    }
                }
            });
            return anyChildVisible;
        }

        markTree(0);

        if (visibleSet.size === 0) {
            container.innerHTML = `<div class="text-center text-muted py-4 small">Nu s-au găsit categorii care să corespundă filtrului.</div>`;
            return;
        }

        function buildHtml(parentCode) {
            const kids = (childrenByParent[parentCode] || []).filter(f => visibleSet.has(f.code));
            if (kids.length === 0) return '';
            let html = '';
            kids.forEach(f => {
                const subKids = (childrenByParent[f.code] || []).filter(c => visibleSet.has(c.code));
                const hasKids = subKids.length > 0;
                const isActive = selectedFolder && selectedFolder.code === f.code;
                const expanded = autoExpand.has(f.code);
                const label = f.hardshortnameRom ? `${f.hardname} (${f.hardshortnameRom})` : f.hardname;

                html += `<div class="b2b-tree-node" data-code="${f.code}">`;
                html += `<div class="b2b-node-row ${isActive ? 'active' : ''}" data-select-folder="${f.code}">`;
                html += `<div class="b2b-node-left">`;
                if (hasKids) {
                    html += `<button type="button" class="b2b-toggle-btn" data-toggle-children="${f.code}">
                        <i class="fas ${expanded ? 'fa-chevron-down' : 'fa-chevron-right'}" style="font-size:0.7rem;"></i>
                    </button>`;
                } else {
                    html += `<span style="width:18px;display:inline-block;flex-shrink:0;"></span>`;
                }
                html += `<i class="fas ${hasKids ? 'fa-folder text-warning' : 'fa-tag text-info'} mr-1" style="flex-shrink:0;"></i>`;
                html += `<span class="b2b-node-name" title="${esc(label)} [${f.code}]">${esc(f.hardname)}</span>`;
                html += `</div>`;
                html += `<div class="d-flex align-items-center flex-shrink-0" style="gap:3px;">`;
                if (f.imported_total > 0) {
                    html += `<span class="badge badge-success" title="Produse importate din acest folder (${f.imported_active} active)">${f.imported_total}</span>`;
                }
                if (f.mapped_category_id) {
                    html += `<span class="badge badge-info" title="Mapat la: ${esc(f.mapped_category_name)}"><i class="fas fa-link"></i></span>`;
                }
                html += `<small class="text-muted b2b-node-code">${f.code}</small>`;
                html += `</div></div>`;

                if (hasKids) {
                    html += `<div class="b2b-node-children" id="kids-${f.code}" style="display:${expanded ? 'block' : 'none'};">`;
                    html += buildHtml(f.code);
                    html += `</div>`;
                }
                html += `</div>`;
            });
            return html;
        }

        container.innerHTML = buildHtml(0);
    }

    document.getElementById('folderTreeContainer').addEventListener('click', function(e) {
        const toggleBtn = e.target.closest('[data-toggle-children]');
        if (toggleBtn) {
            e.stopPropagation();
            const code = toggleBtn.getAttribute('data-toggle-children');
            const kidsEl = document.getElementById('kids-' + code);
            if (kidsEl) {
                const isOpen = kidsEl.style.display !== 'none';
                kidsEl.style.display = isOpen ? 'none' : 'block';
                const icon = toggleBtn.querySelector('i');
                if (icon) icon.className = 'fas ' + (isOpen ? 'fa-chevron-right' : 'fa-chevron-down');
            }
            return;
        }

        const row = e.target.closest('[data-select-folder]');
        if (row) {
            const code = parseInt(row.getAttribute('data-select-folder'), 10);
            const kidsEl = document.getElementById('kids-' + code);
            if (kidsEl && kidsEl.style.display === 'none') {
                kidsEl.style.display = 'block';
                const icon = row.querySelector('[data-toggle-children] i');
                if (icon) icon.className = 'fas fa-chevron-down';
            }
            selectFolder(code);
        }
    });

    document.getElementById('folderSearchInput').addEventListener('input', renderFolderTree);
    document.getElementById('btnClearFolderSearch').addEventListener('click', () => {
        document.getElementById('folderSearchInput').value = '';
        renderFolderTree();
    });
    document.querySelectorAll('input[name="folderFilter"]').forEach(r => {
        r.addEventListener('change', renderFolderTree);
        if (r.parentElement) {
            r.parentElement.addEventListener('click', () => setTimeout(renderFolderTree, 0));
        }
    });
    document.getElementById('btnExpandAll').addEventListener('click', () => {
        document.querySelectorAll('#folderTreeContainer .b2b-node-children').forEach(el => el.style.display = 'block');
        document.querySelectorAll('#folderTreeContainer .b2b-toggle-btn i').forEach(i => i.className = 'fas fa-chevron-down');
    });
    document.getElementById('btnCollapseAll').addEventListener('click', () => {
        document.querySelectorAll('#folderTreeContainer .b2b-node-children').forEach(el => el.style.display = 'none');
        document.querySelectorAll('#folderTreeContainer .b2b-toggle-btn i').forEach(i => i.className = 'fas fa-chevron-right');
    });

    // ==================== FOLDER PRODUCTS PREVIEW ====================

    async function selectFolder(code) {
        if (isImporting) {
            showGlobalAlert('warning', 'Așteptați finalizarea sau opriți importul curent înainte de a schimba categoria.');
            return;
        }

        selectedFolder = folderMap[code] || { code, hardname: 'Folder #' + code };
        selectedCodes.clear();

        document.querySelectorAll('#folderTreeContainer .b2b-node-row.active').forEach(el => el.classList.remove('active'));
        const activeRow = document.querySelector(`#folderTreeContainer .b2b-node-row[data-select-folder="${code}"]`);
        if (activeRow) activeRow.classList.add('active');

        document.getElementById('selectedFolderTitle').innerHTML =
            `<i class="fas fa-folder-open text-info mr-1"></i> ${esc(selectedFolder.hardname)} <span class="badge badge-light border ml-1">#${code}</span>`;
        const subParts = [];
        if (selectedFolder.hardshortnameRom) subParts.push('RO: ' + selectedFolder.hardshortnameRom);
        if (selectedFolder.hardshortnameRus) subParts.push('RU: ' + selectedFolder.hardshortnameRus);
        if (selectedFolder.last_imported_at) subParts.push('Ultimul import: ' + selectedFolder.last_imported_at);
        document.getElementById('selectedFolderSub').textContent = subParts.join(' • ');

        document.getElementById('rightPaneEmpty').style.display = 'none';
        document.getElementById('rightPaneContent').style.display = 'block';
        document.getElementById('folderHeaderActions').style.display = 'block';
        document.getElementById('productsLoading').style.display = 'block';
        document.getElementById('productsTableWrap').style.display = 'none';
        document.getElementById('importProgressWrap').style.display = 'none';

        const url = URLS.folderProducts.replace('__CODE__', code);
        const data = await apiFetch(url);

        document.getElementById('productsLoading').style.display = 'none';
        document.getElementById('productsTableWrap').style.display = 'block';

        if (!data.ok) {
            document.getElementById('productsTableBody').innerHTML =
                `<tr><td colspan="6" class="text-danger text-center py-4">${esc(data.message || 'Eroare la încărcarea produselor.')}</td></tr>`;
            return;
        }

        folderProducts = data.products || [];
        const catSelect = document.getElementById('localCategorySelect');
        catSelect.value = data.mapped_category_id ? String(data.mapped_category_id) : '';

        renderProductsTable();
    }

    function getFilteredProducts() {
        const q = (document.getElementById('productSearchInput').value || '').trim().toLowerCase();
        const mode = document.getElementById('productFilterSelect').value;

        return folderProducts.filter(p => {
            if (mode === 'new' && p.local) return false;
            if (mode === 'existing' && !p.local) return false;
            if (mode === 'instock' && !(p.qty > 0)) return false;
            if (mode === 'available' && !((p.qty > 0) || (p.oqty > 0))) return false;
            if (q !== '') {
                const hay = [p.code, p.hardnum, p.hardname, p.hardshortnameRom, p.producername]
                    .filter(Boolean).join(' ').toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });
    }

    function renderStockBadge(p) {
        if (p.qty === null && p.oqty === null) {
            return p.inpricelist ? '<span class="badge badge-secondary">In price</span>' : '<span class="badge badge-light">N/A</span>';
        }
        let html = '';
        if (p.qty > 0) {
            html += `<span class="badge badge-success">${p.qty === 6 ? '5+ buc' : p.qty + ' buc'}</span>`;
        } else {
            html += `<span class="badge badge-danger">0</span>`;
        }
        if (p.oqty > 0) {
            html += ` <span class="badge badge-info" title="La comandă (1-5 zile)">Cmd: ${p.oqty === 6 ? '5+' : p.oqty}</span>`;
        }
        return html;
    }

    function renderProductsTable() {
        const list = getFilteredProducts();
        const tbody = document.getElementById('productsTableBody');

        if (list.length === 0) {
            tbody.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-4">
                ${folderProducts.length === 0 ? 'Acest folder nu conține produse directe (verificați subcategoriile).' : 'Niciun produs nu corespunde filtrului.'}
            </td></tr>`;
            document.getElementById('productsSummaryLine').textContent = `0 din ${folderProducts.length} produse`;
            updateSelectedCounter();
            return;
        }

        let html = '';
        list.forEach(p => {
            const checked = selectedCodes.has(p.code) ? 'checked' : '';
            const title = p.hardshortnameRom || p.hardname;
            const b2bPrice = p.dprice1 ?? p.price1 ?? p.price ?? 0;

            let priceHtml = `<strong>$${Number(b2bPrice).toFixed(2)}</strong>`;
            if (p.onlineprice) {
                priceHtml += `<div class="text-muted" style="font-size:0.75rem;">ONL: ${Number(p.onlineprice).toFixed(0)} MDL</div>`;
            }
            if (p.local && Math.abs(p.local.price - b2bPrice) >= 0.01) {
                const diff = b2bPrice - p.local.price;
                const cls = diff > 0 ? 'text-danger' : 'text-success';
                priceHtml += `<div class="${cls}" style="font-size:0.75rem;">Site: $${p.local.price.toFixed(2)}</div>`;
            }

            let statusHtml = '<span class="badge badge-warning">Nou</span>';
            if (p.local) {
                statusHtml = `<a href="${URLS.productEditBase}/${p.local.id}/edit" target="_blank" class="badge ${p.local.active ? 'badge-success' : 'badge-secondary'}" title="Deschide în admin">
                    #${p.local.id} ${p.local.active ? 'Activ' : 'Inactiv'} <i class="fas fa-external-link-alt ml-1"></i>
                </a>`;
                if (p.local.has_specs) {
                    statusHtml += `<div class="text-muted" style="font-size:0.72rem;"><i class="fas fa-list-ul text-info"></i> Specs OK</div>`;
                }
            }

            html += `<tr class="${p.local ? '' : 'table-light'}">
                <td class="text-center">
                    <input type="checkbox" class="chk-product" data-code="${p.code}" ${checked}>
                </td>
                <td>
                    <div class="font-weight-bold">${esc(p.hardnum || '—')}</div>
                    <small class="text-muted">B2B: ${p.code}</small>
                </td>
                <td>
                    <div class="font-weight-bold" title="${esc(p.hardname)}">${esc(title)}</div>
                    <small class="text-muted">
                        ${p.producername ? `<span class="mr-2"><i class="fas fa-industry"></i> ${esc(p.producername)}</span>` : ''}
                        ${p.warrantyname ? `<span class="mr-2"><i class="fas fa-shield-alt"></i> ${esc(p.warrantyname)}</span>` : ''}
                        <span><i class="far fa-image"></i> ${p.images_count}</span>
                    </small>
                </td>
                <td class="text-center">${renderStockBadge(p)}</td>
                <td class="text-right">${priceHtml}</td>
                <td class="text-center">${statusHtml}</td>
            </tr>`;
        });

        tbody.innerHTML = html;

        const newCount = folderProducts.filter(p => !p.local).length;
        const existCount = folderProducts.length - newCount;
        document.getElementById('productsSummaryLine').textContent =
            `Afișate: ${list.length} din ${folderProducts.length} produse (Noi: ${newCount}, Existente: ${existCount})`;
        updateSelectedCounter();
    }

    function updateSelectedCounter() {
        document.getElementById('selectedCount').textContent = selectedCodes.size;
        document.getElementById('btnStartImport').disabled = selectedCodes.size === 0 || isImporting;
    }

    document.getElementById('productsTableBody').addEventListener('change', function(e) {
        const chk = e.target.closest('.chk-product');
        if (!chk) return;
        const code = parseInt(chk.getAttribute('data-code'), 10);
        if (chk.checked) selectedCodes.add(code);
        else selectedCodes.delete(code);
        updateSelectedCounter();
        loadMappingsTab();
    });

    document.getElementById('chkMaster').addEventListener('change', function() {
        const visible = getFilteredProducts();
        visible.forEach(p => {
            if (this.checked) selectedCodes.add(p.code);
            else selectedCodes.delete(p.code);
        });
        renderProductsTable();
    });

    document.getElementById('productSearchInput').addEventListener('input', renderProductsTable);
    document.getElementById('productFilterSelect').addEventListener('change', renderProductsTable);
    document.getElementById('btnReloadFolder').addEventListener('click', () => {
        if (selectedFolder) selectFolder(selectedFolder.code);
    });

    document.getElementById('btnSelectVisible').addEventListener('click', () => {
        getFilteredProducts().forEach(p => selectedCodes.add(p.code));
        renderProductsTable();
    });
    document.getElementById('btnSelectNew').addEventListener('click', () => {
        selectedCodes.clear();
        getFilteredProducts().filter(p => !p.local).forEach(p => selectedCodes.add(p.code));
        renderProductsTable();
    });
    document.getElementById('btnSelectInStock').addEventListener('click', () => {
        selectedCodes.clear();
        getFilteredProducts().filter(p => p.qty > 0).forEach(p => selectedCodes.add(p.code));
        renderProductsTable();
    });
    document.getElementById('btnSelectNone').addEventListener('click', () => {
        selectedCodes.clear();
        document.getElementById('chkMaster').checked = false;
        renderProductsTable();
    });

    // ==================== SAVE MAPPING ====================

    document.getElementById('btnSaveMapping').addEventListener('click', async function() {
        if (!selectedFolder) return;
        const catId = parseInt(document.getElementById('localCategorySelect').value || '0', 10);
        this.disabled = true;
        const data = await apiFetch(URLS.mapping, {
            method: 'POST',
            body: {
                b2b_folder_code: selectedFolder.code,
                b2b_folder_name: selectedFolder.hardname,
                category_id: catId,
            },
        });
        this.disabled = false;

        if (!data.ok) {
            showGlobalAlert('danger', data.message || 'Eroare la salvarea mapării.');
            return;
        }

        if (folderMap[selectedFolder.code]) {
            folderMap[selectedFolder.code].mapped_category_id = data.mapped_category_id;
            folderMap[selectedFolder.code].mapped_category_name = data.mapped_category_name || null;
        }
        renderFolderTree();
        loadMappingsTab();
        showGlobalAlert('success', data.message);
    });

    // ==================== CHUNKED BATCH IMPORT ====================

    function appendLog(cls, text) {
        const box = document.getElementById('importLogBox');
        const line = document.createElement('div');
        line.className = cls;
        line.textContent = text;
        box.appendChild(line);
        box.scrollTop = box.scrollHeight;
    }

    document.getElementById('btnStartImport').addEventListener('click', async function() {
        const categoryId = parseInt(document.getElementById('localCategorySelect').value || '0', 10);
        if (!categoryId) {
            showGlobalAlert('warning', 'Selectați mai întâi categoria destinație de pe site (comp.md)!');
            document.getElementById('localCategorySelect').focus();
            return;
        }

        const codes = Array.from(selectedCodes);
        if (codes.length === 0) return;

        const batchSize = parseInt(document.getElementById('optBatchSize').value || '3', 10);
        const options = {
            category_id: categoryId,
            folder_code: selectedFolder ? selectedFolder.code : null,
            folder_name: selectedFolder ? selectedFolder.hardname : null,
            save_mapping: true,
            download_images: document.getElementById('optDownloadImages').checked,
            force_images: document.getElementById('optForceImages').checked,
            fetch_properties: document.getElementById('optFetchProperties').checked,
            update_existing: document.getElementById('optUpdateExisting').checked,
            update_category: document.getElementById('optUpdateCategory').checked,
            price_field: document.getElementById('optPriceField').value,
            active_mode: document.getElementById('optActiveMode').value,
        };

        isImporting = true;
        stopRequested = false;
        document.getElementById('btnStartImport').disabled = true;
        const stopBtn = document.getElementById('btnStopImport');
        stopBtn.disabled = false;
        stopBtn.style.display = 'inline-block';
        document.getElementById('importProgressWrap').style.display = 'block';
        document.getElementById('importLogBox').innerHTML = '';

        let processed = 0, created = 0, updated = 0, skipped = 0, errors = 0;
        const bar = document.getElementById('importProgressBar');
        bar.style.width = '0%';
        bar.classList.add('progress-bar-animated');

        appendLog('', `>>> Pornire import: ${codes.length} produse în loturi de câte ${batchSize}...`);

        for (let i = 0; i < codes.length; i += batchSize) {
            if (stopRequested) {
                appendLog('b2b-log-skipped', '>>> Import oprit de utilizator.');
                break;
            }

            const chunk = codes.slice(i, i + batchSize);
            document.getElementById('importProgressText').textContent =
                `Se procesează ${Math.min(i + chunk.length, codes.length)} / ${codes.length}...`;

            const res = await apiFetch(URLS.importBatch, {
                method: 'POST',
                body: Object.assign({ codes: chunk }, options),
            });

            if (!res.ok) {
                errors += chunk.length;
                appendLog('b2b-log-error', `[EROARE LOT] ${res.message || 'Cererea a eșuat.'}`);
            } else {
                (res.results || []).forEach(r => {
                    if (r.status === 'created') {
                        created++;
                        appendLog('b2b-log-created', `[NOU #${r.local_id}] ${r.sku || r.code} — ${r.message}`);
                    } else if (r.status === 'updated') {
                        updated++;
                        appendLog('b2b-log-updated', `[UPD #${r.local_id}] ${r.sku || r.code} — ${r.message}`);
                    } else if (r.status === 'skipped') {
                        skipped++;
                        appendLog('b2b-log-skipped', `[SKIP] ${r.sku || r.code} — ${r.message}`);
                    } else {
                        errors++;
                        appendLog('b2b-log-error', `[ERR ${r.code}] ${r.message}`);
                    }
                });
            }

            processed += chunk.length;
            const pct = Math.round((processed / codes.length) * 100);
            bar.style.width = pct + '%';
            document.getElementById('cntCreated').textContent = created;
            document.getElementById('cntUpdated').textContent = updated;
            document.getElementById('cntSkipped').textContent = skipped;
            document.getElementById('cntErrors').textContent = errors;
        }

        isImporting = false;
        bar.classList.remove('progress-bar-animated');
        document.getElementById('btnStopImport').style.display = 'none';
        document.getElementById('importProgressText').textContent =
            stopRequested ? `Oprit la ${processed}/${codes.length}` : `Finalizat (${processed}/${codes.length})`;
        appendLog('', `>>> Gata! Noi: ${created}, Actualizate: ${updated}, Sărite: ${skipped}, Erori: ${errors}`);

        // Refresh folder products & counts
        if (selectedFolder) {
            const url = URLS.folderProducts.replace('__CODE__', selectedFolder.code);
            const refreshed = await apiFetch(url);
            if (refreshed.ok) {
                folderProducts = refreshed.products || [];
                selectedCodes.clear();
                renderProductsTable();
            }
        }
        updateSelectedCounter();
        loadMappingsTab();
    });

    document.getElementById('btnStopImport').addEventListener('click', function() {
        stopRequested = true;
        this.disabled = true;
    });

    // ==================== INCREMENTAL SYNC MODAL ====================

    document.getElementById('btnRunSync').addEventListener('click', async function() {
        const btn = this;
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Se sincronizează...';

        const res = await apiFetch(URLS.sync, {
            method: 'POST',
            body: {
                full_sync: document.getElementById('syncMode').value === 'full',
                price_field: document.getElementById('syncPriceField').value,
                active_mode: document.getElementById('syncActiveMode').value,
            },
        });

        btn.disabled = false;
        btn.innerHTML = origHtml;

        const wrap = document.getElementById('syncResultWrap');
        wrap.style.display = 'block';

        if (!res.ok) {
            document.getElementById('syncResultSummary').className = 'alert alert-danger py-2 small mb-2';
            document.getElementById('syncResultSummary').textContent = res.message || 'Eroare la sincronizare.';
            document.getElementById('syncChangesBody').innerHTML = '';
            return;
        }

        const r = res.report;
        document.getElementById('syncResultSummary').className = 'alert alert-success py-2 small mb-2';
        document.getElementById('syncResultSummary').innerHTML =
            `<strong>Succes!</strong> ${esc(r.summary)}<br>TX: <code>${r.from_transaction_id}</code> → <code>${r.new_transaction_id}</code>`;

        updateStatusHeader(res.status);
        if (res.stats) {
            document.getElementById('statTotalB2b').textContent = res.stats.total_b2b;
            document.getElementById('statActiveB2b').textContent = res.stats.active_b2b;
            document.getElementById('statInactiveB2b').textContent = res.stats.inactive_b2b;
        }
        loadMappingsTab();

        const tbody = document.getElementById('syncChangesBody');
        if (!r.changes || r.changes.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">Nicio modificare de preț sau stoc detectată.</td></tr>';
        } else {
            tbody.innerHTML = r.changes.map(c => `<tr>
                <td><strong>${esc(c.sku)}</strong><br><small class="text-muted">${c.b2b_code}</small></td>
                <td><a href="${URLS.productEditBase}/${c.local_id}/edit" target="_blank">${esc(c.name)}</a></td>
                <td class="text-right">$${Number(c.old_price).toFixed(2)} → <strong>$${Number(c.new_price).toFixed(2)}</strong></td>
                <td class="text-center">
                    <span class="badge ${c.old_active ? 'badge-success' : 'badge-secondary'}">${c.old_active ? 'DA' : 'NU'}</span>
                    →
                    <span class="badge ${c.new_active ? 'badge-success' : 'badge-secondary'}">${c.new_active ? 'DA' : 'NU'}</span>
                </td>
                <td class="text-center">${c.qty} / ${c.oqty}</td>
            </tr>`).join('');
        }
    });

    // ==================== DIRECT SEARCH MODAL ====================

    async function doB2bSearch() {
        const query = (document.getElementById('b2bSearchQuery').value || '').trim();
        const type = document.getElementById('b2bSearchType').value;
        const area = document.getElementById('searchResultsArea');

        if (!query) return;
        area.innerHTML = '<div class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Se caută în B2B...</div>';

        const res = await apiFetch(URLS.search, {
            method: 'POST',
            body: { query, type },
        });

        if (!res.ok) {
            area.innerHTML = `<div class="alert alert-danger small py-2">${esc(res.message || 'Eroare la căutare.')}</div>`;
            return;
        }

        const items = res.products || [];
        if (items.length === 0) {
            area.innerHTML = '<div class="alert alert-warning small py-2">Nu a fost găsit niciun produs în B2B cu acest cod/articul.</div>';
            return;
        }

        area.innerHTML = items.map(p => {
            const b2bPrice = p.dprice1 ?? p.price1 ?? 0;
            return `<div class="border rounded p-2 mb-2 bg-light">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <strong>${esc(p.hardshortnameRom || p.hardname)}</strong>
                        <div class="small text-muted">
                            SKU: <b>${esc(p.hardnum)}</b> | B2B Code: <b>${p.code}</b> |
                            Producător: ${esc(p.producername || '—')} | Garanție: ${esc(p.warrantyname || '—')} |
                            Imagini: ${p.images_count}
                        </div>
                        <div class="mt-1">
                            ${renderStockBadge(p)}
                            <span class="badge badge-dark ml-1">dprice1: $${Number(b2bPrice).toFixed(2)}</span>
                            ${p.local ? `<a href="${URLS.productEditBase}/${p.local.id}/edit" target="_blank" class="badge badge-success ml-1">Există #${p.local.id}</a>` : '<span class="badge badge-warning ml-1">Nou</span>'}
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-info ml-2 btn-quick-import" data-code="${p.code}">
                        <i class="fas fa-download mr-1"></i> ${p.local ? 'Actualizează' : 'Importă'}
                    </button>
                </div>
            </div>`;
        }).join('');
    }

    document.getElementById('btnDoB2bSearch').addEventListener('click', doB2bSearch);
    document.getElementById('b2bSearchQuery').addEventListener('keydown', e => {
        if (e.key === 'Enter') { e.preventDefault(); doB2bSearch(); }
    });

    document.getElementById('searchResultsArea').addEventListener('click', async function(e) {
        const btn = e.target.closest('.btn-quick-import');
        if (!btn) return;
        const code = parseInt(btn.getAttribute('data-code'), 10);
        const catId = parseInt(document.getElementById('searchLocalCategory').value || '0', 10);
        if (!catId) {
            alert('Selectați mai întâi categoria locală pentru import!');
            return;
        }
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        const res = await apiFetch(URLS.importBatch, {
            method: 'POST',
            body: {
                codes: [code],
                category_id: catId,
                save_mapping: false,
                download_images: true,
                fetch_properties: true,
                update_existing: true,
                price_field: 'dprice1',
                active_mode: 'stock_or_order',
            },
        });
        if (res.ok && res.results && res.results[0]) {
            const r = res.results[0];
            btn.className = 'btn btn-sm ml-2 ' + (r.status === 'error' ? 'btn-danger' : 'btn-success');
            btn.innerHTML = r.status === 'error' ? 'Eroare' : 'OK #' + (r.local_id || '');
            btn.title = r.message;
        } else {
            btn.disabled = false;
            btn.innerHTML = 'Reîncearcă';
        }
    });

    // ==================== REFRESH CACHE ====================

    document.getElementById('btnRefreshCache').addEventListener('click', async function() {
        const btn = this;
        btn.disabled = true;
        const res = await apiFetch(URLS.refreshCache, {
            method: 'POST',
            body: { include_guid: true },
        });
        btn.disabled = false;
        if (res.ok) {
            showGlobalAlert('success', res.message);
            loadFolders(true);
        } else {
            showGlobalAlert('danger', res.message || 'Eroare la reîmprospătarea cache-ului.');
        }
    });

    // ==================== MAPPINGS & AUTOMATION TAB ====================

    function initB2bSelect2($el, placeholder) {
        if (typeof window.jQuery === 'undefined' || !window.jQuery.fn.select2) return;
        if ($el.hasClass('select2-hidden-accessible')) {
            $el.select2('destroy');
        }
        $el.select2({
            theme: 'bootstrap4',
            width: '100%',
            language: 'ro',
            placeholder: placeholder,
            allowClear: true,
            matcher: function(params, data) {
                const term = (params.term || '').trim().toLowerCase();
                if (term === '') return data;
                const tokens = term.split(/\s+/).filter(Boolean);

                // Optgroup: filter its children recursively
                if (data.children && data.children.length > 0) {
                    const groupText = (data.text || '').toLowerCase();
                    const matchedChildren = [];
                    data.children.forEach(function(child) {
                        const childSearch = ((child.element && child.element.getAttribute('data-search')) || child.text || '').toLowerCase();
                        const combined = groupText + ' ' + childSearch;
                        if (tokens.every(t => combined.includes(t))) {
                            matchedChildren.push(child);
                        }
                    });
                    if (matchedChildren.length > 0) {
                        const modified = Object.assign({}, data);
                        modified.children = matchedChildren;
                        return modified;
                    }
                    return null;
                }

                // Single option
                const optSearch = ((data.element && data.element.getAttribute('data-search')) || data.text || '').toLowerCase();
                return tokens.every(t => optSearch.includes(t)) ? data : null;
            }
        });
    }

    function populateQuickMapFolders() {
        const select = document.getElementById('quickMapB2bFolder');
        const currentVal = select.value;

        // Build parent -> children map
        const childrenByParent = {};
        allFolders.forEach(f => {
            const p = (f.parentcode === null || !folderMap[f.parentcode]) ? 0 : f.parentcode;
            if (!childrenByParent[p]) childrenByParent[p] = [];
            childrenByParent[p].push(f);
        });
        Object.keys(childrenByParent).forEach(k => {
            childrenByParent[k].sort((a, b) => (a.hardname || '').localeCompare(b.hardname || ''));
        });

        let html = '<option value=""></option>';

        const roots = childrenByParent[0] || [];
        roots.forEach(root => {
            const rootTitle = `${root.hardname}${root.hardshortnameRom ? ' (' + root.hardshortnameRom + ')' : ''}`;
            const groupOptions = [];

            function walk(node, depth, pathParts) {
                const currentPath = pathParts.concat([node.hardname]);
                const fullPathStr = currentPath.join(' › ');
                const isAlreadyMapped = !!node.mapped_category_id;

                if (!isAlreadyMapped) {
                    const searchHay = [
                        fullPathStr,
                        node.hardshortnameRom || '',
                        node.hardshortnameRus || '',
                        root.hardshortnameRom || '',
                        '#' + node.code,
                        String(node.code),
                    ].join(' ');

                    const indent = depth === 0 ? '' : ('\u00A0\u00A0'.repeat(depth - 1) + '└─ ');
                    const display = depth === 0
                        ? `[Principal] ${node.hardname}${node.hardshortnameRom ? ' (' + node.hardshortnameRom + ')' : ''} [#${node.code}]`
                        : `${indent}${currentPath.slice(1).join(' › ')}${node.hardshortnameRom ? ' (' + node.hardshortnameRom + ')' : ''} [#${node.code}]`;
                    groupOptions.push(`<option value="${node.code}" data-name="${esc(fullPathStr)}" data-search="${esc(searchHay)}">${esc(display)}</option>`);
                }

                const kids = childrenByParent[node.code] || [];
                kids.forEach(child => walk(child, depth + 1, currentPath));
            }

            walk(root, 0, []);

            if (groupOptions.length > 0) {
                html += `<optgroup label="${esc(rootTitle)} [#${root.code}]">${groupOptions.join('')}</optgroup>`;
            }
        });

        select.innerHTML = html;
        if (currentVal) select.value = currentVal;

        initB2bSelect2(window.jQuery('#quickMapB2bFolder'), '— 2. Caută sau alege categoria B2B Accent —');
    }

    window.addEventListener('DOMContentLoaded', function() {
        initB2bSelect2(window.jQuery('#quickMapLocalCat'), '— 1. Caută sau alege categoria locală (comp.md) —');
        initB2bSelect2(window.jQuery('#quickMapB2bFolder'), '— 2. Caută sau alege categoria B2B Accent —');
    });

    const openMapGroups = new Set();
    let mapGroupsInitialized = false;

    async function loadMappingsTab() {
        const res = await apiFetch(URLS.mappings);
        if (!res.ok) return;

        const mappings = res.mappings || [];
        document.getElementById('statMapped').textContent = mappings.length;
        document.getElementById('tabMappedBadge').textContent = mappings.length;

        if (res.stats) {
            document.getElementById('statTotalB2b').textContent = res.stats.total_b2b;
            document.getElementById('statActiveB2b').textContent = res.stats.active_b2b;
            document.getElementById('statInactiveB2b').textContent = res.stats.inactive_b2b;
        }

        // Keep folderMap in sync with current mapped codes and refresh dropdown (hide mapped folders)
        const mappedByCode = {};
        mappings.forEach(m => { mappedByCode[m.b2b_folder_code] = m; });
        allFolders.forEach(f => {
            if (mappedByCode[f.code]) {
                f.mapped_category_id = mappedByCode[f.code].category_id;
                f.mapped_category_name = mappedByCode[f.code].category_name;
            } else {
                f.mapped_category_id = null;
                f.mapped_category_name = null;
            }
        });
        if (allFolders.length > 0) {
            populateQuickMapFolders();
        }

        const container = document.getElementById('mappingsAccordionContainer');
        if (mappings.length === 0) {
            container.innerHTML = `<div class="text-center text-muted py-4 small border rounded bg-light">
                Nu ai nicio categorie B2B asociată încă. Alege mai sus o categorie locală și o categorie B2B (sau din Explorer) pentru a activa importul automat.
            </div>`;
        } else {
            // Group by root_category_id -> then by category_path (subcategory)
            const rootsMap = {};
            mappings.forEach(m => {
                const rId = m.root_category_id || m.category_id;
                if (!rootsMap[rId]) {
                    rootsMap[rId] = {
                        rootId: rId,
                        rootName: m.root_category_name || m.category_name,
                        totalMappings: 0,
                        totalProducts: 0,
                        activeProducts: 0,
                        subGroups: {},
                    };
                }
                rootsMap[rId].totalMappings++;
                rootsMap[rId].totalProducts += (m.imported_total || 0);
                rootsMap[rId].activeProducts += (m.imported_active || 0);

                const subKey = String(m.category_id);
                if (!rootsMap[rId].subGroups[subKey]) {
                    rootsMap[rId].subGroups[subKey] = {
                        catId: m.category_id,
                        path: m.category_path || m.category_name,
                        subpath: m.category_subpath || m.category_name,
                        depth: m.category_depth || 0,
                        items: [],
                    };
                }
                rootsMap[rId].subGroups[subKey].items.push(m);
            });

            const rootList = Object.values(rootsMap).sort((a, b) => a.rootName.localeCompare(b.rootName));

            // On first load, open first group if <= 2 groups, otherwise keep compact (all collapsed)
            if (!mapGroupsInitialized) {
                mapGroupsInitialized = true;
                if (rootList.length <= 2) {
                    rootList.forEach(g => openMapGroups.add(g.rootId));
                }
            }

            let html = '';
            rootList.forEach(grp => {
                const isOpen = openMapGroups.has(grp.rootId);
                const subList = Object.values(grp.subGroups).sort((a, b) => a.path.localeCompare(b.path));

                html += `<div class="border rounded mb-2 overflow-hidden">
                    <div class="d-flex justify-content-between align-items-center px-3 py-2 bg-light" style="cursor:pointer;" data-toggle-map-group="${grp.rootId}">
                        <div class="d-flex align-items-center" style="gap:8px;">
                            <i class="fas ${isOpen ? 'fa-chevron-down' : 'fa-chevron-right'} text-muted" style="width:12px;font-size:0.75rem;"></i>
                            <i class="fas fa-folder text-primary"></i>
                            <strong class="text-dark">${esc(grp.rootName)}</strong>
                            <span class="badge badge-info">${grp.totalMappings} B2B</span>
                            <span class="badge badge-light border text-muted" title="Produse active / total">${grp.activeProducts} / ${grp.totalProducts} prod.</span>
                        </div>
                        <small class="text-muted">${subList.length} ${subList.length === 1 ? 'categorie' : 'subcategorii'}</small>
                    </div>
                    <div id="map-grp-body-${grp.rootId}" style="display:${isOpen ? 'block' : 'none'};">`;

                subList.forEach(sub => {
                    html += `<div class="border-top">
                        <div class="px-3 py-1 d-flex justify-content-between align-items-center" style="background:#f8fbff;font-size:0.82rem;">
                            <div>
                                <i class="fas fa-level-up-alt fa-rotate-90 text-info mr-1"></i>
                                <strong>${esc(sub.path)}</strong>
                                <small class="text-muted ml-1">(#${sub.catId})</small>
                            </div>
                            <span class="badge badge-light border">${sub.items.length}</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0 small">
                                <tbody>`;

                    sub.items.forEach(m => {
                        html += `<tr>
                            <td class="pl-4">
                                <strong>${esc(m.b2b_folder_name)}</strong> <small class="text-muted">[${m.b2b_folder_code}]</small>
                                ${m.last_imported_at ? `<div class="text-muted" style="font-size:0.72rem;">Ultimul import: ${esc(m.last_imported_at)}</div>` : ''}
                            </td>
                            <td class="text-center" style="width:85px;">
                                <span class="badge badge-success">${m.imported_active}</span> / <span class="badge badge-secondary">${m.imported_total}</span>
                            </td>
                            <td class="text-center" style="width:80px;" title="Auto-import">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input chk-auto-import" id="autoImp-${m.b2b_folder_code}" data-code="${m.b2b_folder_code}" ${m.auto_import ? 'checked' : ''}>
                                    <label class="custom-control-label" for="autoImp-${m.b2b_folder_code}"></label>
                                </div>
                            </td>
                            <td class="text-right pr-3" style="width:120px;">
                                <button type="button" class="btn btn-xs btn-outline-success btn-run-one-folder" data-code="${m.b2b_folder_code}" title="Importă acum doar această categorie">
                                    <i class="fas fa-play"></i>
                                </button>
                                <button type="button" class="btn btn-xs btn-outline-info btn-open-in-explorer" data-code="${m.b2b_folder_code}" title="Deschide în Explorer">
                                    <i class="fas fa-folder-open"></i>
                                </button>
                                <button type="button" class="btn btn-xs btn-outline-danger btn-delete-mapping" data-code="${m.b2b_folder_code}" title="Șterge asocierea">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>`;
                    });

                    html += `</tbody></table></div></div>`;
                });

                html += `</div></div>`;
            });

            container.innerHTML = html;
        }

        renderSyncLogs(res.logs || []);
    }

    function renderSyncLogs(logs) {
        const tbody = document.getElementById('syncLogsBody');
        if (!logs.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">Încă nu există rulări înregistrate.</td></tr>';
            return;
        }
        tbody.innerHTML = logs.map(l => {
            let typeBadge = '<span class="badge badge-success">Sync Stoc</span>';
            if (l.type === 'auto_import') typeBadge = '<span class="badge badge-primary">Auto-Import</span>';
            else if (l.type === 'manual_import') typeBadge = '<span class="badge badge-info">Import Manual</span>';

            const statusIcon = l.status === 'ok'
                ? '<i class="fas fa-check-circle text-success mr-1"></i>'
                : '<i class="fas fa-exclamation-triangle text-danger mr-1"></i>';
            const sec = (Number(l.duration_ms || 0) / 1000).toFixed(1) + 's';
            const badges = [
                l.created_count > 0 ? `<span class="badge badge-success">+${l.created_count} noi</span>` : '',
                l.updated_count > 0 ? `<span class="badge badge-info">~${l.updated_count} upd</span>` : '',
                l.skipped_count > 0 ? `<span class="badge badge-warning">${l.skipped_count} sărite</span>` : '',
                l.error_count > 0 ? `<span class="badge badge-danger">${l.error_count} erori</span>` : '',
            ].filter(Boolean).join(' ');

            return `<tr>
                <td>
                    <div>${esc(l.created_at)}</div>
                    <span class="badge badge-light border" style="font-size:0.68rem;">${esc(l.trigger)}</span>
                </td>
                <td>${typeBadge}</td>
                <td>
                    <div>${statusIcon}${esc(l.summary)}</div>
                    ${badges ? `<div class="mt-1">${badges}</div>` : ''}
                </td>
                <td class="text-right text-muted">${sec}</td>
                <td class="text-right">
                    <button type="button" class="btn btn-xs btn-outline-primary btn-view-log" data-log-id="${l.id}">
                        <i class="fas fa-eye mr-1"></i>Detalii
                    </button>
                </td>
            </tr>`;
        }).join('');
    }

    let currentLogItems = [];
    let currentLogFilter = 'all';

    function renderLogDetailItems() {
        const tbody = document.getElementById('logDetailTableBody');
        const q = (document.getElementById('logDetailSearch').value || '').trim().toLowerCase();

        const filtered = currentLogItems.filter(it => {
            if (currentLogFilter !== 'all' && it.status !== currentLogFilter) return false;
            if (q) {
                const hay = [it.code, it.sku, it.name, it.reason, it.folder].filter(Boolean).join(' ').toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });

        if (filtered.length === 0) {
            tbody.innerHTML = `<tr><td colspan="4" class="text-center text-muted py-4">
                ${currentLogItems.length === 0 ? 'Această rulare nu are detalii per produs (ex: 0 modificări detectate).' : 'Niciun rezultat nu corespunde filtrului.'}
            </td></tr>`;
            return;
        }

        const badgeMap = {
            created: '<span class="badge badge-success">NOU</span>',
            updated: '<span class="badge badge-info">ACTUALIZAT</span>',
            skipped: '<span class="badge badge-warning">SĂRIT</span>',
            error: '<span class="badge badge-danger">EROARE</span>',
        };

        tbody.innerHTML = filtered.map(it => {
            const nameHtml = it.local_id
                ? `<a href="${URLS.productEditBase}/${it.local_id}/edit" target="_blank"><strong>${esc(it.name)}</strong> <i class="fas fa-external-link-alt ml-1" style="font-size:0.7rem;"></i></a>`
                : `<strong>${esc(it.name || ('#' + it.code))}</strong>`;
            const folderHtml = it.folder ? `<div class="text-muted" style="font-size:0.73rem;"><i class="far fa-folder mr-1"></i>${esc(it.folder)}</div>` : '';
            return `<tr>
                <td>${badgeMap[it.status] || esc(it.status)}</td>
                <td><strong>${esc(it.sku || '—')}</strong><br><small class="text-muted">B2B: ${esc(it.code)}</small></td>
                <td>${nameHtml}${folderHtml}</td>
                <td>${esc(it.reason || '')}</td>
            </tr>`;
        }).join('');
    }

    document.getElementById('syncLogsBody').addEventListener('click', async function(e) {
        const btn = e.target.closest('.btn-view-log');
        if (!btn) return;
        const id = btn.getAttribute('data-log-id');

        currentLogItems = [];
        currentLogFilter = 'all';
        document.getElementById('logDetailSearch').value = '';
        document.querySelectorAll('#logFilterBtns button').forEach(b => b.classList.remove('active'));
        document.querySelector('#logFilterBtns button[data-log-filter="all"]').classList.add('active');
        document.getElementById('logDetailSummary').innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Se încarcă detaliile...';
        document.getElementById('logDetailTableBody').innerHTML = '<tr><td colspan="4" class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin"></i></td></tr>';
        window.jQuery('#logDetailModal').modal('show');

        const res = await apiFetch(URLS.logDetails.replace('__ID__', id));
        if (!res.ok || !res.log) {
            document.getElementById('logDetailSummary').innerHTML = `<span class="text-danger">${esc(res.message || 'Eroare la încărcarea logului.')}</span>`;
            return;
        }

        const l = res.log;
        document.getElementById('logDetailTitle').innerHTML = `<i class="fas fa-list-alt mr-1"></i> Log #${l.id} — ${esc(l.type)} (${esc(l.created_at)})`;
        document.getElementById('logDetailSummary').innerHTML =
            `<strong>Rezumat:</strong> ${esc(l.summary)} &nbsp;|&nbsp; Durată: <strong>${(Number(l.duration_ms || 0) / 1000).toFixed(1)}s</strong>` +
            `<div class="mt-1">` +
            `<span class="badge badge-success mr-1">Noi: ${l.created_count}</span>` +
            `<span class="badge badge-info mr-1">Actualizate: ${l.updated_count}</span>` +
            `<span class="badge badge-warning mr-1">Sărite: ${l.skipped_count}</span>` +
            `<span class="badge badge-danger">Erori: ${l.error_count}</span></div>`;

        currentLogItems = (l.details && Array.isArray(l.details.items)) ? l.details.items : [];
        renderLogDetailItems();
    });

    document.getElementById('logFilterBtns').addEventListener('click', function(e) {
        const btn = e.target.closest('button[data-log-filter]');
        if (!btn) return;
        document.querySelectorAll('#logFilterBtns button').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        currentLogFilter = btn.getAttribute('data-log-filter');
        renderLogDetailItems();
    });
    document.getElementById('logDetailSearch').addEventListener('input', renderLogDetailItems);

    document.getElementById('btnClearLogs').addEventListener('click', async function() {
        if (!confirm('Sigur dorești să ștergi tot istoricul de sincronizări și importuri?')) return;
        const res = await apiFetch(URLS.logsClear, { method: 'DELETE' });
        if (res.ok) {
            showGlobalAlert('success', res.message);
            loadMappingsTab();
        }
    });

    document.getElementById('tab-mappings-link').addEventListener('click', loadMappingsTab);
    document.getElementById('btnReloadMappings').addEventListener('click', loadMappingsTab);

    document.getElementById('btnQuickAddMapping').addEventListener('click', async function() {
        const catId = parseInt(document.getElementById('quickMapLocalCat').value || '0', 10);
        const folderSel = document.getElementById('quickMapB2bFolder');
        const folderCode = parseInt(folderSel.value || '0', 10);
        const folderName = folderSel.options[folderSel.selectedIndex]?.getAttribute('data-name') || '';

        if (!catId || !folderCode) {
            showGlobalAlert('warning', 'Selectați atât categoria locală, cât și categoria B2B Accent.');
            return;
        }

        this.disabled = true;
        const res = await apiFetch(URLS.mapping, {
            method: 'POST',
            body: {
                b2b_folder_code: folderCode,
                b2b_folder_name: folderName,
                category_id: catId,
                allow_overwrite: false,
            },
        });
        this.disabled = false;

        if (!res.ok) {
            showGlobalAlert('danger', res.message || 'Eroare la asociere.');
            return;
        }

        if (folderMap[folderCode]) {
            folderMap[folderCode].mapped_category_id = res.mapped_category_id;
            folderMap[folderCode].mapped_category_name = res.mapped_category_name;
        }
        if (window.jQuery) {
            window.jQuery('#quickMapB2bFolder').val('').trigger('change');
        }
        renderFolderTree();
        loadMappingsTab();
        showGlobalAlert('success', `Asociat: [${folderCode}] ${folderName} → ${res.mapped_category_name}`);
    });

    document.getElementById('btnExpandMapGroups').addEventListener('click', function() {
        document.querySelectorAll('#mappingsAccordionContainer [data-toggle-map-group]').forEach(hdr => {
            const id = parseInt(hdr.getAttribute('data-toggle-map-group'), 10);
            openMapGroups.add(id);
            const body = document.getElementById('map-grp-body-' + id);
            if (body) body.style.display = 'block';
            const ic = hdr.querySelector('i.fa-chevron-right, i.fa-chevron-down');
            if (ic) ic.className = 'fas fa-chevron-down text-muted';
        });
    });

    document.getElementById('btnCollapseMapGroups').addEventListener('click', function() {
        openMapGroups.clear();
        document.querySelectorAll('#mappingsAccordionContainer [data-toggle-map-group]').forEach(hdr => {
            const id = parseInt(hdr.getAttribute('data-toggle-map-group'), 10);
            const body = document.getElementById('map-grp-body-' + id);
            if (body) body.style.display = 'none';
            const ic = hdr.querySelector('i.fa-chevron-right, i.fa-chevron-down');
            if (ic) ic.className = 'fas fa-chevron-right text-muted';
        });
    });

    document.getElementById('mappingsAccordionContainer').addEventListener('change', async function(e) {
        const chk = e.target.closest('.chk-auto-import');
        if (!chk) return;
        const code = parseInt(chk.getAttribute('data-code'), 10);
        const res = await apiFetch(URLS.mappingToggle, {
            method: 'POST',
            body: { b2b_folder_code: code, auto_import: chk.checked },
        });
        if (!res.ok) {
            chk.checked = !chk.checked;
            showGlobalAlert('danger', res.message || 'Eroare la actualizare.');
        }
    });

    document.getElementById('mappingsAccordionContainer').addEventListener('click', async function(e) {
        const hdr = e.target.closest('[data-toggle-map-group]');
        if (hdr) {
            const id = parseInt(hdr.getAttribute('data-toggle-map-group'), 10);
            const body = document.getElementById('map-grp-body-' + id);
            if (body) {
                const isOpen = body.style.display !== 'none';
                body.style.display = isOpen ? 'none' : 'block';
                if (isOpen) openMapGroups.delete(id);
                else openMapGroups.add(id);
                const ic = hdr.querySelector('i.fa-chevron-right, i.fa-chevron-down');
                if (ic) ic.className = 'fas ' + (isOpen ? 'fa-chevron-right' : 'fa-chevron-down') + ' text-muted';
            }
            return;
        }

        const delBtn = e.target.closest('.btn-delete-mapping');
        if (delBtn) {
            const code = parseInt(delBtn.getAttribute('data-code'), 10);
            if (!confirm('Ștergi asocierea acestei categorii B2B? Produsele deja importate rămân pe site, dar nu se vor mai importa automat produse noi din ea.')) return;
            await apiFetch(URLS.mapping, {
                method: 'POST',
                body: { b2b_folder_code: code, category_id: 0 },
            });
            if (folderMap[code]) {
                folderMap[code].mapped_category_id = null;
                folderMap[code].mapped_category_name = null;
            }
            renderFolderTree();
            loadMappingsTab();
            return;
        }

        const openBtn = e.target.closest('.btn-open-in-explorer');
        if (openBtn) {
            const code = parseInt(openBtn.getAttribute('data-code'), 10);
            $('#tab-explorer-link').tab('show');
            selectFolder(code);
            return;
        }

        const runOneBtn = e.target.closest('.btn-run-one-folder');
        if (runOneBtn) {
            const code = parseInt(runOneBtn.getAttribute('data-code'), 10);
            await triggerAutoImport(code, runOneBtn);
        }
    });

    async function triggerAutoImport(folderCode, btnEl) {
        const origHtml = btnEl.innerHTML;
        btnEl.disabled = true;
        btnEl.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        const box = document.getElementById('autoImportResultBox');
        box.style.display = 'block';
        box.innerHTML = '<div class="alert alert-info py-2 small mb-0"><i class="fas fa-spinner fa-spin mr-1"></i> Se rulează auto-importul pentru categoriile asociate...</div>';

        const body = folderCode ? { folder_code: folderCode } : {};
        const res = await apiFetch(URLS.autoImport, { method: 'POST', body });

        btnEl.disabled = false;
        btnEl.innerHTML = origHtml;

        if (!res.ok) {
            box.innerHTML = `<div class="alert alert-danger py-2 small mb-0">${esc(res.message || 'Eroare la auto-import.')}</div>`;
            return;
        }

        const r = res.report;
        box.innerHTML = `<div class="alert alert-success py-2 small mb-0">
            <strong>Auto-Import finalizat!</strong> ${esc(r.summary)}
        </div>`;
        loadMappingsTab();
    }

    document.getElementById('btnRunAutoImportAll').addEventListener('click', function() {
        triggerAutoImport(null, this);
    });

    document.getElementById('btnSaveAutomationSettings').addEventListener('click', async function() {
        this.disabled = true;
        const res = await apiFetch(URLS.settings, {
            method: 'POST',
            body: {
                auto_sync_enabled: document.getElementById('setAutoSyncEnabled').checked,
                auto_import_enabled: document.getElementById('setAutoImportEnabled').checked,
                price_field: document.getElementById('setPriceField').value,
                active_mode: document.getElementById('setActiveMode').value,
                import_only_available: document.getElementById('setImportOnlyAvailable').checked,
                download_images: document.getElementById('setDownloadImages').checked,
                fetch_properties: document.getElementById('setFetchProperties').checked,
                telegram_notify: document.getElementById('setTelegramNotify').checked,
            },
        });
        this.disabled = false;
        if (res.ok) {
            showGlobalAlert('success', res.message);
        } else {
            showGlobalAlert('danger', res.message || 'Eroare la salvarea setărilor.');
        }
    });

    // Initial load
    loadFolders(false);
    loadMappingsTab();
})();
</script>
@endsection
