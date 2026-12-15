<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const EMAIL_RULES = ['required', 'string', 'email', 'max:255'];
    private const MESSAGES = [
        'name.required' => '名前を入力してください。',
        'name.string' => '名前を文字で入力してください。',
        'name.max' => '名前は255文字以内で入力してください。',
        'email.required' => 'メールアドレスを入力してください。',
        'email.string' => 'メールアドレスを文字で入力してください。',
        'email.email' => 'メールアドレスの形式を確認してください。',
        'email.max' => 'メールアドレスは255文字以内で入力してください。',
        'email.unique' => 'このメールアドレスはすでに登録されています。',
        'password.required' => 'パスワードを入力してください。',
        'password.string' => 'パスワードを文字で入力してください。',
        'password.min' => 'パスワードは8文字以上で入力してください。',
        'password.confirmed' => '確認用パスワードが一致しません。',
    ];

    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => self::EMAIL_RULES,
            'password' => ['required', 'string'],
        ], self::MESSAGES);

        if (!Auth::attempt($credentials)) {
            return back()->onlyInput('email')->withErrors([
                'email' => 'メールアドレスまたはパスワードが違います。',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('home'))->with('success', 'ログインしました。');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'ログアウトしました。');
    }

    public function showRegisterForm(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [...self::EMAIL_RULES, 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed', function ($field, $value, $fail) {
                if (is_string($value) && str_contains($value, "\0")) {
                    $fail('パスワードに使用できない文字が含まれています。');
                }
                if (is_string($value) && strlen($value) > 72) {
                    $fail('パスワードは72バイト以内で入力してください。');
                }
            }],
        ], self::MESSAGES);

        try {
            User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);
        } catch (UniqueConstraintViolationException) {
            return back()->onlyInput('name', 'email')->withErrors(['email' => self::MESSAGES['email.unique']]);
        }

        return redirect()->route('login')->with('success', 'ユーザー登録が完了しました。');
    }
}
