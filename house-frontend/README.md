# RentNest｜租屋探索與刊登平台 — 前端

A full-stack rental platform built with Vue 3 and Laravel.

這是個人全端作品的 Vue 3 SPA，使用 Vue Router、Pinia、Axios、Swiper 與 Leaflet。展示資料為虛構；首頁圖片為 AI 生成的居家情境示意。

請先依 [根目錄 README](../README.md) 啟動 Laravel API，再從此目錄執行：

```sh
npm ci
cp .env.example .env
npm run dev -- --host localhost
```

PowerShell 可使用 `Copy-Item .env.example .env`。開啟 <http://localhost:5173>。

- `VITE_API_BASE_URL`：本機預設 `http://localhost:8000/api`。
- `VITE_STORAGE_BASE_URL`：本機預設 `http://localhost:8000/storage/`，需保留尾端 `/`。
- `npm run build`：輸出 `dist/`，會將當下的 `VITE_*` 設定寫入靜態檔案。
- `npm run preview`：預覽建置結果，需另行啟動後端。

測試使用 Vitest、Vue Test Utils 與 happy-dom，API 以模擬回應隔離，不需啟動後端：

```sh
npm test
npm run test:watch
```

`tests/stores` 驗證登入、收藏與搜尋狀態；`tests/components` 驗證分頁、缺圖、骨架與地圖生命週期；`tests/views` 驗證頁面載入成功、失敗與重試。另有 API 權杖、圖片網址與 Vite 建置設定的回歸測試。目前未配置 lint 或真實瀏覽器端到端測試。

資料載入由 `components/common/LoadingSkeleton.vue` 提供各頁版型，失敗時切換至 `LoadError.vue` 並提供重試。品牌由 `BrandLogo.vue` 與 `assets/brand.json` 統一管理，圖片位於 `public/brand/`；生成提示見 [imagegen-prompts.json](design/imagegen-prompts.json)。

CDN 樣式、Font Awesome 圖示與 OpenStreetMap 圖磚需要外部網路。第三方出處與授權見 [THIRD_PARTY_NOTICES.md](../THIRD_PARTY_NOTICES.md)；建置會帶入 `public/third-party-licenses.txt` 的套件授權副本。
