<?php

namespace App\Rules;

use App\Support\Geo;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Valida que el valor sea una geometría GeoJSON (o un Feature con ella) de los tipos permitidos. */
class GeoJson implements ValidationRule
{
    public function __construct(private array $types = Geo::TYPES)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($error = Geo::validate(Geo::normalize($value), $this->types)) {
            $fail("El campo :attribute $error");
        }
    }
}
