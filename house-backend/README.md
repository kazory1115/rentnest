# RentNest｜租屋探索與刊登平台 — 後端

A full-stack rental platform built with Vue 3 and Laravel.

這是個人全端作品的 Laravel 12 API，使用 Sanctum 個人存取權杖、角色權限、Form Request、Eloquent 與服務層。展示資料均為虛構。完整的 SQLite／MySQL 與 Docker 啟動流程見 [根目錄 README](../README.md)。

```sh
composer install
cp .env.example .env
php artisan key:generate
```

設定本機資料庫及至少 12 字元的私有 `DEMO_ADMIN_PASSWORD` 後，在新資料庫執行：

```sh
php artisan migrate --seed
php artisan storage:link
php artisan serve --host=localhost --port=8000
```

PowerShell 可用 `Copy-Item` 複製檔案。SQLite 使用方式及檔案建立指令請見根目錄文件。

Seeder 建立 `demo-admin@example.test` 及 100 筆合成物件，沒有真實聯絡方式，也沒有硬編碼的管理員密碼。重跑不覆寫既有同 email 帳號，但會追加物件。請勿對既有資料使用清空或重建資料庫的指令。

```sh
php artisan test
composer validate --no-check-publish
```

PHPUnit 使用 SQLite 記憶體資料庫。既有路由見 [routes/api.php](routes/api.php)，測試見 [tests](tests)。圖片存放於 `storage/app/public`，透過 `/storage` 提供；不得將私有 `.env`、資料庫匯出或未審查的上傳內容提交到公開 Repo。

Laravel 與其他依賴的授權見 [THIRD_PARTY_NOTICES.md](../THIRD_PARTY_NOTICES.md) 及 Composer 安裝的套件授權文件。
