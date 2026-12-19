<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\TestCase;
use VnrLabs\Beehive\PlatformContracts\FieldChange;
use VnrLabs\Beehive\PlatformContracts\FieldChangeCollection;
use VnrLabs\Beehive\PlatformContracts\FieldValue;

final class AuditUiDisplayTest extends TestCase
{
    public function test_components_redact_masked_values_and_escape_distinct_display_states(): void
    {
        $app = Application::configure(getcwd())->create();

        try {
            $app->make(Kernel::class)->bootstrap();
            $changes = new FieldChangeCollection([
                new FieldChange('<field>', FieldValue::absent(), FieldValue::present(null)),
                new FieldChange('string', FieldValue::present(''), FieldValue::present(false)),
                new FieldChange('count', FieldValue::present(0), FieldValue::present([])),
                new FieldChange('nested', FieldValue::absent(), FieldValue::present(['markup' => '<script>bad()</script>'])),
                new FieldChange('secret', FieldValue::present('SECRET_SENTINEL'), FieldValue::present('SECRET_SENTINEL'), true),
                new FieldChange('added secret', FieldValue::absent(), FieldValue::present('SECRET_SENTINEL'), true),
            ]);
            $template = '<x-platform-audit-ui::field-changes :changes="$changes" />';
            $html = Blade::render($template, ['changes' => $changes]);
            foreach (['Absent', '>null<', '>&quot;&quot;<', '>false<', '>0<', '>[]<', '<details>', '&lt;field&gt;', '&lt;script&gt;bad()&lt;/script&gt;'] as $text) {
                self::assertStringContainsString($text, $html);
            }
            self::assertSame(3, substr_count($html, 'Redacted'));
            self::assertStringNotContainsString('SECRET_SENTINEL', $html);
            self::assertStringNotContainsString('<script>', $html);
            self::assertStringContainsString('Field-level changes were not supplied', Blade::render($template, ['changes' => null]));
            self::assertStringContainsString('No field changes recorded', Blade::render($template, ['changes' => new FieldChangeCollection]));

            $references = Blade::render(<<<'BLADE'
                <x-platform-audit-ui::audit-reference role="actual_actor" />
                <x-platform-audit-ui::audit-reference role="effective_actor" type="service" identifier="007" />
                <x-platform-audit-ui::audit-reference role="subject" type="record" identifier="A-1" :current-label="$label" />
                BLADE, ['label' => '<img src=x onerror=alert(1)>']);
            foreach (['Actual actor', 'Not recorded', 'Effective actor', 'service:007', 'Subject', 'record:A-1', 'Current label', '&lt;img'] as $text) {
                self::assertStringContainsString($text, $references);
            }
            self::assertStringNotContainsString('<img', $references);
        } finally {
            restore_exception_handler();
            restore_error_handler();
        }
    }
}
