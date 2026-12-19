<?php

declare(strict_types=1);

use Illuminate\Auth\GenericUser;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Component;
use PHPUnit\Framework\TestCase;
use VnrLabs\Beehive\PlatformAuditDatabase\AuditConnection;
use VnrLabs\Beehive\PlatformAuditDatabase\AuditPermissions;
use VnrLabs\Beehive\PlatformAuditDatabase\AuditReadScope;
use VnrLabs\Beehive\PlatformAuditUi\AuditEnrichment;
use VnrLabs\Beehive\PlatformAuditUi\HistoryLink;
use VnrLabs\Beehive\PlatformAuditUi\UserHistoryContribution;
use VnrLabs\Beehive\PlatformContracts\PackageIdentity;
use VnrLabs\Beehive\PlatformContracts\PermissionCatalog;
use VnrLabs\Beehive\PlatformContracts\PermissionContributor;
use VnrLabs\Beehive\PlatformContracts\PermissionDefinitionFactory;
use VnrLabs\Beehive\PlatformHookContracts\HookArguments;
use VnrLabs\Beehive\PlatformHookContracts\HookContext;
use VnrLabs\Beehive\PlatformHookContracts\HookDispatcher;

require_once __DIR__.'/Fixtures/AuditUiFixtureTheme.php';

final class AuditUiHistoryTest extends TestCase
{
    public function test_history_paginates_only_authorized_records_and_shows_configured_columns(): void
    {
        $this->inAuditHost(function (Application $app): void {
            $connection = $app->make(AuditConnection::class)->resolve();
            $table = $connection->table(AuditConnection::TABLE);
            foreach (range(1, 110) as $i) {
                $table->insert($this->row($i));
            }
            $table->insert($this->row(111, ['package_name' => 'hidden/private']));
            $table->insert($this->row(112, ['tenant_id' => 'tenant-b']));
            $table->insert($this->row(113, ['subject_id' => 'PRIVATE-SUBJECT']));

            $columns = config('platform-audit-ui.listing.columns');
            $columns['action'] = false;
            $columns['operation_id'] = true;
            $app['config']->set('platform-audit-ui.listing.columns', $columns);
            foreach (['' => 25, '?per_page=50' => 50, '?per_page=100' => 100] as $query => $size) {
                $page = $app->make(Kernel::class)->handle(Request::create('/admin/audit'.$query));
                $html = $page->getContent();
                self::assertSame(200, $page->getStatusCode(), $html);
                self::assertSame($size, substr_count($html, 'href="http://localhost/admin/audit/00000000-'));
                self::assertStringContainsString('Operation ID', $html);
                self::assertStringContainsString('America/New_York', $html);
                self::assertStringContainsString('16:00:00 EST', $html);
                self::assertStringContainsString('ACTOR:007', $html);
                self::assertStringContainsString('scope-subject', $html);
                foreach (['hidden/private', 'PRIVATE-SUBJECT', 'PRIVATE-METADATA', 'OP-111', 'OP-112'] as $hidden) {
                    self::assertStringNotContainsString($hidden, $html);
                }
                self::assertLessThan(strpos($html, 'OP-109'), strpos($html, 'OP-110'));
                self::assertMatchesRegularExpression('/of\s*<span[^>]*>110<\/span>/', $html);
            }

            $table->delete();
            $empty = $app->make(Kernel::class)->handle(Request::create('/admin/audit'));
            self::assertSame(200, $empty->getStatusCode());
            self::assertStringContainsString('No audit entries match', $empty->getContent());

            $app['config']->set('platform-audit-database.connection', 'missing');
            $error = $app->make(Kernel::class)->handle(Request::create('/admin/audit'));
            self::assertSame(500, $error->getStatusCode());
            self::assertStringContainsString('Something went wrong', $error->getContent());
            self::assertStringNotContainsString('missing', $error->getContent());
        });
    }

