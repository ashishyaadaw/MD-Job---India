<?php

namespace App\Casts;

use App\Support\Loc;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Stores a bilingual {"en","hi"} JSON object; unknown keys and non-string values
 * are dropped. Unicode is stored unescaped so Hindi text stays searchable with LIKE.
 *
 * @implements CastsAttributes<Loc, Loc|array|string|null>
 */
class AsLoc implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): Loc
    {
        if ($value === null || $value === '') {
            return new Loc([]);
        }
        $decoded = json_decode((string) $value, true);

        return Loc::make(is_array($decoded) ? $decoded : (string) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }
        $loc = Loc::make($value);
        if ($loc->isEmpty()) {
            // Empty translations are stored as NULL so "no value" compares equal across saves.
            return null;
        }

        return json_encode($loc->toArray(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
