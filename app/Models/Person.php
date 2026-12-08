<?php

namespace App\Models;

use App\Models\Catalogs\Assignment;
use App\Models\Catalogs\DocumentType;
use App\Models\Catalogs\Gender;
use App\Models\Catalogs\Kinship;
use App\Models\Catalogs\MaritalStatus;
use App\Models\Catalogs\PersonType;
use App\Models\Catalogs\Rank;
use App\Models\Concerns\BelongsToCongregation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\SortableByRelation;
use Illuminate\Database\Eloquent\Builder;
use OwenIt\Auditing\Auditable as Auditing;
use OwenIt\Auditing\Contracts\Auditable;

/** Persona (publicador) de UNA congregación. El usuario es otra cosa: solo apunta a su persona. */
class Person extends Model implements Auditable
{
    use Auditing, BelongsToCongregation, SoftDeletes;
    use SortableByRelation;

    protected $table = 'people';

    public const FIELDS = [
        'congregation_id', 'person_type_id', 'document_type_id', 'document', 'first_name', 'middle_name', 'last_name', 'second_last_name',
        'gender_id', 'marital_status_id', 'rank_id', 'birth_date', 'baptism_date', 'email', 'dialing_country_id', 'phone', 'nationality_id',
        'birth_location_type', 'birth_location_id', 'residence_location_type', 'residence_location_id', 'residence_neighborhood_id',
        'address', 'latitude', 'longitude',
    ];

    protected $fillable = self::FIELDS;

    protected $auditInclude = self::FIELDS;

    protected $appends = ['full_name', 'phone_code'];

    protected $casts = ['birth_date' => 'date:Y-m-d', 'baptism_date' => 'date:Y-m-d'];

    public function getFullNameAttribute(): string
    {
        return trim(implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name, $this->second_last_name])));
    }

    /** Código telefónico tomado del país del número (+57). */
    public function getPhoneCodeAttribute(): ?string
    {
        return $this->dialingCountry?->phone_code;
    }

    public function congregation(): BelongsTo
    {
        return $this->belongsTo(Congregation::class);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function personType(): BelongsTo
    {
        return $this->belongsTo(PersonType::class);
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function gender(): BelongsTo
    {
        return $this->belongsTo(Gender::class);
    }

    public function maritalStatus(): BelongsTo
    {
        return $this->belongsTo(MaritalStatus::class);
    }

    public function rank(): BelongsTo
    {
        return $this->belongsTo(Rank::class);
    }

    public function dialingCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'dialing_country_id');
    }

    public function nationality(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'nationality_id');
    }

    public function birthLocation(): MorphTo
    {
        return $this->morphTo();
    }

    public function residenceLocation(): MorphTo
    {
        return $this->morphTo();
    }

    public function residenceNeighborhood(): BelongsTo
    {
        return $this->belongsTo(Neighborhood::class, 'residence_neighborhood_id');
    }

    /** Asignaciones (sonido, llaves…): muchos a muchos por model_has_subitems; son independientes del rango. */
    public function assignments(): MorphToMany
    {
        return $this->morphToMany(Assignment::class, 'model', 'model_has_subitems', 'model_id', 'subitem_id');
    }

    /** Grupo al que pertenece (uno solo), por model_has_people. */
    public function groups(): MorphToMany
    {
        return $this->morphedByMany(Group::class, 'model', 'model_has_people', 'person_id', 'model_id');
    }

    /** Familiares que tiene a cargo (esta persona es el cabeza). */
    public function relatives(): MorphToMany
    {
        return $this->morphedByMany(Person::class, 'model', 'model_has_people', 'model_id', 'person_id')->withPivot('kinship_id');
    }

    public function scopeSearch(Builder $query, ?string $search = null): Builder
    {
        $search = trim((string) $search);
        if ($search === '') return $query;

        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], preg_replace('/\s+/', ' ', $search)) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where(function (Builder $sq) use ($like) {
                                $sq->orWhere('first_name', 'LIKE', $like);
                $sq->orWhere('middle_name', 'LIKE', $like);
                $sq->orWhere('last_name', 'LIKE', $like);
                $sq->orWhere('second_last_name', 'LIKE', $like);
                $sq->orWhere('document', 'LIKE', $like);
                $sq->orWhere('email', 'LIKE', $like);
                $sq->orWhere('phone', 'LIKE', $like);
            });
        });
    }

    public static function sortable_columns(): array
    {
        return [
            'id' => 'id',
            'first_name' => 'first_name',
            'last_name' => 'last_name',
            'birth_date' => 'birth_date',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
            'deleted_at' => 'deleted_at',
        ];
    }
}
