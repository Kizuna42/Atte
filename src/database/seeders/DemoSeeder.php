<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $password = getenv('ATTE_DEMO_PASSWORD');
        if (!app()->environment('local') || User::exists()) {
            throw new RuntimeException('デモは社員のいないローカル環境だけで実行できます。');
        }
        if (!$password || strlen($password) < 8 || strlen($password) > 72) {
            throw new RuntimeException('ATTE_DEMO_PASSWORD に8〜72バイトのデモ専用パスワードを設定してください。');
        }

        DB::transaction(function () use ($password) {
            $today = CarbonImmutable::today();
            $people = [
                'manager' => '青木 さくら',
                'member' => '佐藤 悠',
                'ito' => '伊藤 光',
                'kato' => '加藤 葵',
                'mori' => '森 健太',
                'suzuki' => '鈴木 凛',
                'tanaka' => '田中 蓮',
                'yamada' => '山田 結衣',
            ];

            foreach ($people as $key => $name) {
                $user = new User([
                    'name' => $name,
                    'email' => $key.'@example.test',
                    'password' => Hash::make($password),
                ]);
                $user->is_admin = $key === 'manager';
                $user->save();

                for ($i = 1; $i <= 14; $i++) {
                    $day = $today->subDays($i);
                    $shift = $user->attendances()->create([
                        'work_date' => $day,
                        'start_time' => $day->setTime(9, $user->id % 5),
                        'end_time' => $day->setTime(18, $i % 20),
                    ]);
                    $shift->breaktimes()->create([
                        'start_time' => $day->setTime(12, 0),
                        'end_time' => $day->setTime(13, 0),
                    ]);
                }
            }
        });
    }
}
