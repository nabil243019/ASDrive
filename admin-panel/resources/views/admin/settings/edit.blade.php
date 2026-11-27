@extends('layouts.admin')
@section('title', 'Pengaturan Aplikasi')

@section('content')
<div class="page-head">
    <div>
        <h2>Pengaturan Aplikasi</h2>
        <p>Aturan bisnis yang dapat disesuaikan tanpa mengubah kode. Setiap perubahan dicatat di catatan log.</p>
    </div>
    <a href="{{ route('admin.settings.geo') }}" class="btn btn-outline-primary"><i class="bi bi-map me-1"></i>Peta &amp; Rute</a>
</div>

<form method="POST" action="{{ route('admin.settings.update') }}" novalidate>
    @csrf
    @foreach($groups as $group => $items)
        <div class="ad-card mb-3">
            <div class="head"><h3>{{ $group }}</h3></div>
            <div class="body">
                <div class="row g-3">
                    @foreach($items as $key => $def)
                        @php $field = str_replace('.', '__', $key); @endphp
                        <div class="col-md-6">
                            @if($def['type'] === 'bool')
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" id="{{ $field }}" name="{{ $field }}" value="1" @checked(old($field, $def['value']))>
                                    <label class="form-check-label fw-semibold" for="{{ $field }}">{{ $def['label'] }}</label>
                                </div>
                            @else
                                <label class="form-label" for="{{ $field }}">{{ $def['label'] }}</label>
                                @if($def['type'] === 'int')
                                    <input id="{{ $field }}" type="number" min="0" name="{{ $field }}" class="form-control @error($field) is-invalid @enderror" value="{{ old($field, $def['value']) }}" required>
                                @elseif(in_array($key, ['office.name', 'office.lat', 'office.lng'], true))
                                    <input id="{{ $field }}" type="text" name="{{ $field }}" maxlength="255" @if($key !== 'office.name') inputmode="decimal" autocomplete="off" @endif class="form-control @error($field) is-invalid @enderror" value="{{ old($field, $def['value']) }}">
                                @else
                                    <textarea id="{{ $field }}" name="{{ $field }}" rows="3" maxlength="1000" class="form-control @error($field) is-invalid @enderror">{{ old($field, $def['value']) }}</textarea>
                                @endif
                                @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @endif
                            <div class="form-text">{{ $def['help'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach
    <div class="text-end"><button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Simpan Pengaturan</button></div>
</form>
@endsection
