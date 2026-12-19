<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\PlatformAuditUi;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use VnrLabs\Beehive\PlatformAuditDatabase\AuditFilters;
use VnrLabs\Beehive\PlatformContracts\ActorReference;
use VnrLabs\Beehive\PlatformContracts\PackageIdentity;
use VnrLabs\Beehive\PlatformFoundation\Translation\FoundationMessages;

class AuditHistoryRequest extends FormRequest
{
    private const array EXACT = [
        'package_name', 'action', 'subject_type', 'subject_id', 'actor_type', 'actor_id',
        'request_id', 'correlation_id', 'operation_id', 'tenant_id',
    ];

    public function validationData(): array
    {
        // Keep stored keys exact even when the host uses TrimStrings for form inputs.
        parse_str((string) $this->server('QUERY_STRING', ''), $values);

        return $values;
    }

    public function rules(): array
    {
        return self::filterRules($this->validationData(), $this->requiresActorPair()) + [
            'page' => ['sometimes', 'required', 'integer', 'min:1', 'max:'.intdiv(PHP_INT_MAX, 100)],
            'per_page' => ['sometimes', 'required', 'integer', Rule::in(config('platform-audit-ui.listing.page_sizes'))],
        ];
    }

    protected function requiresActorPair(): bool
    {
        return true;
    }

    public static function filterRules(array $values, bool $requireActorPair = true): array
    {
        $exact = self::textRules();
        $rules = array_fill_keys(self::EXACT, $exact);
        $rules['package_name'][] = static function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || $value === '') {
                return;
            }

            try {
                new PackageIdentity($value);
            } catch (InvalidArgumentException) {
                $fail('platform-foundation::errors.invalid')->translate();
            }
        };
        if ($requireActorPair) {
            $rules['actor_type'][] = 'required_with:actor_id';
            $rules['actor_id'][] = 'required_with:actor_type';
        }

        return $rules + [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'through' => ['nullable', 'date_format:Y-m-d', ...(isset($values['from']) && $values['from'] !== '' ? ['after_or_equal:from'] : [])],
        ];
    }

    protected static function textRules(): array
    {
        return ['bail', 'nullable', 'string', 'max:255', static function (string $attribute, string $value, Closure $fail): void {
            if (! mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
                $fail('platform-foundation::errors.invalid')->translate();
            }
        }];
    }

    public function page(): int
    {
        return (int) $this->validated('page', 1);
    }

    public function pageSize(): int
    {
        return (int) $this->validated('per_page', config('platform-audit-ui.listing.per_page'));
    }

    public function filterValues(): array
    {
        return array_filter($this->safe()->only([...self::EXACT, 'from', 'through']), static fn (mixed $value): bool => $value !== null && $value !== '');
    }

    public function filters(): AuditFilters
    {
        $values = $this->filterValues();
        $timezone = new DateTimeZone(config('app.timezone'));
        $from = isset($values['from']) ? DateTimeImmutable::createFromFormat('!Y-m-d', $values['from'], $timezone) : null;
        $through = isset($values['through'])
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $values['through'], $timezone)->modify('+1 day')->modify('-1 microsecond')
            : null;
        $actor = isset($values['actor_type'], $values['actor_id'])
            ? new ActorReference($values['actor_type'], $values['actor_id'])
            : null;

        return new AuditFilters(
            packageName: $values['package_name'] ?? null,
            action: $values['action'] ?? null,
            subjectType: $values['subject_type'] ?? null,
            subjectId: $values['subject_id'] ?? null,
            actor: $actor,
            requestId: $values['request_id'] ?? null,
            correlationId: $values['correlation_id'] ?? null,
            operationId: $values['operation_id'] ?? null,
            tenantId: $values['tenant_id'] ?? null,
            occurredFrom: $from,
            occurredThrough: $through,
        );
    }

    protected function failedValidation(Validator $validator): never
    {
        $message = app(FoundationMessages::class)->render(FoundationMessages::PREFIX.'validation');
        $response = $this->expectsJson() ? response()->json(['message' => $message], 422) : response()->view(
            'platform-audit-ui::error',
            ['message' => $message, 'invalidFilters' => true],
            422,
        );

        throw new HttpResponseException($response);
    }
}
