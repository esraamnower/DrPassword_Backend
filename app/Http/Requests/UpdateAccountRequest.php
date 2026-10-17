<?php

namespace App\Http\Requests;

use App\Models\Account;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var Account $account */
        $account = $this->route('account');

        return [
            'platform_name' => ['sometimes', 'required', 'string', 'max:255'],
            'username' => [
                'sometimes', 'required', 'string', 'max:255',
                Rule::unique('accounts')
                    ->where('user_id', $this->user()->id)
                    ->where('platform_name', $this->input('platform_name', $account->platform_name))
                    ->ignore($account->id),
            ],
            'password' => ['sometimes', 'required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return ['username.unique' => 'هذا الحساب موجود مسبقاً على هذه المنصة'];
    }
}
