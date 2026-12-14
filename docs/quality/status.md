# 自動化回歸與瀏覽器測試｜進度與交接

2026-12-14 · 第 1 輪 · [文件入口](README.md)

## 0. 輪次摘要
第 1 輪進行中。

## 1. 目標
專案已有前後端測試，需把能重跑的檢查串成一條流程。

## 2. 進度總覽
TASK-001 `todo` → TASK-002 `blocked`。實作另待 Q-001。

## 3. 驗證結果
- 2026-12-14 已核對 1 組 [原始碼證據](decision_log.md) F-001，基準 `git rev-parse --short HEAD` 為 `2b74c42`。
- ⏳ TASK-001 基線與測例。⏳ TASK-002 實作回歸。尚無執行結果。

## 4. 待辦
### TASK-001　建立基線 · todo
依據 F-001。現缺可重跑的比較結果。盤點 lockfile、PHP 擴充及 Node 版本，分別執行既有測試，記錄 lint 基線。可先獨立進行，完成時附環境、步驟與結果。

### TASK-002　整合與回歸 · blocked
前置為 TASK-001 與 Q-001 的答覆。依 [R-001](decision_log.md) 建立 workflow 與 Playwright 搜尋、登入、收藏、登出流程，分階段引入 Pint、Larastan、ESLint、Prettier。完成時附 [相容與交付證據](contract.md) CI-1、D-1。

## 5. 已完成任務
本輪尚未完成工程任務。

## 6. 執行決策
這一輪先建立文件，程式與測試另行處理。

## 7. 風險與缺口
未定案前避免把提案寫成既定預期。見 [Q-001](decision_log.md) §4。

## 8. 已解問題
本輪尚無。

## 9. 交接
從 TASK-001 開始，完成後同步 [交接索引](handoff.json)。
