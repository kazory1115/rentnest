# 房源列表與詳細資料｜契約 1.0

2026-12-14 · [規則來源](decision_log.md) §1 · R-001（推論，待確認 Q-001）

## 1. 範圍
房源 ID 對應列表摘要與單筆詳情。以相同篩選、排序與頁碼比較。

## 2. 狀態
下列接入設計屬 R-001（推論，待確認 Q-001） 的評估範圍，已查證的現況見 [F-001](decision_log.md) §3。

## 3. 介面與資料
GET /api/properties?page=1&limit=12，limit 1 至 100。候選卡片欄位 id、title、city、district、bedrooms、bathrooms、size、price、view_count、is_newly_listed、category.id/name/slug、images[0].image_path。GET /api/properties/{property} 另測完整關聯。

## 4. 權限與適用範圍
公共輸出逐欄比對，摘要不需要會員聯絡欄位。獨立檢查 /api/my-properties 的本人範圍。

## 5. 驗證與儲存
用固定測例比較變更前後的輸入、輸出與副作用。 R-001（推論，待確認 Q-001）

## 6. 失敗處理
無照片測空陣列，錯誤參數測 422，無此詳情測 404。

## 7. 不在範圍內
改資料表、重寫熱門排序、未量測就加索引或快取。

## 8. 資料模型
本輪未提出資料表或索引異動。

## 9. 遷移
無資料庫 migration。

## 10. 驗收與相容性
AC-001　同一查詢的卡片 ID 和順序與原結果一致，點入詳情仍可讀取完整設備與照片。依 R-001（推論，待確認 Q-001）。
共用界面與 CI-1、D-1 見 [服務邊界](service_boundary.md) §6、§7。
