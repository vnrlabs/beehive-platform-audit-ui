<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\PlatformAuditUi;

use Illuminate\Contracts\Config\Repository;
use InvalidArgumentException;

final readonly class AuditUiConfiguration
{
    public function __construct(private Repository $config) {}

    public function validate(): void
    {
        $prefix = $this->config->get('platform-audit-ui.routes.prefix');
        $middleware = $this->config->get('platform-audit-ui.routes.middleware');
        $sizes = $this->config->get('platform-audit-ui.listing.page_sizes');
        $columns = $this->config->get('platform-audit-ui.listing.columns');
        $size = $this->config->get('platform-audit-ui.listing.per_page');
        $limit = $this->config->get('platform-audit-ui.filters.options_limit');

        if (! is_string($prefix) || ! preg_match('~\A[a-zA-Z0-9_-]+(?:/[a-zA-Z0-9_-]+)*\z~', $prefix)
            || ! is_array($middleware) || ! array_is_list($middleware)
            || array_filter($middleware, static fn (mixed $value): bool => ! is_string($value) || trim($value) === '') !== []
            || ! is_array($sizes) || ! array_is_list($sizes) || $sizes === []
            || array_filter($sizes, static fn (mixed $value): bool => ! in_array($value, [25, 50, 100], true)) !== []
            || ! is_array($columns)
            || array_diff(array_keys($columns), ['id', 'occurred_at', 'package_name', 'action', 'actor', 'effective_actor',
                'subject', 'request_id', 'correlation_id', 'operation_id', 'tenant_id']) !== []
            || array_filter($columns, static fn (mixed $enabled): bool => ! is_bool($enabled)) !== []
            || ! in_array($size, $sizes, true) || ! is_int($limit) || $limit < 1 || $limit > 100) {
            throw new InvalidArgumentException('platform-audit-ui::audit.invalid_configuration');
        }
    }
}
