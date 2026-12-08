<?php

namespace App\Models\Concerns;

use App\Models\Item;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Valor de un catálogo guardado en `subitems` (como PersonType/DocumentType de kanri): cada modelo declara su
 * ITEM_NAME; el scope global filtra por ese catálogo y al crear se asigna solo el item_id.
 */
trait IsCatalog
{
    public static function catalogItemId(): int
    {
        return (int) Item::where('name', static::ITEM_NAME)->value('id');
    }

    protected static function bootIsCatalog(): void
    {
        static::addGlobalScope('item', fn (Builder $q) => $q->whereIn('subitems.item_id', Item::select('id')->where('name', static::ITEM_NAME)));
        static::creating(fn ($m) => $m->item_id = static::catalogItemId());
    }

    public function initializeIsCatalog(): void
    {
        $this->table = 'subitems';
        $this->fillable = ['name', 'description', 'settings'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
