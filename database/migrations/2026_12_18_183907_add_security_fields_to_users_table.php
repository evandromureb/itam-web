<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->ulid()->nullable()->unique()->after('id');
            $table->string('photo')->nullable()->after('email_verified_at');
            $table->timestamp('password_changed_at')->nullable()->after('password');
            $table->boolean('force_password_change')->default(false)->after('password_changed_at');
            $table->json('old_passwords')->nullable()->after('force_password_change');
            $table->boolean('two_factor_enabled')->default(false)->after('old_passwords');
            $table->string('otp_code', 64)->nullable()->after('two_factor_enabled');
            $table->timestamp('otp_created_at')->nullable()->after('otp_code');
            $table->unsignedTinyInteger('otp_attempts')->default(0)->after('otp_created_at');
            $table->boolean('locked_user')->default(false)->after('otp_attempts');
            $table->timestamp('last_login_at')->nullable()->after('locked_user');
            $table->ipAddress('last_login_ip')->nullable()->after('last_login_at');
            $table->timestamp('last_activity_at')->nullable()->after('last_login_ip');
            $table->softDeletes();
        });

        DB::table('users')->whereNull('ulid')->orderBy('id')->lazyById()->each(function (object $user): void {
            DB::table('users')->where('id', $user->id)->update(['ulid' => (string) Str::ulid()]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['ulid']);
            $table->dropColumn([
                'ulid',
                'photo',
                'password_changed_at',
                'force_password_change',
                'old_passwords',
                'two_factor_enabled',
                'otp_code',
                'otp_created_at',
                'otp_attempts',
                'locked_user',
                'last_login_at',
                'last_login_ip',
                'last_activity_at',
                'deleted_at',
            ]);
        });
    }
};
