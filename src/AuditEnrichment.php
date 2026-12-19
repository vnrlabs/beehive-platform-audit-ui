<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\PlatformAuditUi;

use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\Log;
use Throwable;
use VnrLabs\Beehive\PlatformAuditDatabase\AuditRecord;
use VnrLabs\Beehive\PlatformContracts\ActorReference;
use VnrLabs\Beehive\PlatformContracts\AuditEntry;
use VnrLabs\Beehive\PlatformHookContracts\HookArguments;
use VnrLabs\Beehive\PlatformHookContracts\HookContext;
use VnrLabs\Beehive\PlatformHookContracts\HookDispatcher;

final readonly class AuditEnrichment
{
    public const string LABELS = 'platform-audit-ui.labels.enrich';

    public const string REFERENCES = 'platform-audit-ui.references.enrich';

    public function __construct(private Container $app) {}

    /** @param iterable<AuditRecord> $records Already authorized by the audit query service. */
    public function references(iterable $records, ?HookContext $context = null): array
    {
        $references = [];
        foreach ($records as $record) {
            foreach (self::entryReferences($record->entry) as $role => $reference) {
                if ($reference !== null) {
                    $key = self::referenceKey($record->entry, $role, $reference);
                    $references[$key] = [
                        'role' => $role,
                        'publisher' => $record->entry->packageName,
                        'tenant' => $record->entry->tenantId,
                        'type' => $reference->type,
                        'identifier' => $reference->id,
                    ];
                }
            }
        }

        return $this->resolve(self::REFERENCES, 'references', $references, $context);
    }

    /** @param iterable<AuditRecord> $records Already authorized by the audit query service. */
    public function labels(iterable $records, bool $includeFields = false, ?HookContext $context = null): array
    {
        $items = [];
        foreach ($records as $record) {
            $entry = $record->entry;
            $values = ['action' => [$entry->action]];
            if ($entry->packageName !== null) {
                $values['publisher'] = [$entry->packageName];
            }
            if ($includeFields && $entry->changes !== null) {
                foreach ($entry->changes as $change) {
                    $values['field'][] = $change->field;
                }
            }
            foreach ($values as $kind => $keys) {
                foreach ($keys as $value) {
                    $items[self::labelKey($entry->packageName, $kind, $value)] = [
                        'kind' => $kind,
                        'publisher' => $entry->packageName,
                        'key' => $value,
                    ];
                }
            }
        }

        return $this->resolve(self::LABELS, 'keys', $items, $context);
    }

    public static function labelKey(?string $publisher, string $kind, string $value): string
    {
        return hash('sha256', serialize([$publisher, $kind, $value]));
    }

    /** @return array<string, ActorReference|null> */
    public static function entryReferences(AuditEntry $entry): array
    {
        return [
            'actual_actor' => $entry->actor,
            'effective_actor' => $entry->effectiveActor,
            'subject' => new ActorReference($entry->subjectType, $entry->subjectId),
        ];
    }

    public static function referenceKey(AuditEntry $entry, string $role, ActorReference $reference): string
    {
        return hash('sha256', serialize([$role, $entry->packageName, $entry->tenantId, $reference->type, $reference->id]));
    }

    /** @return array<string, string> */
    private function resolve(string $hook, string $argument, array $items, ?HookContext $context): array
    {
        if ($items === [] || ! $this->app->bound(HookDispatcher::class)) {
            return [];
        }

        try {
            $result = $this->app->make(HookDispatcher::class)->applyFilters(
                $hook,
                [],
                new HookArguments([$argument => $items]),
                $context,
            );
        } catch (Throwable) {
            Log::warning('platform-audit-ui::audit.enrichment_failed', ['hook' => $hook]);

            return [];
        }

        if (! is_array($result)) {
            Log::warning('platform-audit-ui::audit.enrichment_failed', ['hook' => $hook]);

            return [];
        }

        $valid = array_filter($result, static fn (mixed $label, int|string $key): bool => isset($items[$key])
            && is_string($label) && strlen($label) <= 1024 && mb_check_encoding($label, 'UTF-8')
            && trim($label) !== '' && ! preg_match('/[\x00-\x1f\x7f]/', $label), ARRAY_FILTER_USE_BOTH);
        if (count($valid) !== count($result)) {
            Log::warning('platform-audit-ui::audit.enrichment_failed', ['hook' => $hook]);
        }

        return $valid;
    }
}
