<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = $request->user()->visibleUsers()->withCount('attendances')->orderBy('id')->paginate(5);

        return view('users.index', compact('users'));
    }

    public function show(Request $request, string $user): View
    {
        $user = $request->user()->visibleUsers()->findOrFail($user);
        $attendances = $user->attendances()->with('breaktimes')->orderByDesc('work_date')->paginate(10);

        return view('users.show', compact('user', 'attendances'));
    }
}
