<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->boolean('cancelled_by_resident')->default(false);
            $table->index(['status', 'cancelled_by_resident']);
        });

        DB::table('reports')
            ->where('status', 'cancelled')
            ->whereExists(function (Builder $query) {
                $query->selectRaw('1')
                    ->from('report_updates')
                    ->whereColumn('report_updates.report_id', 'reports.id')
                    ->whereColumn('report_updates.user_id', 'reports.user_id')
                    ->where('report_updates.status', 'cancelled')
                    ->where('report_updates.note', 'Report withdrawn by the resident.');
            })
            ->update(['cancelled_by_resident' => true]);
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropIndex(['status', 'cancelled_by_resident']);
            $table->dropColumn('cancelled_by_resident');
        });
    }
};
