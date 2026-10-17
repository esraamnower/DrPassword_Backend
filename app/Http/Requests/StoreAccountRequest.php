<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'platform_name' => ['required', 'string', 'max:255'],
            'username' => [
                'required', 'string', 'max:255',
                Rule::unique('accounts')
                    ->where('user_id', $this->user()->id)
                    ->where('platform_name', $this->input('platform_name')),
            ],
            'password' => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return ['username.unique' => 'هذا الحساب موجود مسبقاً على هذه المنصة'];
    }
}
