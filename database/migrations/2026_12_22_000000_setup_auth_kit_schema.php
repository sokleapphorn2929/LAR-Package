<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the Fortify two-factor columns to the users table and create the
     * passkeys table. Safe to run when either already exists.
     */
    public function up(): void
    {
        $userModel = config('auth-kit.user_model')
            ?: config('auth.providers.'.config('auth.defaults.provider', 'users').'.model')
            ?: \App\Models\User::class;

        $userTable = (new $userModel)->getTable();

        if (Schema::hasTable($userTable)) {
            $columns = [
                'two_factor_secret' => fn (Blueprint $table) => $table->text('two_factor_secret')->nullable(),
                'two_factor_recovery_codes' => fn (Blueprint $table) => $table->text('two_factor_recovery_codes')->nullable(),
                'two_factor_confirmed_at' => fn (Blueprint $table) => $table->timestamp('two_factor_confirmed_at')->nullable(),
            ];

            $missing = [];

            foreach ($columns as $column => $definition) {
                if (! Schema::hasColumn($userTable, $column)) {
                    $missing[$column] = $definition;
                }
            }

            if ($missing !== []) {
                Schema::table($userTable, function (Blueprint $table) use ($missing) {
                    foreach ($missing as $definition) {
                        $definition($table);
                    }
                });
            }
        }

        if (! Schema::hasTable('passkeys') && Schema::hasTable($userTable)) {
            Schema::create('passkeys', function (Blueprint $table) use ($userTable) {
                $table->id();
                $table->foreignId('user_id')->constrained($userTable)->cascadeOnDelete();
                $table->string('name');
                $table->string('credential_id')->unique();
                $table->json('credential');
                $table->timestamp('last_used_at')->nullable();
                $table->timestamps();

                $table->index('user_id');
            });
        }
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        $userModel = config('auth-kit.user_model')
            ?: config('auth.providers.'.config('auth.defaults.provider', 'users').'.model')
            ?: \App\Models\User::class;

        $userTable = (new $userModel)->getTable();

        Schema::dropIfExists('passkeys');

        if (Schema::hasTable($userTable)) {
            $columns = array_values(array_filter(
                ['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at'],
                fn (string $column): bool => Schema::hasColumn($userTable, $column),
            ));

            if ($columns !== []) {
                Schema::table($userTable, function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }
    }
};
