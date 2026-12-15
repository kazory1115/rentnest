# 找房篩選與搜尋結果｜共用邊界 1.1

## 1. 目的
快速切換分類或返回上一頁時，需要知道畫面對應哪一次查詢。

## 2. 現況
[程式證據](decision_log.md) F-001。

## 3. 分工與接入
parseSearch(query, catalog) 與 serializeSearch(filters, page) 供首頁和列表共用。路由負責歷史，store 執行請求，PropertyFilter 維護草稿。

## 4. 輸入與輸出
依 [契約](contract.md) §3 與 R-001、R-002。PropertyFilter 管理草稿與送出，PropertySearchBar 顯示摘要，searchBudget 共用輸入與金額換算。

## 5. 最小接入
以序號保護 store 寫入，集中 slug 對照及 URL 正規化，串接卡片、表單與篩選器。

## 6. 相容性
- CI-1　分類不存在時結束骨架，套用新條件回第一頁。

## 7. 完成條件
- D-1　同一網址還原只觸發一次查詢，反序和分類測試通過。同時檢查 [功能驗收](feature_spec.md) AC-001。
