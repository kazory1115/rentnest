# 房源列表與詳細資料｜進度與交接

2026-12-14 · 第 1 輪 · [文件入口](README.md)

## 0. 輪次摘要
第 1 輪完成。

## 1. 目標
首頁和後台共用房源查詢，精簡回應前需要盤點所有讀取欄位。

## 2. 進度總覽
TASK-001、TASK-002 已完成。

## 3. 驗證結果
- 2026-12-15，起始版本 2b74c42。PHP 8.5.13、SQLite :memory:，PROPERTY_CARD_PROFILE=1。12 筆各 4 圖，舊版 12 SQL／30713 bytes。主查詢使用 properties_location_index，created_at 排序需暫存 B-tree。
- 隔離 PHPUnit --filter=Property 通過 52 項 308 斷言。卡片 4 SQL／4292 bytes，limit=1 仍 4 SQL，驗證分頁、排序、首圖、完整詳情、本人隔離、臺／台別名、422 和 404。隔離 npm test -- --no-cache 131 項與 npm run build 通過。

- Larastan 比對 2b74c42 後，將分頁回傳型別對齊 Laravel 實際提供 through 的 LengthAwarePaginator。全量檢查回到原有 53 項，php artisan test --compact 通過 94 項、629 斷言。

## 4. 待辦
本輪無。

## 5. 已完成任務
- TASK-001 · done　在同一批含多圖的 12 筆資料上記錄 SQL 次數、JSON bytes、查詢計畫和前端取用欄位。
- TASK-002 · done　依 [R-001](decision_log.md) 完成整合，涵蓋 CI-1 與 D-1。

## 6. 執行決策
首頁與公開列表請求 view=card，保留預設、後台與本人完整回應，詳情單獨序列化。

## 7. 風險與缺口
SQLite 照片視窗查詢有掃描及排序成本，尚未量測 MySQL。未加索引。

## 8. 已解問題
Q-001 已記錄於 [決策](decision_log.md) §4。

## 9. 交接
後續整合重跑 §3，提交可由 Git 依本目錄查詢。見 [交接索引](handoff.json)。
