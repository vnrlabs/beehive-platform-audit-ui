<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\TestCase;
use VnrLabs\Beehive\PlatformAuditDatabase\AuditRecord;
use VnrLabs\Beehive\PlatformAuditUi\AuditEnrichment;
use VnrLabs\Beehive\PlatformAuditUi\View\FieldChanges;
use VnrLabs\Beehive\PlatformContracts\ActorReference;
use VnrLabs\Beehive\PlatformContracts\AuditEntry;
use VnrLabs\Beehive\PlatformContracts\FieldChange;
use VnrLabs\Beehive\PlatformContracts\FieldChangeCollection;
use VnrLabs\Beehive\PlatformContracts\FieldValue;
use VnrLabs\Beehive\PlatformHookContracts\HookContext;
use VnrLabs\Beehive\PlatformHookContracts\HookDispatcher;

require_once __DIR__.'/AuditUiFixtureDispatcher.php';

final class AuditUiEnrichmentTest extends TestCase
{
    public function test_reference_batch_preserves_context_and_falls_back_safely(): void
    {
        $app = Application::configure(getcwd())->create();
        try {
            $app->make(Kernel::class)->bootstrap();
            $records = [$this->record('example/tasks', 'tenant-a'), $this->record('example/tasks', 'tenant-b'), $this->record('vendor/other', 'tenant-a')];
            $enrichment = $app->make(AuditEnrichment::class);
            self::assertSame([], $enrichment->references($records));
            $dispatcher = new AuditUiFixtureDispatcher;
            $app->instance(HookDispatcher::class, $dispatcher);
            self::assertSame([], $enrichment->references($records));

            $logs = [];
            Log::listen(static function (MessageLogged $message) use (&$logs): void {
                $logs[] = [$message->level, $message->message, $message->context];
            });
            $dispatcher->calls = [];
            $expectedKey = AuditEnrichment::referenceKey($records[0]->entry, 'actual_actor', new ActorReference('person', '007'));
            $dispatcher->result = [$expectedKey => 'Current label', 'unknown' => 'unexpected'];
            $context = new HookContext('audit-ui-test', new DateTimeImmutable);
            self::assertSame([$expectedKey => 'Current label'], $enrichment->references([...$records, $records[0]], $context));
            self::assertCount(1, $dispatcher->calls);
            [$hook, $args, $seenContext] = $dispatcher->calls[0];
            self::assertSame(AuditEnrichment::REFERENCES, $hook);
            self::assertSame($context, $seenContext);
            self::assertCount(6, $args['references']);
            self::assertSame([
                'role' => 'actual_actor', 'publisher' => 'example/tasks', 'tenant' => 'tenant-a',
                'type' => 'person', 'identifier' => '007',
            ], $args['references'][$expectedKey]);
            self::assertStringNotContainsString('PRIVATE_SENTINEL', json_encode($args, JSON_THROW_ON_ERROR));
            self::assertSame('007', $records[0]->entry->actor->id);

            $dispatcher->result = new RuntimeException('PRIVATE_SENTINEL');
            self::assertSame([], $enrichment->references($records));
            self::assertSame(array_fill(0, 2, ['warning', 'platform-audit-ui::audit.enrichment_failed', ['hook' => AuditEnrichment::REFERENCES]]), $logs);
        } finally {
            restore_exception_handler();
            restore_error_handler();
        }
    }

    public function test_labels_are_publisher_scoped_and_cannot_change_or_expose_stored_values(): void
    {
        $app = Application::configure(getcwd())->create();
        try {
            $app->make(Kernel::class)->bootstrap();
            $records = [$this->record('example/tasks', 'tenant-a'), $this->record('vendor/other', 'tenant-a')];
            $enrichment = $app->make(AuditEnrichment::class);
            self::assertSame([], $enrichment->labels($records));
            $dispatcher = new AuditUiFixtureDispatcher;
            $app->instance(HookDispatcher::class, $dispatcher);
            $tasksAction = AuditEnrichment::labelKey('example/tasks', 'action', 'task.completed');
            $otherAction = AuditEnrichment::labelKey('vendor/other', 'action', 'task.completed');
            $field = AuditEnrichment::labelKey('example/tasks', 'field', 'status');
            $dispatcher->result = [
                $tasksAction => 'Task completed', $otherAction => 'Other task completed',
                $field => '<script>label()</script>', 'new-key' => 'Ignore',
            ];
            $labels = $enrichment->labels($records, includeFields: true);
            self::assertSame(['Task completed', 'Other task completed', '<script>label()</script>'], array_values($labels));
            [$hook, $arguments] = $dispatcher->calls[0];
            self::assertSame(AuditEnrichment::LABELS, $hook);
            self::assertCount(6, $arguments['keys']);
            self::assertSame(['kind' => 'field', 'publisher' => 'example/tasks', 'key' => 'status'], $arguments['keys'][$field]);
            self::assertStringNotContainsString('PRIVATE_SENTINEL', json_encode($arguments, JSON_THROW_ON_ERROR));
            self::assertSame('task.completed', $records[0]->entry->action);
            $html = new FieldChanges($records[0]->entry->changes, ['status' => $labels[$field]])->render()->render();
            self::assertStringContainsString('&lt;script&gt;label()', $html);
            self::assertStringNotContainsString('<script>', $html);
            self::assertStringNotContainsString('PRIVATE_SENTINEL', $html);
            $dispatcher->result = 'invalid';
            self::assertSame([], $enrichment->labels($records));
            $dispatcher->result = new RuntimeException('PRIVATE_SENTINEL');
            self::assertSame([], $enrichment->labels($records));
        } finally {
            restore_exception_handler();
            restore_error_handler();
        }
    }

    private function record(string $publisher, string $tenant): AuditRecord
    {
        return new AuditRecord('fixture', new AuditEntry(
            'task.completed',
            'task',
            'T-1',
            new DateTimeImmutable,
            actor: new ActorReference('person', '007'),
            tenantId: $tenant,
            metadata: ['note' => 'PRIVATE_SENTINEL'],
            changes: new FieldChangeCollection([
                new FieldChange('status', FieldValue::absent(), FieldValue::present('PRIVATE_SENTINEL'), true),
            ]),
            packageName: $publisher,
        ));
    }
}
