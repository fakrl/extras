<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\DB;

class RecordUserLogin
{
    public function handle(Login $event): void
    {
        $user = $event->user;

        if (! $user instanceof User || $user->trashed() || $user->diblokir()) {
            return;
        }

        DB::table($user->getTable())
            ->where($user->getKeyName(), $user->getKey())
            ->update(['last_login_at' => now()]);
    }
}
