<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code',
    'partner_type_code',
    'en',
    'fr',
    'ar',
])]
class PartnerSpeciality extends Model
{
    protected $table = 'partner_specialities';

    protected $primaryKey = 'code';

    protected $keyType = 'string';

    public $incrementing = false;

    public function partnerType(): BelongsTo
    {
        return $this->belongsTo(PartnerType::class, 'partner_type_code', 'code');
    }

    public function partners(): HasMany
    {
        return $this->hasMany(Partner::class, 'partner_speciality_code', 'code');
    }
}
