@props(['state'])
@php
    $labels = [
        'idle' => '未出勤',
        'working' => '勤務中',
        'break' => '休憩中',
        'finished' => '退勤済み',
        'invalid' => '要確認',
        'unclosed' => '未退勤',
    ];
@endphp
<span class="state state-{{ $state }}">{{ $labels[$state] }}</span>
