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

## 2026-12-15 交付與接續

起點 2b74c42，原有 69 份規劃文件獨立提交為 1e66a18。catalog、session、favorites 三位開發 Agent 平行起步，主 Agent 負責技術決策、共用檔案整合、驗收與提交。下表列出各功能本輪完成的任務。重驗步驟與限制見各功能進度，接續時先讀同目錄的 handoff.json。

| 功能與任務 | 前置或協調項目 | 主要寫入範圍 | 驗收 | 本機提交 |
|---|---|---|---|---|
| [catalog](catalog/status.md) TASK-001、TASK-002 | 分類與設備 store | stores/attributes | 並行請求 4 → 1、空值與重試 | 8ed8a9b、4855f79 |
| [session](session/status.md) TASK-001、TASK-002 | 登入與路由守衛 | stores/auth、router | 401、離線、返回原頁 | a349e16、4855f79 |
| [favorites](favorites/status.md) TASK-001、TASK-002 | 登入狀態與本人權限 | 收藏 store、PropertyCard、收藏 API | 跨帳號、跨頁、失敗保留 | b934fd4 |
| [runtime](runtime/status.md) TASK-001、TASK-002 | 外部排程盤點 | Compose、Nginx、圖片清理測試 | 熱更新、預覽、清理重試 | 57645e6 |
| [search](search/status.md) TASK-001、TASK-002 | 目錄與路由 | propertySearch、PropertyListView | 反序回應、分頁與歷史紀錄 | 6a99fff |
| [brand](brand/status.md) TASK-002、TASK-003 | 圖符及字標審查 | public/brand、BrandLogo | 16 與 32px、深淺底 | 1eb8d71 |
| [home](home/status.md) TASK-002、TASK-003 | 搜尋與識別 | HomeView、HomeSearch | 手機與桌面冷載入和導覽 | c888d60 |
| [property-api](property-api/status.md) TASK-001、TASK-002 | 首頁、列表與後台欄位 | PropertyRepository、Resources、PropertyController | 查詢量、回應大小及型別 | 2f0ecca、c729f26 |
| [frontend](frontend/status.md) TASK-001、TASK-002 | 搜尋與詳情契約 | PropertyFilter、PropertyForm、圖庫、前端 API | 表單、篩選與計數競態 | c59e317 |
| [design-system](design-system/status.md) TASK-001、TASK-002 | 品牌、首頁與元件拆分 | style.css、共用元件與各角色頁面 | 鍵盤、錯誤、手機與桌面 | 995e12b |
| [quality](quality/status.md) TASK-001、TASK-002 | 整合後的前後端 | quality.yml、tests/E2E、e2e、套件設定與格式 | 乾淨安裝、故障定位與三角色回歸 | 07421f5 |
