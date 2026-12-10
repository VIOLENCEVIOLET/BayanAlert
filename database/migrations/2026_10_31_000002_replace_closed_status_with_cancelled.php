<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('reports')->where('status', 'closed')->update(['status' => 'cancelled']);
        DB::table('report_updates')->where('status', 'closed')->update(['status' => 'cancelled']);
    }

    public function down(): void
    {
        DB::table('reports')->where('status', 'cancelled')->update(['status' => 'closed']);
        DB::table('report_updates')->where('status', 'cancelled')->update(['status' => 'closed']);
    }
};
