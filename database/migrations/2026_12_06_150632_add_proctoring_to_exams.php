<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->boolean('require_camera')->default(false)->after('shuffle_options');
            $table->boolean('monitor_noise')->default(false)->after('require_camera');
            $table->boolean('block_second_screen')->default(false)->after('monitor_noise');
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->timestamp('proctoring_consented_at')->nullable()->after('ip_address');
        });

        Schema::create('attempt_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedTinyInteger('face_count')->nullable();
            $table->timestamp('taken_at');
            $table->timestamps();

            $table->index(['exam_attempt_id', 'taken_at']);
        });

        Schema::create('attempt_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('detail')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['exam_attempt_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attempt_events');
        Schema::dropIfExists('attempt_snapshots');

        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropColumn('proctoring_consented_at');
        });

        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn(['require_camera', 'monitor_noise', 'block_second_screen']);
        });
    }
};
