@extends('layouts.app')
@section('title', 'しばらくお待ちください')

@section('content')
    <section class="panel auth-panel">
        <h1>しばらくお待ちください</h1>
        <p>短時間に操作が集中しました。1分ほど待ってからもう一度お試しください。</p>
        <p class="switch-form">
            @if(request()->is('register'))
                <a href="{{ route('register') }}">会員登録に戻る</a>
            @else
                <a href="{{ route('login') }}">ログインに戻る</a>
            @endif
        </p>
    </section>
@endsection
