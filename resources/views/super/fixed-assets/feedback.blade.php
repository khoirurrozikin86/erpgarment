@if (session('asset_status'))
    <div class="alert alert-success" role="status">{{ session('asset_status') }}</div>
@endif
@if ($errors->any())
    <ul class="alert alert-danger ps-4" role="alert">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif
