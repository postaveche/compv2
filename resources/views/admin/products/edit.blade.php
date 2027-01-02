@extends('admin.layouts.adminlayouts')

@section('title', 'Editare produs '.$produs['name'])

@section('content')
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <div class="row ">
                    <h1>Editare produs: {{$produs['name']}}</h1>
                </div>
            </div>
        </section>
        <section class="content">
    @include('admin.block.messages')
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title">Editare produs: {{$produs['name']}}</h3>
                </div>
                <form action="{{route('products.update', $produs['id'])}}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        @include('admin.block.translate_button')
                        <div class="form-group">
                            <label>Denumirea produsului</label>
                            <input type="text" value="{{$produs['name']}}" class="form-control" id="Denumirea" name="name"
                                   placeholder="Denumirea produsului" required>
                        </div>
                        <div class="form-group">
                            <label>Title RO</label>
                            <input type="text" value="{{$produs['name_ro']}}" class="form-control" id="title_ro" name="name_ro"
                                   placeholder="Title RO" required>
                        </div>
                        <div class="form-group">
                            <label>Title RU</label>
                            <input type="text" value="{{$produs['name_ru']}}" class="form-control" id="title_ru" name="name_ru"
                                   placeholder="Title RO" required>
                        </div>
                        <div class="form-group">
                            <label>Descrierea produsului RO</label>
                            <input type="text" value="{{$produs['description']}}" class="form-control" id="description" name="description"
                                   placeholder="Descrierea produsului RO" required>
                        </div>
                        <div class="form-group">
                            <label>Descrierea produsului RU</label>
                            <input type="text" value="{{$produs['description_ru']}}" class="form-control" id="description_ru" name="description_ru"
                                   placeholder="Descrierea produsului RU" required>
                        </div>
                        <div class="form-group">
                            <label>Cuvinte cheie</label>
                            <input type="text" value="{{$produs['keywords']}}" class="form-control" id="keywords" name="keywords"
                                   placeholder="Cuvinte cheie" required>
                        </div>
                        <div class="form-group">
                            <label>Linkul</label>
                            <input type="text" value="{{$produs['slug']}}" class="form-control" id="slug" name="slug"
                                   placeholder="Linkul produsului">
                        </div>
                        <div class="form-group">
                            <label>SKU Produs (codul unic al produsului)</label>
                            <input type="text" value="{{$produs['sku']}}" class="form-control" id="sku" name="sku"
                                   placeholder="SKU Produs" required>
                        </div>
                        @php
                            $existingImages = json_decode($produs['img'] ?? '[]', true);
                            if (!is_array($existingImages)) $existingImages = [];
                        @endphp
                        <div class="form-group">
                            <label>Imagini produs ({{ count($existingImages) }})</label>
                            @if(count($existingImages) > 0)
                                <div class="d-flex flex-wrap mb-2" style="gap:10px;">
                                    @foreach($existingImages as $imgName)
                                        <div class="border rounded p-1 text-center bg-light" style="width:110px;">
                                            <img src="{{ Storage::url('public/products/' . $imgName) }}" alt="" style="width:96px;height:76px;object-fit:contain;display:block;margin:0 auto 4px;">
                                            <label class="small text-danger mb-0" style="cursor:pointer;">
                                                <input type="checkbox" name="delete_images[]" value="{{ $imgName }}"> Șterge
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="text-muted small mb-2">Acest produs nu are imagini încărcate.</div>
                            @endif
                            <input class="form-control" type="file" id="uploadimg" name="uploadimg[]"
                                   accept=".jpg,.jpeg,.gif,.png,.webp" multiple>
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" id="replaceImages" name="replace_images" value="1">
                                <label class="form-check-label small text-muted" for="replaceImages">
                                    Înlocuiește toate imaginile existente cu cele noi (altfel se adaugă la cele existente)
                                </label>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Descrierea Produsului RO</label>
                            <textarea class="form-control" id="compeditor_ro" name="text" rows="4">{!!$produs['text']!!}</textarea>
                        </div>
                        <div class="form-group">
                            <label>Descrierea Produsului RU</label>
                            <textarea class="form-control" id="compeditor_ru" name="text_ru" rows="4">{!!$produs['text_ru']!!}</textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="font-weight-bold text-primary">Preț Online / pe site (MDL)</label>
                                    <input type="text" value="{{ $produs['b2b_onlineprice'] }}" class="form-control border-primary" id="b2b_onlineprice" name="b2b_onlineprice" placeholder="Ex: 15990 (preț afișat în MDL)">
                                    <small class="text-muted">Prețul afișat pe site (dacă categoria nu are % propriu).</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Preț de bază / furnizor (USD)</label>
                                    <input type="text" value="{{ $produs['price'] }}" class="form-control" id="price" name="price" placeholder="Ex: 450">
                                    <small class="text-muted">Folosit când categoria are adaos % configurat.</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Preț Special / Promo manual (MDL)</label>
                                    <input type="text" value="{{ $produs['special_price'] }}" class="form-control" id="specialprice" name="specialprice" placeholder="Ex: 1299 (opțional)">
                                    <small class="text-muted">Lasă gol pentru promo automat B2B.</small>
                                </div>
                            </div>
                        </div>
                        @php
                            $resolvedAdminPrice = \App\Services\PricingService::resolveProductPrice($produs);
                        @endphp
                        <div class="alert alert-light border small mb-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center mb-1" style="gap:8px;">
                                <strong><i class="fas fa-tags text-primary mr-1"></i> Preț afișat pe site:
                                    @if(!empty($resolvedAdminPrice['is_promo']) && !empty($resolvedAdminPrice['old_price_mdl']))
                                        <span class="text-muted mr-1" style="text-decoration:line-through;">{{ number_format($resolvedAdminPrice['old_price_mdl'], 0, '.', ' ') }} MDL</span>
                                    @endif
                                    <span class="{{ !empty($resolvedAdminPrice['is_promo']) ? 'text-danger' : 'text-success' }}">{{ $resolvedAdminPrice['price_mdl'] ? number_format($resolvedAdminPrice['price_mdl'], 0, '.', ' ') . ' MDL' : '—' }}</span>
                                    @if(!empty($resolvedAdminPrice['is_promo']))
                                        <span class="badge badge-danger ml-1">PROMO{{ !empty($resolvedAdminPrice['discount_percent']) ? ' -' . $resolvedAdminPrice['discount_percent'] . '%' : '' }} ({{ $resolvedAdminPrice['promo_source'] === 'manual' ? 'Manual' : 'B2B' }})</span>
                                    @endif
                                </strong>
                                <span class="badge badge-info">
                                    @if($resolvedAdminPrice['source'] === 'onlineprice')
                                        Sursă: Preț Online Recomandat B2B
                                    @elseif($resolvedAdminPrice['source'] === 'category_percent')
                                        Sursă: Procent categorie (+{{ $resolvedAdminPrice['applied_percent'] }}%)
                                    @elseif($resolvedAdminPrice['source'] === 'category_percent_inherited')
                                        Sursă: Procent moștenit din {{ $resolvedAdminPrice['source_category_name'] }} (+{{ $resolvedAdminPrice['applied_percent'] }}%)
                                    @else
                                        Sursă: Calcul standard fallback (+{{ $resolvedAdminPrice['applied_percent'] ?? '?' }}%)
                                    @endif
                                </span>
                            </div>
                            <div class="text-muted">
                                Prețuri stocate B2B:
                                Online MDL: <b>{{ $produs['b2b_onlineprice'] !== null ? number_format((float)$produs['b2b_onlineprice'], 2) . ' MDL' : '—' }}</b> ·
                                Client USD (price): <b>{{ $produs['b2b_price'] !== null ? '$' . number_format((float)$produs['b2b_price'], 2) : '—' }}</b> ·
                                Price B (dprice1): <b>{{ $produs['b2b_dprice1'] !== null ? '$' . number_format((float)$produs['b2b_dprice1'], 2) : '—' }}</b> ·
                                Price A (price1): <b>{{ $produs['b2b_price1'] !== null ? '$' . number_format((float)$produs['b2b_price1'], 2) : '—' }}</b>
                                @if(!empty($produs['b2b_promoprice']) && (float)$produs['b2b_promoprice'] > 0)
                                    · Promo: <b>{{ number_format((float)$produs['b2b_promoprice'], 2) }} {{ $produs['b2b_promoprice_currency'] ?? '' }}</b>
                                @endif
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-5">
                                <div class="form-group">
                                    <label>Furnizor / Sursă</label>
                                    <input type="text" name="supplier" list="suppliersList" class="form-control" value="{{ old('supplier', $produs->effectiveSupplier()) }}" placeholder="manual, accent, antena.md...">
                                    <datalist id="suppliersList">
                                        @foreach(\App\Models\Product::getSupplierOptions() as $sCode => $sLabel)
                                            <option value="{{ $sCode }}">{{ $sLabel }}</option>
                                        @endforeach
                                    </datalist>
                                    <small class="text-muted">Poți alege un furnizor existent sau scrie unul nou (ex: <code>antena.md</code>).</small>
                                </div>
                            </div>
                            <div class="col-md-7">
                                <div class="form-group">
                                    <label>Link produs la furnizor (opțional)
                                        @if(!empty($produs['supplier_url']))
                                            <a href="{{ $produs['supplier_url'] }}" target="_blank" rel="noopener" class="ml-1 small"><i class="fas fa-external-link-alt"></i> Deschide</a>
                                        @endif
                                    </label>
                                    <input type="url" name="supplier_url" class="form-control" value="{{ old('supplier_url', $produs['supplier_url']) }}" placeholder="https://...">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Selectati categoria: </label>
                            <select class="form-select" aria-label="Selectati categoria:" name="category_id">
                                @if(!empty($currentInactiveCategory))
                                    <option value="{{ $currentInactiveCategory->id }}" selected>{{ $currentInactiveCategory->name }} (categorie dezactivată)</option>
                                @endif
                                @foreach($category as $cat)
                                    @if($cat['subcat'] == '0')
                                        <option value="{{$cat['id']}}" @if($produs['category_id'] == $cat['id']) selected @endif>{{$cat['name']}}</option>
                                        @foreach($category as $subcat)
                                            @if($subcat['subcat'] == $cat['id'])
                                                <option value="{{$subcat['id']}}"@if($produs['category_id'] == $subcat['id']) selected @endif>{{$cat['name']}} - {{$subcat['name']}}</option>
                                            @endif
                                        @endforeach
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <input type="hidden" name="user_id" id="user_id" value="{{Auth::id()}}" />
                        <div class="form-group">
                            <label>Starea produsului: </label>
                            <select class="form-select" aria-label="Starea produsului:" name="active">
                                <option value="1" {{ (int)$produs['active'] === 1 ? 'selected' : '' }}>Activat</option>
                                <option value="0" {{ (int)$produs['active'] === 0 ? 'selected' : '' }}>Dezactivat</option>
                            </select>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-sm btn-info"><i class="fas fa-save"></i> Editează</button>
                        @if(!empty($produs['b2b_code']))
                            <a class="btn btn-info btn-sm" href="{{route('single_update_info', $produs['b2b_code'])}}">
                                <i class="fas fa-cloud-download-alt"></i>
                                Update Info
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </section>
    </div>
@endsection
