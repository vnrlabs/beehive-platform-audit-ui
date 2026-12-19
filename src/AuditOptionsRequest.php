<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\PlatformAuditUi;

use Illuminate\Validation\Rule;
use VnrLabs\Beehive\PlatformAuditDatabase\AuditFilterField;

final class AuditOptionsRequest extends AuditHistoryRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'field' => ['sometimes', 'required', Rule::in(['package_name', ...array_column(AuditFilterField::cases(), 'value')])],
            'search' => self::textRules(),
        ];
    }

    protected function requiresActorPair(): bool
    {
        return false;
    }
}
