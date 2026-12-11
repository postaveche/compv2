@extends('admin.layouts.adminlayouts')
@section('title', 'Editare categorie: ' . $cat->name)

@section('content')
<style>
    .cat-form-card {
        border: 1px solid #e5e9f0;
        border-radius: 10px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        margin-bottom: 1rem;
    }
    .cat-form-card .card-header {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 10px 16px;
    }
    .cat-form-card .card-title {
        font-size: 0.95rem;
        font-weight: 700;
        color: #1e293b;
    }
</style>

<div class="content-wrapper">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="row align-items-center mb-2">
                <div class="col-sm-7">
                    <h1 class="m-0 font-weight-bold" style="font-size:1.45rem;color:#1e293b;">
                        <i class="fas fa-edit text-primary mr-2"></i>Editare categorie
                        <span class="badge badge-light border ml-1" style="font-size:0.85rem;">#{{ $cat->id }}</span>
                    </h1>
                    <small class="text-muted">{{ $cat->name }} • <code>/{{ $cat->slug }}</code></small>
                </div>
                <div class="col-sm-5 text-sm-right mt-2 mt-sm-0">
                    <a href="/ro/category/{{ $cat->slug }}" target="_blank" class="btn btn-outline-info btn-sm mr-1">
                        <i class="fas fa-external-link-alt mr-1"></i> Vezi pe site
                    </a>
                    <a href="{{ route('category.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left mr-1"></i> Înapoi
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
                    <strong>Verificați câmpurile:</strong>
                    <ul class="mb-0 pl-3">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('category.update', $cat->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row">
                    <!-- LEFT COLUMN: MAIN CONTENT -->
                    <div class="col-lg-8">
                        <div class="card cat-form-card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h3 class="card-title mb-0"><i class="fas fa-info-circle text-primary mr-1"></i> Informații de bază</h3>
                                <div>@include('admin.block.translate_button')</div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="name" class="font-weight-bold small">Denumire RO <span class="text-danger">*</span></label>
                                            <input type="text" value="{{ old('name', $cat->name) }}" class="form-control" id="name" name="name" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="name_ru" class="font-weight-bold small">Denumire RU <span class="text-danger">*</span></label>
                                            <input type="text" value="{{ old('name_ru', $cat->name_ru) }}" class="form-control" id="name_ru" name="name_ru" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group mb-0">
                                    <label for="slug" class="font-weight-bold small">Link (Slug URL)</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text text-muted small">/ro/category/</span>
                                        </div>
                                        <input type="text" value="{{ old('slug', $cat->slug) }}" class="form-control" id="slug" name="slug" readonly>
                                    </div>
                                    <small class="text-muted">Slug-ul este protejat pentru a nu strica link-urile SEO indexate.</small>
                                </div>
                            </div>
                        </div>

                        <div class="card cat-form-card">
                            <div class="card-header">
                                <h3 class="card-title mb-0"><i class="fas fa-search text-info mr-1"></i> SEO &amp; Meta</h3>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="title_ro" class="font-weight-bold small">Meta Title RO</label>
                                            <input type="text" value="{{ old('title_ro', $cat->title_ro) }}" class="form-control" id="title_ro" name="title_ro">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="title_ru" class="font-weight-bold small">Meta Title RU</label>
                                            <input type="text" value="{{ old('title_ru', $cat->title_ru) }}" class="form-control" id="title_ru" name="title_ru">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="description" class="font-weight-bold small">Meta Description RO <span class="text-danger">*</span></label>
                                            <input type="text" value="{{ old('description', $cat->description) }}" class="form-control" id="description" name="description" maxlength="255" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="description_ru" class="font-weight-bold small">Meta Description RU <span class="text-danger">*</span></label>
                                            <input type="text" value="{{ old('description_ru', $cat->description_ru) }}" class="form-control" id="description_ru" name="description_ru" maxlength="255" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-0">
                                            <label for="keywords" class="font-weight-bold small">Cuvinte cheie RO <span class="text-danger">*</span></label>
                                            <input type="text" value="{{ old('keywords', $cat->keywords) }}" class="form-control" id="keywords" name="keywords" maxlength="255" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-0">
                                            <label for="keywords_ru" class="font-weight-bold small">Cuvinte cheie RU <span class="text-danger">*</span></label>
                                            <input type="text" value="{{ old('keywords_ru', $cat->keywords_ru) }}" class="form-control" id="keywords_ru" name="keywords_ru" maxlength="255" required>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card cat-form-card">
                            <div class="card-header">
                                <h3 class="card-title mb-0"><i class="fas fa-align-left text-secondary mr-1"></i> Descrieri complete</h3>
                            </div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label for="compeditor_ro" class="font-weight-bold small">Descriere completă RO</label>
                                    <textarea class="form-control" name="full_desc_ro" id="compeditor_ro" rows="6">{{ old('full_desc_ro', $cat->full_desc_ro) }}</textarea>
                                </div>
                                <div class="form-group mb-0">
                                    <label for="compeditor_ru" class="font-weight-bold small">Descriere completă RU</label>
                                    <textarea class="form-control" name="full_desc_ru" id="compeditor_ru" rows="6">{{ old('full_desc_ru', $cat->full_desc_ru) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT COLUMN: SETTINGS & B2B INFO -->
                    <div class="col-lg-4">
                        <div class="card cat-form-card">
                            <div class="card-header">
                                <h3 class="card-title mb-0"><i class="fas fa-sliders-h text-success mr-1"></i> Ierarhie &amp; Publicare</h3>
                            </div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label for="subcat" class="font-weight-bold small">Categorie părinte</label>
                                    @include('admin.category._select_tree', ['categories' => $categories, 'selected' => old('subcat', $cat->subcat)])
                                    <small class="text-muted">Propriile subcategorii sunt excluse automat pentru a preveni buclele.</small>
                                </div>

                                <div class="form-group">
                                    <input type="hidden" name="active" value="0">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="activeSwitch" name="active" value="1" {{ old('active', $cat->active) == 1 ? 'checked' : '' }}>
                                        <label class="custom-control-label font-weight-bold" for="activeSwitch">Categorie activă pe site</label>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="price_percent" class="font-weight-bold small">Adaos preț categorie (%)</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" step="0.1" min="0" max="500" value="{{ old('price_percent', $cat->price_percent !== null ? rtrim(rtrim(number_format((float)$cat->price_percent, 2, '.', ''), '0'), '.') : '') }}" class="form-control" id="price_percent" name="price_percent" placeholder="Gol = Preț Online B2B / moștenire">
                                        <div class="input-group-append">
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </div>
                                    <small class="text-muted d-block mt-1">
                                        @if($cat->price_percent !== null)
                                            Activ acum: <b class="text-primary">+{{ rtrim(rtrim(number_format((float)$cat->price_percent, 2, '.', ''), '0'), '.') }}%</b> (setat direct; se propagă și la subcategoriile fără procent propriu).
                                        @elseif(!empty($parentPriceInfo['percent']))
                                            Activ acum: <b class="text-info">+{{ rtrim(rtrim(number_format((float)$parentPriceInfo['percent'], 2, '.', ''), '0'), '.') }}%</b> (moștenit recursiv din <b>{{ $parentPriceInfo['source_category_name'] }}</b>).
                                        @else
                                            Activ acum: <b class="text-success">Preț Online Recomandat B2B (MDL)</b>. Completează un procent doar dacă vrei calcul procentual din prețul USD.
                                        @endif
                                    </small>
                                </div>

                                <div class="form-group mb-0">
                                    <label for="b2b_code" class="font-weight-bold small">Cod B2B (opțional, V1)</label>
                                    <input type="number" value="{{ old('b2b_code', $cat->b2b_code) }}" class="form-control form-control-sm" id="b2b_code" name="b2b_code" placeholder="Ex: 22151">
                                </div>
                            </div>
                            <div class="card-footer bg-white d-flex justify-content-between">
                                <a href="{{ route('category.index') }}" class="btn btn-outline-secondary btn-sm">Anulează</a>
                                <button type="submit" class="btn btn-primary btn-sm font-weight-bold">
                                    <i class="fas fa-save mr-1"></i> Salvează modificările
                                </button>
                            </div>
                        </div>

                        <div class="card cat-form-card">
                            <div class="card-header">
                                <h3 class="card-title mb-0"><i class="fas fa-bolt text-warning mr-1"></i> Stare &amp; Mapări B2B V2</h3>
                            </div>
                            <div class="card-body small">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Produse în categorie:</span>
                                    <strong>{{ $productsCount }}</strong>
                                </div>
                                <hr class="my-2">
                                @if($b2bMappings->count() > 0)
                                    <div class="text-muted mb-1">Foldere B2B asociate:</div>
                                    @foreach($b2bMappings as $m)
                                        <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                                            <span><strong>{{ $m->b2b_folder_name ?: ('#' . $m->b2b_folder_code) }}</strong> <small class="text-muted">[{{ $m->b2b_folder_code }}]</small></span>
                                            <span class="badge {{ $m->auto_import ? 'badge-success' : 'badge-secondary' }}">{{ $m->auto_import ? 'Auto' : 'Manual' }}</span>
                                        </div>
                                    @endforeach
                                @else
                                    <div class="text-muted">Niciun folder B2B V2 asociat încă.</div>
                                @endif
                                @if(Route::has('b2b_v2.index'))
                                    <a href="{{ route('b2b_v2.index') }}" class="btn btn-outline-info btn-xs btn-block mt-3">
                                        <i class="fas fa-link mr-1"></i> Gestionează mapările în B2B V2
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>
</div>
@endsection
