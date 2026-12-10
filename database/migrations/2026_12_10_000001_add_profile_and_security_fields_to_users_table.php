<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_path')->nullable();
            $table->string('security_question', 50)->nullable();
            $table->string('security_answer')->nullable();
            $table->boolean('default_is_anonymous')->default(false);
            $table->boolean('default_wants_sms_updates')->default(false);
            $table->boolean('notify_status_changes')->default(true);
            $table->boolean('notify_replies')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'avatar_path', 'security_question', 'security_answer',
                'default_is_anonymous', 'default_wants_sms_updates',
                'notify_status_changes', 'notify_replies',
            ]);
        });
    }
};
