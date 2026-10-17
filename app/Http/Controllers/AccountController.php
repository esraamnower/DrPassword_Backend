<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAccountRequest;
use App\Http\Requests\SyncAccountsRequest;
use App\Http\Requests\UpdateAccountRequest;
use App\Http\Resources\AccountResource;
use App\Models\Account;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    // جلب الحسابات مع دعم البحث. يرجع مصفوفة مباشرة (بدون data) لأن تطبيق Flutter يتوقع ذلك
    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->accounts();

        if ($request->filled('search')) {
            // نستخدم ! كحرف هروب حتى يعمل على SQLite وMySQL معاً
            $search = '%'.addcslashes($request->string('search'), '!%_').'%';
            $query->where(function ($q) use ($search) {
                $q->whereRaw("platform_name LIKE ? ESCAPE '!'", [$search])
                    ->orWhereRaw("username LIKE ? ESCAPE '!'", [$search]);
            });
        }

        return response()->json(AccountResource::collection($query->get())->resolve(), 200);
    }

    public function store(StoreAccountRequest $request): JsonResponse
    {
        $account = $request->user()->accounts()->create($request->validated());

        return response()->json([
            'message' => 'تمت إضافة الحساب بنجاح',
            'account' => AccountResource::make($account)->resolve(),
        ], 201);
    }

    public function update(UpdateAccountRequest $request, Account $account): JsonResponse
    {
        $account->update($request->validated());

        return response()->json([
            'message' => 'تم تعديل الحساب بنجاح',
            'account' => AccountResource::make($account)->resolve(),
        ], 200);
    }

    public function destroy(Account $account): JsonResponse
    {
        $account->delete();

        return response()->json(['message' => 'تم حذف الحساب بنجاح'], 200);
    }

    // مزامنة الحسابات: إذا أُرسل id يُحدَّث الحساب نفسه (حتى لو تغيّر اسم المستخدم)، وإلا يُطابَق بالمنصة واسم المستخدم
    public function sync(SyncAccountsRequest $request): JsonResponse
    {
        $user = $request->user();

        try {
            $synced = DB::transaction(function () use ($request, $user) {
                return collect($request->validated('accounts'))->map(function (array $data) use ($user) {
                    $account = isset($data['id']) ? $user->accounts()->find($data['id']) : null;
                    $account ??= $user->accounts()->firstOrNew([
                        'platform_name' => $data['platform_name'],
                        'username' => $data['username'],
                    ]);

                    $account->fill([
                        'platform_name' => $data['platform_name'],
                        'username' => $data['username'],
                        'password' => $data['password'],
                    ])->save();

                    return $account;
                });
            });
        } catch (UniqueConstraintViolationException) {
            return response()->json(['message' => 'تعارض في البيانات: حساب مكرر ضمن المزامنة'], 422);
        }

        return response()->json([
            'message' => 'تمت المزامنة بنجاح',
            'accounts' => AccountResource::collection($synced)->resolve(),
        ], 200);
    }
}
