<?php

namespace App\Http\Controllers;

use App\Services\TimeClock;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request, TimeClock $clock): View
    {
        $user = $request->user();
        $now = CarbonImmutable::now();
        $attendance = $clock->today($user, $now);
        $state = $attendance?->state ?? 'idle';

        return view('home', [
            'now' => $now,
            'attendance' => $attendance,
            'state' => $state,
            'canStart' => $clock->allows($state, 'attendance.start'),
            'canEnd' => $clock->allows($state, 'attendance.end'),
            'canBreakStart' => $clock->allows($state, 'break.start'),
            'canBreakEnd' => $clock->allows($state, 'break.end'),
            'hasUnclosedPrevious' => $user->attendances()
                ->where('work_date', '<', $now->toDateString())->whereNull('end_time')->exists(),
        ]);
    }
}
