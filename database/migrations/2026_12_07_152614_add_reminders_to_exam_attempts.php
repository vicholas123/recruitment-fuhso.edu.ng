<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->text('token_encrypted')->nullable()->after('token_hash');
            $table->timestamp('opening_reminded_for')->nullable()->after('invited_at');
            $table->timestamp('closing_reminded_for')->nullable()->after('opening_reminded_for');
        });
    }

    public function down(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropColumn(['token_encrypted', 'opening_reminded_for', 'closing_reminded_for']);
        });
    }
};
