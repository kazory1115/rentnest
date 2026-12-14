# 分類與設備共用載入｜契約 1.0

2026-12-14 · [規則來源](decision_log.md) §1 · R-001

## 1. 範圍
一組目錄包含分類、類型、設備與其他表單選項。區分未載入、讀取中、成功空值與失敗。

## 2. 狀態
接入設計依 R-001，已查證的現況見 [F-001](decision_log.md) §3。

## 3. 介面與資料
GET /api/attributes 回傳 property_categories、property_types、features、amenities 等陣列，映射沿用 attributes.js。

## 4. 權限與適用範圍
公開讀取，後台修改成功時規劃失效通知。

## 5. 驗證與儲存
用固定測例比較變更前後的輸入、輸出與副作用。 R-001

## 6. 失敗處理
失敗釋放進行中的 Promise，重試沿用同一入口，避免空陣列引起無窮重送。

## 7. 不在範圍內
Redis、修改後台 CRUD。

## 8. 資料模型
本輪未提出資料表或索引異動。

## 9. 遷移
無資料庫 migration。

## 10. 驗收與相容性
使用流程見 [功能規格](feature_spec.md) §5。
共用界面與 CI-1、D-1 見 [服務邊界](service_boundary.md) §6、§7。
