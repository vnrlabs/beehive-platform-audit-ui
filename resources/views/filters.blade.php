<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @foreach (['from', 'through', 'package_name', 'action', 'subject_type', 'subject_id'] as $field)
        @include('platform-audit-ui::filter-field')
    @endforeach
</div>
<details @if (array_intersect(['actor_type', 'actor_id', 'request_id', 'correlation_id', 'operation_id', 'tenant_id'], array_keys($filters))) open @endif>
    <summary class="cursor-pointer text-sm font-medium">{{ __('platform-audit-ui::audit.advanced') }}</summary>
    <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach (['actor_type', 'actor_id', 'request_id', 'correlation_id', 'operation_id', 'tenant_id'] as $field)
            @include('platform-audit-ui::filter-field')
        @endforeach
    </div>
</details>
<p role="status" data-audit-options-status></p>
<a class="w-fit text-sm underline" href="{{ route('platform-audit-ui.history') }}">{{ __('platform-audit-ui::audit.clear') }}</a>
