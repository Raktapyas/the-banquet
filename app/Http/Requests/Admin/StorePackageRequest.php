<?php

namespace App\Http\Requests\Admin;

use App\Enums\PackageType;
use App\Http\Requests\Admin\Concerns\ParsesListInput;
use App\Models\Banquet;
use App\Models\Package;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StorePackageRequest extends FormRequest
{
    use ParsesListInput;

    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        $banquet = $this->targetBanquet();

        return $banquet !== null && $user->can('create', [Package::class, $banquet]);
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
        $banquetId = $this->effectiveBanquetId();

        return [
            'banquet_id' => $this->user()?->isSuperAdmin()
                ? ['required', 'integer', Rule::exists('banquets', 'id')->whereNull('deleted_at')]
                : ['nullable'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('packages', 'slug')->where(fn ($query) => $query->where('banquet_id', $banquetId)),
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

    public function effectiveBanquet(): Banquet
    {
        $banquet = $this->user()?->isBanquetAdmin()
            ? Banquet::query()->findOrFail($this->user()->banquet_id)
            : Banquet::query()->findOrFail($this->validated('banquet_id'));

        return $banquet;
    }

    /**
     * @return array<string, mixed>
     */
    public function packageData(Banquet $banquet): array
    {
        $data = $this->validated();

        $data['banquet_id'] = $banquet->getKey();
        $data['slug'] = $data['slug'] ?: Str::slug($data['name']);
        $data['features'] = $this->parseLines($data['features'] ?? null);
        $data['includes_hall'] = $this->boolean('includes_hall');
        $data['is_active'] = $this->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    private function targetBanquet(): ?Banquet
    {
        if ($this->user()?->isBanquetAdmin()) {
            return $this->user()->banquet_id
                ? Banquet::query()->find($this->user()->banquet_id)
                : null;
        }

        $id = $this->input('banquet_id');

        return $id ? Banquet::query()->find($id) : null;
    }

    private function effectiveBanquetId(): ?int
    {
        if ($this->user()?->isBanquetAdmin()) {
            return $this->user()->banquet_id ? (int) $this->user()->banquet_id : null;
        }

        $id = $this->input('banquet_id');

        return is_numeric($id) ? (int) $id : null;
    }
}
