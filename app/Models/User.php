<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Traits\Filterable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Filterable, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'name_changed_at',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'name_changed_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'status' => UserStatus::class,
        ];
    }

    /**
     * The `name` handle is immutable except during a fixed two-day window at the
     * start of each year (Jan 1–2), and then only once per calendar year. The
     * initial name chosen at registration leaves `name_changed_at` null and is
     * not counted as a change.
     */
    public function canRenameNow(): bool
    {
        $now = now(); // config('app.timezone')

        $inWindow = $now->month === 1 && in_array($now->day, [1, 2], true);
        $alreadyRenamedThisYear = $this->name_changed_at?->year === $now->year;

        return $inWindow && ! $alreadyRenamedThisYear;
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    public function provider(): HasOne
    {
        return $this->hasOne(Provider::class);
    }

    public function coach(): HasOne
    {
        return $this->hasOne(Coach::class);
    }

    public function appointmentsAsStudent(): HasMany
    {
        return $this->hasMany(Appointment::class, 'student_id');
    }

    public function appointmentsAsCanceller(): HasMany
    {
        return $this->hasMany(Appointment::class, 'cancelled_by');
    }

    public function solvedQuestions(): HasMany
    {
        return $this->hasMany(UserSolvedQuestion::class);
    }

    public function providerApplications(): HasMany
    {
        return $this->hasMany(ProviderApplication::class);
    }

    public function coachApplications(): HasMany
    {
        return $this->hasMany(CoachApplication::class);
    }

    public function createdQuestions(): HasMany
    {
        return $this->hasMany(Question::class, 'created_by');
    }

    public function isRegular(): bool
    {
        return $this->role === UserRole::User;
    }

    public function isProvider(): bool
    {
        return $this->role === UserRole::Provider;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /**
     * Coach is an additive capability (a coaches row), independent of the
     * single-valued role column. A user can be a coach while remaining a
     * regular user or a provider.
     */
    public function isCoach(): bool
    {
        return $this->relationLoaded('coach')
            ? $this->coach !== null
            : $this->coach()->exists();
    }

    public function canAuthorQuestions(): bool
    {
        return $this->isAdmin() || $this->isCoach();
    }
}
