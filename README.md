# Atte

日本時間で出退勤と休憩を記録する、個人制作の勤怠アプリです。打刻後は、保存された時刻と勤務状態を同じ画面で確認できます。

| 画面 | URL | できること |
| --- | --- | --- |
| 打刻 | `/` | 勤務開始、休憩開始・終了、勤務終了、当日の記録確認 |
| 日別勤怠 | `/attendance` | 日付指定と前後の移動、5件ずつの表示 |
| 社員一覧 | `/users` | 管理者が社員ごとの記録を選択、5件ずつの表示 |
| 勤怠履歴 | `/users/{id}` | 新しい日付から10件ずつの表示 |
| 会員登録・ログイン | `/register`・`/login` | 一般社員の登録と認証 |

一般社員が見られるのは自分の記録だけです。管理者は全社員の記録を閲覧できます。どちらも打刻できるのは本人の勤務だけです。

## 画面例

架空の社員とデモデータで撮影した、勤務中の打刻画面と管理者の日別勤怠画面です。

<p>
  <img src="docs/screenshots/punch.jpg" alt="スマートフォンで勤務開始の時刻を確認" width="23%">
  <img src="docs/screenshots/daily.jpg" alt="管理者が日付を指定し社員ごとの実働時間を確認" width="74%">
</p>

## ローカル起動

Docker Compose v2 と OpenSSL を利用します。PHP 8.4、Laravel 13、MySQL 8.4、Nginx 1.31 を使用します。画面は Blade と静的な CSS・JavaScript で構成しており、Node.js は不要です。

新規環境ではリポジトリ直下で次の順に進めます。既存の設定やデータがある場合は先に「以前のバージョンからの移行」を確認してください。

```sh
if [ ! -e src/.env ]; then
  sed "s/^DB_PASSWORD=$/DB_PASSWORD=$(openssl rand -hex 24)/" src/.env.example > src/.env
fi
docker compose --env-file src/.env up -d --build
docker compose --env-file src/.env exec php composer install
docker compose --env-file src/.env exec php php artisan key:generate
docker compose --env-file src/.env exec php php artisan migrate
```

[http://127.0.0.1:8088](http://127.0.0.1:8088) を開き、会員登録してからログインします。キー生成は新規環境の初回だけです。MySQL のポートはホストに公開しません。

通常の停止と再起動には次のコマンドを使います。

```sh
docker compose --env-file src/.env stop
docker compose --env-file src/.env up -d
```

### デモ用の記録

会員登録前の空のローカル環境でのみ実行できます。架空の社員8名について、前日から過去14日分の記録を作成します。当日の打刻は空のままです。

環境変数 `ATTE_DEMO_PASSWORD` に8〜72バイトのデモ専用パスワードを設定してから実行します。

```sh
docker compose --env-file src/.env exec -e ATTE_DEMO_PASSWORD php php artisan db:seed --class=DemoSeeder
```

管理者は `manager@example.test`、一般社員は `member@example.test` です。日別勤怠で「前日」を選ぶと、管理者は複数人の記録とページ送りを確認できます。

## 打刻ルール

- 1人につき1日1勤務です。勤務中は何度でも休憩でき、休憩中は休憩終了のみ受け付けます。退勤後の再出勤はできません。
- 時刻はサーバーの日本時間です。日付が変わると翌日の勤務開始を選べます。前日の未退勤や未終了の休憩はそのまま残し、終了時刻を自動補完しません。夜勤の自動分割や申請・修正機能はありません。
- 休憩合計には終了した分だけを含めます。退勤後に勤務開始から終了までの秒数から休憩合計を差し引き、実働時間を表示します。矛盾した記録は「要確認」として扱います。
- `TimeClock` で画面の操作可否とサーバーの受付条件を共通化しています。MySQL では社員行をトランザクション内でロックし、同日勤務と未終了休憩の重複を一意インデックスでも防ぎます。

## 以前のバージョンからの移行

旧版の `docker/mysql/data` は新しい Compose 設定にマウントしません。新規環境は名前付きボリューム `atte-data` を使います。旧版から移す場合は、旧 MySQL で取得した論理バックアップを別の検証用データベースに復元し、従来の `APP_KEY` を維持して接続先を確認してから `php artisan migrate` を実行してください。実データのバックアップ・復元は未検証です。

- 同一社員・同一日の重複勤務、同じ勤務に対する複数の未終了休憩がある場合、制約の追加前に停止します。各記録の扱いを確認してから再実行してください。
- 既存社員の `is_admin` は初期値 `false` です。登録フォームから管理者権限は付与できません。管理者を指定するときだけ、運用担当者が PHP コンテナ内で `php artisan atte:grant-admin 42` を実行します。`42` は台帳で照合した対象の社員IDに置き換えます。確認に同意すると、その1名が全社員の勤怠を閲覧できるようになります。取り消し、存在しないID、入力の誤りでは権限は変わりません。
- 運用データに `migrate:fresh` やデモ用シーダーを使用しないでください。

## テスト

```sh
docker compose --env-file src/.env exec php php vendor/bin/phpunit
docker compose --env-file src/.env exec php composer audit
```

標準のテストはインメモリ SQLite を使います。MySQL で同じテストを実行するには、先に上記の手順で Composer の依存を導入し、リポジトリ直下で次のコマンドを実行してください。

```sh
docker compose --project-name atte-test --file compose.test.yaml run --build --rm tests
docker compose --project-name atte-test --file compose.test.yaml down
```

[テスト専用の構成](compose.test.yaml)はアプリの DB と切り離されています。ポートを公開せず、メモリ上の MySQL 8.4 に空の `atte_test` を用意します。許可フラグ `ATTE_TEST_MYSQL=1` はテストコンテナ内だけで有効です。開始時にテーブルを再作成するので、運用データを接続しないでください。

GitHub Actions は PHP コンテナのビルド、Composer 設定と依存関係の検査、SQLite でのテストを実行します。MySQL の同時実行検証とブラウザの操作確認はローカルで行います。
