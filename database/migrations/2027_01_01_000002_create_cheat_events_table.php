<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cheat_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('server_id')->constrained()->restrictOnDelete();
            // Null while Steam did not confirm the player.
            $table->foreignId('player_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('event_id', 64);
            $table->dateTime('occurred_at')->index();
            $table->string('action', 20);
            $table->string('cheat', 40);
            $table->unsignedInteger('detection')->nullable();
            $table->unsignedInteger('ban_minutes')->nullable();
            $table->string('player_name', 128)->nullable();
            $table->string('ip', 45)->nullable()->index();
            $table->json('connection')->nullable();
            $table->string('game', 32)->nullable();
            $table->string('map', 128)->nullable();
            $table->string('match_id', 64)->nullable();
            $table->unsignedInteger('demo_tick')->nullable();
            $table->string('lilac', 32)->nullable();
            $table->json('evidence')->nullable();
            $table->timestamps();

            // The plugin sends an event again when it got no answer.
            $table->unique(['server_id', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cheat_events');
    }
};
