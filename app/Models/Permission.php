<?php

namespace App\Models;

use App\Traits\SortableByRelation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasOne;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;
use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission implements Auditable
{
    use Auditing, SortableByRelation;

    protected $fillable = ['name', 'guard_name', 'title', 'description'];

    protected $auditInclude = ['name', 'title', 'description'];

    protected $hidden = ['guard_name'];

    protected static function booted()
    {
        static::creating(fn ($m) => $m->guard_name = 'api');
    }

    public function submodule(): HasOne
    {
        return $this->hasOne(Submodule::class);
    }

    public function scopeSearch(Builder $query, ?string $search = null): Builder
    {
        $search = trim((string) $search);
        if ($search === '') return $query;

        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], preg_replace('/\s+/', ' ', $search)) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->orWhere('name', 'LIKE', $like)
                ->orWhere('title', 'LIKE', $like)
                ->orWhere('description', 'LIKE', $like);
        });
    }

    public static function sortable_columns(): array
    {
        return [
            'id' => 'id',
            'name' => 'name',
            'title' => 'title',
            'description' => 'description',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
        ];
    }
}
