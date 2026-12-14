# 收藏與跨頁狀態｜契約 1.0

2026-12-14 · [規則來源](decision_log.md) §1 · R-001（推論，待確認 Q-001）

## 1. 範圍
登入者的 user_id 與 property_id 組合。清單載入、已收藏、切換中、未收藏分開表示。

## 2. 狀態
下列接入設計屬 R-001（推論，待確認 Q-001） 的評估範圍，已查證的現況見 [F-001](decision_log.md) §3。

## 3. 介面與資料
GET /api/my-favorites?page=2 沿用 data、current_page、last_page、total。備選 GET /api/my-favorites/ids 回傳 {ids: number[]}。切換使用 POST 或 DELETE /api/properties/{property}/favorite。

## 4. 權限與適用範圍
auth:sanctum 綁定本人。登出後清空 Set，舊帳號的回應不得回填。

## 5. 驗證與儲存
用固定測例比較變更前後的輸入、輸出與副作用。 R-001（推論，待確認 Q-001）

## 6. 失敗處理
讀取失敗給重試。寫入失敗回傳失敗結果，檢查重複點擊與跨頁刪除。

## 7. 不在範圍內
批次收藏、公開清單。

## 8. 資料模型
本輪未提出資料表或索引異動。

## 9. 遷移
無資料庫 migration。

## 10. 驗收與相容性
使用流程見 [功能規格](feature_spec.md) §5。
共用界面與 CI-1、D-1 見 [服務邊界](service_boundary.md) §6、§7。
