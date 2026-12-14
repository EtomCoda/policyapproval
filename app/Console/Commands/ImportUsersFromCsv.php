<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ImportUsersFromCsv extends Command
{
    protected $signature = 'users:import {file}';
    protected $description = 'Import users from CSV with random strong passwords';

    public function handle()
    {
        $file = $this->argument('file');

        if (!file_exists($file)) {
            $this->error('File not found!');
            return Command::FAILURE;
        }

        if (($handle = fopen($file, 'r')) === false) {
            $this->error('Unable to open file!');
            return Command::FAILURE;
        }

        $userRoleId = UserRole::where('name', 'user')->value('id');

        if (!$userRoleId) {
            $this->error('Seed the user roles before importing users.');
            fclose($handle);

            return Command::FAILURE;
        }

        // Skip header row
        fgetcsv($handle);

        $created = 0;
        $skipped = 0;

        $this->info('Starting import...');

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 2) {
                continue; // skip invalid rows
            }

            [$fullName, $email] = $row;

            $email = trim($email);

            // Skip invalid emails
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skipped++;
                continue;
            }

            // Skip if email already exists
            if (User::where('email', $email)->exists()) {
                $skipped++;
                continue;
            }

            // Generate strong random password
            $plainPassword = Str::password(16); // Laravel helper (secure)
            // Alternative if older Laravel:
            // $plainPassword = Str::random(16);
//5 = user
            User::create([
                'name' => trim($fullName),
                'email' => $email,
                'password' => Hash::make($plainPassword),
            	                'user_role_id' => $userRoleId,
            ]);

            // Optional: log or output generated password
            $this->line("Created: {$email} | Password: {$plainPassword}");

            $created++;
        }

        fclose($handle);

        $this->info("Import complete.");
        $this->info("Users created: {$created}");
        $this->info("Users skipped: {$skipped}");

        return Command::SUCCESS;
    }
}