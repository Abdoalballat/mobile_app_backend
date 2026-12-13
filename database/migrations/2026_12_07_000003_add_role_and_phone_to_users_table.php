<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// بيعدّل جدول users الافتراضي بتاع لارافيل
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->unique()->after('name');
            $table->string('email')->nullable()->change();
            $table->enum('role', ['player', 'owner', 'admin'])->default('player')->after('password');
            $table->boolean('is_active')->default(true)->after('role');
            $table->softDeletes();

            $table->index('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropSoftDeletes();
            $table->dropColumn(['phone', 'role', 'is_active']);
            $table->string('email')->nullable(false)->change();
        });
    }
};
