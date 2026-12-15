# 自動化回歸與瀏覽器測試｜進度與交接

2026-12-15 · 第 1 輪 · [文件入口](README.md)

## 0. 輪次摘要
第 1 輪完成。

## 1. 目標
專案已有前後端測試，需把能重跑的檢查串成一條流程。

## 2. 進度總覽
TASK-001、TASK-002 已完成。

## 3. 驗證結果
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

## 6. 執行決策
每次 PR、main 更新及手動觸發時，前端、後端與 Chromium 平行執行。E2E 新程式強制靜態檢查，既有全量問題單列。

## 7. 風險與缺口
本機驗證未觸發遠端 Actions。全量 Pint 尚有 1 個檔案、Larastan 53 項、ESLint 13 項、Prettier 60 個檔案。Vue 編譯器另提示可移除巨集匯入。

## 8. 已解問題
Q-001 已記錄於 [決策](decision_log.md) §4。

## 9. 交接
重驗見 §3，提交可由 Git 依本目錄查詢。見 [交接索引](handoff.json)。
