<?php

declare(strict_types=1);

use VnrLabs\Beehive\UiShell\UiTheme;

final class AuditUiFixtureTheme implements UiTheme
{
    public function publicLayout(): string
    {
        return 'audit-ui-fixture::layout';
    }

    public function adminLayout(): string
    {
        return 'audit-ui-fixture::layout';
    }
}
