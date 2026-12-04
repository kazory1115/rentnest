# RentNest｜租屋探索與刊登平台

A full-stack rental platform built with Vue 3 and Laravel.

RentNest 延續既有個人開發的租屋平台，整理為獨立公開展示的全端作品，採 Vue 3 SPA 與 Laravel API 分離架構，涵蓋找房、收藏、屋主刊登及管理員操作流程。專案中的展示帳號、物件文案、地址與座標由程式產生，均為虛構情境，不代表實際可承租、購買或頂讓的物件，也不提供仲介或諮詢服務。首頁情境照片為第三方素材，並非展示物件的實拍。

## 現有功能

| 使用者 | 已實作內容 |
| --- | --- |
| 訪客 | 首頁熱門與分類物件、租屋／買賣／頂讓列表、關鍵字與地區／價格／房型／屬性篩選、分頁、物件詳情、多圖瀏覽、地圖、複製網址分享 |
| 會員 | 註冊、登入、登出、個人資料更新、加入／移除收藏與收藏清單 |
| 屋主 | 管理自己的物件、刊登／編輯／刪除物件、上傳照片、設定各類屬性與經緯度 |
| 管理員 | 使用者與物件管理；特色、傢俱、設備、生活機能、交通選項的 CRUD API |

買賣與頂讓是既有分類，這次整理保留其流程。屬性管理已有 API，尚無獨立的管理介面。忘記密碼、站內訊息、線上付款、預約看房與 CI/CD 尚未實作；詳細待辦見 [TODO.md](TODO.md)。

## 架構與技術

- 前端：Vue 3 Composition API、Vue Router、Pinia、Axios、Vite、Swiper、Leaflet；Tailwind CSS 與 Font Awesome 目前由 CDN 載入。
- 後端：Laravel 12、PHP 8.4.1+（以鎖定套件需求為準）、Eloquent、Laravel Sanctum 個人存取權杖、Form Request 驗證與角色權限中介層。
- 資料與檔案：MySQL 或 SQLite、資料庫 migration／factory／seeder、Laravel public storage。
- 測試：既有 PHPUnit 功能與單元測試涵蓋認證、權限、物件、圖片、收藏、使用者及屬性管理。

```text
house-frontend/       Vue SPA、畫面與狀態管理
house-backend/        Laravel API、資料庫與測試
nginx.conf           本機容器的 /api、/storage 與 SPA 路由範例
docker-compose.yml.example
Dockerfile Example   選用的本機容器環境
```

保留既有資料夾名稱，套件與品牌識別使用 RentNest。後端服務層集中處理查詢、物件關聯、圖片與檔案清理；前端路由按頁面延遲載入，避免管理畫面與地圖依賴都進入首次載入。

## 本機啟動

需要符合鎖定套件需求的 PHP 8.4.1+、Composer 2、Node.js 20.19+ 或 22.12+ 與 npm。PHP 請啟用 PDO、mbstring、fileinfo、intl、XML 等 Laravel／套件所需擴充；下列 SQLite 流程另需 `pdo_sqlite`。若使用 MySQL 則需要 `pdo_mysql`。PHP 版本仍須通過 `composer check-platform-reqs`；框架的最低版本宣告與目前鎖定依賴的實際需求可能不同。

以下指令從 Repo 根目錄 `rentnest` 開始，不需要原開發機或遠端伺服器。

### 1. 後端與展示資料

```sh
cd house-backend
composer install
cp .env.example .env
php artisan key:generate
```

Windows PowerShell 可用 `Copy-Item .env.example .env` 取代 `cp`。所有 `.env` 均已忽略，不應提交。

編輯剛建立的 `house-backend/.env`：

- 最快的本機方式：設定 `DB_CONNECTION=sqlite`，刪除 `DB_DATABASE` 那一行，讓 Laravel 使用預設的 `database/database.sqlite`。
- 使用 MySQL：先建立 `rentnest` 資料庫與專用帳號，再將範例中的 localhost、帳號及密碼改為自己的本機設定。
- 將 `DEMO_ADMIN_PASSWORD` 設為自己選定、至少 12 個字元的私有密碼；不要把它寫進公開文件。

