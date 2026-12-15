<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attendance extends Model
{
    protected $fillable = ['work_date', 'start_time', 'end_time'];

    protected $casts = [
        'work_date' => 'immutable_date',
        'start_time' => 'immutable_datetime',
        'end_time' => 'immutable_datetime',
    ];

    public function setWorkDateAttribute($value): void
    {
        $this->attributes['work_date'] = CarbonImmutable::parse($value)->toDateString();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function breaktimes(): HasMany
    {
        return $this->hasMany(Breaktime::class)->chaperone()->orderBy('start_time')->orderBy('id');
    }

    public function scopeOnDay(Builder $query, CarbonImmutable $day): void
    {
        if ($query->getConnection()->getDriverName() === 'sqlite') {
            $query->whereDate('work_date', $day);
        } else {
            $query->where('work_date', $day->toDateString());
        }
    }

    public function getStateAttribute(): string
    {
        $previous = $this->start_time;
        if (!$previous->isSameDay($this->work_date)) {
            return 'invalid';
        }
        foreach ($this->breaktimes as $break) {
            if (!$previous || $break->start_time < $previous ||
                ($break->end_time && $break->end_time < $break->start_time)) {
                return 'invalid';
            }
            $previous = $break->end_time;
        }

        if ($this->end_time) {
            return $previous && $previous <= $this->end_time && $this->end_time->isSameDay($this->work_date)
                ? 'finished' : 'invalid';
        }

        return $previous ? 'working' : 'break';
    }

    private function breakSeconds(): int
    {
        return $this->breaktimes->sum(fn (Breaktime $break) => $break->end_time
            ? $break->end_time->timestamp - $break->start_time->timestamp : 0);
    }

    public function getTotalBreakTimeAttribute(): string
    {
        return $this->state === 'invalid' ? '-' : gmdate('H:i:s', $this->breakSeconds());
    }

    public function getWorkTimeAttribute(): string
    {
        if ($this->state !== 'finished') {
            return '-';
        }

        return gmdate('H:i:s', $this->end_time->timestamp - $this->start_time->timestamp - $this->breakSeconds());
    }
}
