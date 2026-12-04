# RentNest｜租屋探索與刊登平台 — Laravel 操作備忘

請在 `house-backend` 目錄執行。完整安裝與前端啟動方式見 [README.md](README.md)。本專案使用 Laravel 12，不需重新建立 Laravel 專案。

```sh
composer install
php artisan --version
php artisan route:list --path=api
```

複製 `.env.example` 為 `.env` 後執行 `php artisan key:generate`。先設定自己的本機資料庫及 `DEMO_ADMIN_PASSWORD`，再初始化新資料庫：

```sh
php artisan migrate
php artisan db:seed
php artisan storage:link
php artisan serve --host=localhost --port=8000
```

`db:seed` 每次追加 100 筆虛構物件；未設定至少 12 字元的展示密碼時會在寫入前停止。不要為了作品整理清空既有資料庫或上傳目錄。

修改環境設定後，如有快取可執行：

```sh
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

驗證既有功能：

```sh
php artisan test
composer validate --no-check-publish
```

測試使用 `phpunit.xml` 中的 SQLite 記憶體設定。前端 Vue 應用位於 `house-frontend`，請在該目錄執行 npm 指令。
