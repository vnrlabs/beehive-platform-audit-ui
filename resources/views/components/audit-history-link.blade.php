@if ($url !== null)
    <a class="text-sm underline" href="{{ $url }}">{{ $label ?? __('platform-audit-ui::audit.history') }}</a>
@endif
