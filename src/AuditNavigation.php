<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\PlatformAuditUi;

use VnrLabs\Beehive\PlatformAuditDatabase\AuditPermissions;
use VnrLabs\Beehive\UiShell\Navigation\NavigationContributor;
use VnrLabs\Beehive\UiShell\Navigation\NavigationItem;

final class AuditNavigation implements NavigationContributor
{
    public function items(): iterable
    {
        yield new NavigationItem('platform-audit-ui.history', 'vnrlabs/platform-audit-ui', 'admin', 'platform', 'platform-audit-ui::audit.history', parent: 'ui-shell.administration', route: 'platform-audit-ui.history', priority: 30, ability: AuditPermissions::ENTRY_READ);
    }
}
