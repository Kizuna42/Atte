@extends('layouts.app')
@section('title', 'ログイン')

@section('content')
    <section class="panel auth-panel">
        <h1>ログイン</h1>
        <form method="post" action="{{ route('login') }}">
            @csrf
            <x-field name="email" type="email" label="メールアドレス" autocomplete="username" />
            <x-field name="password" type="password" label="パスワード" autocomplete="current-password" />
            <button class="button main-action">ログイン</button>
        </form>
        <p class="switch-form">初めての方は<a href="{{ route('register') }}">会員登録</a></p>
    </section>
@endsection
