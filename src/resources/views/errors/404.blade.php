@extends('layouts.app')
@section('title', 'ページが見つかりません')

@section('content')
    <section class="panel auth-panel">
        <h1>ページが見つかりません</h1>
        <p class="switch-form"><a href="{{ route('home') }}">最初の画面に戻る</a></p>
    </section>
@endsection
