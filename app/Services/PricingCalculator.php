<?php

namespace App\Services;

use App\Models\Banquet;
use App\Models\Package;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

class PricingCalculator
{
    /**
     * Quote a booking: (package.price_per_plate × guests) + (includes_hall ? 0 : banquet.hall_charge).
     *
     * @return array{package_rate: string, hall_charge: string, total_amount: string}
     */
    public function quote(Banquet $banquet, Package $package, int $guestCount): array
    {
        $packageRate = BigDecimal::of($package->price_per_plate)->toScale(2, RoundingMode::HALF_UP);
        $hallCharge = $package->includes_hall
            ? BigDecimal::zero()->toScale(2)
            : BigDecimal::of($banquet->hall_charge)->toScale(2, RoundingMode::HALF_UP);

        $total = $packageRate
            ->multipliedBy($guestCount)
            ->plus($hallCharge)
            ->toScale(2, RoundingMode::HALF_UP);

        return [
            'package_rate' => (string) $packageRate,
            'hall_charge' => (string) $hallCharge,
            'total_amount' => (string) $total,
        ];
    }
}
