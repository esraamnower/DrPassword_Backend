<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            // يمنع تكرار نفس الحساب لنفس المستخدم (تعتمد عليه المزامنة)
            $table->unique(['user_id', 'platform_name', 'username']);
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'platform_name', 'username']);
        });
    }
};
