<?php

namespace App\Models;

use App\Traits\SortableByRelation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements Auditable
{
    use Auditing, HasApiTokens, HasRoles, SoftDeletes, SortableByRelation;

    protected $guard_name = 'api';

    protected $fillable = ['person_id', 'username', 'password', 'active'];

    protected $with = ['person'];

    protected $appends = ['name', 'email'];

    protected $auditInclude = ['person_id', 'username', 'password', 'active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'active' => 'boolean'];
    }

    public function person(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        // Sin el filtro por congregación: ese filtro consulta al usuario autenticado y, al autenticar con el token,
        // cargar la persona del usuario lo volvía a invocar (bucle infinito).
        return $this->belongsTo(Person::class)->withoutGlobalScopes();
    }

    /** Nombre y correo salen de la persona (el usuario solo guarda el acceso). */
    public function getNameAttribute(): string
    {
        return $this->person?->full_name ?: $this->username;
    }

    public function getEmailAttribute(): ?string
    {
        return $this->person?->email;
    }

    /** Congregaciones asociadas (sin ninguna = administración global). */
    public function congregations(): \Illuminate\Database\Eloquent\Relations\MorphToMany
    {
        return $this->morphToMany(Congregation::class, 'model', 'model_has_congregations')->using(ModelHasCongregation::class)->withPivot('partial')->withTimestamps()->orderBy('congregations.name');
    }

    public function transformAudit(array $data): array
    {
        foreach (['old_values', 'new_values'] as $side) {
            if (isset($data[$side]['password'])) {
                $data[$side]['password'] = 'Cambiada';
            }
        }

        return $data;
    }

    public function scopeSearch(Builder $query, ?string $search = null): Builder
    {
        $search = trim((string) $search);
        if ($search === '') return $query;

        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], preg_replace('/\s+/', ' ', $search)) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->orWhere('username', 'LIKE', $like)
                ->orWhereHas('person', function (Builder $p) use ($like) {
                    $p->where('first_name', 'LIKE', $like)
                        ->orWhere('last_name', 'LIKE', $like)
                        ->orWhere('email', 'LIKE', $like)
                        ->orWhere('phone', 'LIKE', $like);
                });
        });
    }

    public static function sortable_columns(): array
    {
        return [
            'id' => 'id',
            'username' => 'username',
            'active' => 'active',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
            'deleted_at' => 'deleted_at',
        ];
    }
}
