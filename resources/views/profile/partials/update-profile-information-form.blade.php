<section class="card h-100" aria-labelledby="profile-information-title">
    <div class="card-header"><h5 id="profile-information-title" class="mb-0">{{ __('ui.common.profile') }}</h5></div>
    <form id="send-verification" method="POST" action="{{ route('verification.send') }}">@csrf</form>

    <form method="POST" action="{{ route('profile.update') }}">
        @csrf
        @method('PATCH')

        <div class="card-body">
            @if (session('status') === 'profile-updated')
                <div class="alert alert-success" role="status">{{ __('Saved.') }}</div>
            @endif
            <div class="mb-3">
                <label class="form-label" for="profile-name">{{ __('Name') }}</label>
                <input class="form-control @error('name') is-invalid @enderror" id="profile-name"
                    name="name" value="{{ old('name', $user->name) }}" required autocomplete="name">
                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div>
                <label class="form-label" for="profile-email">{{ __('Email') }}</label>
                <input class="form-control @error('email') is-invalid @enderror" id="profile-email" type="email"
                    name="email" value="{{ old('email', $user->email) }}" required autocomplete="username">
                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror

                @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && !$user->hasVerifiedEmail())
                    <div class="mt-2 small">
                        {{ __('Your email address is unverified.') }}
                        <button type="submit" form="send-verification" class="btn btn-link btn-sm p-0">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                        @if (session('status') === 'verification-link-sent')
                            <p class="text-success mt-2 mb-0" role="status">{{ __('A new verification link has been sent to your email address.') }}</p>
                        @endif
                    </div>
                @endif
            </div>
        </div>
        <div class="card-footer bg-transparent">
            <button class="btn btn-primary btn-sm" type="submit">{{ __('ui.common.save') }}</button>
        </div>
    </form>
</section>
