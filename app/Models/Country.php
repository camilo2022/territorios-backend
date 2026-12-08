<?php

namespace App\Models;

use App\Traits\SortableByRelation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;

class Country extends Model implements Auditable
{
    use Auditing, SoftDeletes, SortableByRelation;

    protected $fillable = ['name', 'iso3', 'iso2', 'numeric_code', 'phone_code', 'currency', 'currency_name', 'currency_symbol', 'tld', 'native', 'nationality', 'latitude', 'longitude', 'emoji', 'emoji_u'];

    protected $auditInclude = ['name', 'iso2', 'iso3', 'phone_code', 'currency'];

    protected $casts = ['latitude' => 'float', 'longitude' => 'float'];

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function scopeSearch(Builder $query, ?string $search = null): Builder
    {
        $search = trim((string) $search);
        if ($search === '') return $query;

        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], preg_replace('/\s+/', ' ', $search)) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where(function (Builder $sq) use ($like) {
                $sq->orWhere('name', 'LIKE', $like);
                $sq->orWhere('iso2', 'LIKE', $like);
            });
        });
    }

    public static function sortable_columns(): array
    {
        return [
            'id' => 'id',
            'name' => 'name',
            'iso2' => 'iso2',
            'iso3' => 'iso3',
            'phone_code' => 'phone_code',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
            'deleted_at' => 'deleted_at',
        ];
    }
}
