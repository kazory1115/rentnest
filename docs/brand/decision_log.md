# 紫金 RN 品牌識別｜規則與證據

## 1. 有效規則與待確認提案

### R-003　決定 · 有效

用生圖工具重畫紫金抽象 RN 雙字母，套用全站識別。青綠色無保留要求。。

來源為 2026-12-14 需求方指定「抽象雙字母 RN，保留紫金配色，重畫造型」與先前全站生圖要求。落點見 [契約](contract.md) §3 與 F-001。驗收見 [功能規格](feature_spec.md) AC-001。

## 2. 廢棄規則

### R-001　紫金 N 門框及配套字標（廢棄）

第一輪實作選擇（推論，依 F-001 回溯），2026-12-09 至 2026-12-14，見 `701b8b0`。需求方選擇重新繪製雙字母。由 R-003 取代。不可只換顏色或把 R 貼在舊 N 旁。回退範圍見 [任務](status.md) TASK-003。

### R-002　深墨藍與暖杏家巢圖（廢棄）

第一輪早期設計提案，需求方明確否決（2026-12-14 依對話回溯）。不得以原家巢輪廓換色交付。由 R-003 取代。無需另行回退，該方案未留在目前版本。

## 3. 事實清單

F-001　現有生成紀錄指向紫金 N 門框。brand.json 有圖符與兩套橫式字標，裝置另讀圖示。

2026-12-14 核對 `2b74c42`。重驗位置為 [imagegen-prompts.json:6](../../house-frontend/design/imagegen-prompts.json#L6)、[brand.json:2](../../house-frontend/src/assets/brand.json#L2)、[BrandLogo.vue:12](../../house-frontend/src/components/common/BrandLogo.vue#L12)、[index.html:5](../../house-frontend/index.html#L5)、[site.webmanifest:9](../../house-frontend/public/site.webmanifest#L9)。

## 4. 待決問題

Q-001　已選抽象 RN 與紫金，取代單一 N 已答 2026-12-14 → R-003，影響 TASK-003。
