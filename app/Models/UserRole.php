<?php

namespace App\Models;

use App\Enums\UserRole as UserRoleEnum;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'en', 'fr', 'ar'])]
class UserRole extends Model
{
    public const ADMIN = UserRoleEnum::ADMIN->value;

    public const PATIENT = UserRoleEnum::PATIENT->value;

    public const PARTNER = UserRoleEnum::PARTNER->value;

    protected $primaryKey = 'code';

    protected $keyType = 'string';

    public $incrementing = false;

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'user_role_code', 'code');
    }
}
