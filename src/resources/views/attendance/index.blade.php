@extends('layouts.app')
@section('title', '日別勤怠')

@section('content')
    <div class="page-head">
        <h1>日別勤怠</h1>
        <span>{{ auth()->user()->is_admin ? '全社員' : auth()->user()->name }}</span>
    </div>
    <section class="panel list-panel" aria-label="日別の記録">
        <div class="date-tools">
            <nav aria-label="表示日の選択" class="date-navigation">
                <a class="icon-link" aria-label="前日" href="{{ route('attendance.index', ['date' => $prevDate]) }}"><x-icon name="left" /></a>
                <time datetime="{{ $date }}">{{ $currentDate }}</time>
                <a class="icon-link" aria-label="翌日" href="{{ route('attendance.index', ['date' => $nextDate]) }}"><x-icon name="right" /></a>
            </nav>
            <form class="date-form" action="{{ route('attendance.index') }}" method="get">
                <label for="date" class="sr-only">日付を指定</label>
                <input type="date" name="date" id="date" required value="{{ $date }}" min="1000-01-01" max="9999-12-31" @error('date') aria-invalid="true" aria-describedby="date-error" @enderror>
                <button class="button secondary">表示</button>
                <a href="{{ route('attendance.index') }}">今日</a>
            </form>
        </div>
        @error('date')<p id="date-error" role="alert" class="field-error">{{ $message }}</p>@enderror
        @include('partials.ledger', ['daily' => true])
    </section>
@endsection
