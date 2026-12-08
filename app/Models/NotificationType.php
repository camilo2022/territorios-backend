<?php

namespace App\Models;

use App\Traits\SortableByRelation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Tipo de notificación (evento) y a quién le llega: usuarios, permisos, roles, rangos o asignaciones. Sin destinatarios = todos. */
class NotificationType extends Model
{
    use SortableByRelation;

    protected $fillable = ['key', 'name', 'description', 'active'];

    protected $casts = ['active' => 'boolean'];

    public function recipients(): HasMany
    {
        return $this->hasMany(NotificationTypeRecipient::class);
    }

    public function scopeSearch(Builder $query, ?string $search = null): Builder
    {
        $search = trim((string) $search);
        if ($search === '') return $query;

        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], preg_replace('/\s+/', ' ', $search)) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->orWhere('name', 'LIKE', $like)
                ->orWhere('description', 'LIKE', $like);
        });
    }

    public static function sortable_columns(): array
    {
        return [
            'id' => 'id',
            'name' => 'name',
            'active' => 'active',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
        ];
    }

    /** Destinatarios con el nombre legible de cada uno: [{type, id, label}] (los usan NotificationTypeResource y NotificationTypeCollection). */
    public function recipientsWithLabels(): array
    {
        $names = fn (string $kind, $ids) => match ($kind) {
            'user' => User::whereIn('id', $ids)->get()->pluck('name', 'id'),
            'permission' => Permission::whereIn('id', $ids)->pluck('title', 'id'),
            'role' => Role::whereIn('id', $ids)->pluck('title', 'id'),
            'rank' => \App\Models\Catalogs\Rank::whereIn('id', $ids)->pluck('name', 'id'),
            'assignment' => \App\Models\Catalogs\Assignment::whereIn('id', $ids)->pluck('name', 'id'),
        };

        $recipients = [];
        foreach ($this->recipients->groupBy('recipient_type') as $kind => $rows) {
            $labels = $names($kind, $rows->pluck('recipient_id'));
            foreach ($rows as $r) {
                $recipients[] = ['type' => $kind, 'id' => $r->recipient_id, 'label' => $labels[$r->recipient_id] ?? '#'.$r->recipient_id];
            }
        }

        return $recipients;
    }
}
