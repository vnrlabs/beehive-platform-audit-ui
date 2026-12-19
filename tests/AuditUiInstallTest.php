<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use PHPUnit\Framework\TestCase;
use VnrLabs\Beehive\PlatformAuditDatabase\AuditQueryService;
use VnrLabs\Beehive\PlatformAuditUi\AuditUiServiceProvider;

final class AuditUiInstallTest extends TestCase
{
    public function test_clean_host_discovers_the_package_and_uses_native_overrides(): void
    {
        $base = getcwd();
        $config = $base.'/config/platform-audit-ui.php';
        file_put_contents($config, '<?php return ["routes" => ["prefix" => "operations/audit", "middleware" => ["web", "auth"]]];');
        $override = $base.'/resources/views/vendor/platform-audit-ui/heading.blade.php';
        $app = Application::configure($base)->create();

        try {
            $app->make(Kernel::class)->bootstrap();

            $packages = array_values(array_filter(InstalledVersions::getInstalledPackages(), static fn (string $name): bool => str_starts_with($name, 'vnrlabs/')));
            sort($packages);
            self::assertSame([
                'vnrlabs/platform-audit-database',
                'vnrlabs/platform-audit-ui',
                'vnrlabs/platform-contracts',
                'vnrlabs/platform-foundation',
                'vnrlabs/platform-hook-contracts',
                'vnrlabs/ui-shell',
            ], $packages);
            self::assertCount(1, $app->getProviders(AuditUiServiceProvider::class));
            self::assertSame('operations/audit', config('platform-audit-ui.routes.prefix'));
            self::assertSame(25, config('platform-audit-ui.listing.per_page'));
            self::assertSame('Audit history', __('platform-audit-ui::audit.history'));
            self::assertStringContainsString('Audit history', view('platform-audit-ui::heading')->render());

            file_put_contents($override, '<h1>Host audit heading</h1>');
            $app['view']->getFinder()->flush();
            self::assertStringContainsString('Host audit heading', view('platform-audit-ui::heading')->render());

            $this->expectException(AuthorizationException::class);
            $app->make(AuditQueryService::class)->count();
        } finally {
            @unlink($override);
            unlink($config);
            restore_exception_handler();
            restore_error_handler();
        }
    }
}
