# 自動化回歸與瀏覽器測試｜規則與證據

## 1. 有效規則與待確認提案

### R-001　推論 · 待確認

PR 平行跑前後端回歸，再以隔離資料執行瀏覽器冒煙測試。

依據 F-001，須先確認 Q-001。落點見 [契約](contract.md) §3 與 F-001。驗收見 [契約](contract.md) §10。

## 2. 廢棄規則

本輪尚無廢棄規則。

## 3. 事實清單

F-001　package.json 有 Vitest 與 build，PHPUnit 強制 SQLite 記憶體資料庫。git ls-files 未列 GitHub workflows。

2026-12-14 核對 `2b74c42`。重驗位置為 [package.json:7](../../house-frontend/package.json#L7)、[phpunit.xml:30](../../house-backend/phpunit.xml#L30)、[composer.json:55](../../house-backend/composer.json#L55)。

## 4. 待決問題

Q-001　Playwright 每次 PR 執行或先排程執行？ open，影響 R-001 與 TASK-002，可先做 TASK-001。
