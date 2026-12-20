<?php

namespace App\Http\Requests\Public;

use App\Enums\SlotOption;
use App\Models\Banquet;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $banquet = $this->route('banquet');

        if (! $banquet instanceof Banquet || ! $banquet->isApproved()) {
            abort(404);
        }

        $this->merge([
            'customer_name' => is_string($this->input('customer_name')) ? trim($this->input('customer_name')) : $this->input('customer_name'),
            'customer_phone' => is_string($this->input('customer_phone')) ? trim($this->input('customer_phone')) : $this->input('customer_phone'),
            'customer_email' => blank($this->input('customer_email')) ? null : trim((string) $this->input('customer_email')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Banquet $banquet */
        $banquet = $this->route('banquet');

        return [
            'package_id' => [
                'required',
                'integer',
                Rule::exists('packages', 'id')->where(function ($query) use ($banquet): void {
                    $query->where('banquet_id', $banquet->getKey())
                        ->where('is_active', true)
                        ->whereNull('deleted_at');
                }),
            ],
            'event_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
                'before_or_equal:'.Carbon::today()->addYears(2)->toDateString(),
            ],
            'slot' => ['required', Rule::enum(SlotOption::class)],
            'guest_count' => ['required', 'integer', 'min:1', 'max:'.$banquet->capacity],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:30', 'regex:/^(?=(?:\D*\d){7})[0-9+()\-\s]+$/'],
            'customer_email' => ['nullable', 'email', 'max:190'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_phone.regex' => 'Enter a valid phone number with at least 7 digits.',
            'package_id.exists' => 'Choose an active package for this venue.',
        ];
    }
}
