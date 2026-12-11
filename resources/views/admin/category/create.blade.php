@extends('admin.layouts.adminlayouts')
@section('title', 'Adaugă categorie')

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
                <div class="col-sm-6">
                    <h1 class="m-0 font-weight-bold" style="font-size:1.45rem;color:#1e293b;">
                        <i class="fas fa-folder-plus text-primary mr-2"></i>Adaugă categorie nouă
                    </h1>
                </div>
                <div class="col-sm-6 text-sm-right mt-2 mt-sm-0">
                    <a href="{{ route('category.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left mr-1"></i> Înapoi la categorii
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

            <form action="{{ route('category.store') }}" method="POST">
                @csrf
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
                                            <input type="text" value="{{ old('name') }}" class="form-control" id="name" name="name" placeholder="Ex: Monitoare" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="name_ru" class="font-weight-bold small">Denumire RU <span class="text-danger">*</span></label>
                                            <input type="text" value="{{ old('name_ru') }}" class="form-control" id="name_ru" name="name_ru" placeholder="Ex: Мониторы" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group mb-0">
                                    <label for="slug" class="font-weight-bold small">Link (Slug URL) <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text text-muted small">/ro/category/</span>
                                        </div>
                                        <input type="text" value="{{ old('slug') }}" class="form-control" id="slug" name="slug" placeholder="ex: monitoare" required>
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-secondary" id="btnGenSlug" title="Generează din denumirea RO">
                                                <i class="fas fa-magic"></i>
                                            </button>
                                        </div>
                                    </div>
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
                                            <input type="text" value="{{ old('title_ro') }}" class="form-control" id="title_ro" name="title_ro" placeholder="Titlu SEO română">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="title_ru" class="font-weight-bold small">Meta Title RU</label>
                                            <input type="text" value="{{ old('title_ru') }}" class="form-control" id="title_ru" name="title_ru" placeholder="Titlu SEO rusă">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="description" class="font-weight-bold small">Meta Description RO <span class="text-danger">*</span></label>
                                            <input type="text" value="{{ old('description') }}" class="form-control" id="description" name="description" maxlength="255" placeholder="Descriere scurtă RO" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="description_ru" class="font-weight-bold small">Meta Description RU <span class="text-danger">*</span></label>
                                            <input type="text" value="{{ old('description_ru') }}" class="form-control" id="description_ru" name="description_ru" maxlength="255" placeholder="Descriere scurtă RU" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-0">
                                            <label for="keywords" class="font-weight-bold small">Cuvinte cheie RO <span class="text-danger">*</span></label>
                                            <input type="text" value="{{ old('keywords') }}" class="form-control" id="keywords" name="keywords" maxlength="255" placeholder="cuvant1, cuvant2" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-0">
                                            <label for="keywords_ru" class="font-weight-bold small">Cuvinte cheie RU <span class="text-danger">*</span></label>
                                            <input type="text" value="{{ old('keywords_ru') }}" class="form-control" id="keywords_ru" name="keywords_ru" maxlength="255" placeholder="слово1, слово2" required>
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
                                    <textarea class="form-control" name="full_desc_ro" id="compeditor_ro" rows="6">{{ old('full_desc_ro') }}</textarea>
                                </div>
                                <div class="form-group mb-0">
                                    <label for="compeditor_ru" class="font-weight-bold small">Descriere completă RU</label>
                                    <textarea class="form-control" name="full_desc_ru" id="compeditor_ru" rows="6">{{ old('full_desc_ru') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT COLUMN: SETTINGS -->
                    <div class="col-lg-4">
                        <div class="card cat-form-card">
                            <div class="card-header">
                                <h3 class="card-title mb-0"><i class="fas fa-sliders-h text-success mr-1"></i> Ierarhie &amp; Publicare</h3>
                            </div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label for="subcat" class="font-weight-bold small">Categorie părinte</label>
                                    @include('admin.category._select_tree', ['categories' => $categories, 'selected' => old('subcat', '0')])
                                </div>

                                <div class="form-group">
                                    <input type="hidden" name="active" value="0">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="activeSwitch" name="active" value="1" {{ old('active', '1') == '1' ? 'checked' : '' }}>
                                        <label class="custom-control-label font-weight-bold" for="activeSwitch">Categorie activă pe site</label>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="price_percent" class="font-weight-bold small">Adaos preț categorie (%)</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" step="0.1" min="0" max="500" value="{{ old('price_percent') }}" class="form-control" id="price_percent" name="price_percent" placeholder="Gol = Preț Online B2B / moștenire">
                                        <div class="input-group-append">
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </div>
                                    <small class="text-muted d-block mt-1">
                                        Lăsat <b>gol</b>: moștenește procentul de la categoria părinte, iar dacă nu există niciun procent setat, se afișează automat <b>Prețul Online Recomandat B2B (MDL)</b>. Procentul setat se propagă recursiv la subcategorii.
                                    </small>
                                </div>

                                <div class="form-group mb-0">
                                    <label for="b2b_code" class="font-weight-bold small">Cod B2B (opțional, V1)</label>
                                    <input type="number" value="{{ old('b2b_code') }}" class="form-control form-control-sm" id="b2b_code" name="b2b_code" placeholder="Ex: 22151">
                                    <small class="text-muted">Pentru mapări multiple folosește <b>Import B2B V2</b>.</small>
                                </div>
                            </div>
                            <div class="card-footer bg-white d-flex justify-content-between">
                                <a href="{{ route('category.index') }}" class="btn btn-outline-secondary btn-sm">Anulează</a>
                                <button type="submit" class="btn btn-primary btn-sm font-weight-bold">
                                    <i class="fas fa-save mr-1"></i> Salvează categoria
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>
</div>

<script>
(function() {
    function slugify(text) {
        return text.toString().toLowerCase()
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }
    const nameEl = document.getElementById('name');
    const slugEl = document.getElementById('slug');
    let slugTouched = slugEl.value.trim() !== '';

    slugEl.addEventListener('input', () => { slugTouched = slugEl.value.trim() !== ''; });
    nameEl.addEventListener('input', () => {
        if (!slugTouched) slugEl.value = slugify(nameEl.value);
    });
    document.getElementById('btnGenSlug').addEventListener('click', () => {
        slugEl.value = slugify(nameEl.value);
        slugTouched = true;
    });
})();
</script>
@endsection
