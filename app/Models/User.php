<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Core\Audit\Models\AuditLog;
use App\Core\AuthRbac\Enums\InternalRole;
use App\Core\AuthRbac\Models\PasswordResetRequest;
use App\Core\Settings\Models\SchoolSetting;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'phone',
        'password',
        'is_active',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Normalize email to trimmed lowercase so SQLite and MySQL lookups stay consistent.
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => $value !== null ? mb_strtolower(trim($value)) : null,
        );
    }

    /**
     * Normalize empty usernames to null to prevent duplicate empty string violations on unique index.
     */
    protected function username(): Attribute
    {
        return Attribute::make(
            set: function (?string $value): ?string {
                if ($value === null) {
                    return null;
                }

                $trimmed = trim($value);

                return $trimmed === '' ? null : $trimmed;
            },
        );
    }

    public function primaryRole(): ?string
    {
        return $this->getRoleNames()->first();
    }

    /**
     * Find a user by email or username (NIP/NISN) with consistent case-insensitive matching across SQLite and MySQL.
     */
    public static function findByLoginIdentifier(string $identifier): ?self
    {
        $normalized = mb_strtolower(trim($identifier));

        if ($normalized === '') {
            return null;
        }

        return static::query()
            ->where('email', $normalized)
            ->orWhereRaw('LOWER(username) = ?', [$normalized])
            ->first();
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/u', trim(str_replace(',', ' ', $this->name))) ?: [];
        $letters = [];

        foreach ($words as $word) {
            $clean = preg_replace('/[^[:alnum:]]/u', '', $word) ?? '';

            if ($clean === '') {
                continue;
            }

            $letters[] = mb_strtoupper(mb_substr($clean, 0, 1));

            if (count($letters) === 2) {
                break;
            }
        }

        return $letters !== [] ? implode('', $letters) : 'U';
    }

    /**
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'user_id');
    }

    /**
     * @return HasMany<SchoolSetting, $this>
     */
    public function updatedSchoolSettings(): HasMany
    {
        return $this->hasMany(SchoolSetting::class, 'updated_by');
    }

    /**
     * @return HasMany<PasswordResetRequest, $this>
     */
    public function passwordResetRequests(): HasMany
    {
        return $this->hasMany(PasswordResetRequest::class, 'user_id');
    }

    /**
     * Build the standardized account summary payload shared across Core profile and admin views.
     *
     * @return array{
     *     id: int,
     *     name: string,
     *     username: string|null,
     *     email: string,
     *     phone: string|null,
     *     role: string|null,
     *     role_label: string,
     *     is_active: bool,
     *     initials: string,
     *     created_at: string|null,
     *     updated_at: string|null,
     * }
     */
    public function toAccountPayload(): array
    {
        $this->loadMissing('roles:id,name');
        $roleKey = $this->primaryRole();
        $roleEnum = $roleKey !== null ? InternalRole::tryFrom($roleKey) : null;
        $timezone = (string) config('app.timezone', 'Asia/Jakarta');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $roleKey,
            'role_label' => $roleEnum?->label() ?? 'Belum Ditugaskan',
            'is_active' => $this->is_active,
            'initials' => $this->initials(),
            'created_at' => $this->created_at?->timezone($timezone)->format('d M Y, H:i'),
            'updated_at' => $this->updated_at?->timezone($timezone)->format('d M Y, H:i'),
        ];
    }
}
