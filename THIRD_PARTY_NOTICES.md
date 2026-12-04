# RentNest 第三方素材與授權

根目錄 MIT License 僅適用於專案自身程式碼；以下內容依各自授權。保留套件內的版權、授權、NOTICE 與地圖畫面上的出處標示。此文件不宣稱第三方素材為作品作者自行創作。

## 套件

- 前端套件版本由 `house-frontend/package-lock.json` 鎖定，後端由 `house-backend/composer.lock` 鎖定；本批保留既有套件版本，安全升級另批處理。
- Laravel 及 Sanctum：Laravel contributors，MIT；來源為 [Laravel](https://laravel.com) 與 Composer 鎖檔中的原始套件 Repo。原始授權隨 `composer install` 保存在 `vendor` 的各套件目錄。
- Vue、Vue Router、Pinia、Axios、Swiper、Vue Toastification、Vueform Slider 等前端套件的完整授權副本收錄於 [third-party-licenses.txt](house-frontend/public/third-party-licenses.txt)，會隨 Vite 複製到 `dist`。版本與原始 Repo 以鎖檔及套件 metadata 為準。
- Leaflet 及隨附 marker 圖示：BSD-2-Clause，Copyright 2010–2023 Volodymyr Agafonkin；Copyright 2010–2011 CloudMade。保留完整 BSD 條款，見上述授權副本及 [Leaflet 原始碼](https://github.com/Leaflet/Leaflet)。
- Vite 與其他開發工具的授權保留在安裝套件中，請依各套件 LICENSE 使用。

## CDN、字型與地圖

- [Tailwind CSS](https://github.com/tailwindlabs/tailwindcss/blob/master/LICENSE)：MIT，前端目前透過 `cdn.tailwindcss.com` 載入。
- Font Awesome Free 6.5.0，Fonticons, Inc.：CDN 使用 cdnjs；官方 [Free License](https://fontawesome.com/license/free) 區分圖示 CC BY 4.0、字型 SIL OFL 1.1 與程式碼 MIT。未修改其圖示或字型，保留原 CDN 授權註記。
- 地圖資料：© [OpenStreetMap contributors](https://www.openstreetmap.org/copyright)。`PropertyMap.vue` 已保留圖磚 attribution。圖磚來自 `tile.openstreetmap.org`，部署時應另確認其使用政策。
- RentNest 的新文字識別與 favicon 為專案內以 SVG 文字及基本圖形製作，未沿用先前品牌圖形；字型使用使用者裝置的 system-ui。
- 未使用的 Vue／Vite 範本 SVG 保留其原始來源，不作為 RentNest 品牌使用。

## 首頁情境照片：保留來源，待個別確認

以下 URL 原已存在於 `HeroCarousel.vue`。目前能確認來源主機為 Unsplash 圖片 CDN，但原始照片頁、攝影者及個別授權對應尚未確認；不能僅憑 CDN 主機就宣稱所有權利已核實。照片僅作情境示意，並非展示物件的實拍。

| 使用位置 | 現有來源 |
| --- | --- |
| 首頁探索輪播 | [photo-1568605114967-8130f3a36994](https://images.unsplash.com/photo-1568605114967-8130f3a36994) |
| 首頁收藏輪播 | [photo-1580587771525-78b9dba3b914](https://images.unsplash.com/photo-1580587771525-78b9dba3b914) |
| 首頁刊登輪播 | [photo-1600585154340-be6161a56a0c](https://images.unsplash.com/photo-1600585154340-be6161a56a0c) |

一般授權條款參見 [Unsplash License](https://unsplash.com/license)。公開展示前仍需核對各照片的原始頁面與適用授權，或替換為已確認可使用的素材；這次依要求先列出待確認項目並保留圖片。

`PropertyImageFactory` 保留 Faker 的合成圖片 URL 產生器，但預設 Seeder 並未啟用圖片建立；若日後啟用，需另外確認提供者的服務與授權條款。
