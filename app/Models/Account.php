<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    use HasFactory;

    protected $fillable = [
        'platform_name',
        'username',
        'password',
    ];

    // تشفير كلمة المرور (AES-256) قبل الحفظ، وفكّ تشفيرها تلقائياً عند القراءة
    protected function casts(): array
    {
        return [
            'password' => 'encrypted',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
