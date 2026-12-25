<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

final class SlugGenerator
{
    /**
     * Generate a unique URL-safe slug for the given Eloquent model class.
     *
     * Falls back to `<fallbackPrefix>-<ulid>` when the name produces an empty ASCII slug (e.g. Thai-only names),
     * and checks soft-deleted rows when applicable so DB-level UNIQUE(slug) constraints are never violated.
     *
     * @param  class-string<Model>  $modelClass
     */
    public static function generate(
        string $modelClass,
        string $name,
        string $fallbackPrefix = 'item',
        ?int $ignoreId = null,
    ): string {
        $prefix = Str::slug($fallbackPrefix) ?: 'item';
        $base = substr(Str::slug(trim($name)), 0, 220);

        if ($base === '') {
            return "{$prefix}-".Str::lower((string) Str::ulid());
        }

        if (! self::exists($modelClass, $base, $ignoreId)) {
            return $base;
        }

        for ($suffix = 2; $suffix <= 50; $suffix++) {
            $candidate = "{$base}-{$suffix}";

            if (! self::exists($modelClass, $candidate, $ignoreId)) {
                return $candidate;
            }
        }

        return "{$base}-".Str::lower((string) Str::ulid());
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private static function exists(string $modelClass, string $slug, ?int $ignoreId): bool
    {
        $usesSoftDeletes = in_array(SoftDeletes::class, class_uses_recursive($modelClass), true);

        $query = $usesSoftDeletes
            ? $modelClass::withTrashed()
            : $modelClass::query();

        $query->where('slug', $slug);

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        return $query->exists();
    }
}
