<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $restoreActivityActors = DB::connection()->getDriverName() === 'sqlite';
        if ($restoreActivityActors) {
            DB::statement('DROP TABLE IF EXISTS temp.da5b_activity_log_actor_backup');
            DB::statement('CREATE TEMPORARY TABLE da5b_activity_log_actor_backup AS SELECT id AS log_id, user_id AS actor_user_id FROM activity_logs WHERE user_id IS NOT NULL');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_login_at')->nullable();
            $table->string('asal_akun')->nullable();
        });

        if ($restoreActivityActors) {
            DB::statement('UPDATE activity_logs SET user_id = (SELECT actor_user_id FROM da5b_activity_log_actor_backup WHERE log_id = activity_logs.id) WHERE id IN (SELECT log_id FROM da5b_activity_log_actor_backup)');
            DB::statement('DROP TABLE da5b_activity_log_actor_backup');
        }

        DB::table('users')->where('role', User::ROLE_EXTRAS)->update(['asal_akun' => 'belum_diperiksa']);

        $logs = DB::table('activity_logs as logs')
            ->join('users as extras', function ($join) {
                $join->on('logs.subject_id', '=', 'extras.id')
                    ->where('extras.role', User::ROLE_EXTRAS);
            })
            ->where('logs.action', 'CREATE_USER')
            ->where('logs.subject_type', User::class)
            ->whereIn('logs.role', [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])
            ->orderBy('logs.created_at')
            ->orderBy('logs.id')
            ->get(['extras.id as extras_id', 'logs.user_id']);

        $seen = [];
        foreach ($logs as $log) {
            if (isset($seen[$log->extras_id])) {
                continue;
            }

            $seen[$log->extras_id] = true;
            $creatorExists = $log->user_id !== null
                && DB::table('users')->where('id', $log->user_id)->exists();

            DB::table('users')->where('id', $log->extras_id)->update([
                'asal_akun' => 'admin',
                'dibuat_oleh' => $creatorExists ? $log->user_id : null,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dibuat_oleh');
            $table->dropColumn(['last_login_at', 'asal_akun']);
        });
    }
};
