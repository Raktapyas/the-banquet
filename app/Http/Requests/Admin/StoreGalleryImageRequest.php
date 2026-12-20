<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\ParsesListInput;
use App\Models\Banquet;
use App\Models\GalleryImage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGalleryImageRequest extends FormRequest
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

        return $banquet !== null && $user->can('create', [GalleryImage::class, $banquet]);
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
            'path' => [
                'nullable',
                'required_without:image',
                'string',
                'max:2048',
                Rule::unique('gallery_images', 'path')->where(fn ($query) => $query->where('banquet_id', $banquetId)),
            ],
            'image' => ['nullable', 'required_without:path', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function effectiveBanquet(): Banquet
    {
        if ($this->user()?->isBanquetAdmin()) {
            return Banquet::query()->findOrFail($this->user()->banquet_id);
        }

        return Banquet::query()->findOrFail($this->validated('banquet_id'));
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
