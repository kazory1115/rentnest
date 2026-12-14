# RentNest 功能規劃

從功能名稱進入規格，從「任務」查看進度。編號以目錄為範圍，跨功能請連同目錄名稱引用。每次更新進度，同步該目錄的 status.md 和 handoff.json。規則變更先查 decision_log.md 的廢棄紀錄。

| 建議批次 | 功能 | 追蹤 | 銜接重點 |
|---|---|---|---|
| 品牌 | [紫金 RN 品牌識別](brand/README.md) | [任務](brand/status.md) · [決策](brand/decision_log.md) | 先比較圖符再組字標 |
| 首頁 | [搜尋優先的首頁](home/README.md) | [任務](home/status.md) · [決策](home/decision_log.md) | 可先做原型，接入依賴搜尋契約 |
| 1 | [收藏與跨頁狀態](favorites/README.md) | [任務](favorites/status.md) · [決策](favorites/decision_log.md) | 與登入還原共同測試 |
| 1 | [登入還原與連線失敗](session/README.md) | [任務](session/status.md) · [決策](session/decision_log.md) | 先確定失效與斷線差異 |
| 1 | [找房篩選與搜尋結果](search/README.md) | [任務](search/status.md) · [決策](search/decision_log.md) | 首頁與分類頁共用網址 |
| 1 | [分類與設備共用載入](catalog/README.md) | [任務](catalog/status.md) · [決策](catalog/decision_log.md) | 篩選器與刊登共用 |
| 2 | [房源列表與詳細資料](property-api/README.md) | [任務](property-api/status.md) · [決策](property-api/decision_log.md) | 先盤點後台相依欄位 |
| 3 | [前端元件與 API 分工](frontend/README.md) | [任務](frontend/status.md) · [決策](frontend/decision_log.md) | 以既有回歸測試保護拆分 |
| 4 | [介面配色與共用元件](design-system/README.md) | [任務](design-system/status.md) · [決策](design-system/decision_log.md) | 接續品牌與首頁原型 |
| 5 | [本機啟動與圖片清理排程](runtime/README.md) | [任務](runtime/status.md) · [決策](runtime/decision_log.md) | 先確認外部排程 |
| 6 | [自動化回歸與瀏覽器測試](quality/README.md) | [任務](quality/status.md) · [決策](quality/decision_log.md) | 可先平行建立基線 |
