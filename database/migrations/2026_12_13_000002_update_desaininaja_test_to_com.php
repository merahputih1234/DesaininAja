<?php

use App\Support\SiteContent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $users = DB::table('users')
            ->where('email', 'like', '%@desaininaja.test')
            ->get(['id', 'email']);

        foreach ($users as $user) {
            $newEmail = preg_replace('/@desaininaja\.test$/i', '@desaininaja.com', $user->email);
            if ($newEmail && $newEmail !== $user->email && ! DB::table('users')->where('email', $newEmail)->exists()) {
                DB::table('users')->where('id', $user->id)->update([
                    'email'      => $newEmail,
                    'updated_at' => now(),
                ]);
            }
        }

        $siteEmail = DB::table('site_contents')->where('key', 'email')->value('value');
        if (is_string($siteEmail) && str_contains($siteEmail, 'desaininaja.test')) {
            DB::table('site_contents')->where('key', 'email')->update([
                'value'      => str_replace('desaininaja.test', 'desaininaja.com', $siteEmail),
                'updated_at' => now(),
            ]);
            SiteContent::clearCache();
        }
    }

    public function down(): void
    {
        $users = DB::table('users')
            ->where('email', 'like', '%@desaininaja.com')
            ->get(['id', 'email']);

        foreach ($users as $user) {
            $oldEmail = preg_replace('/@desaininaja\.com$/i', '@desaininaja.test', $user->email);
            if ($oldEmail && $oldEmail !== $user->email && ! DB::table('users')->where('email', $oldEmail)->exists()) {
                DB::table('users')->where('id', $user->id)->update([
                    'email'      => $oldEmail,
                    'updated_at' => now(),
                ]);
            }
        }
    }
};
