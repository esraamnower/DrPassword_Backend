<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountApiTest extends TestCase
{
    use RefreshDatabase; // لإعادة تهيئة قاعدة البيانات مع كل اختبار

    public function test_user_can_get_their_own_accounts()
    {
        // 1. إنشاء مستخدم وهمي
        $user = User::factory()->create();

        // 2. إنشاء 3 حسابات وهمية وربطها بهذا المستخدم
        Account::factory()->count(3)->create([
            'user_id' => $user->id,
        ]);

        // 3. إنشاء حساب آخر لمستخدم مختلف (للتأكد من أننا لا نجلبه)
        Account::factory()->create();

        // 4. إرسال طلب GET للمسار مع مصادقة المستخدم الأول
        $response = $this->actingAs($user, 'sanctum')->getJson('/api/accounts');

        // 5. التحقق من النتيجة: يجب أن يكون الرد 200 وأن يحتوي على 3 حسابات فقط
        $response->assertStatus(200)
                 ->assertJsonCount(3);
    }

    public function test_unauthenticated_user_cannot_access_accounts()
    {
        // إرسال طلب بدون مصادقة
        $response = $this->getJson('/api/accounts');
        $response->assertStatus(401); // يجب أن يعطي خطأ غير مصرح
    }
}