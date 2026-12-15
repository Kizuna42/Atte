@extends('layouts.app')
@section('title', '打刻')

@section('content')
    @if($hasUnclosedPrevious)
        <p class="notice warning">
            過去の勤務に退勤の記録がありません。
            <a href="{{ route('users.show', auth()->user()) }}">履歴を確認</a>
        </p>
    @endif
    <h1 class="sr-only">打刻</h1>
    <div class="panel clock-panel">
        <section class="clock-side" aria-label="本日の打刻">
            <h2>{{ $now->isoFormat('YYYY年M月D日（ddd）') }}</h2>
            <div class="dial">
                <svg class="dial-ticks" aria-hidden="true" viewBox="0 0 300 300">
                    @for($i = 0; $i < 60; $i++)
                        <path transform="rotate({{ 6 * $i }} 150 150)" d="M150 8v{{ $i % 5 === 0 ? 12 : 5 }}" />
                    @endfor
                    <circle id="second-hand" transform="rotate({{ 6 * $now->second }} 150 150)" cx="150" cy="10" r="5" />
                </svg>
                <x-status :state="$state" />
                <time id="clock" data-epoch="{{ $now->getTimestampMs() }}" datetime="{{ $now->toIso8601String() }}">
                    <span>{{ $now->format('H:i') }}</span><small>{{ $now->format('s') }}</small>
                </time>
                <span class="zone">日本時間</span>
            </div>
            <div class="actions">
                @if($canStart)
                    <x-punch route="attendance.start" icon="start" label="勤務開始" />
                @elseif($canBreakEnd)
                    <x-punch route="break.end" icon="start" label="休憩終了" />
                @elseif($canBreakStart && $canEnd)
                    <x-punch route="break.start" icon="coffee" label="休憩開始" />
                    <x-punch route="attendance.end" icon="stop" label="勤務終了" secondary />
                @elseif($state === 'finished')
                    <p class="done"><x-icon name="check" />本日の勤務は終了しました</p>
                @else
                    <p class="field-error">勤怠記録に矛盾があります。管理者にご相談ください。</p>
                @endif
            </div>
        </section>
        <section class="record-side">
            <div class="section-head">
                <h2>今日の記録</h2>
                <a href="{{ route('users.show', auth()->user()) }}">履歴を見る<x-icon name="right" /></a>
            </div>
            @if($attendance)
                @php
                    $events = [['勤務開始', $attendance->start_time]];
                    foreach ($attendance->breaktimes as $break) {
                        $events[] = ['休憩開始', $break->start_time];
                        if ($break->end_time) {
                            $events[] = ['休憩終了', $break->end_time];
                        }
                    }
                    if ($attendance->end_time) {
                        $events[] = ['勤務終了', $attendance->end_time];
                    }
                @endphp
                <ol class="timeline" aria-label="新しい打刻順">
                    @foreach(array_reverse($events) as [$label, $at])
                        <li>
                            <span>{{ $label }}</span>
                            <time datetime="{{ $at->toIso8601String() }}">{{ $at->format('H:i:s') }}</time>
                        </li>
                    @endforeach
                </ol>
                <dl class="totals">
                    <div>
                        <dt>休憩合計（終了分）</dt>
                        <dd>{{ $attendance->total_break_time }}</dd>
                    </div>
                    <div>
                        <dt>実働時間</dt>
                        <dd>{{ $state === 'finished' ? $attendance->work_time : ($state === 'invalid' ? '要確認' : '退勤後に確定') }}</dd>
                    </div>
                </dl>
            @else
                <div class="empty-today">
                    <svg aria-hidden="true" viewBox="0 0 104 88" width="104" height="88" fill="none">
                        <path d="M12 78h80" stroke="#c9d9f4" stroke-width="2"/>
                        <rect x="21" y="10" width="52" height="68" rx="6" fill="#f2f6ff" stroke="#97afe0" stroke-width="2"/>
                        <rect x="35" y="6" width="24" height="9" rx="3" fill="white" stroke="#97afe0" stroke-width="2"/>
                        <path d="M32 29h28M32 40h20M32 51h11" stroke="#97afe0" stroke-width="3" stroke-linecap="round"/>
                        <circle cx="70" cy="57" r="20" fill="#fff" stroke="#214ecb" stroke-width="2.5"/>
                        <path d="M70 45v12l7 4" stroke="#214ecb" stroke-width="3" stroke-linecap="round"/>
                    </svg>
                    <p>まだ打刻はありません</p>
                    <small>勤務を開始すると、ここに時刻が表示されます。</small>
                </div>
            @endif
        </section>
    </div>
@endsection
