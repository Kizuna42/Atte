<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Breaktime extends Model
{
    protected $fillable = ['start_time', 'end_time'];

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    // TIME columns carry no date. Always use the shift's date, even when viewed later.
    private function clock(): Attribute
    {
        return Attribute::make(
            get: fn (?string $time): ?CarbonImmutable => $time === null ? null
                : $this->attendance->work_date->setTimeFromTimeString(substr($time, -8)),
            set: fn ($time) => $time instanceof DateTimeInterface ? $time->format('H:i:s') : $time,
        );
    }

    protected function startTime(): Attribute
    {
        return $this->clock();
    }

    protected function endTime(): Attribute
    {
        return $this->clock();
    }
}
