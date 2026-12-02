<section class="card" aria-labelledby="delete-account-title">
    <div class="card-header"><h5 id="delete-account-title" class="mb-0">{{ __('Delete Account') }}</h5></div>
    <div class="card-body">
        <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#confirm-user-deletion">
            {{ __('Delete Account') }}
        </button>
    </div>
</section>

<div class="modal fade" id="confirm-user-deletion" tabindex="-1" aria-labelledby="confirm-user-deletion-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('profile.destroy') }}" class="modal-content">
            @csrf
            @method('DELETE')

            <div class="modal-header">
                <h5 class="modal-title" id="confirm-user-deletion-title">{{ __('Are you sure you want to delete your account?') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('ui.common.close') }}"></button>
            </div>
            <div class="modal-body">
                <p>{{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}</p>
                <label class="form-label" for="delete-account-password">{{ __('purchasing_approval.current_password') }}</label>
                <input class="form-control @error('password', 'userDeletion') is-invalid @enderror" id="delete-account-password"
                    name="password" type="password" autocomplete="current-password" required>
                @error('password', 'userDeletion') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">{{ __('ui.common.cancel') }}</button>
                <button type="submit" class="btn btn-danger btn-sm">{{ __('Delete Account') }}</button>
            </div>
        </form>
    </div>
</div>

@if ($errors->userDeletion->isNotEmpty())
    @push('scripts')
        <script>
            bootstrap.Modal.getOrCreateInstance(document.getElementById('confirm-user-deletion')).show();
        </script>
    @endpush
@endif
