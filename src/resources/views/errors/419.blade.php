@extends('layouts.app')
@section('title', '画面の有効期限が切れました')

@section('content')
    <section class="panel auth-panel">
        <h1>画面の有効期限が切れました</h1>
        <p>今回の操作は受け付けられませんでした。画面を開き直してお試しください。</p>
        <p class="switch-form"><a href="{{ route('home') }}">最初の画面に戻る</a></p>
    </section>
@endsection
