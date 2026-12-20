@extends('layouts.app')
@section('title', '社員別勤怠')

@section('content')
    <div class="page-head">
        <h1>社員別勤怠</h1>
        <span>{{ $users->total() }}名</span>
    </div>
    <section class="panel list-panel" aria-label="社員一覧">
        <ul class="employees">
            @foreach($users as $user)
                <li>
                    <a href="{{ route('users.show', $user) }}">
                        <span class="initial" aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>
                        <strong>{{ $user->name }}</strong>
                        <span>{{ $user->attendances_count }}件</span>
                        <x-icon name="right" />
                    </a>
                </li>
            @endforeach
        </ul>
        @if($users->isEmpty())<p class="empty-list">このページに社員はいません。</p>@endif
        @include('partials.pager', ['rows' => $users])
    </section>
@endsection
