<?php

namespace App\Console\Commands;

use App\Models\LegalDocument;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class DoctorCommand extends Command
{
    protected $signature = 'zawodozapis:doctor';

    protected $description = 'Sprawdza gotowość instalacji do uruchomienia publicznych zapisów';

    private int $errors = 0;

    private int $warnings = 0;

    public function handle(): int
    {
        $production = app()->environment('production');
        $this->line('Środowisko: '.app()->environment());

        $this->check(filled(config('app.key')), 'APP_KEY jest ustawiony', true);
        $this->check(! $production || ! config('app.debug'), 'APP_DEBUG=false w produkcji', true);
        $this->check(! $production || str_starts_with((string) config('app.url'), 'https://'), 'APP_URL używa HTTPS', $production);
        $this->check(config('app.timezone') === 'Europe/Warsaw' || config('app.timezone') === 'UTC', 'Strefa czasowa: '.config('app.timezone'), false);
        $this->check(config('queue.default') !== 'sync', 'Kolejka nie jest synchroniczna ('.config('queue.default').')', $production);
        $this->check(! in_array(config('mail.default'), ['log', 'array'], true), 'Poczta wysyłana przez rzeczywisty mailer ('.config('mail.default').')', $production);
        $this->check(filled(config('zawodozapis.bank_account')), 'Skonfigurowano rachunek do przelewów', false);
        $this->check(config('session.secure') || ! $production, 'Ciasteczko sesji tylko przez HTTPS (SESSION_SECURE_COOKIE)', $production);

        try {
            DB::connection()->getPdo();
            $this->check(true, 'Połączenie z bazą ('.DB::connection()->getDriverName().')', true);
        } catch (\Throwable $e) {
            $this->check(false, 'Połączenie z bazą: '.$e->getMessage(), true);

            return $this->summary();
        }

        if (DB::connection()->getDriverName() === 'mysql') {
            $nonInnoDb = DB::select("SELECT table_name AS t FROM information_schema.tables WHERE table_schema = DATABASE() AND engine <> 'InnoDB'");
            $this->check($nonInnoDb === [], 'Wszystkie tabele używają InnoDB', true);
        } else {
            $this->check(! $production, 'Baza MySQL w produkcji (obecnie '.DB::connection()->getDriverName().')', $production);
        }

        $ran = DB::table('migrations')->pluck('migration')->all();
        $files = collect(File::files(database_path('migrations')))->map(fn ($f) => $f->getFilenameWithoutExtension())->all();
        $pending = array_diff($files, $ran);
        $this->check($pending === [], 'Migracje wykonane'.($pending ? ' (oczekuje: '.count($pending).')' : ''), true);
        if ($pending) {
            return $this->summary();
        }

        $admins = User::where('role', 'admin')->where('is_active', true)->get();
        $this->check($admins->isNotEmpty(), 'Istnieje aktywny administrator', true);
        $without2fa = User::where('is_active', true)->whereNull('two_factor_confirmed_at')->count();
        $this->check($without2fa === 0, '2FA włączone dla wszystkich aktywnych kont'.($without2fa ? " (bez 2FA: {$without2fa})" : ''), $production && ! config('zawodozapis.require_two_factor'));
        foreach (['terms', 'privacy'] as $type) {
            $this->check(LegalDocument::current()->whereNull('event_id')->where('type', $type)->exists(), 'Opublikowano: '.LegalDocument::TYPES[$type], $production);
        }
        $stuckJobs = DB::table('jobs')->where('created_at', '<', now()->subMinutes(15)->timestamp)->count();
        $this->check($stuckJobs === 0, 'Kolejka przetwarza zadania (zaległe >15 min: '.$stuckJobs.')', false);
        $failed = DB::table('failed_jobs')->count();
        $this->check($failed === 0, 'Brak nieudanych zadań kolejki ('.$failed.')', false);

        return $this->summary();
    }

    private function check(bool $ok, string $label, bool $critical): void
    {
        if ($ok) {
            $this->line("  <info>OK</info> {$label}");
        } elseif ($critical) {
            $this->errors++;
            $this->line("  <error>BŁĄD</error> {$label}");
        } else {
            $this->warnings++;
            $this->line("  <comment>UWAGA</comment> {$label}");
        }
    }

    private function summary(): int
    {
        $this->newLine();
        $this->line("Błędy krytyczne: {$this->errors}, ostrzeżenia: {$this->warnings}");

        return $this->errors > 0 ? self::FAILURE : self::SUCCESS;
    }
}
