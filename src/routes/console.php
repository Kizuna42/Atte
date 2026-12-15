<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('atte:grant-admin {id : 社員ID}', function () {
    $id = filter_var($this->argument('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $employee = $id === false ? null : User::find($id);
    if (!$employee) {
        $this->error('有効な社員IDを指定してください。');

        return 1;
    }
    if ($employee->is_admin) {
        $this->info('既に管理者です。');

        return 0;
    }
    if (!$this->confirm("社員ID {$id} に全社員の勤怠を閲覧する権限を付与しますか？")) {
        $this->info('権限を変更しませんでした。');

        return 1;
    }

    $changed = User::whereKey($id)->where('email', $employee->email)
        ->where('is_admin', false)->update(['is_admin' => true]);
    if ($changed !== 1) {
        $this->error('社員情報が変わりました。対象を再確認してください。');

        return 1;
    }
    $this->info("社員ID {$id} に管理者権限を付与しました。");

    return 0;
})->purpose('指定した社員に勤怠の管理者権限を付与する');
