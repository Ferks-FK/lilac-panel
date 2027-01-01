<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedSmallInteger('review_days')->default(7);
            $table->unsignedSmallInteger('review_min')->default(1);
            $table->text('two_factor_secret')->nullable();
            $table->json('two_factor_codes')->nullable();
            $table->unsignedBigInteger('two_factor_step')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['review_days', 'review_min', 'two_factor_secret', 'two_factor_codes', 'two_factor_step']);
        });
    }
};
