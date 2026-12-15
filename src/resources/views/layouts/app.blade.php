<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | Atte</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('atte.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <script defer src="{{ asset('js/atte.js') }}"></script>
</head>
<body @guest class="guest" @endguest>
    <a class="skip" href="#main">本文へ移動</a>
    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="{{ route(auth()->check() ? 'home' : 'login') }}">
                <img src="{{ asset('atte.svg') }}" width="34" height="34" alt="">Atte
            </a>
            @auth
                @php($me = auth()->user())
                <nav class="primary" aria-label="メインメニュー">
                    <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>
                        <x-icon name="clock" />打刻
                    </a>
                    <a href="{{ route('attendance.index') }}" @if(request()->routeIs('attendance.index')) aria-current="page" @endif>
                        <x-icon name="calendar" />日別勤怠
                    </a>
                    <a href="{{ $me->is_admin ? route('users.index') : route('users.show', $me) }}" @if(request()->routeIs('users.*')) aria-current="page" @endif>
                        <x-icon name="person" />{{ $me->is_admin ? '社員別勤怠' : '自分の履歴' }}
                    </a>
                </nav>
                <div class="account">
                    <span class="account-name">{{ $me->name }}</span>
                    <form action="{{ route('logout') }}" method="post">
                        @csrf
                        <button class="logout"><x-icon name="logout" />ログアウト</button>
                    </form>
                </div>
            @endauth
        </div>
    </header>

    <main id="main" tabindex="-1">
        @if(session('success'))
            <p class="notice success" role="status"><x-icon name="check" />{{ session('success') }}</p>
        @endif
        @if(session('error'))
            <p class="notice warning" role="alert">{{ session('error') }}</p>
        @endif
        @yield('content')
    </main>

    <footer>© Atte</footer>
</body>
</html>
