<?php

namespace App\Providers;

use App\Models\Account;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // كلمات السر تنتقل بين التطبيق والسيرفر، فنفرض HTTPS في الإنتاج
        if ($this->app->isProduction()) {
            URL::forceHttps();
        }

        // الحساب لا يُجلب إلا إذا كان يخص المستخدم الحالي، وإلا 404 (حتى لا نكشف وجود حسابات الآخرين)
        Route::bind('account', fn (string $value) => Account::where('user_id', request()->user()?->id)
            ->findOrFail($value));

        // حماية تسجيل الدخول والتسجيل من التخمين: 5 محاولات بالدقيقة لكل (إيميل + IP)، و20 لكل IP
        RateLimiter::for('auth', fn (Request $request) => [
            Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(20)->by($request->ip()),
        ]);
    }
}
