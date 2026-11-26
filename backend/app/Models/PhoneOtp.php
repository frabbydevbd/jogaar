<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A one-time sign-in code — stored hashed, valid for a few minutes, a
 * limited number of attempts. See App\Services\PhoneAuthService.
 */
#[Fillable(['phone', 'purpose', 'code_hash', 'attempts', 'expires_at', 'consumed_at', 'ip'])]
class PhoneOtp extends Model
{
    public const PURPOSE_LOGIN = 'login';

    public const PURPOSE_LINK = 'link';

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }
}
