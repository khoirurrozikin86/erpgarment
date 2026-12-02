<form method="POST" action="{{ route('locale.update') }}" class="language-switcher">
    @csrf
    <label class="visually-hidden" for="language-select">{{ __('ui.language') }}</label>
    <select id="language-select" name="locale" class="form-select form-select-sm" onchange="this.form.submit()">
        @foreach (config('app.supported_locales') as $locale => $label)
            <option value="{{ $locale }}" lang="{{ $locale }}" @selected(app()->getLocale() === $locale)>{{ $label }}</option>
        @endforeach
    </select>
</form>
