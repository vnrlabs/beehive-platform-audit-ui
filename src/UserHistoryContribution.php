<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\PlatformAuditUi;

use Illuminate\Contracts\Config\Repository;
use VnrLabs\Beehive\PlatformAuditDatabase\AuditPermissions;
use VnrLabs\Beehive\PlatformHookContracts\FilterHook;
use VnrLabs\Beehive\PlatformHookContracts\HookArguments;
use VnrLabs\Beehive\UiShell\UiSection;

final readonly class UserHistoryContribution implements FilterHook
{
    public const string SLOT = 'user-management-ui.user.details.actions';

    public function __construct(private Repository $config, private HistoryLink $links) {}

    public function priority(): int
    {
        return 30;
    }

    public function handle(mixed $value, mixed ...$args): mixed
    {
        $arguments = $args[1] ?? null;
        $userId = $arguments instanceof HookArguments ? $arguments->get('userId') : null;
        if (! is_array($value) || ! is_string($userId) || $userId === '') {
            return $value;
        }

        $mappings = $this->config->get('platform-audit-ui.user_history');
        if (! is_array($mappings)) {
            return $value;
        }

        foreach ($mappings as $mapping) {
            if (! is_array($mapping) || ! array_key_exists('publisher', $mapping)
                || $mapping['publisher'] === '' || ! is_string($mapping['subject_type'] ?? null)
                || trim($mapping['subject_type']) === '') {
                continue;
            }

            $url = $this->links->url([
                'package_name' => $mapping['publisher'],
                'subject_type' => $mapping['subject_type'],
                'subject_id' => $userId,
            ]);
            if ($url !== null) {
                $value[] = new UiSection(
                    'platform-audit-ui::components.audit-history-link',
                    ['url' => $url, 'label' => is_string($mapping['label'] ?? null) ? $mapping['label'] : null],
                    AuditPermissions::ENTRY_READ,
                );
            }
        }

        return $value;
    }
}
