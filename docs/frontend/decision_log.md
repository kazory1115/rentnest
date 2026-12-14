# 前端元件與 API 分工｜規則與證據

## 1. 有效規則與待確認提案

### R-001　決定 · 有效

先拆無狀態欄位與查詢轉換，瀏覽計數獨立處理。

2026-12-15 需求方授權採建議方案。先顯示詳情及現有瀏覽數，計數獨立更新。地區、價格、圖片、圖庫與資料轉換分離。落點見 [契約](contract.md) §3 與 F-001。驗收見 [契約](contract.md) §10。

## 2. 廢棄規則

本輪尚無廢棄規則。

## 3. 事實清單

F-001　PropertyForm 負責載入目錄，PropertyFilter 轉換條件，詳情先等瀏覽計數再讀房源。

2026-12-14 核對 `2b74c42`。重驗位置為 [PropertyForm.vue:978](../../house-frontend/src/components/PropertyForm.vue#L978)、[PropertyFilter.vue:904](../../house-frontend/src/components/PropertyFilter.vue#L904)、[PropertyDetailView.vue:667](../../house-frontend/src/views/public/PropertyDetailView.vue#L667)。

## 4. 待決問題

Q-001　可接受詳情先顯示上次的瀏覽數，或必須等待最新值？ 已答 2026-12-15 → R-001。
