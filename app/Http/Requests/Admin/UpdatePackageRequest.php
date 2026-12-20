<?php

namespace App\Http\Requests\Admin;

use App\Enums\PackageType;
use App\Http\Requests\Admin\Concerns\ParsesListInput;
use App\Models\Package;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdatePackageRequest extends FormRequest
{
    use ParsesListInput;

    public function authorize(): bool
    {
        $package = $this->route('package');

        return $package instanceof Package
            && ($this->user()?->can('update', $package) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $package = $this->route('package');

        if (blank($this->input('slug'))) {
            $slug = $package instanceof Package ? $package->slug : Str::slug((string) $this->input('name'));
            $this->merge(['slug' => $slug]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $package = $this->route('package');
        $packageId = $package instanceof Package ? $package->getKey() : null;
        $banquetId = $package instanceof Package ? $package->banquet_id : null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('packages', 'slug')
                    ->where(fn ($query) => $query->where('banquet_id', $banquetId))
                    ->ignore($packageId),
            ],
            'type' => ['required', Rule::enum(PackageType::class)],
            'description' => ['nullable', 'string', 'max:5000'],
            'price_per_plate' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'includes_hall' => ['nullable', 'boolean'],
            'features' => ['nullable', 'string', 'max:2000'],
            'image_path' => ['nullable', 'string', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function packageData(Package $package): array
    {
        $data = $this->validated();

        $data['banquet_id'] = $package->banquet_id;
        $data['slug'] = $data['slug'] ?: $package->slug;
        $data['features'] = $this->parseLines($data['features'] ?? null);
        $data['includes_hall'] = $this->boolean('includes_hall');
        $data['is_active'] = $this->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