    public function test_filters_preserve_exact_values_local_dates_and_authorized_option_bounds(): void
    {
        $this->inAuditHost(function (Application $app): void {
            $db = $app->make(AuditConnection::class)->resolve();
            $table = $db->table(AuditConnection::TABLE);
            $attributes = [
                'occurred_at' => '2026-03-09 03:59:59.999999',
                'request_id' => 'request-1', 'correlation_id' => 'corr-1',
                'operation_id' => 'operation-1', 'action' => 'task. exact ',
            ];
            foreach (range(1, 26) as $i) {
                $table->insert($this->row($i, $attributes));
            }
            $table->insert($this->row(27, ['occurred_at' => '2026-03-09 04:00:00.000000'] + $attributes));
            $table->insert($this->row(28, ['occurred_at' => '2026-03-08 04:59:59.999999'] + $attributes));
            $table->insert($this->row(29, ['tenant_id' => 'tenant-b', 'action' => 'task.denied'] + $attributes));
            $table->insert($this->row(30, ['package_name' => 'hidden/private', 'action' => 'task.denied'] + $attributes));
            $table->insert($this->row(31, ['action' => 'task.%_'] + $attributes));
            $table->insert($this->row(32, ['action' => 'task.OTHER'] + $attributes));

            $criteria = [
                'from' => '2026-03-08', 'through' => '2026-03-08', 'package_name' => 'example/tasks',
                'action' => 'task. exact ', 'subject_type' => 'task', 'subject_id' => 'scope-subject',
                'actor_type' => 'ACTOR', 'actor_id' => '007', 'request_id' => 'request-1',
                'correlation_id' => 'corr-1', 'operation_id' => 'operation-1', 'tenant_id' => 'tenant-a',
            ];
            $kernel = $app->make(Kernel::class);
            $page = $kernel->handle(Request::create('/admin/audit?'.http_build_query($criteria)));
            self::assertSame(200, $page->getStatusCode(), $page->getContent());
            self::assertMatchesRegularExpression('/of\s*<span[^>]*>26<\/span>/', $page->getContent());
            self::assertStringContainsString('action=task.%20exact%20', $page->getContent());
            self::assertStringContainsString('actor_id=007', $page->getContent());
            self::assertStringContainsString('page=2', $page->getContent());
            self::assertStringNotContainsString('name="page"', $page->getContent());
            self::assertStringNotContainsString('000000000027', $page->getContent());
            self::assertStringNotContainsString('000000000028', $page->getContent());

            $options = static function (array $input) use ($kernel): array {
                $response = $kernel->handle(Request::create('/admin/audit/options?'.http_build_query($input), server: ['HTTP_ACCEPT' => 'application/json']));

                return [$response->getStatusCode(), json_decode($response->getContent(), true)];
            };
            self::assertSame([200, ['options' => ['example/empty', 'example/tasks']]], $options([]));
            $empty = $kernel->handle(Request::create('/admin/audit?package_name=example%2Fempty'));
            self::assertStringContainsString('No audit entries match', $empty->getContent());
            self::assertSame([200, ['options' => ['task.%_']]], $options(['field' => 'action', 'search' => '%_'] + $criteria));
            self::assertSame([200, ['options' => []]], $options(['field' => 'action', 'package_name' => 'hidden/private']));
            self::assertSame([200, ['options' => []]], $options(['field' => 'action', 'tenant_id' => 'tenant-b']));
            self::assertSame([200, ['options' => ['ACTOR']]], $options(['field' => 'actor_type', 'actor_type' => 'transient']));
            $app['config']->set('platform-audit-ui.filters.options_limit', 1);
            self::assertCount(1, $options(['field' => 'action'])[1]['options']);
            self::assertSame(422, $options(['field' => 'action, tenant_id'])[0]);
            foreach (['from=2026-02-30', 'from=2026-03-09&through=2026-03-08', 'actor_type=ACTOR', 'per_page=7'] as $invalid) {
                $response = $kernel->handle(Request::create('/admin/audit?'.$invalid));
                self::assertSame(422, $response->getStatusCode());
                self::assertStringContainsString('Check the highlighted fields', $response->getContent());
            }

            unset($app[AuditReadScope::class]);
            self::assertSame(403, $options(['field' => 'action'])[0]);
        });
    }

