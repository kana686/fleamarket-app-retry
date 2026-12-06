# COACHTECHフリマアプリ

## 概要

本アプリは、COACHTECHの模擬案件として作成したフリマアプリです。
フロントエンドはFigmaを参考に実装しており、商品の閲覧・出品・購入といった基本機能を備えています。

- 会員登録/ログイン済みユーザー：商品の閲覧・出品・購入が可能です。
- 未ログインユーザー：商品の閲覧が可能です。
- **GitHub URL:** https://github.com/kana686/fleamarket-app-retry.git

## 目次

- [実装機能一覧](#実装機能一覧)
- [動作確認動画](#動作確認動画)
- [ER図](#er図)
- [環境構築手順](#環境構築手順)
- [プロジェクト設定](#プロジェクト設定)
- [使用技術](#使用技術)
- [懸念・改善点](#懸念改善点)

### 実装機能一覧

- 会員登録画面
    - 新規会員登録機能
    - 会員登録後にプロフィール設定画面への遷移
    - ログイン画面への遷移
    - メール認証画面への遷移 (未実装)
- メール認証画面 (未実装)
    - 新規会員登録時のメール認証機能
    - メール認証再送機能
- ログイン画面
    - ログイン機能
    - 商品一覧画面への遷移
- ログアウト
    - セッション破棄・ログアウト機能
- 商品一覧画面
    - 商品一覧取得機能
    - マイリスト一覧取得機能
    - 商品検索機能
- 商品詳細画面
    - 商品詳細取得機能
    - いいね機能
    - コメント送信機能
    - 購入画面への遷移
- 商品購入画面
    - 購入前商品情報取得機能
    - 商品購入機能
    - 支払い方法選択機能
    - 配送先変更機能
- プロフィール画面
    - ユーザー情報取得機能
    - プロフィール編集画面への遷移
- プロフィール編集画面
    - ユーザー情報変更機能
- 商品出品画面
    - 出品商品情報登録機能
    - 出品商品画像アップロード機能

## 動作確認動画

商品購入フローの動作確認動画です。

https://github.com/user-attachments/assets/e54f95e5-9b33-4dc4-ba5b-50867945efa9

## ER図

```mermaid
erDiagram
    USERS ||--o{ ITEMS : creates
    USERS ||--o{ COMMENTS : writes
    USERS ||--o{ PURCHASES : makes
    USERS ||--o{ MYLISTS : saves

    CONDITIONS ||--o{ ITEMS : categorizes

    ITEMS ||--o{ COMMENTS : has
    ITEMS ||--o{ PURCHASES : receives
    ITEMS ||--o{ MYLISTS : has
    ITEMS ||--o{ CATEGORY_ITEM : has

    CATEGORIES ||--o{ CATEGORY_ITEM : has

    USERS {
        bigint id
        string name
        string email
        timestamp email_verified_at
        string password
        string post_code
        string address
        string building
        string remember_token
        string img_url
        timestamp created_at
        timestamp updated_at
    }

    CONDITIONS {
        bigint id
        string content
        timestamp created_at
        timestamp updated_at
    }

    ITEMS {
        bigint id
        bigint user_id
        bigint condition_id
        string name
        string brand_name
        int price
        string description
        string img_url
        timestamp created_at
        timestamp updated_at
    }

    CATEGORIES {
        bigint id
        string content
        timestamp created_at
        timestamp updated_at
    }

    CATEGORY_ITEM {
        bigint id
        bigint category_id
        bigint item_id
        timestamp created_at
        timestamp updated_at
    }

    COMMENTS {
        bigint id
        bigint item_id
        bigint user_id
        string content
        timestamp created_at
        timestamp updated_at
    }

    PURCHASES {
        bigint id
        int payment_method
        bigint item_id
        bigint user_id
        string post_code
        string address
        string building
        string stripe_session_id
        string status
        timestamp created_at
        timestamp updated_at
    }

    MYLISTS {
        bigint id
        bigint item_id
        bigint user_id
        timestamp created_at
        timestamp updated_at
    }
```

## 環境構築手順

1.  プロジェクトディレクトリの作成とリポジトリをクローン
    プロジェクト用のディレクトリを作成し、移動してからクローンします。

    ```bash
    mkdir -p [任意のディレクトリ名]
    cd [任意のディレクトリ名]
    git clone https://github.com/kana686/fleamarket-app-retry.git .
    ```

2.  環境変数の設定

    通常環境用と、ブラウザテスト（Dusk）環境用の2種類の設定ファイルを作成します。

    ```bash
    # 通常環境用
    cp .env.example .env

    # テスト環境用（Dusk等で使用）
    cp .env.testing.example .env.testing
    ```

    ※ 必要に応じて .env 内のデータベース設定が以下と一致しているか確認してください。

    ```bash
    DB_CONNECTION=mysql
    DB_HOST=mysql
    DB_PORT=3306
    DB_DATABASE=laravel
    DB_USERNAME=sail
    DB_PASSWORD=password
    ```

    また、Stripeを使用する場合は、`.env`に以下の項目を追加してください。

    ```bash
    STRIPE_KEY=pk_test_...
    STRIPE_SECRET=sk_test_...
    STRIPE_WEBHOOK_SECRET=whsec_...
    ```

    ※ `STRIPE_KEY` / `STRIPE_SECRET` は Stripeダッシュボード の「開発者」>「APIキー」から取得できます。

    ※ `STRIPE_WEBHOOK_SECRET` はダッシュボードの「開発者」>「Webhook」から取得する方法のほか、ローカル開発で Stripe CLI を使う方法もあります（後述の手順10「Stripe CLI の導入」を参照してください）。

3.  依存パッケージのインストール

    Composerを使用してライブラリをインストールします。

    ```bash
    docker run --rm \
        -u "$(id -u):$(id -g)" \
        -v "$(pwd):/var/www/html" \
        -w /var/www/html \
        -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
        composer:latest \
        composer install --ignore-platform-reqs
    ```

    <details>
    <summary><b>※推奨設定：エイリアスの登録</b></summary>

    `sail`コマンドを短縮して入力できるようにするため、エイリアスの設定を推奨します。
    これにより`./vendor/bin/sail`を毎回入力する手間が省けます。

    Zshの場合（macOS Catalina以降のデフォルト）

    ```bash
    echo "alias sail='[ -f sail ] && bash sail || bash vendor/bin/sail'" >> ~/.zshrc
    ```

    Bashの場合

    ```bash
    echo "alias sail='[ -f sail ] && bash sail || bash vendor/bin/sail'" >> ~/.bashrc
    ```

    設定を反映するために、シェルを再起動します。(ターミナルの再起動)

    ```bash
    exec $SHELL
    ```

    この設定により、以降`sail`コマンドだけでSailを実行できるようになります。

    ```bash
    # エイリアス設定前
    ./vendor/bin/sail up -d

    # エイリアス設定後
    sail up -d
    ```

    </details>

4.  Dockerコンテナの起動

    ```bash
    sail up -d
    ```

5.  アプリケーションキーの生成

    通常環境用と、テスト環境用の両方のキーを生成します。

    ```bash
    # 通常環境用
    sail artisan key:generate

    # テスト環境用
    sail artisan key:generate --env=testing
    ```

6.  データベースの構築

    テーブルを作成し、マイグレーションを実行します。

    ```bash
    sail artisan migrate --seed
    ```

    このコマンドの入力後、下記のエラーが表示されることがあります。

    ```bash
     Illuminate\Database\QueryException
    SQLSTATE[HY000] [1044] Access denied for user 'sail'@'%' to database '<プロジェクトディレクトリ名>' (Connection: mysql, SQL: select table_name as `name`,         (data_length + index_length) as `size`, table_comment as `comment`, engine as `engine`, table_collation as `collation` from information_schema.tables where table_schema = '<プロジェクトディレクトリ名>' and table_type in ('BASE TABLE', 'SYSTEM VERSIONED') order by table_name)

    at vendor/laravel/framework/src/Illuminate/Database/Connection.php:829
        825▕                     $this->getName(), $query, $this->prepareBindings($bindings), $e
        826▕                 );
        827▕             }
        828▕
    ➜ 829▕             throw new QueryException(
        830▕                 $this->getName(), $query, $this->prepareBindings($bindings), $e
        831▕             );
        832▕         }
        833▕     }

    +43 vendor frames

    44  artisan:35
        Illuminate\Foundation\Console\Kernel::handle()
    ```

    このエラーはコンテナ内にデータが残っており、エラーが生じているケースなどがあります。 その場合は、以下のコマンドを順に実行して各コンテナを再起動して下さい。

    ```bash
    sail down -v
    sail up -d
    sail artisan migrate:fresh --seed
    ```

    ※ `sail up -d`実行後にSQLコンテナが立ち上がるまで時間がかかります。30秒ほどお待ちください。

7.  ストレージリンクの作成

    画像を表示させるために、ストレージへのシンボリックリンクを作成します。

    ```bash
    sail artisan storage:link
    ```

    ※注意: `sail artisan storage:link` を実行した際、「The [public/storage] link already exists.」というエラーが出た場合は、既にリンクが作成済みですのでそのまま次のステップに進んでください。

8.  テスト用アカウント

    環境構築後、すぐに動作確認ができるよう、以下のテスト用アカウントが自動生成されます。ログイン機能の確認にご使用ください。  
    メールアドレス: test@example.com  
    パスワード: password

9.  フロントエンドの準備

    パッケージをインストールし、開発用ビルドを実行します。

    ```bash
    # パッケージのインストール
    sail npm install
    ```

    **開発用ビルド（変更監視モード）**

    開発用サーバーが起動するとターミナルが占有されます。
    ターミナルの「新しいウィンドウ（またはタブ）」を開き、プロジェクトのディレクトリに移動してから下記コマンドを実行してください。

    ```bash
    sail npm run dev
    ```

    **テスト用ビルド（物理ファイル生成）**
    ブラウザテスト（Dusk）を実行する前や、Viteサーバーを立ち上げずに画面を確認したい場合は、必ず以下を実行してアセットをコンパイルしてください。

    ```bash
    sail npm run build
    ```

    ※ `sail npm run dev`の停止後に`public/hot`ファイルが残っている場合は削除してください。残っているとビルド済みアセット（`public/build`）ではなく Vite 開発サーバー側を参照しようとし、CSS や JS が読み込めなくなることがあります。

10. Stripe CLI の導入

    ローカル環境で Webhook をテストするために、Stripe CLI のインストールを推奨します。

    **インストール**
    macOS (Homebrew)の場合

    ```bash
    brew install stripe/stripe-cli/stripe
    ```

    Windows (Scoop)の場合

    ```bash
    scoop bucket add stripe https://github.com/stripe/stripe-cli.git
    scoop install stripe
    ```

    (※ Scoopが未インストールの場合、Scoop公式サイト を参照してください)

    **ログイン**

    ```bash
    stripe login
    ```

    Webhook の待ち受け（ローカル開発用）  
    アプリケーションの起動中、以下のコマンドを実行することで、Stripe からの Webhook をローカルサーバーへ転送できます。

    ```bash
    stripe listen --forward-to http://localhost/stripe/webhook --all-snapshot
    ```

11. テストの実行とカバレッジの確認

    **テストの実行**  
    開発中の機能が正常に動作しているかを確認するために、以下のコマンドでテストを実行できます。  
    外部APIキーを公開せずにそのままテストを実行できるよう、Stripe連携部分はモックテストで通る状態にしています。

    ```bash
    sail test
    ```

    **Stripeとの実通信を確認したい場合**  
    Stripe APIとの実際の通信やセッション作成を確認したい場合は、各自でStripeテストモードのキー（`sk_test_...` など）を用意し、Git管理外の環境変数（`.env` または `.env.testing`）に設定してください。
    あわせて、対象テストの `$this->mock(PurchaseService::class, ...)` 部分を削除（または実通信用のテストコードを用意）して実行してください。  
    （※ キーをリポジトリに含めない運用としているため、公開リポジトリのテストではモックを使用しています）

    ```bash
    sail artisan config:clear
    sail test
    ```

    **カバレッジの確認**

    ```bash
    sail test --coverage
    ```

    **ブラウザテスト（Laravel Dusk）の実行**  
    Duskテストを実行する際は、事前に`sail npm run build`（ビルド済みアセットを使う場合は `public/hot` が残っていないことも確認してください）を実行するか、`host: '0.0.0.0'`設定付きの `sail npm run dev` が起動していることを確認した上で、以下のコマンドを実行してください。

    ```bash
    sail dusk
    ```

## プロジェクト設定

本プロジェクトでは、日本国内での利用を想定し`config/app.php`にて以下の設定を行っています。

- タイムゾーン:`Asia/Tokyo`（日本標準時）
- 言語（ロケール）:`ja`（日本語）
- Fakerロケール:`ja_JP`（テストデータ生成時の日本語対応）

## 使用技術

### バックエンド

- PHP 8.5
- Laravel 12.62
- Laravel Fortify (認証)

### データベース

- MySQL 8.4
- phpMyAdmin

### フロントエンド

- Tailwind CSS / Vite / Alpine.js

### 開発支援ツール

- **Docker / Laravel Sail:** 開発環境構築
- **Laravel Pint:** PHPコードスタイル校正
- **Prettier:** フロントエンドコード整形

### 決済システム(stripe)

本アプリケーションではStripeを用いた決済機能を実装しています。

- **Stripe PHP SDK:** 決済処理の実行基盤
- **Stripe API:** 決済セッション管理
- **Stripe Webhooks:** コンビニ決済等の非同期処理のステータス同期
- **Stripe CLI:** ローカル環境での Webhook テスト・検証用

※ Stripeの実装には API Key および Webhook Secret が必要です。

## 懸念・改善点

### 決済連携・データ整合性・テスト

- **Stripe 連携と DB 処理の整合性：** 決済セッション作成と DB 登録・Webhook 反映のあいだで通信エラーや DB エラーが発生した場合、状態が不整合になる可能性があるため、エラーハンドリングやリカバリ、同じ通知・処理が複数回来ても二重処理にならない仕組みを今後の改善課題とする。
- **外部通信を伴うテストの扱い：** Stripe API 通信を伴う処理のテスト設計（モック化の範囲や外部連携テストのあり方）について、継続して検討・改善する。
- **テストケースの拡充：** 現状のテストに加えて、決済・認証やエッジケースなどのテストをさらに追加し、品質を高めていく。

### 機能・業務ロジック

- **会員登録時のメール認証機能追加：** 会員登録フローにおけるメール認証機能の追加を検討・実装する。
- **出品商品の購入制限の整合性：** 商品一覧では自分が出品した商品を除外しているが、マイページ経由では購入できる状態になっているため、マイページからも購入できないようにする等の仕様改善を検討する。
- **自身が出品した商品への「いいね」仕様の再検討：** 他のユーザーがいいねを押しやすくする意図で自分が出品した商品にも「いいね」できる仕様としているが、業務仕様として適切か再検討する。
- **出品商品の削除・非公開機能：** 出品した商品の削除や非公開化ができる機能の追加を検討する。
- **配送先の複数選択対応：** 住所変更を行った場合、送り先を複数選択できるようにする拡張を検討する。

### 画面・UI / UX

- **画面全体の使いやすさ・デザインの向上：** Figma を参考にフロントエンドを実装しているが、実際の利用シーンを想定した操作性やデザイン面のさらなる向上を目指す。
- **住所変更画面の「戻る」導線：** 購入画面から住所変更へ遷移した際、変更を取りやめて戻りたい場合の「戻る」ボタンがないため、操作性改善の観点から追加を検討する。
- **出品フォームの必須表示：** 商品出品の入力フォームにおいて、必須項目かどうかが一目でわかる表示への改善を検討する。
- **ログイン必須機能の案内改善：** ログインが必要な機能にアクセス・操作する際の案内文言や導線に改善余地があるため見直す。
- **タブ選択（ホバー）時の表現・UI 向上：** タブ選択・ホバー時のアンダーライン表示を土台としつつ、視認性やデザイン・UI のさらなる向上を検討する。

### テストデータ・開発基盤

- **`UserFactory` の住所生成ロジック：** `UserFactory` の `address` 生成において、日本語 Faker の仕様により郵便番号（`〒...`）が含まれるケースを確認済み。影響範囲を確認のうえ、別途修正・改善を検討する。

**開発環境URL**: http://localhost

**作成者**: 乾 華菜
