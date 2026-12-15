# 找房篩選與搜尋結果｜規則與證據

## 1. 有效規則與待確認提案

### R-001　決定 · 有效

只有最後一次搜尋可更新結果、錯誤與骨架，網址可還原條件和頁碼。

2026-12-15 需求方授權採建議方案。按套用時更新網址，分頁與返回沿用已套用條件，交易語意依分類 slug。落點見 [契約](contract.md) §3 與 F-001。驗收見 [功能規格](feature_spec.md) AC-001。

### R-002　決定 · 有效

2026-12-15 依需求方提供的兩頁畫面與保留舊條件的要求。首頁與列表共用搜尋列、地區選擇器、金額換算和進階篩選。兩個入口均保留關鍵字、類型、房衛、坪數、建築年份、樓層、租屋要求、特色、設備、家具、生活機能與交通。按搜尋才更新結果，取消進階編輯保留開啟前的草稿。見 [契約](contract.md) §3 與 [驗收](feature_spec.md) AC-002。

## 2. 廢棄規則

本輪尚無廢棄規則。

## 3. 事實清單

F-001　store 每次回應都寫入列表並在 finally 結束載入。分類頁換頁直接呼叫 store，篩選器依數字 1 顯示出租條件。

2026-12-14 核對 `2b74c42`。重驗位置為 [property.js:25](../../house-frontend/src/stores/property.js#L25)、[PropertyListView.vue:72](../../house-frontend/src/views/public/PropertyListView.vue#L72)、[PropertyFilter.vue:395](../../house-frontend/src/components/PropertyFilter.vue#L395)、[PropertyCard.vue:89](../../house-frontend/src/components/PropertyCard.vue#L89)、[PropertyForm.vue:356](../../house-frontend/src/components/PropertyForm.vue#L356)。

## 4. 待決問題

Q-001　網址在按下套用時更新，或每次變更都更新？ 已答 2026-12-15 → R-001。