    public function test_entry_details_keep_masked_and_out_of_scope_values_private(): void
    {
        $this->inAuditHost(function (Application $app): void {
            $table = $app->make(AuditConnection::class)->resolve()->table(AuditConnection::TABLE);
            $row = $this->row(1, [
                'request_id' => 'REQ-1', 'correlation_id' => 'CORR-1',
                'effective_actor_type' => 'USER', 'effective_actor_id' => '002',
                'metadata' => '{"label":"<script>metadata()</script>"}',
                'changes' => json_encode([
                    ['field' => 'status', 'before' => ['present' => true, 'value' => 'open'], 'after' => ['present' => true, 'value' => 'closed'], 'masked' => false],
                    ['field' => 'secret', 'before' => ['present' => true, 'value' => 'MASKED_SENTINEL'], 'after' => ['present' => false], 'masked' => true],
                ], JSON_THROW_ON_ERROR),
            ]);
            $empty = $this->row(2, ['changes' => '[]']);
            $missing = $this->row(3);
            $outOfScope = $this->row(4, ['tenant_id' => 'private']);
            $corrupt = $this->row(5, ['changes' => '["CORRUPT_SENTINEL"]']);
            foreach ([$row, $empty, $missing, $outOfScope, $corrupt] as $record) {
                $table->insert($record);
            }

            $kernel = $app->make(Kernel::class);
            $get = static fn (string $id) => $kernel->handle(Request::create('/admin/audit/'.$id));
            $detail = $get($row['id']);
            self::assertSame(200, $detail->getStatusCode());
            foreach (['example/tasks', 'task.completed', '16:00:00 EST', 'America/New_York', 'ACTOR:007', 'USER:002',
                'task:scope-subject', '&quot;open&quot;', '&quot;closed&quot;', 'Redacted', 'Absent', 'REQ-1',
                'CORR-1', 'OP-1', 'tenant-a', 'data-audit-copy', '&lt;script&gt;metadata()', 'Technical identifiers'] as $visible) {
                self::assertStringContainsString($visible, $detail->getContent());
            }
            self::assertStringNotContainsString('<script>metadata()', $detail->getContent());
            self::assertStringNotContainsString('MASKED_SENTINEL', $detail->getContent());
            self::assertStringContainsString('No field changes recorded', $get($empty['id'])->getContent());
            self::assertStringContainsString('Field-level changes were not supplied', $get($missing['id'])->getContent());

            $invalid = $get('bad-entry');
            self::assertSame(404, $invalid->getStatusCode());
            foreach ([$outOfScope['id'], $this->row(99)['id']] as $id) {
                $notFound = $get($id);
                self::assertSame(404, $notFound->getStatusCode());
                self::assertSame($invalid->getContent(), $notFound->getContent());
            }
            $failed = $get($corrupt['id']);
            self::assertSame(500, $failed->getStatusCode());
            self::assertStringContainsString('Something went wrong', $failed->getContent());
            self::assertStringNotContainsString('CORRUPT_SENTINEL', $failed->getContent());

            unset($app[AuditReadScope::class]);
            self::assertSame(403, $get($row['id'])->getStatusCode());
            $app->make(Gate::class)->define(AuditPermissions::ENTRY_READ, static fn (): bool => false);
            self::assertSame(403, $get('bad-entry')->getStatusCode());
        });
    }

