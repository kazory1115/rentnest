# RentNest｜租屋探索與刊登平台 — 前端

A full-stack rental platform built with Vue 3 and Laravel.

這是個人全端作品的 Vue 3 SPA，使用 Vue Router、Pinia、Axios、Swiper 與 Leaflet。展示資料為虛構；首頁照片為第三方情境素材。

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

目前未配置前端測試或 lint 指令。CDN 樣式、Font Awesome 圖示、Unsplash 圖片及 OpenStreetMap 圖磚需要網路。第三方出處與授權見 [THIRD_PARTY_NOTICES.md](../THIRD_PARTY_NOTICES.md)；建置會帶入 `public/third-party-licenses.txt` 的套件授權副本。
