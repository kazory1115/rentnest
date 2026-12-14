# 介面配色與共用元件｜規則與證據

## 1. 有效規則與待確認提案

### R-001　推論 · 待確認

以語意色管理紫色主要操作、金色點綴及中性背景，錯誤和成功另有文字及圖示。

依據 F-001，須先確認 Q-001。落點見 [契約](contract.md) §3 與 F-001。驗收見 [功能規格](feature_spec.md) AC-001。

## 2. 廢棄規則

本輪尚無廢棄規則。

## 3. 事實清單

F-001　分頁與篩選器直接使用 teal utilities，樣式入口使用 Tailwind。

2026-12-14 核對 `2b74c42`。重驗位置為 [Pagination.vue:9](../../house-frontend/src/components/Pagination.vue#L9)、[PropertyFilter.vue:390](../../house-frontend/src/components/PropertyFilter.vue#L390)、[style.css:1](../../house-frontend/src/style.css#L1)。

## 4. 待決問題

Q-001　先在公開頁試行，還是同步換後台？ open，影響 R-001 與 TASK-002，可先做 TASK-001。