    public function test_history_links_and_optional_slot_use_explicit_mappings_without_querying_records(): void
    {
        $this->inAuditHost(function (Application $app): void {
            $db = $app->make(AuditConnection::class)->resolve();
            $db->enableQueryLog();
            $render = static fn (array $filters): string => Blade::render(
                '<x-platform-audit-ui::audit-history-link :filters="$filters" />',
                ['filters' => $filters],
            );

            self::assertStringContainsString('package_name=example%2Fempty', $render(['package_name' => 'example/empty']));
            self::assertStringContainsString('subject_id=007', $render(['subject_type' => 'account', 'subject_id' => '007']));
            self::assertStringNotContainsString('<a', $render(['package_name' => 'hidden/private']));
            self::assertStringNotContainsString('<a', $render(['actor_id' => '007']));
            self::assertStringNotContainsString('<a', $render(['destination' => 'https://example.net/']));
            self::assertStringNotContainsString('<a', $render(['from' => '2026-03-09', 'through' => '2026-03-08']));

            $slot = static fn (): string => Blade::render(<<<'BLADE'
                <x-ui-shell::ui-slot name="user-management-ui.user.details.actions" :arguments="['userId' => '007']" />
                BLADE);
            self::assertStringNotContainsString('<a', $slot());
            $handlers = iterator_to_array($app->tagged('hook.filter:'.UserHistoryContribution::SLOT));
            self::assertCount(1, $handlers);
            $app->instance(HookDispatcher::class, new class($handlers[0]) implements HookDispatcher
            {
                public function __construct(private readonly UserHistoryContribution $handler) {}

                public function doAction(string $name, ?HookArguments $arguments = null, ?HookContext $context = null): void {}

                public function applyFilters(string $name, mixed $value, ?HookArguments $arguments = null, ?HookContext $context = null): mixed
                {
                    return $name === UserHistoryContribution::SLOT ? $this->handler->handle($value, $context, $arguments) : $value;
                }
            });

            self::assertStringNotContainsString('<a', $slot());
            $app['config']->set('platform-audit-ui.user_history', [
                ['publisher' => 'example/empty', 'subject_type' => 'operator', 'label' => '<b>Operator history</b>'],
                ['publisher' => 'example/tasks', 'subject_type' => 'task-assignee'],
                ['publisher' => 'hidden/private', 'subject_type' => 'hidden'],
                ['subject_type' => 'implicit'],
            ]);
            $html = $slot();
            self::assertSame(2, substr_count($html, '<a '));
            self::assertSame(2, substr_count($html, 'subject_id=007'));
            self::assertStringContainsString('subject_type=operator', $html);
            self::assertStringContainsString('subject_type=task-assignee', $html);
            self::assertStringContainsString('&lt;b&gt;Operator history', $html);
            self::assertStringNotContainsString('<b>', $html);
            self::assertStringNotContainsString('hidden', $html);

            unset($app[AuditReadScope::class]);
            self::assertStringNotContainsString('<a', $slot());
            self::assertStringNotContainsString('<a', $render(['subject_id' => '007']));
            $app->make(Gate::class)->define(AuditPermissions::ENTRY_READ, static fn (): bool => false);
            self::assertStringNotContainsString('<a', $render(['package_name' => 'example/empty']));
            self::assertSame([], $db->getQueryLog());
            $direct = $app->make(Kernel::class)->handle(Request::create('/admin/audit?package_name=example%2Fempty'));
            self::assertSame(403, $direct->getStatusCode());
        });
    }

    public function test_independent_host_uses_theme_and_fails_closed_on_all_entry_points(): void
    {
        $this->inAuditHost(function (Application $app): void {
            $app['view']->addNamespace('audit-ui-fixture', __DIR__.'/Fixtures');
            $app['config']->set('ui-shell.theme', AuditUiFixtureTheme::class);
            $table = $app->make(AuditConnection::class)->resolve()->table(AuditConnection::TABLE);
            $row = $this->row(1);
            $table->insert($row);
            $otherTenant = $this->row(2, ['tenant_id' => 'private-tenant', 'action' => 'PRIVATE-ACTION']);
            $table->insert($otherTenant);
            $kernel = $app->make(Kernel::class);
            $paths = ['/admin/audit', '/admin/audit/options', '/admin/audit/'.$row['id']];
            $get = static fn (string $path) => $kernel->handle(Request::create($path));
            $links = $app->make(HistoryLink::class);

            self::assertStringContainsString('ACTOR:007', $get($paths[0])->getContent());
            self::assertSame(['options' => ['example/empty', 'example/tasks']], json_decode($get($paths[1])->getContent(), true, flags: JSON_THROW_ON_ERROR));
            self::assertStringContainsString('data-fixture-theme', $get($paths[2])->getContent());
            self::assertSame(404, $get('/admin/audit/'.$otherTenant['id'])->getStatusCode());
            self::assertStringNotContainsString('PRIVATE-ACTION', $get('/admin/audit/options?field=action')->getContent());

            $app->instance(HookDispatcher::class, new class implements HookDispatcher
            {
                public function doAction(string $name, ?HookArguments $arguments = null, ?HookContext $context = null): void {}

                public function applyFilters(string $name, mixed $value, ?HookArguments $arguments = null, ?HookContext $context = null): mixed
                {
                    if ($name !== AuditEnrichment::REFERENCES) {
                        return $value;
                    }

                    return array_fill_keys(array_keys($arguments->get('references')), '<em>Current operator</em>');
                }
            });
            $detail = $get($paths[2])->getContent();
            self::assertStringContainsString('&lt;em&gt;Current operator&lt;/em&gt;', $detail);
            self::assertStringContainsString('ACTOR:007', $detail);
            self::assertNotNull($links->url(['package_name' => 'example/empty']));

            $catalogue = $app->make(PermissionCatalog::class);
            unset($app[PermissionCatalog::class]);
            foreach ($paths as $path) {
                self::assertSame(403, $get($path)->getStatusCode());
            }
            self::assertNull($links->url(['package_name' => 'example/empty']));
            $app->instance(PermissionCatalog::class, new PermissionCatalog([new stdClass]));
            foreach ($paths as $path) {
                $response = $get($path);
                self::assertSame(500, $response->getStatusCode());
                self::assertStringContainsString('Something went wrong', $response->getContent());
            }
            self::assertNull($links->url(['package_name' => 'example/empty']));
            $app->instance(PermissionCatalog::class, $catalogue);
            unset($app[AuditReadScope::class]);
            foreach ($paths as $path) {
                self::assertSame(403, $get($path)->getStatusCode());
            }
            self::assertNull($links->url(['package_name' => 'example/empty']));
        });
    }

