<?php

namespace App\Http\Requests\Admin;

use App\Enums\TimeSlot;
use App\Models\Banquet;
use App\Models\BlockedDate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBlockedDateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        $banquet = $user->banquet_id ? Banquet::query()->find($user->banquet_id) : null;

        return $banquet !== null && $user->can('create', [BlockedDate::class, $banquet]);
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
            'date' => [
                'required',
                'date',
                'after_or_equal:today',
                Rule::unique('blocked_dates', 'date')->where(
                    fn ($query) => $query->where('banquet_id', $banquetId)->whereDate('date', $this->input('date')),
                ),
            ],
            'time_slot' => ['nullable', Rule::enum(TimeSlot::class)],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function effectiveBanquet(): Banquet
    {
        if ($this->user()?->isBanquetAdmin()) {
            return Banquet::query()->findOrFail($this->user()->banquet_id);
        }

        return Banquet::query()->findOrFail($this->validated('banquet_id'));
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
