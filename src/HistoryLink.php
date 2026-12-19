<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\PlatformAuditUi;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Support\Facades\Log;
use Throwable;
use VnrLabs\Beehive\PlatformAuditDatabase\AuditQueryService;

final readonly class HistoryLink
{
    public function __construct(private Factory $validation, private AuditQueryService $audit) {}

    /** @param array<string, string|null> $filters Explicit filters using the public history query keys. */
    public function url(array $filters): ?string
    {
        $rules = AuditHistoryRequest::filterRules($filters);
        if (array_diff_key($filters, $rules) !== [] || $this->validation->make($filters, $rules)->fails()) {
            return null;
        }

        $filters = array_filter($filters, static fn (mixed $value): bool => $value !== null && $value !== '');

        try {
            if (! $this->audit->canReadPublisher($filters['package_name'] ?? null)) {
                return null;
            }
        } catch (AuthorizationException) {
            return null;
        } catch (Throwable) {
            Log::warning('platform-audit-ui::audit.link_unavailable');

            return null;
        }

        return route('platform-audit-ui.history', $filters);
    }
}
