<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Color en formato #RRGGBB (el input de color de la app siempre lo manda así). */
class HexColor implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
            $fail('El color debe tener el formato #RRGGBB (por ejemplo #1857B6).');
        }
    }
}
