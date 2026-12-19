<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\PlatformAuditUi;

use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Throwable;
use VnrLabs\Beehive\PlatformAuditDatabase\AuditFilterField;
use VnrLabs\Beehive\PlatformAuditDatabase\AuditQueryService;
use VnrLabs\Beehive\PlatformFoundation\Translation\FoundationMessages;

final readonly class AuditController
{
    public function __construct(private AuditQueryService $audit, private FoundationMessages $messages, private AuditEnrichment $enrichment) {}

    public function history(AuditHistoryRequest $request): Response
    {
        return $this->protect(function () use ($request): Response {
            $filters = $request->filters();
            $values = $request->filterValues();
            $records = $this->audit->paginate($filters, perPage: $request->pageSize(), page: $request->page());
            $records->appends($values + ['per_page' => $request->pageSize()]);
            $limit = config('platform-audit-ui.filters.options_limit');
            $choices = ['package_name' => $this->audit->authorizedPublishers()];
            foreach (AuditFilterField::cases() as $field) {
                $choices[$field->value] = $this->audit->filterOptions($field, $filters, limit: $limit);
            }

            return response()->view('platform-audit-ui::history', [
                'records' => $records,
                'filters' => $values,
                'choices' => $choices,
                'columns' => array_keys(array_filter(config('platform-audit-ui.listing.columns'))),
                'pageSizes' => config('platform-audit-ui.listing.page_sizes'),
                'timezone' => new \DateTimeZone(config('app.timezone')),
                'references' => $this->enrichment->references($records),
                'labels' => $this->enrichment->labels($records),
            ]);
        });
    }

    public function options(AuditOptionsRequest $request): JsonResponse|Response
    {
        return $this->protect(function () use ($request): JsonResponse {
            $field = $request->validated('field', 'package_name');
            $search = $request->validated('search');
            $limit = config('platform-audit-ui.filters.options_limit');
            if ($field === 'package_name') {
                $publishers = $this->audit->authorizedPublishers();
                if ($search !== null && $search !== '') {
                    $publishers = array_values(array_filter($publishers, static fn (string $name): bool => str_contains($name, $search)));
                }

                return response()->json(['options' => $publishers]);
            }

            return response()->json(['options' => $this->audit->filterOptions(
                AuditFilterField::from($field),
                $request->filters(),
                $search,
                $limit,
            )]);
        });
    }

    public function entry(string $entry): Response
    {
        return $this->protect(function () use ($entry): Response {
            $record = $this->audit->find($entry);
            if ($record === null) {
                return $this->error(404, 'not_found');
            }

            $snapshot = $record->entry;
            $labels = $this->enrichment->labels([$record], includeFields: true);
            $fieldLabels = [];
            foreach ($snapshot->changes ?? [] as $change) {
                $key = AuditEnrichment::labelKey($snapshot->packageName, 'field', $change->field);
                if (isset($labels[$key])) {
                    $fieldLabels[$change->field] = $labels[$key];
                }
            }

            return response()->view('platform-audit-ui::entry', [
                'record' => $record,
                'entry' => $snapshot,
                'timezone' => new \DateTimeZone(config('app.timezone')),
                'storedReferences' => AuditEnrichment::entryReferences($snapshot),
                'references' => $this->enrichment->references([$record]),
                'labels' => $labels,
                'fieldLabels' => $fieldLabels,
                'metadata' => json_encode($snapshot->metadata, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE
                    | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_PRESERVE_ZERO_FRACTION),
            ]);
        });
    }

    private function protect(Closure $operation): Response|JsonResponse
    {
        try {
            return $operation();
        } catch (AuthorizationException) {
            return $this->error(403, 'forbidden');
        } catch (Throwable $failure) {
            report($failure);

            return $this->error(500, 'generic');
        }
    }

    private function error(int $status, string $key): Response
    {
        return response()->view('platform-audit-ui::error', [
            'message' => $this->messages->render(FoundationMessages::PREFIX.$key),
        ], $status);
    }
}
