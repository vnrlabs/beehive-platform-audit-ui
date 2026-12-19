<?php

declare(strict_types=1);

use Illuminate\Auth\GenericUser;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;
use VnrLabs\Beehive\PlatformAuditDatabase\AuditPermissions;
use VnrLabs\Beehive\PlatformAuditUi\AuditUiConfiguration;
use VnrLabs\Beehive\UiShell\Navigation\NavigationMenu;

final class AuditUiRoutesTest extends TestCase
{
    public function test_read_only_routes_and_menu_keep_native_authorization_with_host_overrides(): void
    {
        $root = getcwd();
        $audit = $root.'/config/platform-audit-ui.php';
        $shell = $root.'/config/ui-shell.php';
        $config = is_file($audit) ? file_get_contents($audit) : null;
        file_put_contents($audit, '<?php return ["routes" => ["prefix" => "operations/audit", "middleware" => []]];');
        file_put_contents($shell, '<?php return ["admin" => ["enabled" => true, "prefix" => "admin", "guard" => null]];');
        $app = Application::configure($root)->withRouting()->withMiddleware()->withExceptions()->create();

        try {
            $app->make(ConsoleKernel::class)->bootstrap();
            $app['config']->set(['session.driver' => 'array', 'app.key' => 'base64:'.base64_encode(str_repeat('s', 32))]);
            $routes = $app['router']->getRoutes();

            $paths = ['history' => 'operations/audit', 'options' => 'operations/audit/options', 'entry' => 'operations/audit/{entry}'];
            foreach ($paths as $name => $uri) {
                $route = $routes->getByName('platform-audit-ui.'.$name);
                self::assertSame($uri, $route->uri());
                self::assertSame(['GET', 'HEAD'], $route->methods());
                self::assertSame(['web', 'auth'], $route->gatherMiddleware());
            }
            self::assertSame('platform-audit-ui.options', $routes->match(Request::create('/operations/audit/options'))->getName());
            self::assertCount(3, array_filter($routes->getRoutes(), static fn ($route): bool => str_starts_with($route->getName() ?? '', 'platform-audit-ui.')));

            $kernel = $app->make(Kernel::class);
            $urls = ['/operations/audit', '/operations/audit/options', '/operations/audit/invalid'];
            foreach ($urls as $url) {
                $guest = $kernel->handle(Request::create($url, server: ['HTTP_ACCEPT' => 'application/json']));
                self::assertSame(401, $guest->getStatusCode(), (string) $guest->getContent());
            }

            $app['auth']->guard()->setUser(new GenericUser(['id' => 7]));
            foreach ($urls as $url) {
                $denied = $kernel->handle(Request::create($url));
                self::assertSame(403, $denied->getStatusCode());
                self::assertStringContainsString('You do not have permission', $denied->getContent());
            }

            $menu = $app->make(NavigationMenu::class);
            $administrationItems = static fn (): array => array_values(array_filter(
                $menu->sections('admin')['platform'] ?? [],
                static fn (array $node): bool => $node['item']->key === 'ui-shell.administration',
            ));
            self::assertSame([], $administrationItems());
            $app->make(Gate::class)->define(AuditPermissions::ENTRY_READ, static fn (): bool => true);
            $administration = $administrationItems()[0];
            self::assertSame('ui-shell.administration', $administration['item']->key);
            self::assertSame('platform-audit-ui.history', $administration['children'][0]['item']->route);

            $app['config']->set('platform-audit-ui.listing.page_sizes', [250]);
            $this->expectException(InvalidArgumentException::class);
            $this->expectExceptionMessage('platform-audit-ui::audit.invalid_configuration');
            $app->make(AuditUiConfiguration::class)->validate();
        } finally {
            if ($config === null) {
                unlink($audit);
            } else {
                file_put_contents($audit, $config);
            }
            unlink($shell);
            restore_exception_handler();
            restore_error_handler();
        }
    }
}
