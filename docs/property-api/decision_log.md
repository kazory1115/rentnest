# 房源列表與詳細資料｜規則與證據

## 1. 有效規則與待確認提案

### R-001　決定 · 有效

以可選的卡片投影縮減查詢，原始回應保留給既有使用端。

2026-12-15 需求方授權採建議方案。首頁與公開列表請求 view=card，保留預設、後台與本人完整回應，詳情單獨序列化。落點見 [契約](contract.md) §3 與 F-001。驗收見 [契約](contract.md) §10。

## 2. 廢棄規則

本輪尚無廢棄規則。

## 3. 事實清單

F-001　paginate 與 loadDetails 使用 DETAIL_RELATIONS，管理頁也讀公共列表。卡片只讀第一張圖。

2026-12-14 核對 `2b74c42`。重驗位置為 [EloquentPropertyRepository.php:45](../../house-backend/app/Repositories/Eloquent/EloquentPropertyRepository.php#L45)、[PropertyManagementView.vue:71](../../house-frontend/src/views/admin/PropertyManagementView.vue#L71)、[PropertyCard.vue:19](../../house-frontend/src/components/PropertyCard.vue#L19)、[ListPropertiesRequest.php:99](../../house-backend/app/Http/Requests/Property/ListPropertiesRequest.php#L99)。

## 4. 待決問題

Q-001　先加 view=card 還是協調所有使用端一次改版？ 已答 2026-12-15 → R-001。
