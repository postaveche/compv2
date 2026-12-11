@extends('admin.layouts.adminlayouts')
@section('title', 'Curs Valutar')

@section('content')
<style>
    .curs-stat-card {
        background: #fff;
        border: 1px solid #e5e9f0;
        border-radius: 10px;
        padding: 15px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        height: 100%;
    }
    .curs-stat-val {
        font-size: 1.45rem;
        font-weight: 700;
        line-height: 1.15;
        color: #1e293b;
    }
    .curs-stat-lbl {
        font-size: 0.78rem;
        color: #64748b;
        margin-top: 3px;
    }
    .curs-stat-icon {
        width: 42px;
        height: 42px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        flex-shrink: 0;
    }
    .curs-card {
        border: 1px solid #e5e9f0;
        border-radius: 10px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .curs-card .card-header {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 11px 16px;
    }
    .curs-card .card-title {
        font-size: 0.95rem;
        font-weight: 700;
        color: #1e293b;
    }
    .curs-table thead th {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        font-size: 0.74rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        padding: 9px 12px;
    }
    .curs-table tbody td {
        vertical-align: middle;
        padding: 9px 12px;
        border-top: 1px solid #f1f5f9;
    }
</style>

<div class="content-wrapper">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="row align-items-center mb-3">
                <div class="col-md-7">
                    <h1 class="m-0 font-weight-bold" style="font-size:1.5rem;color:#1e293b;">
                        <i class="fas fa-exchange-alt text-primary mr-2"></i>Curs Valutar
                        @if($isToday)
                            <span class="badge badge-success ml-2" style="font-size:0.75rem;vertical-align:middle;">
                                <i class="fas fa-check-circle mr-1"></i>Actualizat azi
                            </span>
                        @elseif($latest)
                            <span class="badge badge-warning ml-2" style="font-size:0.75rem;vertical-align:middle;">
                                <i class="fas fa-exclamation-triangle mr-1"></i>Neactualizat{{ $daysOld !== null ? " ({$daysOld} zile)" : '' }}
                            </span>
                        @else
                            <span class="badge badge-danger ml-2" style="font-size:0.75rem;vertical-align:middle;">Lipsă date</span>
                        @endif
                    </h1>
                    <small class="text-muted">Sursă: <b>curs.md</b> (curs comercial MAIB) • Sincronizare automată zilnic la <b>09:30</b></small>
                </div>
                <div class="col-md-5 text-md-right mt-2 mt-md-0">
                    <form action="{{ route('admin.curs.sync') }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-sm font-weight-bold">
                            <i class="fas fa-sync-alt mr-1"></i> Actualizează acum (curs.md)
                        </button>
                    </form>
                </div>
            </div>

            <!-- KPI Cards -->
            <div class="row">
                <div class="col-6 col-lg-3 mb-2">
                    <div class="curs-stat-card">
                        <div>
                            <div class="curs-stat-val text-primary">
                                {{ $latest ? number_format((float)$latest->usd_sell, 2) : '—' }} <small class="text-muted" style="font-size:0.8rem;">MDL</small>
                            </div>
                            <div class="curs-stat-lbl">USD Vânzare (cump.: {{ $latest ? number_format((float)$latest->usd_buy, 2) : '—' }})</div>
                        </div>
                        <span class="curs-stat-icon" style="background:#eff6ff;color:#2563eb;"><i class="fas fa-dollar-sign"></i></span>
                    </div>
                </div>
                <div class="col-6 col-lg-3 mb-2">
                    <div class="curs-stat-card">
                        <div>
                            <div class="curs-stat-val text-info">
                                {{ $latest ? number_format((float)$latest->eur_sell, 2) : '—' }} <small class="text-muted" style="font-size:0.8rem;">MDL</small>
                            </div>
                            <div class="curs-stat-lbl">EUR Vânzare (cump.: {{ $latest ? number_format((float)$latest->eur_buy, 2) : '—' }})</div>
                        </div>
                        <span class="curs-stat-icon" style="background:#ecfeff;color:#0891b2;"><i class="fas fa-euro-sign"></i></span>
                    </div>
                </div>
                <div class="col-6 col-lg-3 mb-2">
                    <div class="curs-stat-card">
                        <div>
                            <div class="curs-stat-val" style="font-size:1.25rem;">
                                {{ $latest ? $latest->datacurs : '—' }}
                            </div>
                            <div class="curs-stat-lbl">
                                Ultima salvare: {{ $latest && $latest->updated_at ? $latest->updated_at->format('d.m.Y H:i') : '—' }}
                            </div>
                        </div>
                        <span class="curs-stat-icon" style="background:{{ $isToday ? '#ecfdf5' : '#fffbeb' }};color:{{ $isToday ? '#059669' : '#d97706' }};">
                            <i class="fas fa-calendar-check"></i>
                        </span>
                    </div>
                </div>
                <div class="col-6 col-lg-3 mb-2">
                    <div class="curs-stat-card">
                        <div>
                            <div class="curs-stat-val" style="font-size:1.25rem;">09:30</div>
                            <div class="curs-stat-lbl">Următoarea rulare: {{ $nextRun->format('d.m H:i') }}</div>
                        </div>
                        <span class="curs-stat-icon" style="background:#f5f3ff;color:#7c3aed;"><i class="fas fa-clock"></i></span>
                    </div>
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

            <div class="row">
                <!-- LEFT: CURRENT RATES & HISTORY -->
                <div class="col-lg-8">
                    @if($latest)
                        <div class="card curs-card mb-3">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h3 class="card-title mb-0"><i class="fas fa-coins text-warning mr-1"></i> Valute active ({{ $latest->datacurs }})</h3>
                                <span class="badge badge-light border">MAIB • curs.md</span>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm curs-table mb-0">
                                        <thead>
                                            <tr>
                                                <th>Valută</th>
                                                <th class="text-right">Cumpărare (MDL)</th>
                                                <th class="text-right">Vânzare (MDL)</th>
                                                <th class="text-center">Utilizare pe site</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @php
                                                $rows = [
                                                    ['code' => 'USD', 'label' => 'Dolar SUA', 'buy' => $latest->usd_buy, 'sell' => $latest->usd_sell, 'used' => 'Calcul prețuri MDL (categorii cu %)'],
                                                    ['code' => 'EUR', 'label' => 'Euro', 'buy' => $latest->eur_buy, 'sell' => $latest->eur_sell, 'used' => 'Afișare echivalent EUR pe produs'],
                                                    ['code' => 'RON', 'label' => 'Leu românesc', 'buy' => $latest->ron_buy, 'sell' => $latest->ron_sell, 'used' => 'Informativ'],
                                                    ['code' => 'UAH', 'label' => 'Grivnă ucraineană', 'buy' => $latest->uah_buy, 'sell' => $latest->uah_sell, 'used' => 'Informativ'],
                                                    ['code' => 'CHF', 'label' => 'Franc elvețian', 'buy' => $latest->chf_buy, 'sell' => $latest->chf_sell, 'used' => 'Informativ'],
                                                    ['code' => 'GBP', 'label' => 'Liră sterlină', 'buy' => $latest->gbp_buy, 'sell' => $latest->gbp_sell, 'used' => 'Informativ'],
                                                ];
                                            @endphp
                                            @foreach($rows as $r)
                                                <tr>
                                                    <td><strong>{{ $r['code'] }}</strong> <small class="text-muted">— {{ $r['label'] }}</small></td>
                                                    <td class="text-right">{{ number_format((float)$r['buy'], 2) }}</td>
                                                    <td class="text-right font-weight-bold text-dark">{{ number_format((float)$r['sell'], 2) }}</td>
                                                    <td class="text-center small text-muted">{{ $r['used'] }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="card curs-card">
                        <div class="card-header">
                            <h3 class="card-title mb-0"><i class="fas fa-history text-secondary mr-1"></i> Istoric cursuri (ultimele 30 înregistrări)</h3>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover table-sm curs-table mb-0">
                                    <thead>
                                        <tr>
                                            <th>Data</th>
                                            <th class="text-right">USD Vânzare</th>
                                            <th class="text-right">USD Cump.</th>
                                            <th class="text-right">EUR Vânzare</th>
                                            <th class="text-right">EUR Cump.</th>
                                            <th class="text-right d-none d-md-table-cell">Actualizat la</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($history as $idx => $h)
                                            <tr class="{{ $idx === 0 ? 'table-active' : '' }}">
                                                <td>
                                                    <strong>{{ $h->datacurs }}</strong>
                                                    @if($idx === 0)
                                                        <span class="badge badge-primary ml-1" style="font-size:0.65rem;">Activ</span>
                                                    @endif
                                                </td>
                                                <td class="text-right font-weight-bold text-primary">{{ number_format((float)$h->usd_sell, 2) }}</td>
                                                <td class="text-right text-muted">{{ number_format((float)$h->usd_buy, 2) }}</td>
                                                <td class="text-right font-weight-bold text-info">{{ number_format((float)$h->eur_sell, 2) }}</td>
                                                <td class="text-right text-muted">{{ number_format((float)$h->eur_buy, 2) }}</td>
                                                <td class="text-right small text-muted d-none d-md-table-cell">
                                                    {{ $h->updated_at ? $h->updated_at->format('d.m.Y H:i') : '—' }}
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center text-muted py-4">Nu există cursuri salvate încă.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RIGHT: MANUAL OVERRIDE & INFO -->
                <div class="col-lg-4 mt-3 mt-lg-0">
                    <div class="card curs-card mb-3">
                        <div class="card-header">
                            <h3 class="card-title mb-0"><i class="fas fa-sliders-h text-success mr-1"></i> Setare manuală (pentru azi)</h3>
                        </div>
                        <form action="{{ route('admin.curs.manual') }}" method="POST">
                            @csrf
                            <div class="card-body">
                                <p class="small text-muted mb-3">
                                    Folosește doar dacă vrei să suprascrii manual cursul de azi ({{ $today }}). La salvarea manuală, cache-ul de prețuri se reîmprospătează automat.
                                </p>
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label class="small font-weight-bold">USD Vânzare <span class="text-danger">*</span></label>
                                            <input type="number" step="0.01" min="1" max="100" name="usd_sell" class="form-control form-control-sm" value="{{ old('usd_sell', $latest ? $latest->usd_sell : '') }}" required>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label class="small font-weight-bold">USD Cumpărare</label>
                                            <input type="number" step="0.01" min="0" max="100" name="usd_buy" class="form-control form-control-sm" value="{{ old('usd_buy', $latest ? $latest->usd_buy : '') }}">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group mb-0">
                                            <label class="small font-weight-bold">EUR Vânzare <span class="text-danger">*</span></label>
                                            <input type="number" step="0.01" min="1" max="100" name="eur_sell" class="form-control form-control-sm" value="{{ old('eur_sell', $latest ? $latest->eur_sell : '') }}" required>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group mb-0">
                                            <label class="small font-weight-bold">EUR Cumpărare</label>
                                            <input type="number" step="0.01" min="0" max="100" name="eur_buy" class="form-control form-control-sm" value="{{ old('eur_buy', $latest ? $latest->eur_buy : '') }}">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer bg-white text-right">
                                <button type="submit" class="btn btn-outline-success btn-sm font-weight-bold">
                                    <i class="fas fa-save mr-1"></i> Salvează curs manual
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="card curs-card">
                        <div class="card-header">
                            <h3 class="card-title mb-0"><i class="fas fa-info-circle text-info mr-1"></i> Cum funcționează</h3>
                        </div>
                        <div class="card-body small text-muted">
                            <ul class="pl-3 mb-0">
                                <li class="mb-2"><b>Cron automat:</b> comanda <code>php artisan curs:update</code> rulează zilnic la <b>09:30</b> și preia cursul comercial <b>MAIB</b> de pe <b>curs.md</b>.</li>
                                <li class="mb-2"><b>Prețuri cu procent pe categorie:</b> folosesc cursul <b>USD Vânzare</b> activ × <code>(1 + procent%)</code>.</li>
                                <li class="mb-0"><b>Prețuri Online B2B:</b> vin deja în MDL de la Accent, iar cursul USD/EUR este folosit pentru echivalentul orientativ de pe pagina produsului.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
