<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdminAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'banquet_id' => [
                'required',
                'integer',
                Rule::exists('banquets', 'id')->whereNull('deleted_at'),
                Rule::unique('users', 'banquet_id')->where(fn ($query) => $query->where('role', UserRole::BanquetAdmin->value)),
            ],
        ];
    }
}
