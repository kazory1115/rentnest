# 前端元件與 API 分工｜規則與證據

## 1. 有效規則與待確認提案

### R-001　推論 · 待確認

先拆無狀態欄位與查詢轉換，瀏覽計數獨立處理。

依據 F-001，須先確認 Q-001。落點見 [契約](contract.md) §3 與 F-001。驗收見 [契約](contract.md) §10。

## 2. 廢棄規則

本輪尚無廢棄規則。

## 3. 事實清單

F-001　PropertyForm 負責載入目錄，PropertyFilter 轉換條件，詳情先等瀏覽計數再讀房源。

2026-12-14 核對 `2b74c42`。重驗位置為 [PropertyForm.vue:978](../../house-frontend/src/components/PropertyForm.vue#L978)、[PropertyFilter.vue:904](../../house-frontend/src/components/PropertyFilter.vue#L904)、[PropertyDetailView.vue:667](../../house-frontend/src/views/public/PropertyDetailView.vue#L667)。

## 4. 待決問題

Q-001　可接受詳情先顯示上次的瀏覽數，或必須等待最新值？ open，影響 R-001 與 TASK-002，可先做 TASK-001。
