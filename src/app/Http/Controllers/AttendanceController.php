<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Services\TimeClock;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        // Legacy pagination sent Y/m/d in the query string.
        if (is_string($request->date) && preg_match('~^\d{4}/\d{2}/\d{2}$~D', $request->date)) {
            $request->merge(['date' => str_replace('/', '-', $request->date)]);
        }
        $validator = Validator::make($request->query(), [
            'date' => ['sometimes', 'required', 'string', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-31'],
        ], ['date.*' => '有効な日付を選択してください。']);

        if ($validator->fails()) {
            return redirect()->route('attendance.index')->withErrors($validator);
        }
        $day = CarbonImmutable::parse($validator->validated()['date'] ?? 'today');
        $attendances = Attendance::with(['user', 'breaktimes'])
            ->whereIn('user_id', $request->user()->visibleUsers()->select('id'))
            ->onDay($day)
            ->orderBy('start_time')->orderBy('id')
            ->paginate(5)->appends(['date' => $day->toDateString()]);

        return view('attendance.index', [
            'attendances' => $attendances,
            'date' => $day->toDateString(),
            'currentDate' => $day->format('Y/m/d'),
            'prevDate' => $day->subDay()->toDateString(),
            'nextDate' => $day->addDay()->toDateString(),
        ]);
    }

    public function punch(Request $request, TimeClock $clock): RedirectResponse
    {
        return redirect()->route('home')->with($clock->punch($request->user(), $request->route()->getName()));
    }
}
