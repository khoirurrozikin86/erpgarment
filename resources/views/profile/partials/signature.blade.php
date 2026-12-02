<section class="card h-100" aria-labelledby="signature-title">
    <div class="card-header"><h5 id="signature-title" class="mb-0">{{ __('purchasing_approval.signature') }}</h5></div>
    <form method="POST" action="{{ route('profile.signature') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="card-body">
            <p class="text-muted small mb-3">{{ __('purchasing_approval.signature_help') }}</p>
            @if (session('signature_status'))
                <div class="alert alert-success" role="status">{{ session('signature_status') }}</div>
            @endif
            @if ($user->signature_image)
                <div class="mb-3">
                    <img class="border rounded bg-white p-2" src="{{ $user->signature_image }}"
                        alt="{{ __('purchasing_approval.signature') }}" style="max-width:180px;max-height:80px">
                </div>
            @endif
            <div class="mb-3">
                <label class="form-label" for="approval-signature">{{ __('purchasing_approval.signature') }}</label>
                <input class="form-control @error('signature', 'signature') is-invalid @enderror" id="approval-signature"
                    type="file" name="signature" accept="image/png,image/jpeg" required>
                @error('signature', 'signature') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>
        <div class="card-footer bg-transparent">
            <button class="btn btn-primary btn-sm" type="submit">{{ __('ui.common.save') }}</button>
        </div>
    </form>
</section>
