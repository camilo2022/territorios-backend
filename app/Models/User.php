<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements Auditable
{
    use Auditing, HasApiTokens, HasRoles, SoftDeletes;

    protected $guard_name = 'api';

    protected $fillable = ['name', 'username', 'email', 'phone', 'password', 'active'];

    protected $auditInclude = ['name', 'username', 'email', 'phone', 'password', 'active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'active' => 'boolean', 'notifications_read_at' => 'datetime:Y-m-d H:i:s'];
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
}
