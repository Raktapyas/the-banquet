<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAdminAccountRequest extends FormRequest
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
        $admin = $this->route('admin');
        $adminId = $admin instanceof User ? $admin->getKey() : null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($adminId)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'banquet_id' => [
                'required',
                'integer',
                Rule::exists('banquets', 'id')->whereNull('deleted_at'),
                Rule::unique('users', 'banquet_id')
                    ->where(fn ($query) => $query->where('role', UserRole::BanquetAdmin->value))
                    ->ignore($adminId),
            ],
        ];
    }
}
