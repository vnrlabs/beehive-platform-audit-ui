<p role="alert">{{ $message }}</p>
@if (!empty($invalidFilters))
    <a href="{{ route('platform-audit-ui.history') }}">{{ __('platform-audit-ui::audit.history') }}</a>
@endif
