@extends('layouts.app')
@section('title', '会員登録')

@section('content')
    <section class="panel auth-panel">
        <h1>会員登録</h1>
        <form method="post" action="{{ route('register') }}">
            @csrf
            <x-field name="name" type="text" label="名前" autocomplete="name" />
            <x-field name="email" type="email" label="メールアドレス" autocomplete="username" />
            <x-field name="password" type="password" label="パスワード" autocomplete="new-password" hint="8文字以上、72バイト以内" />
            <x-field name="password_confirmation" type="password" label="パスワード（確認）" autocomplete="new-password" />
            <button class="button main-action">会員登録</button>
        </form>
        <p class="switch-form">登録済みの方は<a href="{{ route('login') }}">ログイン</a></p>
    </section>
@endsection
