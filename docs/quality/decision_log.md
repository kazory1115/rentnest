# 自動化回歸與瀏覽器測試｜規則與證據

## 1. 有效規則與待確認提案

### R-001　決定 · 有效

PR 平行跑前後端回歸，同時以隔離資料執行瀏覽器冒煙測試。

2026-12-15 需求方授權採建議方案。每次 PR、main 更新及手動觸發時，前端、後端與 Chromium 平行執行。自 2026-12-22 起，E2E 與應用程式、測試的靜態檢查和格式檢查分開列出，全部必須通過。落點見 [契約](contract.md) §3 與 F-001。驗收見 [契約](contract.md) §10。

## 2. 廢棄規則

本輪尚無廢棄規則。

## 3. 事實清單

F-001　package.json 有 Vitest 與 build，PHPUnit 強制 SQLite 記憶體資料庫。git ls-files 未列 GitHub workflows。

2026-12-14 核對 `2b74c42`。重驗位置為 [package.json:7](../../house-frontend/package.json#L7)、[phpunit.xml:30](../../house-backend/phpunit.xml#L30)、[composer.json:55](../../house-backend/composer.json#L55)。

## 4. 待決問題

Q-001　Playwright 每次 PR 執行或先排程執行？ 已答 2026-12-15 → R-001。
