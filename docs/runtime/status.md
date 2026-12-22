# 本機啟動與圖片清理排程｜進度與交接

2026-12-22 · 第 2 輪 · [文件入口](README.md)

## 0. 輪次摘要
已完成[單機部署與復原](production.md)的本機演練，尚未部署至公開主機。

## 1. 目標
本機入口與建置產物容易混淆，另需確認失敗的圖片清理有人執行。

## 2. 進度總覽
TASK-001 至 TASK-003 已完成。

## 3. 驗證結果

### 2026-12-22 單機部署演練

- WSL、Docker 29.1.3、Compose 5.0.1，使用兩個獨立專案與一次性設定。建置正式 PHP、Nginx 映像，執行 MySQL migration 與兩輪 CatalogSeeder。PHPUnit 95 項、641 個斷言通過，含重跑不新增使用者或房源的測例。
- Nginx 設定、健康檢查、前端深層路由、分類 API、圖片讀取及敏感路徑 404 通過。啟動獨立 scheduler，核對每小時清理設定並手動執行空佇列。
- 驗證運行中的網站與排程會阻擋備份，非空目標拒絕還原。停機備份後還原至另一個新專案，核對三類房源及 PNG 檔案內容。

### 2026-12-14 本機開發環境
- 2026-12-14，起始版本 2b74c42。WSL Ubuntu 24.04，Compose v5.0.1。現行 mysql、nginx、php，使用者與可見系統 cron、Windows 排程、PHP 排程程序皆未見重複。
- docker compose --profile scheduler config --quiet、nginx -t、schedule:list 通過。隔離 Nginx 分類及測試圖 200、缺 dist 503。Chromium 直訪 8000 顯示租屋列表，/api/attributes 200。隔離 Vite 15173 熱更新保留頁面狀態，還原並建置後 18000 預覽同文。PHPUnit --filter=PropertyImageCleanup|pending_image_cleanup 通過 3 項 18 斷言，模擬磁碟故障後兩輪只刪除一次。

## 4. 待辦
正式主機的 HTTPS、首位管理員、異地備份、日誌告警與實際上線驗收仍待安排。

## 5. 已完成任務
- TASK-001 · done　列出冷啟動環境、現有排程來源與兩種前端模式，保存去識別化檢查結果。
- TASK-002 · done　依 [R-001](decision_log.md) 完成整合，涵蓋 CI-1 與 D-1。
- TASK-003 · done　新增獨立的正式部署配置、分類初始化與備份還原演練。

## 6. 執行決策
採明確啟用的單一 Compose scheduler，先排除外部排程，保留 8000 和既有資料卷。

## 7. 風險與缺口
未在使用者環境啟動 scheduler 或替換 8000 的 dist，切換前仍須確認其他主機排程。

## 8. 已解問題
Q-001 已記錄於 [決策](decision_log.md) §4。

## 9. 交接
後續整合重跑 §3，提交可由 Git 依本目錄查詢。見 [交接索引](handoff.json)。
