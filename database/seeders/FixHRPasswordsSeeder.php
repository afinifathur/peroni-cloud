<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class FixHRPasswordsSeeder extends Seeder
{
    public function run(): void
    {
        $emails = ['adminhr@peroniks.com', 'managerhr@peroniks.com'];
        $newPassword = 'peroni123';

        $this->command->info("Checking HR accounts...");

        foreach ($emails as $email) {
            $user = User::where('email', $email)->first();

            if ($user) {
                $user->password = $newPassword; // Cast 'hashed' will handle this
                $user->save();
                $this->command->info("SUCCESS: Updated password for $email (Role: {$user->role})");
            } else {
                $this->command->error("FAILED: User $email not found in database!");
            }
        }

        $this->command->info("Diagnostic completed. Please try login with password: $newPassword");
    }
}
