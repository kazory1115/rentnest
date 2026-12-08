# RentNest｜租屋探索與刊登平台

以 Vue 3 與 Laravel 12 建置的全端房產平台，提供租屋、買賣與頂讓物件搜尋、收藏、屋主刊登及管理員後台。展示帳號與物件資料由程式產生，均為虛構情境；首頁為 AI 生成的居家情境圖。

## 功能概覽

| 角色 | 功能 |
| --- | --- |
| 訪客 | 分類瀏覽、關鍵字與地區／價格／房型篩選、分頁、物件詳情、圖片與地圖、複製網址 |
| 會員 | 註冊、登入、個人資料、收藏與收藏清單 |
| 屋主 | 刊登、編輯及刪除自己的物件、照片上傳、物件屬性與座標設定 |
| 管理員 | 使用者與物件管理、物件屬性 CRUD API |

## 專案架構

前端使用 Vue Router 管理路由、Pinia 管理狀態、Axios 呼叫 API；後端使用 Laravel Sanctum 權杖認證、角色中介層與 Form Request 驗證。Controller 呼叫 Service 處理業務邏輯，再由 Repository 存取 Eloquent 模型；照片存放於 Laravel public storage。

Repository 介面位於 `app/Repositories/Contracts`，Eloquent 實作位於 `app/Repositories/Eloquent`，由 `AppServiceProvider` 綁定。Service 保留權限規則、交易邊界與檔案補償流程，Repository 負責查詢、寫入、資料列鎖定及關聯同步。

```mermaid
flowchart LR
    Browser[瀏覽器] --> Nginx[Nginx :8000]
    Nginx -->|靜態頁面與 SPA 路由| Vue[Vue 3 / Vite dist]
    Nginx -->|/api| Laravel[Laravel API / PHP-FPM]
    Laravel --> MySQL[(MySQL)]
    Laravel --> Storage[public storage]
    Nginx -->|/storage| Storage
```

以上為 Docker 執行架構；本機開發時由 Vite `:5173` 與 Laravel `:8000` 分別提供服務，也可使用 SQLite。

```text
house-frontend/
  src/views/          訪客、會員、屋主與管理員頁面
  src/components/     共用元件、物件卡片、列表與表單
  src/stores/         Pinia 狀態管理
  src/router/         路由與登入／角色守衛
  src/composables/    共用組合函式
  public/             靜態素材與第三方授權副本
house-backend/
  app/Http/           Controller、驗證與中介層
  app/Services/       認證、物件、圖片、收藏與屬性邏輯
  app/Repositories/   資料存取介面與 Eloquent 實作
  app/Models/         Eloquent 模型與關聯
  routes/api.php      API 路由
  database/           Migration、Factory 與 Seeder
  tests/              PHPUnit 功能與單元測試
Dockerfile            PHP-FPM 與 Composer 映像
nginx.conf            API、圖片與 SPA 路由設定
docker-compose.yml    Nginx、PHP、MySQL 與 Node 工具服務
docker/php/           PHP 上傳設定
```

## 快速啟動：Docker Compose

需要 Docker Engine 與 Docker Compose plugin（`docker compose`）。Windows 使用者可在 WSL 2 的 Linux 終端機執行，並先確認 Docker 已啟動。以下指令皆從專案根目錄執行。

### 1. 環境設定

```bash
docker compose version
test -f .env || cp .env.example .env
test -f house-backend/.env || cp house-backend/.env.example house-backend/.env
export LOCAL_UID="$(id -u)"
export LOCAL_GID="$(id -g)"
```

編輯兩份環境檔：

| 檔案 | 必填設定 |
| --- | --- |
| 根目錄 `.env` | `RENTNEST_DB_PASSWORD`、`RENTNEST_DB_ROOT_PASSWORD`，各自設定私有密碼 |
| `house-backend/.env` | `DEMO_ADMIN_PASSWORD`，設定至少 12 字元的私有展示管理員密碼 |

Compose 會提供後端的 MySQL 連線設定；根目錄 `.env` 在建置前就必須備妥。所有私有 `.env` 都已由 Git 忽略。

下列初始化指令適用於全新展示資料庫。若已有 MySQL 8.0 資料，先備份並將資料匯入全新的 8.4 volume，在根目錄 `.env` 以 `RENTNEST_DB_VOLUME` 指定新名稱；不要直接將舊資料目錄掛載給新版 MySQL。已有資料的環境保留原 `APP_KEY`，以一般 `migrate` 更新結構，跳過 `key:generate` 與 Seeder。

### 2. 安裝後端

```bash
docker compose config --quiet
docker compose --profile tools pull nginx mysql node
docker compose build --pull php
docker compose up -d --wait mysql php
docker compose exec php composer install --no-interaction
docker compose exec php php artisan key:generate
docker compose exec php php artisan migrate --seed
docker compose exec php php artisan storage:link
docker compose exec php chown -R www-data:www-data storage bootstrap/cache
```

