<?php

namespace Tests\Feature;

use App\Models\CompetitionEntry;
use App\Models\Event;
use App\Models\RegistrationOrder;
use App\Services\RegistrationService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Real InnoDB row-lock test: several OS processes, each with its own MySQL connection,
 * race for the last place. Runs only with phpunit.mysql.xml against a *_test database.
 */
class MysqlConcurrencyTest extends TestCase
{
    private const WORKERS = 6;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Wymaga MySQL/InnoDB: vendor/bin/phpunit -c phpunit.mysql.xml');
        }
        if (! function_exists('pcntl_fork')) {
            $this->markTestSkipped('Wymaga rozszerzenia pcntl.');
        }
        $database = DB::connection()->getDatabaseName();
        if (! str_ends_with($database, '_test')) {
            $this->fail("Odmowa: test czyści bazę, a '{$database}' nie kończy się na _test.");
        }
        Artisan::call('migrate:fresh', ['--force' => true]);
    }

    protected function tearDown(): void
    {
        // This test commits real rows; leave an empty schema for the transactional tests that follow.
        if (DB::connection()->getDriverName() === 'mysql') {
            Artisan::call('migrate:fresh', ['--force' => true]);
        }
        parent::tearDown();
    }

    public function test_only_one_of_concurrent_registrations_gets_the_last_place(): void
    {
        $event = Event::create(['name' => 'Wyścig', 'slug' => 'wyscig', 'starts_at' => now()->addDays(3), 'ends_at' => now()->addDays(3)->addHours(4), 'status' => 'published', 'registration_enabled' => true]);
        $competition = $event->competitions()->create(['name' => 'Ostatnie miejsce', 'code' => 'LAST', 'price_minor' => 1000, 'capacity' => 1, 'is_active' => true]);

        $dir = sys_get_temp_dir().'/zawodozapis-race-'.uniqid();
        mkdir($dir);
        DB::disconnect(); // never share a PDO socket with children
        $start = microtime(true) + 1.0; // common start moment
        $children = [];
        for ($i = 0; $i < self::WORKERS; $i++) {
            $pid = pcntl_fork();
            if ($pid === 0) {
                $result = 'error';
                try {
                    DB::purge();
                    DB::reconnect();
                    usleep(max(0, (int) (($start - microtime(true)) * 1_000_000)));
                    app(RegistrationService::class)->createManualOrder($event, [
                        'payer_name' => "Gracz {$i}", 'payer_email' => "gracz{$i}@example.com",
                        'participants' => [['first_name' => 'Gracz', 'last_name' => (string) $i, 'competitions' => [$competition->id]]],
                    ]);
                    $result = 'ok';
                } catch (ValidationException) {
                    $result = 'full';
                } catch (\Throwable $e) {
                    $result = 'error: '.$e->getMessage();
                }
                file_put_contents("{$dir}/{$i}", $result);
                posix_kill(getmypid(), SIGKILL); // skip PHPUnit shutdown handlers in the child
            }
            $children[] = $pid;
        }
        foreach ($children as $pid) {
            pcntl_waitpid($pid, $status);
        }
        DB::reconnect();

        $results = array_map(fn ($f) => file_get_contents($f), glob("{$dir}/*"));
        array_map('unlink', glob("{$dir}/*"));
        rmdir($dir);

        $this->assertCount(self::WORKERS, $results, 'Każdy proces powinien zwrócić wynik.');
        $this->assertSame([], array_values(array_filter($results, fn ($r) => str_starts_with($r, 'error'))), 'Nieoczekiwane błędy w procesach.');
        $this->assertSame(1, count(array_keys($results, 'ok')), 'Dokładnie jedno zgłoszenie powinno dostać ostatnie miejsce.');
        $this->assertSame(1, CompetitionEntry::where('competition_id', $competition->id)->where('status', 'held')->count());
        $this->assertSame(1, RegistrationOrder::count());
    }
}
