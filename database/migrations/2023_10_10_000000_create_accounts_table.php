<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // ربط الحساب بالمستخدم وحذفه إذا تم حذف المستخدم
            $table->string('platform_name'); // اسم المنصة (فيسبوك، جوجل، الخ)
            $table->string('username'); // اسم المستخدم أو الإيميل
            $table->text('password'); // كلمة المرور
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};