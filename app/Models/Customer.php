<?php

namespace App\Models;

use App\Notifications\CustomerResetPasswordNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Customer extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'full_name',
        'phone',
        'email',
        'address',
        'city',
        'nationality',
        'cin',
        'passport',
        'driving_license_number',
        'driving_license_issued_at',
        'driving_license_expires_at',
        'driving_license_scan_path',
        'driving_license_back_scan_path',
        'identity_document_scan_path',
        'identity_document_back_scan_path',
        'password',
        'is_active',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'driving_license_issued_at' => 'date',
            'driving_license_expires_at' => 'date',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new CustomerResetPasswordNotification($token));
    }
}