### 3. 建置前端並開啟網站

```bash
docker compose --profile tools run --rm --no-deps node npm ci
docker compose --profile tools run --rm --no-deps \
  -e VITE_API_BASE_URL=/api -e VITE_STORAGE_BASE_URL=/storage/ \
  node npm run build
docker compose up -d --wait nginx
```

開啟 <http://localhost:8000>。前端由 Node 工具容器建置，再由 Nginx 提供；修改前端程式後需重新建置。未設定 `VITE_*` 時，建置預設使用同站的 `/api` 與 `/storage/`；開發伺服器預設連至 `http://localhost:8000`。自訂環境變數可覆寫這些值。Windows 與 WSL 請各自執行 `npm ci`，避免混用原生套件。

| 服務 | 連線位置 |
| --- | --- |
| 網站／API | `http://localhost:8000`／`http://localhost:8000/api` |
| 上傳照片 | `http://localhost:8000/storage/` |
| 本機資料庫工具 | `127.0.0.1:8066`，資料庫與帳號均為 `rentnest`，密碼為 `RENTNEST_DB_PASSWORD` |
| PHP 容器連線 MySQL | `mysql:3306` |

以 `docker compose stop` 停止服務、`docker compose up -d` 再次啟動。MySQL 資料保存在具名 volume；`docker compose down -v` 會刪除資料。

## 本機開發：Vite + Laravel

需要 PHP `~8.5.13`（8.5 分支）、Composer 2、Node.js 24 與 npm；PHP 需具備 Laravel／Composer 套件要求的擴充及 `pdo_sqlite`。以下使用 SQLite，從專案根目錄開始。Laravel 與 Docker 的網站入口皆使用 `8000`，請選擇其中一種方式啟動後端；使用 Docker 搭配 Vite 時，只需啟動下方的前端開發伺服器。

```sh
cd house-backend
composer install
cp .env.example .env
php artisan key:generate
```

編輯 `house-backend/.env`：設定 `DB_CONNECTION=sqlite`，刪除 `DB_DATABASE` 那一行，並填入至少 12 字元的 `DEMO_ADMIN_PASSWORD`。接著執行：

```sh
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate --seed
php artisan storage:link
php artisan serve --host=localhost --port=8000
```

另開終端機，從專案根目錄啟動前端：

```sh
cd house-frontend
npm ci
cp .env.example .env
npm run dev -- --host localhost
```

開啟 <http://localhost:5173>。前端範例已設定 `VITE_API_BASE_URL=http://localhost:8000/api` 與 `VITE_STORAGE_BASE_URL=http://localhost:8000/storage/`；圖片網址需保留尾端 `/`。修改 Vite 環境變數後需重新啟動或建置。既有 `.env` 請直接編輯，避免覆寫；PowerShell 可使用 `Copy-Item` 複製檔案。

## 展示帳號與驗證

Seeder 建立管理員 `admin@example.com` 與 100 筆虛構物件，密碼使用 `DEMO_ADMIN_PASSWORD`。既有同 email 帳號不會被覆寫；每次重跑 Seeder 都會追加 100 筆物件。物件未預建照片，可登入後自行上傳。

```sh
# Docker 環境
docker compose exec php composer test
docker compose exec php composer validate --no-check-publish

# 本機環境（house-backend 目錄）
composer test
composer validate --no-check-publish

# 前端（house-frontend 目錄）
npm test
npm run build
```

後端測試使用 SQLite `:memory:`，涵蓋認證與角色權限、物件篩選與分頁、收藏隔離、圖片替換與回滾、Repository 交易及展示資料初始化。

前端使用 Vitest、Vue Test Utils 與 happy-dom，涵蓋登入／收藏／物件狀態、API 權杖、分頁、圖片、建置網址預設值，以及頁面骨架的載入、錯誤與重試切換。測試使用模擬 API，不需啟動 Docker 或連線資料庫；`npm run test:watch` 可在開發時持續執行。瀏覽器端的完整操作流程仍需另外驗收。

資料載入統一使用 `components/common/LoadingSkeleton.vue`，提供卡片、列表、表格、詳情、個人資料、表單、選單與地圖版型；動畫會遵循減少動態效果的系統偏好。

品牌圖片統一保存在 `house-frontend/public/brand/`，由 `BrandLogo.vue` 共用橫式、反白與獨立圖標；首頁輪播使用本機 WebP 形象圖。生圖提示與輸出對照見 [imagegen-prompts.json](house-frontend/design/imagegen-prompts.json)。

## 授權與素材

專案程式碼採 [MIT License](LICENSE)；第三方套件、CDN、地圖與素材說明見 [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md)。CDN 樣式、圖示與地圖圖磚需要外部網路；首頁圖片為 AI 生成的情境示意，並非物件實拍。

目前提供本機開發與展示設定；正式部署需另外設定 HTTPS、關閉 `APP_DEBUG` 並管理環境金鑰。
