<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class TimeClock
{
    private const ALLOWED = [
        'idle' => ['attendance.start'],
        'working' => ['break.start', 'attendance.end'],
        'break' => ['break.end'],
        'finished' => [],
        'invalid' => [],
    ];

    public function today(User $user, CarbonImmutable $now): ?Attendance
    {
        return $user->attendances()->onDay($now)->with('breaktimes')->first();
    }

    public function allows(string $state, string $action): bool
    {
        return in_array($action, self::ALLOWED[$state], true);
    }

    public function punch(User $user, string $action): array
    {
        return DB::transaction(function () use ($user, $action) {
            // A user row exists even before the first punch. Serialize all four operations on it.
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $now = CarbonImmutable::now()->startOfSecond();
            $attendance = $this->today($user, $now);
            $state = $attendance?->state ?? 'idle';

            if (!$this->allows($state, $action)) {
                return ['error' => match ($state) {
                    'idle' => '本日の勤務が開始されていません。',
                    'working' => $action === 'break.end' ? '休憩中ではありません。' : 'すでに勤務中です。',
                    'break' => '休憩中です。先に休憩を終了してください。',
                    'finished' => '本日の勤務はすでに終了しています。',
                    'invalid' => '勤怠記録に矛盾があります。管理者にご相談ください。',
                }];
            }

            $last = $attendance?->breaktimes->last();
            if (($last?->end_time ?? $last?->start_time ?? $attendance?->start_time) > $now) {
                return ['error' => '直前の打刻より早い時刻です。管理者にご相談ください。'];
            }

            switch ($action) {
                case 'attendance.start':
                    $user->attendances()->create(['work_date' => $now, 'start_time' => $now]);
                    return ['success' => '勤務を開始しました。'];
                case 'attendance.end':
                    $attendance->update(['end_time' => $now]);
                    return ['success' => '勤務を終了しました。'];
                case 'break.start':
                    $attendance->breaktimes()->create(['start_time' => $now]);
                    return ['success' => '休憩を開始しました。'];
                case 'break.end':
                    $last->update(['end_time' => $now]);
                    return ['success' => '休憩を終了しました。'];
            }
        }, attempts: 3);
    }
}
