<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdminCommand extends Command
{
    protected $signature = 'zawodozapis:admin';
    protected $description = 'Tworzy konto administratora bez publicznego formularza rejestracji';

    public function handle(): int
    {
        $name = $this->ask('Imię i nazwisko administratora');
        $email = $this->ask('Adres e-mail');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Niepoprawny adres e-mail.');
            return self::FAILURE;
        }
        if (User::where('email', $email)->exists()) {
            $this->error('Użytkownik z tym adresem już istnieje.');
            return self::FAILURE;
        }
        $password = $this->secret('Hasło (minimum 12 znaków)');
        if (mb_strlen((string) $password) < 12) {
            $this->error('Hasło jest zbyt krótkie.');
            return self::FAILURE;
        }
        $user = new User();
        $user->name = $name;
        $user->email = $email;
        $user->password = Hash::make($password);
        $user->role = 'admin';
        $user->is_active = true;
        $user->save();
        $this->info('Utworzono administratora.');
        return self::SUCCESS;
    }
}
