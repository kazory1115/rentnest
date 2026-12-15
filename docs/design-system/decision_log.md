# 介面配色與共用元件｜規則與證據

## 1. 有效規則與待確認提案

### R-001　決定 · 有效

以語意色管理紫色主要操作、金色點綴及中性背景，錯誤和成功另有文字及圖示。

2026-12-15 需求方授權採建議方案。先驗證公開頁，再於同輪套用會員和管理頁。共用紫色操作與鍵盤焦點，金色只作點綴。落點見 [契約](contract.md) §3 與 F-001。驗收見 [功能規格](feature_spec.md) AC-001。

## 2. 廢棄規則

本輪尚無廢棄規則。

## 3. 事實清單

F-001　分頁與篩選器直接使用 teal utilities，樣式入口使用 Tailwind。

2026-12-14 核對 `2b74c42`。重驗位置為 [Pagination.vue:9](../../house-frontend/src/components/Pagination.vue#L9)、[PropertyFilter.vue:390](../../house-frontend/src/components/PropertyFilter.vue#L390)、[style.css:1](../../house-frontend/src/style.css#L1)。

## 4. 待決問題

Q-001　先在公開頁試行，還是同步換後台？ 已答 2026-12-15 → R-001。
