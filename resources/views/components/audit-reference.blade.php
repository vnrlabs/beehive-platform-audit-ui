<span>
    <span class="sr-only">{{ __('platform-audit-ui::audit.'.$role) }}</span>
    @if ($type === null || $identifier === null)
        {{ __('platform-audit-ui::audit.not_recorded') }}
    @else
        <span class="break-all">{{ $type }}:{{ $identifier }}</span>
        @if ($currentLabel !== null)
            <span>{{ __('platform-audit-ui::audit.current_label') }}: {{ $currentLabel }}</span>
        @endif
    @endif
</span>
