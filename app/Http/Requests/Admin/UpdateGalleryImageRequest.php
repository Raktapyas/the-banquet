<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\ParsesListInput;
use App\Models\GalleryImage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGalleryImageRequest extends FormRequest
{
    use ParsesListInput;

    public function authorize(): bool
    {
        $galleryImage = $this->route('galleryImage');

        return $galleryImage instanceof GalleryImage
            && ($this->user()?->can('update', $galleryImage) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $galleryImage = $this->route('galleryImage');
        $galleryImageId = $galleryImage instanceof GalleryImage ? $galleryImage->getKey() : null;
        $banquetId = $galleryImage instanceof GalleryImage ? $galleryImage->banquet_id : null;

        return [
            'path' => [
                'nullable',
                'string',
                'max:2048',
                Rule::unique('gallery_images', 'path')
                    ->where(fn ($query) => $query->where('banquet_id', $banquetId))
                    ->ignore($galleryImageId),
            ],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
