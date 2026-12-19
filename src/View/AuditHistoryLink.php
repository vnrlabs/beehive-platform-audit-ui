<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\PlatformAuditUi\View;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use VnrLabs\Beehive\PlatformAuditUi\HistoryLink;

final class AuditHistoryLink extends Component
{
    public function __construct(private HistoryLink $link, private array $filters = [], public ?string $label = null) {}

    public function render(): View
    {
        return view('platform-audit-ui::components.audit-history-link', ['url' => $this->link->url($this->filters)]);
    }
}
