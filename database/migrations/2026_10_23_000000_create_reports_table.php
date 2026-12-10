<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->default('complaint');
            $table->string('category', 80);
            $table->string('subject', 140);
            $table->text('description');
            $table->string('barangay', 100)->default('Talon');
            $table->string('municipality', 100)->default('Amadeo, Cavite');
            $table->string('purok', 100)->nullable();
            $table->string('landmark', 180)->nullable();
            $table->string('priority', 20)->default('medium');
            $table->string('status', 30)->default('awaiting_review')->index();
            $table->boolean('is_anonymous')->default(false);
            $table->boolean('wants_sms_updates')->default(false);
            $table->timestamps();
            $table->index(['type', 'created_at']);
            $table->index(['priority', 'status']);
        });
        Schema::create('report_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });
        Schema::create('report_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 30);
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_updates');
        Schema::dropIfExists('report_photos');
        Schema::dropIfExists('reports');
    }
};
