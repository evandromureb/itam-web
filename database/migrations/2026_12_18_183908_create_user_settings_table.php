<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('theme', 10)->nullable();
            $table->boolean('sidebar_collapsed')->nullable();
            $table->boolean('layout_boxed')->nullable();
            $table->boolean('content_centralizer')->nullable();
            $table->string('timezone', 64)->nullable();
            $table->string('locale', 10)->nullable();
            $table->string('date_format', 20)->nullable();
            $table->string('time_format', 20)->nullable();
            $table->unsignedSmallInteger('records_per_page')->nullable();
            $table->unsignedSmallInteger('dashboard_refresh_seconds')->nullable();
            $table->unsignedSmallInteger('dashboard_default_period_days')->nullable();
            $table->boolean('notifications_enabled')->nullable();
            $table->timestamps();
        });

        DB::table('user_settings')->insertUsing(
            ['user_id', 'created_at', 'updated_at'],
            DB::table('users')->select('id', DB::raw('CURRENT_TIMESTAMP'), DB::raw('CURRENT_TIMESTAMP')),
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('user_settings');
    }
};
