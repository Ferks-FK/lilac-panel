<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->string('verdict', 20)->nullable();
            $table->string('verdict_note', 500)->nullable();
            // The name and not the account, so it stays when the account is deleted.
            $table->string('verdict_by', 100)->nullable();
            $table->dateTime('verdict_at')->nullable();
            // The newest event in the page where it was written.
            $table->unsignedBigInteger('verdict_event_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->dropColumn(['verdict', 'verdict_note', 'verdict_by', 'verdict_at', 'verdict_event_id']);
        });
    }
};
