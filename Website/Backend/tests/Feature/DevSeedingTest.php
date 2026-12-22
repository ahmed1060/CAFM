<?php

namespace Tests\Feature;

use App\Enums\UserRoleEnum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class DevSeedingTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('devCommands')]
    public function test_dev_commands_fail_in_production(string $command): void
    {
        $this->app['env'] = 'production';

        $this->assertSame(1, Artisan::call($command, ['--no-interaction' => true]));
        $this->assertStringContainsString('production', Artisan::output());
        $this->assertDatabaseEmpty('users');
    }

    public static function devCommands(): array
    {
        return [
            'super admin' => ['seed:super-admin'],
            'sample correctives' => ['demo:seed-correctives'],
        ];
    }

    #[DataProvider('devSeeders')]
    public function test_dev_seeders_fail_in_production_even_with_force(string $seeder): void
    {
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('disabled in production');

        Artisan::call('db:seed', ['--class' => $seeder, '--force' => true]);
    }

    public static function devSeeders(): array
    {
        return [
            'default demo data' => ['DatabaseSeeder'],
            'demo users' => ['UserSeeder'],
            'demo notifications' => ['NotificationSeeder'],
            'sample work orders' => ['WorkOrderSeeder'],
            'debug output' => ['DebugWorkOrdersSeeder'],
            'debug cleanup' => ['CleanWorkOrdersForPlan2Seeder'],
            'debug PPM plan' => ['SeedPpmPlan2ForTestingSeeder'],
            'debug spare parts' => ['SeedWorkOrder670SparePartsSeeder'],
            'debug work order tasks' => ['SeedWorkOrder7TasksSeeder'],
        ];
    }

    public function test_super_admin_gets_a_unique_temporary_password_printed_only_on_creation(): void
    {
        $firstEmail = 'first-admin@example.test';
        $secondEmail = 'second-admin@example.test';
        $firstPassword = $this->createSuperAdmin($firstEmail);
        $secondPassword = $this->createSuperAdmin($secondEmail);

        $this->assertNotSame($firstPassword, $secondPassword);

        $this->assertSame(0, Artisan::call('seed:super-admin', ['--email' => $firstEmail]));
        $this->assertStringNotContainsString('Temporary password:', Artisan::output());
        $this->assertTrue(Hash::check($firstPassword, User::where('email', $firstEmail)->sole()->password));
    }

    private function createSuperAdmin(string $email): string
    {
        $this->assertSame(0, Artisan::call('seed:super-admin', ['--email' => $email]));

        $output = Artisan::output();
        $this->assertSame(1, preg_match_all('/^Temporary password: (\S{24})$/m', $output, $matches));
        $password = $matches[1][0];
        $user = User::where('email', $email)->sole();

        $this->assertTrue($user->hasRole(UserRoleEnum::SUPER_ADMIN));
        $this->assertTrue(Hash::check($password, $user->password));

        return $password;
    }
}
