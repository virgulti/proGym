<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Imports gym data previously exported with gym:export, preserving the
 * original IDs (so pivot/foreign-key rows still line up) and re-pointing
 * every user_id column to the given target account.
 */
class ImportGymData extends Command
{
    protected $signature = 'gym:import {path} {email}';

    protected $description = 'Import gym data previously exported with gym:export, targeting the given account';

    /** Parent tables first, then anything referencing them. */
    private const TABLES = [
        'exercises', 'schedules', 'workouts', 'workout_logs', 'workout_notes',
        'schedule_exercise', 'schedule_workout', 'media',
    ];

    private const USER_OWNED_TABLES = ['exercises', 'schedules', 'workouts', 'workout_logs', 'workout_notes'];

    public function handle(): int
    {
        $path = $this->argument('path');

        if (! file_exists($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }

        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error("No user found with email {$this->argument('email')}.");

            return self::FAILURE;
        }

        $data = json_decode(file_get_contents($path), true);

        foreach (self::TABLES as $table) {
            $ids = collect($data[$table] ?? [])->pluck('id');

            if ($ids->isEmpty()) {
                continue;
            }

            $existing = DB::table($table)->whereIn('id', $ids)->count();

            if ($existing > 0) {
                $this->error("Refusing to import: table '{$table}' already has {$existing} row(s) with matching IDs. Aborting before making any changes.");

                return self::FAILURE;
            }
        }

        DB::transaction(function () use ($data, $user) {
            foreach (self::TABLES as $table) {
                foreach ($data[$table] ?? [] as $row) {
                    if (in_array($table, self::USER_OWNED_TABLES, true)) {
                        $row['user_id'] = $user->id;
                    }

                    DB::table($table)->insert($row);
                }
            }
        });

        $this->info('Import complete:');

        foreach (self::TABLES as $table) {
            $this->line("  {$table}: ".count($data[$table] ?? []));
        }

        $this->newLine();
        $this->info('Now upload storage/app/public/{id}/ via WinSCP for these media IDs:');
        $this->line(collect($data['media'] ?? [])->pluck('id')->implode(', ') ?: '(none)');

        return self::SUCCESS;
    }
}
