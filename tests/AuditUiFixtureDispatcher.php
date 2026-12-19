<?php

declare(strict_types=1);

use VnrLabs\Beehive\PlatformHookContracts\HookArguments;
use VnrLabs\Beehive\PlatformHookContracts\HookContext;
use VnrLabs\Beehive\PlatformHookContracts\HookDispatcher;

final class AuditUiFixtureDispatcher implements HookDispatcher
{
    public array $calls = [];

    public mixed $result = [];

    public function doAction(string $name, ?HookArguments $arguments = null, ?HookContext $context = null): void {}

    public function applyFilters(string $name, mixed $value, ?HookArguments $arguments = null, ?HookContext $context = null): mixed
    {
        $this->calls[] = [$name, $arguments?->all(), $context];
        if ($this->result instanceof Throwable) {
            throw $this->result;
        }

        return $this->result;
    }
}
