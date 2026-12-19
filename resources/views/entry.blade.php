@extends('ui-shell::layouts.admin')

@section('content')
    <x-platform-audit-ui::audit-history-link />
    <h1 class="mt-2 text-2xl font-semibold">{{ __('platform-audit-ui::audit.entry_title') }}</h1>
    <dl class="my-5 grid gap-4 rounded-lg border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach (['occurred_at', 'package_name', 'action', 'actor', 'effective_actor', 'subject'] as $column)
            @continue($column === 'effective_actor' && $entry->effectiveActor === null)
            <div>
                <dt class="text-sm font-medium">
                    {{ __('platform-audit-ui::audit.'.$column) }}
                    @if ($column === 'occurred_at') ({{ $timezone->getName() }}) @endif
                </dt>
                <dd class="break-words">@include('platform-audit-ui::history-cell')</dd>
            </div>
        @endforeach
    </dl>

    <section class="my-5 rounded-lg border border-slate-200 bg-white p-4" aria-labelledby="audit-changes">
        <h2 id="audit-changes" class="mb-3 text-lg font-semibold">{{ __('platform-audit-ui::audit.field_changes') }}</h2>
        <x-platform-audit-ui::field-changes :changes="$entry->changes" :labels="$fieldLabels" />
    </section>

    <details class="my-4 rounded-lg border border-slate-200 bg-white p-4">
        <summary class="cursor-pointer font-medium">{{ __('platform-audit-ui::audit.technical_identifiers') }}</summary>
        <dl class="mt-3 grid gap-3">
            @foreach (['id' => $record->id, 'request_id' => $entry->requestId?->value, 'correlation_id' => $entry->correlationId?->value, 'operation_id' => $entry->operationId, 'tenant_id' => $entry->tenantId] as $key => $value)
                @continue($value === null)
                <div>
                    <dt class="text-sm font-medium">{{ __('platform-audit-ui::audit.'.$key) }}</dt>
                    <dd class="flex flex-wrap items-center gap-3">
                        <code class="whitespace-pre-wrap break-all">{{ $value }}</code>
                        <button data-audit-copy type="button" hidden class="rounded border border-slate-400 px-2 py-1 text-sm"
                                aria-label="{{ __('platform-audit-ui::audit.copy').' '.__('platform-audit-ui::audit.'.$key) }}"
                                data-copied="{{ __('platform-audit-ui::audit.copied') }}"
                                data-failed="{{ __('platform-audit-ui::audit.copy_failed') }}">{{ __('platform-audit-ui::audit.copy') }}</button>
                        <span role="status" class="text-sm"></span>
                    </dd>
                </div>
            @endforeach
        </dl>
    </details>

    <details class="my-4 rounded-lg border border-slate-200 bg-white p-4">
        <summary class="cursor-pointer font-medium">{{ __('platform-audit-ui::audit.metadata') }}</summary>
        <pre class="mt-3 whitespace-pre-wrap break-all">{{ $metadata }}</pre>
    </details>
@endsection

@push('scripts')
<script type="module">
    if (navigator.clipboard) {
        for (const button of document.querySelectorAll('[data-audit-copy]')) {
            button.hidden = false;
            button.addEventListener('click', async () => {
                const status = button.parentElement.querySelector('[role=status]');
                try {
                    await navigator.clipboard.writeText(button.parentElement.querySelector('code').textContent);
                    status.textContent = button.dataset.copied;
                } catch {
                    status.textContent = button.dataset.failed;
                }
            });
        }
    }
</script>
@endpush
