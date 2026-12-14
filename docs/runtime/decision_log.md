# 本機啟動與圖片清理排程｜規則與證據

## 1. 有效規則與待確認提案

### R-001　推論 · 待確認

保留 8000 預覽，另提供 HMR 與單一排程執行者。

依據 F-001，須先確認 Q-001。落點見 [契約](contract.md) §3 與 F-001。驗收見 [契約](contract.md) §10。

## 2. 廢棄規則

本輪尚無廢棄規則。

## 3. 事實清單

F-001　Nginx 在 8000 提供 dist，Compose 未列 scheduler。Laravel 已宣告每小時清理，不能據此排除外部排程。

2026-12-14 核對 `2b74c42`。重驗位置為 [docker-compose.yml:6](../../docker-compose.yml#L6)、[nginx.conf:5](../../nginx.conf#L5)、[console.php:23](../../house-backend/routes/console.php#L23)、[PropertyImageService.php:115](../../house-backend/app/Services/Property/PropertyImageService.php#L115)。

## 4. 待決問題

Q-001　排程使用 Compose 常駐程序或交給主機 cron？ open，影響 R-001 與 TASK-002，可先做 TASK-001。
