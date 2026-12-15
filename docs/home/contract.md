# 搜尋優先的首頁｜契約 2.0

2026-12-14 · [規則來源](decision_log.md) §1 · R-003

## 1. 範圍
首頁 / 的搜尋草稿送到 /category/rent、/category/buy、/category/transfer 或 /category。查詢格式依 [搜尋契約](../search/contract.md)。

## 2. 狀態
資產盤點 → 原型比對 → 整合 → 回歸。切換前以原版本為回復基準。

## 3. 介面與資料
沿用 GET /api/attributes、/api/properties/popular 與 /api/properties。導覽例 /category/rent?cities=臺北市&max_price=25000，城市值從目錄選取，依搜尋契約測試序列化。

## 4. 權限與適用範圍
訪客可看房源與搜尋。收藏與刊登仍走原登入、角色檢查。

## 5. 驗證與儲存
比對原始資產、建置清單與瀏覽器實際請求。 R-003

## 6. 失敗處理
房源區載入或失敗時保留搜尋。價格上下限相反時標出欄位。無照片沿用 placeholder。

## 7. 不在範圍內
更改物件真實照片、移除詳情圖庫、改推薦排序。

## 8. 資料模型
本輪未提出資料表或索引異動。

## 9. 遷移
無資料庫 migration。依 [回退任務](status.md) TASK-003 逐檔替換，不整筆撤銷歷史 commit。

## 10. 驗收與相容性
使用流程見 [功能規格](feature_spec.md) §5。
- CI-1　保留熱門與分類入口、房源詳情導覽和載入骨架。
- D-1　附兩種寬度截圖、搜尋導向測試、圖片請求及建置清單，確認舊素材無殘留引用。同時檢查 [功能驗收](feature_spec.md) AC-001。
