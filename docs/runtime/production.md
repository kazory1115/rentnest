# RentNest 單機部署與復原

本方案使用 Linux、Docker Compose、MySQL 8.4 與同機 HTTPS 反向代理。下列命令從專案根目錄的同一個 shell 執行。開發環境仍用原本的 docker-compose.yml。正式環境使用獨立的 Compose 專案和資料卷，沒有掛載原始碼或主機資料庫連接埠。

## 上線前

1. 先準備網域、憑證與反向代理。將流量送到本機 127.0.0.1:18080，代理要保留 Host、覆寫 X-Real-IP 為實際客戶端 IP，並允許 30 MiB 的請求。容器內 Nginx 假設外層已完成 HTTPS，請勿直接對外開放。Tailwind 樣式與 Font Awesome 字型隨映像提供。地圖圖磚仍需瀏覽器連線至 OpenStreetMap。
2. 將 [環境範本](../../docker/production.env.example) 複製到專案外的受限位置，例如 /etc/rentnest/production.env，權限 600。RENTNEST_URL 填公開 HTTPS 網址，不含路徑與結尾斜線。每個資料庫密碼分別使用一次 `openssl rand -hex 32` 的輸出。全新環境的 RENTNEST_APP_KEY 使用 `base64:` 加上 `openssl rand -base64 32` 的輸出。原系統升級或還原時保留原金鑰與網域。請勿提交環境檔、將值貼入紀錄，或把不同環境的同名變數留在 shell 中。
3. 確認磁碟容量、異地備份目的地與復原窗口。切換既有站台前先完成下方的備份與還原演練。資料庫與圖片需成對保存，金鑰與版本識別另外保管。確認沒有其他排程處理同一資料庫。

## 第一次啟動

```sh
export COMPOSE_PROJECT_NAME=rentnest-production
export RENTNEST_RELEASE=$(git rev-parse --short HEAD)
env_file=/etc/rentnest/production.env
dc() { docker compose --env-file "$env_file" -f compose.production.yaml --profile scheduler "$@"; }
dc config --quiet
dc build php nginx
dc up -d --no-build --wait mysql php
dc exec -T php php artisan migrate --force
dc exec -T php php artisan db:seed --class=CatalogSeeder --force
dc exec -T php php artisan schedule:list
dc up -d --no-build --wait nginx scheduler
dc ps
```

CatalogSeeder 只補齊分類、房型及設備等選項。只在新資料庫或確定要補回預設選項時執行。正式映像不含展示 Seeder。帳號可透過前台註冊，首位管理員需另外經授權建立。排程每小時重試最多 200 筆待刪圖片。若已有外部排程，只啟動 nginx，保留一個排程來源。

## 驗收

- 以公開網址確認 /up、/category/rent、/api/attributes，分別檢查 Laravel、前端路由及資料庫。核對分類含 rent、buy、transfer。容器健康檢查只涵蓋 Laravel 啟動與前端入口。
- 用測試帳號確認登入、刊登、圖片網址、收藏與登出。重新建立 PHP 與 Nginx 容器後，原圖仍應可讀。確認 /.env 及 /storage/test.php 回傳 404。
- 檢查 `dc logs --tail 100 php scheduler nginx`，設定主機日誌輪替、磁碟監控與排程失敗通知。備份排程和外層 HTTPS 由主機管理，本專案不自動啟用。

## 備份與升級

先讓外層代理顯示維護頁，等待請求、上傳和清理作業結束，暫停外部寫入與排程。保持 mysql 和 php 運行。備份目錄須位於專案外且尚不存在，父目錄須可寫入。

```sh
dc stop nginx scheduler
snapshot=/var/backups/rentnest/$(date -u +%Y%m%dT%H%M%SZ)
sh docker/snapshot.sh backup "$env_file" "$snapshot"
(cd "$snapshot" && sha256sum -c SHA256SUMS)
```

確認成功後將整個目錄加密保存至異地。若只做備份，執行 `dc up -d --no-build --wait nginx scheduler` 並完成驗收。若要升級，先保留舊映像標籤、程式版本與設定，再選定新版本，更新 RENTNEST_RELEASE，建置 php 和 nginx，啟動新 php、執行 migrate，最後啟動 nginx 與 scheduler。驗收通過後才解除維護。不要在升級時刪除資料卷或重新生成金鑰。

## 還原演練與回退

用另一個 shell，設定新的 COMPOSE_PROJECT_NAME、獨立的環境檔和未使用的 HTTP 連接埠。使用備份對應的程式版本與 APP_KEY，沿用上方 dc 函式，將 snapshot 指向可信的備份目錄。先建置並只啟動 mysql 與 php，**還原前不要執行 migration 或 seeder**。

```sh
dc build php nginx
dc up -d --no-build --wait mysql php
sh docker/snapshot.sh restore "$env_file" "$snapshot"
dc exec -T php php artisan migrate:status
dc up -d --no-build --wait nginx
```

還原會核對兩個檔案的校驗值，遇到非空資料庫或圖片卷即停止。還原中斷時保留現場，換全新的專案再試。比對資料量、抽查照片與 API 後才可切換流量。若新舊資料結構不相容，使用還原完成的舊版本實例回退，確認備份後的新增資料如何處理，並避免兩個實例同時接受寫入或執行排程。
