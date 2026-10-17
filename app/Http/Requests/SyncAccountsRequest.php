<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SyncAccountsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'accounts' => ['required', 'array', 'max:500'],
            'accounts.*.id' => ['nullable', 'integer'],
            'accounts.*.platform_name' => ['required', 'string', 'max:255'],
            'accounts.*.username' => ['required', 'string', 'max:255'],
            'accounts.*.password' => ['required', 'string', 'max:1000'],
        ];
    }
}
