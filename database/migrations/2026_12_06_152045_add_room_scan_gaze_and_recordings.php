<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attempt_snapshots', function (Blueprint $table) {
            $table->string('kind', 20)->default('periodic')->after('exam_attempt_id');
            $table->string('label', 60)->nullable()->after('kind');
            $table->boolean('looking_away')->nullable()->after('face_count');
        });

        Schema::create('attempt_recordings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('mime_type', 60);
            $table->unsignedSmallInteger('duration_seconds');
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['exam_attempt_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attempt_recordings');

        Schema::table('attempt_snapshots', function (Blueprint $table) {
            $table->dropColumn(['kind', 'label', 'looking_away']);
        });
    }
};
