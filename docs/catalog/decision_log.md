# 分類與設備共用載入｜規則與證據

## 1. 有效規則與待確認提案

### R-001　決定 · 有效

並行讀取共用一次請求，失敗後可再次載入。

2026-12-14 需求方授權採建議方案。成功資料含空目錄沿用到重整，修改成功後呼叫 invalidateAttributes()。落點見 [契約](contract.md) §3 與 F-001。驗收見 [功能規格](feature_spec.md) AC-001。

## 2. 廢棄規則

本輪尚無廢棄規則。

## 3. 事實清單

F-001　啟動與篩選器掛載都呼叫 fetchAttributes，方法直接送出 GET。

2026-12-14 核對 `2b74c42`。重驗位置為 [main.js:43](../../house-frontend/src/main.js#L43)、[attributes.js:35](../../house-frontend/src/stores/attributes.js#L35)、[PropertyFilter.vue:971](../../house-frontend/src/components/PropertyFilter.vue#L971)、[PropertyForm.vue:978](../../house-frontend/src/components/PropertyForm.vue#L978)。

## 4. 待決問題

Q-001　成功資料沿用到頁面重整，或設定限時快取？ 已答 2026-12-14 → R-001。
