<?php

namespace App\Rules;

use App\Models\Block;
use App\Models\Congregation;
use App\Models\Territory;
use App\Services\TerritoryBlocks;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Manzanas con las que se arma un territorio: de 1 a 5, existentes, asignadas a la congregación del territorio,
 * que no estén en otro territorio y contiguas entre sí. Se usa en los FormRequest de territorios y, como red de
 * seguridad, en TerritoryBlocks::sync.
 */
class AssignableBlocks implements ValidationRule
{
    public function __construct(private ?int $congregationId, private ?int $territoryId = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($message = self::problem($this->congregationId, $this->territoryId, (array) $value)) {
            $fail($message);
        }
    }

    /** El primer problema encontrado (mensaje para la persona) o null si las manzanas sirven. */
    public static function problem(?int $congregationId, ?int $territoryId, array $ids): ?string
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $max = TerritoryBlocks::MAX_BLOCKS;
        if (count($ids) < 1 || count($ids) > $max) {
            return "Un territorio se arma con 1 a $max manzanas (escogiste ".count($ids).').';
        }
        $blocks = Block::withoutGlobalScopes()->whereNull('deleted_at')->whereIn('id', $ids)->get();
        if ($blocks->count() !== count($ids)) {
            return 'Alguna de las manzanas no existe.';
        }
        $foreign = $blocks->filter(fn ($b) => (int) $b->congregation_id !== (int) $congregationId);
        if ($foreign->isNotEmpty()) {
            $owners = Congregation::whereIn('id', $foreign->pluck('congregation_id')->filter())->pluck('name', 'id');
            $list = $foreign->map(fn ($b) => $b->code.($b->congregation_id ? " (es de la congregación {$owners[$b->congregation_id]})" : ' (libre: asígnala primero a la congregación)'))->implode(', ');

            return "Estas manzanas no están asignadas a la congregación: $list.";
        }
        $taken = $blocks->filter(fn ($b) => $b->territory_id && (int) $b->territory_id !== (int) $territoryId);
        if ($taken->isNotEmpty()) {
            $names = Territory::withoutGlobalScopes()->whereIn('id', $taken->pluck('territory_id'))->pluck('number', 'id');

            return 'Estas manzanas ya pertenecen a otro territorio: '.$taken->map(fn ($b) => "{$b->code} (ya está en {$names[$b->territory_id]})")->implode(', ').'.';
        }
        if (! TerritoryBlocks::contiguous($blocks)) {
            return 'Las manzanas de un territorio deben ser contiguas (una al lado de la otra).';
        }

        return null;
    }
}
