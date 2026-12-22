<?php

namespace App\Http\Requests\Admin;

use App\Enums\District;
use App\Http\Requests\Admin\Concerns\ParsesListInput;
use App\Models\Banquet;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreBanquetRequest extends FormRequest
{
    use ParsesListInput;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Banquet::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (blank($this->input('slug')) && ! blank($this->input('name'))) {
            $this->merge(['slug' => Str::slug((string) $this->input('name'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('banquets', 'slug')],
            'area' => ['nullable', 'string', 'max:255'],
            'district' => ['required', Rule::enum(District::class)],
            'capacity' => ['required', 'integer', 'min:1', 'max:100000'],
            'price_range' => ['nullable', 'string', 'max:255'],
            'hall_charge' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'phone' => ['nullable', 'string', 'max:30'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'map_url' => ['nullable', 'url', 'max:2048'],
            'place_id' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'amenities' => ['nullable', 'string', 'max:2000'],
            'cover_image' => ['nullable', 'string', 'max:2048'],
            'cover_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function banquetData(): array
    {
        $data = $this->validated();
        unset($data['cover_image_file']);
        $data['amenities'] = $this->parseLines($data['amenities'] ?? null);

        return $data;
    }
}
