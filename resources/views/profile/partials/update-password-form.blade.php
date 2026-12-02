<section class="card h-100" aria-labelledby="password-title">
    <div class="card-header"><h5 id="password-title" class="mb-0">{{ __('Update Password') }}</h5></div>
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        @method('PUT')

        <div class="card-body">
            @if (session('status') === 'password-updated')
                <div class="alert alert-success" role="status">{{ __('Saved.') }}</div>
            @endif
            @foreach ([
                'current_password' => [__('purchasing_approval.current_password'), 'current-password'],
                'password' => [__('New Password'), 'new-password'],
                'password_confirmation' => [__('Confirm Password'), 'new-password'],
            ] as $field => [$label, $autocomplete])
                <div @class(['mb-3' => !$loop->last])>
                    <label class="form-label" for="update-{{ $field }}">{{ $label }}</label>
                    <input class="form-control @error($field, 'updatePassword') is-invalid @enderror"
                        id="update-{{ $field }}" name="{{ $field }}" type="password" autocomplete="{{ $autocomplete }}" required>
                    @error($field, 'updatePassword') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            @endforeach
        </div>
        <div class="card-footer bg-transparent">
            <button class="btn btn-primary btn-sm" type="submit">{{ __('ui.common.save') }}</button>
        </div>
    </form>
</section>
