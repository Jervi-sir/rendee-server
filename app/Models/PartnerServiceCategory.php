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
class PartnerServiceCategory extends Model
{
    protected $table = 'partner_service_categories';

    protected $primaryKey = 'code';

    protected $keyType = 'string';

    public $incrementing = false;

    public function partnerType(): BelongsTo
    {
        return $this->belongsTo(PartnerType::class, 'partner_type_code', 'code');
    }

    public function services(): HasMany
    {
        return $this->hasMany(PartnerService::class, 'partner_service_category_code', 'code');
    }
}
