<?php

namespace App\Casts;

use App\Support\Loc;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * A JSON list of bilingual strings, e.g. agency services or centre services.
 *
 * @implements CastsAttributes<array<int,Loc>, array>
 */
class AsLocList implements CastsAttributes
{
    /** @return array<int,Loc> */
    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        $decoded = $value ? json_decode((string) $value, true) : [];
        if (! is_array($decoded)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn ($item) => Loc::make(is_array($item) || is_string($item) ? $item : null),
            $decoded
        ), fn (Loc $l) => ! $l->isEmpty()));
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        $items = [];
        foreach ((array) $value as $item) {
            $loc = Loc::make(is_array($item) || is_string($item) || $item instanceof Loc ? $item : null);
            if (! $loc->isEmpty()) {
                $items[] = $loc->toArray();
            }
        }

        return json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
