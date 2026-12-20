<?php

namespace App\Http\Requests\Public;

use App\Enums\District;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BanquetIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'district' => ['nullable', Rule::enum(District::class)],
            'min_capacity' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'max_price' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    /**
     * @return array{district: District|null, min_capacity: int|null, max_price: int|null}
     */
    public function filters(): array
    {
        $validated = $this->validated();

        return [
            'district' => isset($validated['district']) ? District::from($validated['district']) : null,
            'min_capacity' => isset($validated['min_capacity']) ? (int) $validated['min_capacity'] : null,
            'max_price' => isset($validated['max_price']) ? (int) $validated['max_price'] : null,
        ];
    }
}
