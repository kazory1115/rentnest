# 找房篩選與搜尋結果｜規則與證據

## 1. 有效規則與待確認提案

### R-001　推論 · 待確認

只有最後一次搜尋可更新結果、錯誤與骨架，網址可還原條件和頁碼。

依據 F-001，須先確認 Q-001。落點見 [契約](contract.md) §3 與 F-001。驗收見 [功能規格](feature_spec.md) AC-001。

## 2. 廢棄規則

本輪尚無廢棄規則。

## 3. 事實清單

F-001　store 每次回應都寫入列表並在 finally 結束載入。分類頁換頁直接呼叫 store，篩選器依數字 1 顯示出租條件。

2026-12-14 核對 `2b74c42`。重驗位置為 [property.js:25](../../house-frontend/src/stores/property.js#L25)、[PropertyListView.vue:72](../../house-frontend/src/views/public/PropertyListView.vue#L72)、[PropertyFilter.vue:395](../../house-frontend/src/components/PropertyFilter.vue#L395)、[PropertyCard.vue:89](../../house-frontend/src/components/PropertyCard.vue#L89)、[PropertyForm.vue:356](../../house-frontend/src/components/PropertyForm.vue#L356)。

## 4. 待決問題

Q-001　網址在按下套用時更新，或每次變更都更新？ open，影響 R-001 與 TASK-002，可先做 TASK-001。
