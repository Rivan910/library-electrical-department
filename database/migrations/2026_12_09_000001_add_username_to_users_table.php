<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('name');
        });

        $users = DB::table('users')->orderBy('id')->get(['id', 'name']);
        $used = [];

        foreach ($users as $user) {
            $base = trim((string) $user->name);
            if ($base === '') {
                $base = 'user' . $user->id;
            }

            $candidate = $base;
            if (isset($used[strtolower($candidate)])) {
                $candidate = $base . '_' . $user->id;
            }
            $used[strtolower($candidate)] = true;

            DB::table('users')
                ->where('id', $user->id)
                ->update(['username' => $candidate]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
