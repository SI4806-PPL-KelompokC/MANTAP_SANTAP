<?php

namespace Tests\Feature;

use Database\Seeders\SantapDemoSeeder;
use Dotenv\Dotenv;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class SantapDemoSeederGuardTest extends TestCase
{
    #[DataProvider('inputPrefixes')]
    public function test_cli_handles_utf8_with_or_without_windows_bom_before_target_validation(string $prefix): void
    {
        $process = new Process([PHP_BINARY, base_path('scripts/demo-kit.php')], base_path());
        $process->setInput($prefix.json_encode(['database' => 'santap_dusk']));
        $process->run();

        $this->assertFalse($process->isSuccessful());
        $this->assertStringContainsString('TARGET:', $process->getErrorOutput());
    }

    public static function inputPrefixes(): array
    {
        return [[''], ["\xEF\xBB\xBF"]];
    }

    public function test_environment_activation_round_trips_special_characters_and_preserves_other_settings(): void
    {
        require_once base_path('scripts/demo-kit.php');
        $directory = sys_get_temp_dir().'/santap-kit-env-'.bin2hex(random_bytes(8));
        mkdir($directory);
        $key = 'base64:'.base64_encode(random_bytes(32));
        $password = bin2hex(random_bytes(8)).'$#"\\'.'é';
        $original = "APP_ENV=local\nAPP_KEY=$key\nAPP_TIMEZONE=UTC\n";
        file_put_contents($directory.'/.env', $original);
        try {
            $reflection = new \ReflectionClass(\SantapDemoKit::class);
            $kit = $reflection->newInstanceWithoutConstructor();
            $reflection->getProperty('root')->setValue($kit, $directory);
            $reflection->getProperty('input')->setValue($kit, ['database' => 'santap_team_demo',
                'confirmation' => 'USE santap_team_demo', 'username' => 'demo_fixture', 'db_password' => $password]);
            $reflection->getMethod('activate')->invoke($kit);
            $parsed = Dotenv::parse(file_get_contents($directory.'/.env'));

            $this->assertSame($key, $parsed['APP_KEY']);
            $this->assertSame('UTC', $parsed['APP_TIMEZONE']);
            $this->assertSame('local', $parsed['APP_ENV']);
            $this->assertSame('santap_team_demo', $parsed['DB_DATABASE']);
            $this->assertTrue(hash_equals($password, $parsed['DB_PASSWORD']));
            $reflection->getProperty('input')->setValue($kit, ['database' => 'santap_team_demo', 'confirmation' => '']);
            $before = file_get_contents($directory.'/.env');
            try {
                $reflection->getMethod('activate')->invoke($kit);
                $this->fail('Activation without consent must fail.');
            } catch (\DemoKitFailure) {
                $this->assertSame($before, file_get_contents($directory.'/.env'));
            }
        } finally {
            unlink($directory.'/.env');
            rmdir($directory);
        }
    }

    #[DataProvider('unsafeTargets')]
    public function test_helper_rejects_unsafe_targets_before_connecting(string $database, string $host, int $port): void
    {
        require_once base_path('scripts/demo-kit.php');
        $this->expectException(\DemoKitFailure::class);
        $this->expectExceptionMessage('TARGET:');

        new \SantapDemoKit(['database' => $database, 'host' => $host, 'port' => $port], base_path());
    }

    public static function unsafeTargets(): array
    {
        return [
            ['santap_demo', '127.0.0.1', 3306],
            ['santap_dev', '127.0.0.1', 3306],
            ['santap_dusk', '127.0.0.1', 3306],
            ['production', '127.0.0.1', 3306],
            ['santap_team_demo', 'remote.example', 3306],
            ['santap_team_demo', '127.0.0.1', 33077],
            ['santap_demo_kit_verify_not_a_timestamp', '127.0.0.1', 3306],
        ];
    }

    public function test_helper_rejects_testing_environment_before_connecting(): void
    {
        require_once base_path('scripts/demo-kit.php');
        $this->expectException(\DemoKitFailure::class);
        $this->expectExceptionMessage('ENVIRONMENT:');

        new \SantapDemoKit(['database' => 'santap_team_demo', 'host' => '127.0.0.1', 'port' => 3306], base_path());
    }

    public function test_direct_seeding_without_the_guarded_local_runner_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('guarded local runner');

        app(SantapDemoSeeder::class)->run();
    }

    public function test_forged_context_cannot_seed_a_testing_connection(): void
    {
        app()->instance('santap.demo-kit', ['database' => 'santap_team_demo']);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('guarded local runner');

        app(SantapDemoSeeder::class)->run();
    }
}
