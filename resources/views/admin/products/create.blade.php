@extends('admin.layouts.adminlayouts')

@section('title', 'Adauga produs')

@section('content')
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <div class="row ">
                    <h1>Adaugă un produs:</h1>
                </div>
            </div>
        </section>
        <section class="content">
            @include('admin.block.messages')
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title">Adăugare produs</h3>
                </div>
                <form action="{{route('products.store')}}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="card-body">
                        <div class="form-group">
                            <label>Denumirea produsului</label>
                            <input type="text" value="" class="form-control" id="Denumirea" name="name"
                                   placeholder="Denumirea produsului" required>
                        </div>
                        <div class="form-group">
                            <label>Descrierea produsului</label>
                            <input type="text" value="" class="form-control" id="description" name="description"
                                   placeholder="Descrierea produsului" required>
                        </div>
                        <div class="form-group">
                            <label>Cuvinte cheie</label>
                            <input type="text" value="" class="form-control" id="keywords" name="keywords"
                                   placeholder="Cuvinte cheie" required>
                        </div>
                        <div class="form-group">
                            <label>Linkul</label>
                            <input type="text" value="" class="form-control" id="slug" name="slug"
                                   placeholder="Linkul produsului">
                        </div>
                        <div class="form-group">
                            <label>SKU Produs (codul unic al produsului)</label>
                            <input type="text" value="" class="form-control" id="sku" name="sku"
                                   placeholder="SKU Produs" required>
                        </div>
                        <div class="form-group">
                            <label>Imagini</label>
                            <input class="form-control" type="file" id="uploadimg" name="uploadimg[]"
                                   accept=".jpg,.gif,.png" multiple>
                        </div>
                        <div class="form-group">
                            <label>Descrierea Produsului RO</label>
                            <textarea class="form-control" id="fulldescription" name="text" rows="4"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="font-weight-bold text-primary">Preț Online / pe site (MDL)</label>
                                    <input type="text" value="{{ old('b2b_onlineprice') }}" class="form-control border-primary" id="b2b_onlineprice" name="b2b_onlineprice" placeholder="Ex: 15990 (preț afișat în MDL)">
                                    <small class="text-muted">Prețul direct în MDL afișat pe site.</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Preț de bază / furnizor (USD)</label>
                                    <input type="text" value="{{ old('price') }}" class="form-control" id="price" name="price" placeholder="Ex: 450 (opțional dacă ai preț MDL)">
                                    <small class="text-muted">Folosit când categoria are adaos % configurat.</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Preț Special / Promo manual (MDL)</label>
                                    <input type="text" value="{{ old('specialprice') }}" class="form-control" id="specialprice" name="specialprice" placeholder="Ex: 1299 (opțional)">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Selectati categoria: </label>
                            <select class="form-select" aria-label="Selectati categoria:" name="category_id">
                                @foreach($category as $cat)
                                    @if($cat['subcat'] == '0')
                                        <option value="{{$cat['id']}}">{{$cat['name']}}</option>
                                        @foreach($category as $subcat)
                                            @if($subcat['subcat'] == $cat['id'])
                                                <option value="{{$subcat['id']}}"> - {{$subcat['name']}}</option>
                                            @endif
                                        @endforeach
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-5">
                                <div class="form-group">
                                    <label>Furnizor / Sursă</label>
                                    <input type="text" name="supplier" list="suppliersList" class="form-control" value="{{ old('supplier', 'manual') }}" placeholder="manual, accent, antena.md...">
                                    <datalist id="suppliersList">
                                        @foreach(\App\Models\Product::getSupplierOptions() as $sCode => $sLabel)
                                            <option value="{{ $sCode }}">{{ $sLabel }}</option>
                                        @endforeach
                                    </datalist>
                                </div>
                            </div>
                            <div class="col-md-7">
                                <div class="form-group">
                                    <label>Link produs la furnizor (opțional)</label>
                                    <input type="url" name="supplier_url" class="form-control" value="{{ old('supplier_url') }}" placeholder="https://...">
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="user_id" id="user_id" value="{{Auth::id()}}" />
                        <div class="form-group">
                            <label>Starea produsului: </label>
                            <select class="form-select" aria-label="Starea produsului:" name="active">
                                <option value="1">Activat</option>
                                <option value="0">Dezactivat</option>
                            </select>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">Adaugă</button>
                    </div>
                </form>
            </div>
        </section>
    </div>

@endsection
