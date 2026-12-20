<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;

    protected $fillable = ['name', 'email', 'password'];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = ['is_admin' => 'boolean'];

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function visibleUsers(): Builder
    {
        return self::query()->unless($this->is_admin, fn (Builder $query) => $query->whereKey($this->id));
    }
}
