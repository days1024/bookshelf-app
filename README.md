# BookShelf

書籍の管理・レビュー・読書計画を行えるWebアプリケーションです。

## 使用技術

- PHP 8.2
- Laravel 10
- MySQL 8.4
- Docker / Laravel Sail
- JavaScript
- Tailwind CSS
- Vite
- Google Books API

## 主な機能

- ユーザー登録・ログイン
- 書籍の登録・編集・削除
- 書籍の検索・ジャンル別絞り込み・並び替え
- ISBNによる書籍情報検索（Google Books API）
- お気に入り登録
- 書籍レビュー・レビューへのいいね
- 評価に基づくランキング表示
- 読書計画の登録・進捗管理
- 読書レポート
- 通知機能
- 書籍情報を取得・操作するREST API

## アプリケーションへのアクセス

Dockerコンテナを起動した状態で、以下のURLにアクセスしてください。

- 書籍一覧（トップ）：http://localhost/books
- 書籍詳細：http://localhost/books/{book}
- 書籍登録：http://localhost/books/create
- 書籍編集：http://localhost/books/{book}/edit
- ジャンル一覧：http://localhost/genres
- ジャンル詳細：http://localhost/genres/{genre}
- ジャンル登録：http://localhost/genres/create
- ジャンル編集：http://localhost/genres/{genre}/edit
- レビュー編集：http://localhost/reviews/{review}/edit
- お気に入り一覧：http://localhost/favorites
- ランキング：http://localhost/ranking
- ログイン：http://localhost/login
- 会員登録：http://localhost/register
- マイ読書レポート：http://localhost/reports
- 読書計画一覧：http://localhost/reading-plans
- 読書計画作成：http://localhost/reading-plans/create
- 読書計画編集：http://localhost/reading-plans/{plan}/edit
- 通知一覧：http://localhost/notifications

※ 認証が必要な画面はログイン後に利用できます。
※ `{book}`、`{genre}`、`{review}`、`{plan}` は各データのIDです。

## APIエンドポイント一覧

書籍情報を取得・登録・更新・削除するREST APIを提供しています。

| HTTPメソッド | エンドポイント | 内容 | 認証 |
|---|---|---|---|
| GET | `/api/v1/books` | 書籍一覧の取得・検索・ページネーション | 不要 |
| GET | `/api/v1/books/{book}` | 書籍詳細の取得 | 不要 |
| POST | `/api/v1/books` | 書籍の新規登録 | 必要 |
| PUT | `/api/v1/books/{book}` | 書籍情報の更新 | 必要 |
| DELETE | `/api/v1/books/{book}` | 書籍の削除 | 必要 |

※ 書籍の登録・更新・削除には、Laravel Sanctumによる認証が必要です。

## ER図

![ER図](docs/ER図.png)

## 環境構築

### 1. 必要な環境

- Git
- Docker Desktop
- WSL2（Windowsの場合）
- Visual Studio Code（任意）

Docker Desktopを起動した状態で、WSL2のターミナルから以下の手順を実行してください。

### 2. リポジトリをclone

```bash
git clone https://github.com/days1024/bookshelf-app.git
cd bookshelf-app
```

### 3. Composerの依存関係をインストール

```bash
docker run --rm -v "$(pwd):/app" -w /app laravelsail/php82-composer:latest composer install
```

### 4. 環境設定ファイルの作成

```bash
cp .env.example .env
```

`.env` を開き、以下の項目を確認・設定してください。

```env
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password
```

### 5. Dockerコンテナの起動

```bash
./vendor/bin/sail up -d
```

### 6. アプリケーションキーの作成

```bash
./vendor/bin/sail artisan key:generate
```

### 7. データベースの作成・初期データの登録

```bash
./vendor/bin/sail artisan migrate --seed
```

### 8. Node.jsパッケージのインストール

```bash
./vendor/bin/sail npm install
```

### 9. フロントエンドのビルド

```bash
./vendor/bin/sail npm run build
```

## Google Books APIの設定

ISBN検索機能を利用するには、Google Books APIのAPIキーが必要です。

### 1. Google Cloudでプロジェクトを作成

[Google Cloud Console](https://console.cloud.google.com/) にアクセスし、Googleアカウントでログインします。

新しいプロジェクトを作成するか、既存のプロジェクトを選択してください。

### 2. Books APIを有効化

[Google Books API](https://console.cloud.google.com/apis/library/books.googleapis.com) を開き、使用するプロジェクトを選択して「有効にする」をクリックします。

### 3. APIキーを作成

[認証情報のページ](https://console.cloud.google.com/apis/credentials) を開きます。

1. 「認証情報を作成」をクリック
2. 「APIキー」を選択
3. 発行されたAPIキーをコピー

### 4. `.env` にAPIキーを設定

`.env` に以下を追加してください。

```env
GOOGLE_BOOKS_API_KEY=取得したAPIキー
```

`取得したAPIキー` の部分は、実際に発行されたAPIキーに置き換えてください。

### 5. 設定を反映

```bash
./vendor/bin/sail artisan config:clear
```

これでISBN検索機能を利用できます。

## アプリケーションへのアクセス

ブラウザで以下のURLを開いてください。

http://localhost/books

## テスト

テストを実行する場合：

```bash
./vendor/bin/sail artisan test
```

コードカバレッジを確認する場合：

```bash
./vendor/bin/sail exec laravel.test ./vendor/bin/phpunit --coverage-text
```

## スケジューラ

読書計画の処理は毎日午前9時に実行されるよう設定しています。

スケジューラを動作させる場合は、別のターミナルで以下を実行してください。

```bash
./vendor/bin/sail artisan schedule:work
```

## コンテナの停止・再起動

停止：

```bash
./vendor/bin/sail down
```

起動：

```bash
./vendor/bin/sail up -d
```

## 注意事項

- `.env` はGitHubにアップロードしないでください。
- APIキーは他人に公開しないでください。
- Google Books APIには利用制限があり、制限に達するとISBN検索ができない場合があります。


## 作成者

GitHub: [days1024](https://github.com/days1024)
