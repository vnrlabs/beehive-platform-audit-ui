<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\PlatformAuditUi\View;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use VnrLabs\Beehive\PlatformContracts\FieldChangeCollection;
use VnrLabs\Beehive\PlatformContracts\FieldValue;

final class FieldChanges extends Component
{
    private ?array $rows = null;

    public function __construct(?FieldChangeCollection $changes = null, array $labels = [])
    {
        if ($changes === null) {
            return;
        }

        $this->rows = [];
        foreach ($changes as $change) {
            $this->rows[] = [
                'field' => $change->field,
                'label' => is_string($labels[$change->field] ?? null) ? $labels[$change->field] : null,
                'before' => $this->format($change->before, $change->masked),
                'after' => $this->format($change->after, $change->masked),
            ];
        }
    }

    public function render(): View
    {
        return view('platform-audit-ui::components.field-changes', ['rows' => $this->rows]);
    }

    private function format(FieldValue $value, bool $masked): array
    {
        if (! $value->present || $masked) {
            return [
                'text' => __('platform-audit-ui::audit.'.($value->present ? 'masked' : 'absent')),
                'expand' => false,
            ];
        }

        $text = json_encode($value->value, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE
            | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_PRESERVE_ZERO_FRACTION);

        return ['text' => $text, 'expand' => is_array($value->value) || mb_strlen($text) > 120];
    }
}
