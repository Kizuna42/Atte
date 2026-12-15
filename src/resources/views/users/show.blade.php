@extends('layouts.app')
@section('title', '勤怠履歴')

@section('content')
    @if(auth()->user()->is_admin)
        <a class="back" href="{{ route('users.index') }}"><x-icon name="left" />社員一覧</a>
    @endif
    <div class="page-head">
        <h1>{{ $user->name }}さんの勤怠履歴</h1>
        <span>{{ $attendances->total() }}件</span>
    </div>
    <section class="panel list-panel" aria-label="新しい日付順の勤怠履歴">
        @include('partials.ledger', ['daily' => false])
    </section>
@endsection
