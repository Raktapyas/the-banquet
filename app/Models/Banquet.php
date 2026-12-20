<?php

namespace App\Models;

use App\Enums\BanquetStatus;
use App\Enums\District;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Banquet extends Model
{
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'area',
        'district',
        'capacity',
        'price_range',
        'hall_charge',
        'phone',
        'latitude',
        'longitude',
        'map_url',
        'place_id',
        'status',
        'description',
        'amenities',
        'cover_image',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'district' => District::class,
            'status' => BanquetStatus::class,
            'capacity' => 'integer',
            'hall_charge' => 'decimal:2',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'amenities' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function packages(): HasMany
    {
        return $this->hasMany(Package::class);
    }

    public function activePackages(): HasMany
    {
        return $this->packages()
            ->where('is_active', true)
            ->orderBy('sort_order');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function bookingSlots(): HasMany
    {
        return $this->hasMany(BookingSlot::class);
    }

    public function blockedDates(): HasMany
    {
        return $this->hasMany(BlockedDate::class);
    }

    public function galleryImages(): HasMany
    {
        return $this->hasMany(GalleryImage::class);
    }

    public function activeGalleryImages(): HasMany
    {
        return $this->galleryImages()
            ->where('is_active', true)
            ->orderBy('sort_order');
    }

    public function admin(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', BanquetStatus::Approved);
    }

    public function scopeInDistrict(Builder $query, District $district): Builder
    {
        return $query->where('district', $district);
    }

    public function isApproved(): bool
    {
        return $this->status === BanquetStatus::Approved;
    }

    public function coverImageUrl(): ?string
    {
        if (! $this->cover_image) {
            return null;
        }

        return str_starts_with($this->cover_image, 'http://') || str_starts_with($this->cover_image, 'https://')
            ? $this->cover_image
            : asset($this->cover_image);
    }
}
