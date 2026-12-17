<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const PUBLIC_ROLES = [
        'vendor',
        'customer',
        'relawan',
    ];

    public const ROLES = [
        ...self::PUBLIC_ROLES,
        'admin',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function vendorProfile(): HasOne
    {
        return $this->hasOne(VendorProfile::class);
    }

    public function paymentMethods(): HasMany
    {
        return $this->hasMany(PaymentMethod::class, 'vendor_id');
    }

    public function missingProfileFields(): array
    {
        $requiredFields = [
            'name' => 'Nama',
            'email' => 'Email',
        ];

        if (in_array($this->role, self::PUBLIC_ROLES, true)) {
            $requiredFields['phone_number'] = 'Nomor telepon';
        }

        $missing = [];

        foreach ($requiredFields as $field => $label) {
            if (blank($this->getAttribute($field))) {
                $missing[$field] = $label;
            }
        }

        if (! in_array($this->role, self::ROLES, true)) {
            $missing['role'] = 'Role akun valid';
        }

        if ($this->role === 'vendor') {
            $profile = $this->vendorProfile;

            foreach ([
                'vendor_name' => 'Nama usaha',
                'vendor_address' => 'Alamat usaha',
            ] as $field => $label) {
                if (blank($profile?->getAttribute($field))) {
                    $missing[$field] = $label;
                }
            }
        }

        return $missing;
    }

    public function isProfileComplete(): bool
    {
        return $this->missingProfileFields() === [];
    }

    public function foodListings(): HasMany
    {
        return $this->hasMany(FoodListing::class);
    }

    public function donationClaims(): HasMany
    {
        return $this->hasMany(DonationClaim::class);
    }
}
