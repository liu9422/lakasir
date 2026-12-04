<?php

namespace App\Constants;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use ReflectionClass;

abstract class Constant
{
    public static function all(): Collection
    {
        return collect(static::getValues())
            ->mapWithKeys(fn (string $value, string $key): array => [
                $value => __(Str::title(str_replace('_', ' ', $key))),
            ]);
    }

    public static function getTitle(string $name): string
    {
        $constants = static::all()->toArray();

        return $constants[$name];
    }

    public static function getValues(): array
    {
        return (new ReflectionClass(static::class))->getConstants();
    }
}