使用 SQLite 時先建立檔案（MySQL 跳過此步）：

```sh
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
```

接著初始化新資料庫並啟動後端：

```sh
php artisan migrate --seed
php artisan storage:link
php artisan serve --host=localhost --port=8000
```

Seeder 建立 `demo-admin@example.test` 展示管理員及 100 筆合成物件，不含真實電話或 LINE 帳號；密碼來自自己的環境設定。已有同 email 帳號時不覆寫其資訊或密碼。每次重跑 Seeder 都會再新增 100 筆物件，因此僅在需要展示資料時執行。這些指令不會刪除既有資料，請勿為了整理作品而對既有資料庫執行 `migrate:fresh`。

後端入口為 <http://localhost:8000>，API 使用 `/api`，上傳圖片使用 `/storage/`。未設定展示密碼時 Seeder 會在寫入資料前停止並提示設定。

### 2. 前端

另開終端機，從 Repo 根目錄執行：

```sh
cd house-frontend
npm ci
cp .env.example .env
npm run dev -- --host localhost
```

開啟 <http://localhost:5173>。環境範例已設定：

```dotenv
VITE_API_BASE_URL=http://localhost:8000/api
VITE_STORAGE_BASE_URL=http://localhost:8000/storage/
```

圖片基底網址需保留結尾的 `/`。更新 Vite 環境變數後需重啟 dev server 或重新建置。

### 3. 建議展示流程

先以訪客瀏覽租屋、篩選及詳情地圖；註冊找房者測試收藏，再註冊屋主測試刊登、圖片及自己的物件管理。管理員使用自己在 Seeder 中設定的密碼登入。這個專案不提供公開共用的管理員密碼。

## 驗證與建置

```sh
cd house-backend
php artisan test
composer validate --no-check-publish
```

測試的 `phpunit.xml` 使用 SQLite `:memory:`，不需連接本機或遠端的展示資料庫。

```sh
cd house-frontend
npm run build
npm run preview -- --host localhost
```

`preview` 只提供靜態前端，仍需另啟後端。前端目前沒有獨立的測試或 lint 指令；建置成功不代表已完成所有瀏覽器操作驗收。

## 選用：本機 Docker Compose

Repo 保留原有容器設定並完成 localhost、路徑與示例憑證整理。PHP、Node、MySQL 與映像安全升級將另批提交；本批尚未驗證舊容器組合與目前鎖定套件的相容性，請優先使用上述本機啟動流程。

`Dockerfile Example`、`docker-compose.yml.example` 與 `nginx.conf` 為本機容器參考。Compose 範例讀取根目錄 `.env` 的 `RENTNEST_DB_PASSWORD` 與 `RENTNEST_DB_ROOT_PASSWORD`；只提供空白範例，不包含共用密碼。後端環境檔位於 `house-backend/.env`。

前後端路由範例使用 `/api`、`/storage/` 及 SPA fallback；容器入口為 <http://localhost:8080>。本批未提供正式 HTTPS、自動部署或已通過 CVE 掃描的宣稱。若使用既有資料庫，請保留其資料與 volume，不執行清空或重建資料庫的指令。

## 公開狀態、素材與限制

- 整理前檢查：新 Repo 的 `main` 當時尚無 commit 或 remote，未帶入舊 Repo 歷史；後續本地提交與 remote 設定依使用者指示處理，不變更遠端公開狀態。
- 本次未發現資料庫檔案或上傳照片；既有資料庫與上傳目錄沒有被刪除或重設。
- 首頁三張情境圖的原始照片頁、作者與個別授權仍需確認；詳見 [PUBLIC_READINESS.md](PUBLIC_READINESS.md) 與 [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md)。
- 地圖圖磚、CDN 樣式、圖示與首頁照片需要網路；尚未提供離線展示保證。
- 如要公開部署，請重新產生應用金鑰、使用自己的資料庫與私有密碼、關閉 `APP_DEBUG`，並完成實際主機的瀏覽器驗收。

專案保留 [MIT License](LICENSE)；第三方套件、圖片、字型與圖磚依各自授權，不包含在專案 MIT 宣告內。未變更第三方套件的版權與授權文件。
