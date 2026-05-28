<?php

namespace App\Http\Controllers;

use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountController extends Controller
{
    // جلب الحسابات مع دعم الفلترة (البحث)
    public function index(Request $request)
    {
        $query = Account::where('user_id', Auth::id());

        // إذا تم إرسال كلمة بحث من الفرونت إند
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('platform_name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%");
            });
        }

        $accounts = $query->get(); 
        return response()->json($accounts, 200);
    }

    // إضافة حساب جديد
    public function store(Request $request)
    {
        // التحقق من صحة البيانات القادمة من Flutter
        $validated = $request->validate([
            'platform_name' => 'required|string|max:255',
            'username'      => 'required|string|max:255',
            'password'      => 'required|string',
        ]);

        $account = Account::create([
            'user_id'       => Auth::id(),
            'platform_name' => $validated['platform_name'],
            'username'      => $validated['username'],
            'password'      => $validated['password'], // سيتم تشفيرها تلقائياً بسبب الـ Casts
        ]);

        return response()->json(['message' => 'تمت إضافة الحساب بنجاح', 'account' => $account], 201);
    }

    // تعديل حساب موجود
    public function update(Request $request, $id)
    {
        $account = Account::where('id', $id)->where('user_id', Auth::id())->first();
        
        if (!$account) {
            return response()->json(['message' => 'الحساب غير موجود'], 404);
        }

        $validated = $request->validate([
            'platform_name' => 'sometimes|required|string|max:255',
            'username'      => 'sometimes|required|string|max:255',
            'password'      => 'sometimes|required|string',
        ]);

        $account->update($validated);

        return response()->json(['message' => 'تم تعديل الحساب بنجاح', 'account' => $account], 200);
    }

    // حذف حساب محدد
    public function destroy($id)
    {
        // البحث عن الحساب بشرط أن يكون صاحبه هو المستخدم الحالي
        $account = Account::where('id', $id)->where('user_id', Auth::id())->first();
        
        if ($account) {
            $account->delete();
            return response()->json(['message' => 'تم حذف الحساب بنجاح'], 200);
        }
        
        return response()->json(['message' => 'الحساب غير موجود أو ليس لديك صلاحية لحذفه'], 404);
    }

    // مزامنة الحسابات من الجهاز إلى الخادم
    public function sync(Request $request)
    {
        $validated = $request->validate([
            'accounts' => 'required|array',
            'accounts.*.platform_name' => 'required|string|max:255',
            'accounts.*.username'      => 'required|string|max:255',
            'accounts.*.password'      => 'required|string',
        ]);

        $syncedAccounts = [];

        foreach ($validated['accounts'] as $accountData) {
            // نستخدم updateOrCreate لتحديث الحساب إذا كان موجوداً أو إنشائه إن لم يكن
            $account = Account::updateOrCreate(
                [
                    'user_id'       => Auth::id(),
                    'platform_name' => $accountData['platform_name'],
                    'username'      => $accountData['username'],
                ],
                [
                    'password'      => $accountData['password'],
                ]
            );
            $syncedAccounts[] = $account;
        }

        return response()->json(['message' => 'تمت المزامنة بنجاح', 'accounts' => $syncedAccounts], 200);
    }
}