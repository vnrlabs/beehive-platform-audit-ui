<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\PlatformAuditUi\View;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

final class AuditReference extends Component
{
    public function __construct(
        public string $role,
        public ?string $type = null,
        public ?string $identifier = null,
        public ?string $currentLabel = null,
    ) {}

    public function render(): View
    {
        return view('platform-audit-ui::components.audit-reference');
    }
}
