# 收藏與跨頁狀態｜共用邊界 1.0

## 1. 目的
收藏超過十筆後，清單和卡片的愛心可能各自顯示不同結果。

## 2. 現況
[程式證據](decision_log.md) F-001。

## 3. 分工與接入提案
favorite.js 對卡片與詳情提供 isFavorite(id) 與 toggleFavorite(property) → Promise<boolean>，布林表示寫入成功。清單頁自行管理分頁，Repository 限定本人查詢。

## 4. 輸入與輸出
依 [契約](contract.md) §3 與 R-001（推論，待確認 Q-001）。

## 5. 最小接入
串接分頁與完整 ID 狀態，讓 PropertyCard 只在成功移除時通知父層。

## 6. 相容性
- CI-1　兩個帳號共用同一房源時互不改動對方的收藏。

## 7. 完成條件
- D-1　跨頁、失敗與登出切換測試都通過。同時檢查 [功能驗收](feature_spec.md) AC-001。
