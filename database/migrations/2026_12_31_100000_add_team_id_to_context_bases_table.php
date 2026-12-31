<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('context_bases', function (Blueprint $table): void {
            $table->foreignId('team_id')->nullable()->after('user_id')->constrained()->cascadeOnDelete();
            $table->index(['team_id', 'name']);
        });

        // Existing bases move to the creator's current team (or the first team
        // they belong to) so nothing disappears after the upgrade.
        $owners = DB::table('context_bases')->whereNull('team_id')->distinct()->pluck('user_id');

        foreach ($owners as $userId) {
            $currentTeamId = DB::table('users')->where('id', $userId)->value('current_team_id');
            $isMember = $currentTeamId !== null
                && DB::table('team_user')->where('team_id', $currentTeamId)->where('user_id', $userId)->exists();

            $teamId = $isMember
                ? $currentTeamId
                : DB::table('team_user')->where('user_id', $userId)->orderBy('id')->value('team_id');

            if ($teamId === null) {
                $teamId = DB::table('teams')->insertGetId([
                    'name' => 'Personal',
                    'owner_id' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('team_user')->insert([
                    'team_id' => $teamId,
                    'user_id' => $userId,
                    'role' => 'owner',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('users')->where('id', $userId)->update(['current_team_id' => $teamId]);
            }

            DB::table('context_bases')->whereNull('team_id')->where('user_id', $userId)->update(['team_id' => $teamId]);
        }
    }

    public function down(): void
    {
        Schema::table('context_bases', function (Blueprint $table): void {
            $table->dropIndex(['team_id', 'name']);
            $table->dropConstrainedForeignId('team_id');
        });
    }
};
