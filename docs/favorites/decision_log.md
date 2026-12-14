# 收藏與跨頁狀態｜規則與證據

## 1. 有效規則與待確認提案

### R-001　決定 · 有效

清單逐頁顯示，愛心獨立同步；取消失敗保留原卡片。

2026-12-14 需求方授權採建議方案。分頁清單搭配本人專用 GET /api/my-favorites/ids，取消成功才通知清單刷新。落點見 [契約](contract.md) §3 與 F-001。驗收見 [功能規格](feature_spec.md) AC-001。

## 2. 廢棄規則

本輪尚無廢棄規則。

## 3. 事實清單

F-001　FavoriteService 預設每頁 10 筆。清單與 store 各讀第一頁，store 捕捉切換錯誤後卡片仍 emit。

2026-12-14 核對 `2b74c42`。重驗位置為 [FavoriteService.php:23](../../house-backend/app/Services/FavoriteService.php#L23)、[favorite.js:16](../../house-frontend/src/stores/favorite.js#L16)、[PropertyCard.vue:164](../../house-frontend/src/components/PropertyCard.vue#L164)、[MyFavoritesView.vue:61](../../house-frontend/src/views/shared/MyFavoritesView.vue#L61)。

## 4. 待決問題

Q-001　愛心來源選獨立 ID 清單或逐頁彙整？ 已答 2026-12-14 → R-001。
