
# BookShelf

## アプリケーション概要

BookShelfは、書籍の登録・検索・評価・管理ができる読書管理アプリケーションです。

お気に入り登録や読書計画の管理、レビュー機能などを通して、読書記録を効率的に管理できます。

## 主な機能

- **ユーザー認証**
  - 新規登録
  - ログイン・ログアウト
- **書籍管理**
  - 書籍の登録・詳細表示・編集・削除
  - 書籍名・著者名による検索
  - ジャンルによる絞り込み
  - 並び替え
  - ISBNによるGoogle Books API検索
- **お気に入り機能**
  - 書籍のお気に入り登録・解除
  - お気に入り一覧表示
- **レビュー機能**
  - 書籍の評価・レビュー投稿
  - レビューの編集・削除
  - レビューへのいいね
- **ランキング機能**
  - 評価の高い書籍をランキング表示
- **読書計画機能**
  - 読書計画の登録・編集・削除
  - 読書状況の管理
  - 読書完了の記録
  - スケジューラーによる処理
- **レポート機能**
  - 読書・評価に関する情報の表示
- **通知機能**
  - 通知一覧の表示
  - 通知の既読管理
- **API機能**
  - 書籍一覧・詳細取得
  - 書籍の登録・更新・削除

## 使用技術

| 分類 | 技術 |
|---|---|
| バックエンド | PHP 8.5 |
| フレームワーク | Laravel 10 |
| フロントエンド | HTML / CSS / JavaScript |
| CSSフレームワーク | Tailwind CSS |
| データベース | MySQL 8.4 |
| 開発環境 | Docker / Laravel Sail |
| 認証 | Laravel Fortify |
| API認証 | Laravel Sanctum |
| 外部API | Google Books API |
| テスト | PHPUnit |
| コード整形 | Laravel Pint |

## ER図

![ER図](docs/ER図.png)

## Laravel環境構築

### 1. リポジトリをクローン

```bash
git clone https://github.com/days1024/bookshelf-app.git
cd bookshelf-app
```

### 2. Composerの依存関係をインストール

```bash
composer install
```

### 3. 環境変数を設定

```bash
cp .env.example .env
```

`.env` ファイルを編集し、環境に合わせて設定してください。

```env
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password
```

### 4. Dockerコンテナを起動

```bash
./vendor/bin/sail up -d
```

### 5. アプリケーションキーを生成

```bash
./vendor/bin/sail artisan key:generate
```

### 6. データベースのマイグレーション・初期データ登録

```bash
./vendor/bin/sail artisan migrate --seed
```

### 7. npmの依存関係をインストール

```bash
./vendor/bin/sail npm install
```

### 8. Viteを起動

```bash
./vendor/bin/sail npm run dev
```

### 9. スケジューラーを起動

別のターミナルを開き、以下を実行してください。

```bash
./vendor/bin/sail artisan schedule:work
```

### 10. アプリケーションにアクセス

ブラウザで以下のURLを開いてください。

http://localhost

## テスト

テストを実行する場合：

```bash
./vendor/bin/sail artisan test
```

カバレッジを確認する場合：

```bash
./vendor/bin/sail artisan test --coverage
```

## Laravel Pint

コードの自動整形を実行する場合：

```bash
./vendor/bin/sail pint
```

## API

APIのベースURL：

`/api/v1`

| HTTPメソッド | エンドポイント | 内容 |
|---|---|---|
| GET | `/api/v1/books` | 書籍一覧取得 |
| GET | `/api/v1/books/{book}` | 書籍詳細取得 |
| POST | `/api/v1/books` | 書籍登録（認証必要） |
| PUT | `/api/v1/books/{book}` | 書籍更新（認証必要） |
| DELETE | `/api/v1/books/{book}` | 書籍削除（認証必要） |

## 外部API

Google Books APIを利用して、ISBNから書籍情報を検索します。

## 注意事項

- Docker Desktopを事前にインストールし、起動してください。
- `npm run dev` と `schedule:work` は、それぞれ別のターミナルで起動したままにしてください。
- `.env` は環境に合わせて設定してください。
- `.env` などの環境固有ファイルはGitにコミットしないでください。

## 作者

坂本昂紀
