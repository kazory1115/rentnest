# RentNest 第三方素材與授權

根目錄 MIT License 僅適用於專案自身程式碼；以下內容依各自授權。保留套件內的版權、授權、NOTICE 與地圖畫面上的出處標示。此文件不宣稱第三方素材為作品作者自行創作。

## 套件

- 前端套件版本由 `house-frontend/package-lock.json` 鎖定，後端由 `house-backend/composer.lock` 鎖定。
- Laravel 及 Sanctum：Laravel contributors，MIT；來源為 [Laravel](https://laravel.com) 與 Composer 鎖檔中的原始套件 Repo。原始授權隨 `composer install` 保存在 `vendor` 的各套件目錄。
- Vue、Vue Router、Pinia、Axios、Swiper、Vue Toastification、Vueform Slider 等前端套件的完整授權副本收錄於 [third-party-licenses.txt](house-frontend/public/third-party-licenses.txt)，會隨 Vite 複製到 `dist`。版本與原始 Repo 以鎖檔及套件 metadata 為準。
- Leaflet 及隨附 marker 圖示：BSD-2-Clause，Copyright 2010–2023 Volodymyr Agafonkin；Copyright 2010–2011 CloudMade。保留完整 BSD 條款，見上述授權副本及 [Leaflet 原始碼](https://github.com/Leaflet/Leaflet)。
- Vite 與其他開發工具的授權保留在安裝套件中，請依各套件 LICENSE 使用。

## 樣式、字型與地圖

- [Tailwind CSS](https://github.com/tailwindlabs/tailwindcss/blob/master/LICENSE)：MIT，使用 3.4.17 於建置時產生樣式。
- Font Awesome Free 6.5.0，Fonticons, Inc.：由 Vite 打包 CSS 與字型。官方 [Free License](https://fontawesome.com/license/free) 區分圖示 CC BY 4.0、字型 SIL OFL 1.1 與程式碼 MIT。未修改其圖示或字型，兩個套件的授權文字隨 [third-party-licenses.txt](house-frontend/public/third-party-licenses.txt) 發布。
- 地圖資料：© [OpenStreetMap contributors](https://www.openstreetmap.org/copyright)。`PropertyMap.vue` 已保留圖磚 attribution。圖磚來自 `tile.openstreetmap.org`，部署時應另確認其使用政策。

## 品牌識別

RentNest 的品牌符號、橫式 Logo與反白版本使用內建 `image_gen` 工具生成。最終圖片保存在 `house-frontend/public/brand/`，生成提示與素材對照見 [imagegen-prompts.json](house-frontend/design/imagegen-prompts.json)。

瀏覽器 favicon、書籤與裝置圖標由同一個生成的品牌符號製作不同尺寸，保留透明背景。

`PropertyImageFactory` 保留 Faker 的合成圖片 URL 產生器，但預設 Seeder 並未啟用圖片建立；若日後啟用，需另外確認提供者的服務與授權條款。
