<?php

namespace App\Traits;

use Illuminate\Http\Request;

trait HasPagination
{
    /**
     * Resolve a safe per_page value from the request.
     *
     * - Missing, non-numeric, zero, or negative values fall back to $default
     *   (previously, non-numeric input like "abc" was cast to 0 and then
     *   clamped up to 1, silently returning a single row per page instead
     *   of the intended default).
     * - Values above $max are clamped down to $max.
     */
    protected function perPage(Request $request, int $default = 15, int $max = 100): int
    {
        $value = $request->query('per_page');

        if (!is_numeric($value) || (int) $value < 1) {
            $value = $default;
        }

        return max(1, min((int) $value, $max));
    }
}
