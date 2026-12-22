# 自動化回歸與瀏覽器測試｜進度與交接

2026-12-22 · 第 4 輪 · [文件入口](README.md)

## 0. 輪次摘要
新增本機樣式與圖示字型驗收，三角色 Chromium 測試共 11 項。

## 1. 目標
專案已有前後端測試，需把能重跑的檢查串成一條流程。

## 2. 進度總覽
TASK-001 至 TASK-005 已完成。

## 3. 驗證結果

### 2026-12-22 第 4 輪

- 封鎖外部請求執行 `npm run test:e2e`，11 項通過。另通過 Vitest 149 項、ESLint、Prettier 與前端建置。
- 在正式建置預覽確認註冊頁沒有外部請求，390 與 1280 像素寬度分別顯示手機與桌面導覽。註冊按鈕的無障礙名稱為「註冊」。
- 以 docker/web.Dockerfile 重新執行 npm ci 與建置。隔離網路驗證 nginx -t、授權檔及三種 WOFF2 字型。地圖圖磚仍需連線至 OpenStreetMap。

### 2026-12-22 第 3 輪

在隔離目錄執行 `npm run test:e2e`，Chromium 10 項通過。E2E 的 Pint 與 Larastan、Vitest 149 項、ESLint、Prettier 與前端建置通過。

- 房客與屋主註冊後直接進入首頁與儀表板，編輯個人資料後重新載入確認姓名。
- 房客從清單收藏，在詳情取消，回收藏頁確認清空。登出後舊權杖回傳 401。
- 屋主分別刊登租賃、買賣及頂讓物件，驗證 PNG 在公開詳情與屋主列表載入。修改標題與價格後，從編輯頁與公開詳情確認結果，刪除後確認原始物件仍在。
- 管理員新增使用者、改為刊登者，透過登入與屋主 API 驗證原密碼和新權限，再刪除測試帳號。

圖片使用專案現有的 icon-32.png，透過隔離測試目錄儲存及讀取，不依賴開發環境的 storage 連結。

### 2026-12-22 第 2 輪

在隔離目錄重用相同鎖檔的依賴，逐檔核對前後端程式碼。Pint、Larastan、ESLint 與 Prettier 全部通過。PHPUnit 通過 94 項（633 個斷言），Vitest 通過 149 項，前端建置成功。Chromium 通過 4 項，涵蓋找房者、屋主、管理員與跨斷點版面。

### 2026-12-15

隔離目錄依鎖檔執行 npm ci、composer install，核對 281 個專案檔案。npm test 通過 146 項，npm run build 成功。PHP 8.5.13、Node 24.12.0，php artisan test --compact 通過 94 項、629 斷言。npm run test:e2e 通過找房者、屋主、管理員 3 項，包含登入返回、收藏重載、403 及登出後 401。

- PHPUnit 強制 testing 與 SQLite :memory:。Chromium 使用獨立暫存資料庫和隨機密鑰，封鎖外部連線。重跑方式見 [專案說明](../../README.md)。
- 設定 RENTNEST_E2E_FAIL_PROBE=1 執行 npm run test:e2e -- --grep "failure probe" 回傳 1。steps.json 指出 smoke.e2e.js 第 111 行，無輸入值或權杖。移除變數重跑後報告為 passed。
- composer validate、php vendor/bin/pint --test tests/E2E、composer lint:types、npm run lint:e2e 與 npm run format:check 通過。
- 同工具全量比對，Pint --test app tests/Feature tests/Unit 由 2 檔降為 1 檔，composer lint:types:baseline 53 → 53，npm run lint:baseline 16 → 13，npm run format:baseline 61 → 60。按相對路徑與問題比對無新增，格式檢查按檔案比對。

## 4. 待辦
本輪無。

## 5. 已完成任務
- TASK-001 · done　盤點 PHP、Node 及鎖檔，重建 2b74c42 並以同版工具比對。
- TASK-002 · done　依 [R-001](decision_log.md) 整合，驗收涵蓋 AC-001、CI-1 與 D-1。
- TASK-003 · done　修正模型型別、測試與 Vue 元件，統一格式並取消四個步驟的失敗豁免。
- TASK-004 · done　補上三角色操作與重新載入驗證，修正註冊導向、刊登通知及收藏狀態提示。
- TASK-005 · done　改用本機 Tailwind 與 Font Awesome，驗證導覽斷點與字型載入。

## 6. 執行決策
每次 PR、main 更新及手動觸發時，前端、後端與 Chromium 平行執行。自 2026-12-22 起，E2E 與應用程式、測試的靜態檢查和格式檢查分開列出，全部必須通過。

## 7. 風險與缺口
本輪僅本機驗證，尚未推送。先前遠端成功紀錄對應 55c6177，未涵蓋本輪變更。

## 8. 已解問題
Q-001 已記錄於 [決策](decision_log.md) §4。

## 9. 交接
重驗見 §3，提交可由 Git 依本目錄查詢。見 [交接索引](handoff.json)。
