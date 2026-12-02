<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminAuditLogger
{
    public function record(Request $request, string $action, string $detail = ''): void
    {
        if (! Schema::hasTable('admin_audits')) {
            return;
        }

        DB::table('admin_audits')->insert([
            'user_id' => $request->user()->id,
            'action' => $action,
            'detail' => $detail,
            'ip' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
