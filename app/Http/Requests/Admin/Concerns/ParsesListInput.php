<?php

namespace App\Http\Requests\Admin\Concerns;

trait ParsesListInput
{
    /**
     * Parse newline- or comma-separated textarea input into a clean list.
     *
     * @return list<string>
     */
    protected function parseLines(?string $value): array
    {
        if ($value === null || trim($value) === '') {
            return [];
        }

        $items = preg_split('/[\r\n,]+/', $value) ?: [];

        $cleaned = array_map(static fn (string $item): string => trim($item), $items);

        return array_values(array_unique(array_filter($cleaned, static fn (string $item): bool => $item !== '')));
    }
}
