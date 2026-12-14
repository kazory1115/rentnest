# 搜尋優先的首頁｜規則與證據

## 1. 有效規則與待確認提案

### R-003　決定 · 有效

採無情境照的搜尋首頁，移除三組輪播，保留房源照片與租屋、買屋、頂讓入口。。

來源為 2026-12-14 需求方授權採用推薦首頁配置，選案理由見 [版面比較](feature_spec.md) §4。落點見 [契約](contract.md) §3 與 F-001。驗收見 [功能規格](feature_spec.md) AC-001。

## 2. 廢棄規則

### R-001　三組情境照片與輪播（廢棄）

第一輪實作選擇（推論，依 F-001 回溯），2026-12-09 至 2026-12-14，見 `e69c6d7`。原輪播把搜尋前的位置留給了介紹內容。由 R-003 取代。不可僅用 CSS 隱藏仍下載的圖片。回退範圍見 [任務](status.md) TASK-003。

### R-002　重製三組情境照（廢棄）

決定，2026-12-14 需求方原選三組重製，同日提出移除並授權依推薦方案規劃。不得繼續安排三組生圖。由 R-003 取代。無需另行回退，該方案未留在目前版本。

## 3. 事實清單

F-001　首頁先掛載 HeroCarousel，三組圖各有 960 和 1920 版，五秒自動切換。下方另載入熱門及分類房源。

2026-12-14 核對 `2b74c42`。重驗位置為 [HomeView.vue:3](../../house-frontend/src/views/public/HomeView.vue#L3)、[HeroCarousel.vue:9](../../house-frontend/src/components/HeroCarousel.vue#L9)、[HeroCarousel.vue:44](../../house-frontend/src/components/HeroCarousel.vue#L44)、[index.js:26](../../house-frontend/src/router/index.js#L26)。

## 4. 待決問題

Q-001　授權依推薦方案規劃，取代三組情境照 已答 2026-12-14 → R-003，影響 TASK-003。
