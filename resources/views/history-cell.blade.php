@switch($column)
    @case('actor')
    @case('effective_actor')
    @case('subject')
        @php
            $role = $column === 'actor' ? 'actual_actor' : $column;
            $reference = $storedReferences[$role];
            $referenceLabel = $reference === null ? null : ($references[\VnrLabs\Beehive\PlatformAuditUi\AuditEnrichment::referenceKey($entry, $role, $reference)] ?? null);
        @endphp
        <x-platform-audit-ui::audit-reference :role="$role" :type="$reference?->type" :identifier="$reference?->id" :current-label="$referenceLabel" />
        @break
    @case('package_name')
    @case('action')
        @php
            $kind = $column === 'package_name' ? 'publisher' : 'action';
            $value = $column === 'package_name' ? $entry->packageName : $entry->action;
            $label = $value === null ? null : ($labels[\VnrLabs\Beehive\PlatformAuditUi\AuditEnrichment::labelKey($entry->packageName, $kind, $value)] ?? null);
        @endphp
        {{ $value ?? __('platform-audit-ui::audit.not_recorded') }}
        @if ($label !== null) <span class="block text-slate-600">{{ $label }}</span> @endif
        @break
    @default
        {{ match ($column) {
            'id' => $record->id,
            'occurred_at' => $entry->occurredAt->setTimezone($timezone)->format('Y-m-d H:i:s T'),
            'request_id' => $entry->requestId?->value,
            'correlation_id' => $entry->correlationId?->value,
            'operation_id' => $entry->operationId,
            'tenant_id' => $entry->tenantId,
        } ?? __('platform-audit-ui::audit.not_recorded') }}
@endswitch