    private function inAuditHost(Closure $test): void
    {
        Component::flushCache();
        Component::forgetFactory();
        $app = Application::configure(getcwd())->withRouting()->withMiddleware()->withExceptions()->create();
        try {
            $app->make(ConsoleKernel::class)->bootstrap();
            $app['config']->set([
                'session.driver' => 'array',
                'app.key' => 'base64:'.base64_encode(str_repeat('s', 32)),
                'app.timezone' => 'America/New_York',
                'database.default' => 'sqlite',
                'database.connections.sqlite.database' => ':memory:',
            ]);
            $app['auth']->guard()->setUser(new GenericUser(['id' => 7]));
            $app->make(Gate::class)->define(AuditPermissions::ENTRY_READ, static fn (): bool => true);
            $app->make(Gate::class)->define('tasks.audit.read', static fn (): bool => true);
            $app->make(Gate::class)->define('empty.audit.read', static fn (): bool => true);
            $app->instance(PermissionCatalog::class, new PermissionCatalog([new class implements PermissionContributor
            {
                public function permissions(): iterable
                {
                    yield new PermissionDefinitionFactory(new PackageIdentity('example/tasks'))->auditRead();
                    yield new PermissionDefinitionFactory(new PackageIdentity('hidden/private'))->auditRead();
                    yield new PermissionDefinitionFactory(new PackageIdentity('example/empty'))->auditRead();
                }
            }]));
            $app->instance(AuditReadScope::class, new class implements AuditReadScope
            {
                public function constrain(Builder $query): void
                {
                    $query->where('tenant_id', 'tenant-a')->where('subject_id', 'scope-subject');
                }
            });
            $migration = require \Composer\InstalledVersions::getInstallPath('vnrlabs/platform-audit-database').'/database/migrations/2026_12_11_000000_create_platform_audit_entries.php';
            $migration->up();
            $test($app);
        } finally {
            restore_exception_handler();
            restore_error_handler();
        }
    }

    private function row(int $number, array $overrides = []): array
    {
        return $overrides + [
            'id' => sprintf('00000000-0000-4000-8000-%012d', $number),
            'package_name' => 'example/tasks',
            'action' => 'task.completed',
            'subject_type' => 'task',
            'subject_id' => 'scope-subject',
            'actor_type' => 'ACTOR',
            'actor_id' => '007',
            'tenant_id' => 'tenant-a',
            'operation_id' => 'OP-'.$number,
            'occurred_at' => '2005-12-11 21:00:00.000000',
            'metadata' => '{"note":"PRIVATE-METADATA"}',
        ];
    }
}
