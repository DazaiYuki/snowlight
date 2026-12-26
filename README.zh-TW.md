[简体中文](README.md) · [繁體中文](README.zh-TW.md) · [日本語](README.ja.md) · [English](README.en.md)

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/DazaiYuki/SnowLight/main/docs/brand/snowlight-brand-dark.svg">
  <source media="(prefers-color-scheme: light)" srcset="https://raw.githubusercontent.com/DazaiYuki/SnowLight/main/docs/brand/snowlight-brand-light.svg">
  <img alt="SnowLight · YukiRa (ユキラ) — WordPress theme" src="https://raw.githubusercontent.com/DazaiYuki/SnowLight/main/docs/brand/snowlight-brand-light.svg" width="100%">
</picture>

SnowLight 是一款為個人部落格與作品集打造的現代 WordPress 佈景主題，重視效能優先與持續維護的安全性。雪光藍、輕透的毛玻璃效果與舒展的排版帶來清爽的閱讀體驗，外觀、統計與 AI 功能皆可依需求啟用。

本佈景主題在開發過程中使用 Neon 與 Astra 6.3 進行 AI 輔助開發，由作者負責設計、測試與維護。

![SnowLight 佈景主題預覽](docs/brand/site-preview.zh-TW.webp)

[檢視預覽圖](docs/brand/site-preview.zh-TW.webp) · [宣傳封面](docs/brand/snowlight-cover.webp) · [全螢幕封面預覽](docs/brand/fullscreen-preview.zh-TW.webp) · [手機版全螢幕預覽](docs/brand/fullscreen-mobile.zh-TW.webp)

> **1.3.5** · 正式版本

「登入設定」可沿用網站標誌與首頁封面、另選圖片，或切回 WordPress 原生外觀。通行密鑰預設關閉。HTTPS 單一網站啟用後，使用者可在個人資料中新增。預設先輸入使用者名稱或電子郵件地址，再由裝置驗證。也可直接在裝置上選取已綁定的通行金鑰。登入與留言的人機驗證各自設定，預設皆關閉。仍可使用密碼登入。若已有外掛管理驗證，請沿用外掛。佈景主題設定備份不含憑證。

大圖支援雙指縮放、拖曳檢視及鍵盤切換。文末作者資訊可在「閱讀」中關閉。「留言」可啟用單次點擊驗證、數字加減或 Cloudflare Turnstile，預設不驗證。管理員可在「備份與還原」匯出本站設定。請保留原媒體庫、網站網址和 WordPress 安全金鑰，備份不含服務金鑰。

## 特色

- **多款首頁封面**：電影感封面可全螢幕顯示，或保留約四成畫面顯示正文。封面可與背景共用圖片，並可選擇柔光、壓暗、細點、水平掃描線、方格、斜紋或暗角，編輯式左右分欄可單獨選擇底色，文字與按鈕會自動調整對比度。
- **柔和配色**：雪光藍、森林綠、霧櫻粉、暮紫、暖杏及中性灰，也可自訂強調色；所有預設均支援明暗模式，預設為原有的雪光藍。
- **版面與外觀**：響應式閱讀島導覽列、四款首頁封面（經典、電影感、編輯式、輪播）、選用的首頁展示區（可建立多組服務或作品入口卡片，預設關閉且不載入額外樣式）、明暗配色、自訂桌布、媒體庫隨機圖庫、獨立的桌面／行動版外部圖片來源、首頁全螢幕封面與全站背景同步，以及頁尾圖示與自訂內容。
- **內容與閱讀**：支援 WordPress 原生文章、分類、彙整、作者頁面及友情連結，提供數字分頁與不重新整理頁面的載入方式；內建自動目錄、圖片燈箱與巢狀留言（可分別啟用或停用個人頭像及裝置資訊）。
- **個人頭像與靜態資源加速（選用）**：優先相容站內頭像外掛；未安裝相關外掛時，可在個人資料頁從媒體庫挑選圖片並裁切為正方形，不修改原始圖片。原生頭像遵循 WordPress 與既有外掛設定。靜態資源可使用 jsDelivr 正式版標籤或自訂 HTTPS 前綴，僅分發經 SHA-256 驗證的非關鍵增強檔案，支援 SRI 與同源備援，核心首屏資源始終由網站本身提供。
- **原生設定**：提供獨立的佈景主題設定頁，同時沿用 WordPress 原生的網站識別、選單及媒體庫。
- **閱讀次數統計（選用）**：內建站內去重計數（同一瀏覽器瀏覽同一文章每日最多計入一次，可選擇是否設定停留時間門檻；累計閱讀次數儲存於 WordPress 文章自訂欄位），也支援 Google Analytics 4 或兩者並用（外部統計須經訪客同意）。
- **AI 功能（選用）**：支援文章摘要與術語註解，共用服務商設定（含自訂 OpenAI Chat 相容介面），提供僅針對已儲存設定的手動 API 測試；兩項功能各自獨立設定提示詞與單篇生成模式，於後台非同步產生並快取，支援批次管理與手動編輯，不影響文章儲存。術語表採用每頁 6 條的漸進增強分頁；訪客不會直接連線至模型，金鑰在伺服器端加密儲存，也可由 `wp-config.php` 提供。
- **輕量運作**：依頁面載入預先建置的 CSS/JS，使用系統字型、響應式圖片與延遲載入，不依賴外部字型或前端框架，未搭配頁面快取外掛也能流暢運作。支援系統減少動態效果的偏好設定。
- **安全與隱私**：統計與自動 AI 產生功能預設關閉；管理操作驗證權限與 nonce，AI 請求僅透過受限的伺服器端 HTTPS 介面發送，並持續維護安全邊界。獨立安全性迴歸與冷快取 Lighthouse 實測範圍請參閱[使用說明](docs/usage.md)。
- **多語系介面**：內建簡體中文、繁體中文、英文與日文。

## 安裝與部署

在「外觀 → SnowLight → 更新設定」可啟用或停用 GitHub 穩定版更新檢查，安裝及自動更新由 WordPress 原生機制管理。

1. 在[最新正式版](https://github.com/DazaiYuki/SnowLight/releases/latest)的 **Assets** 下下載佈景主題安裝套件 `snowlight-php83-v*.zip`。請勿選擇 GitHub 自動產生的 `Source code (zip)`。在 WordPress 後台依序選取「外觀 → 佈景主題 → 安裝佈景主題 → 上傳佈景主題」，上傳安裝套件。
2. 在後台「外觀 → 佈景主題」啟用 SnowLight。
3. 在「外觀 → SnowLight」設定首頁、閱讀、留言、頁尾及選用的統計與 AI 功能；選單、網站識別與媒體沿用 WordPress 原生設定。

最低需求：WordPress 6.0+、PHP 8.3+，建議使用最新修補版 PHP 8.4 或 8.5；目前完整測試僅涵蓋 WordPress 7.2／PHP 8.4。

從 1.3.2 或更早版本升級時，舊版可能無法辨識更名後的儲存庫。請先備份並確認 PHP 版本，再依上方步驟上傳一次新版 ZIP，選擇以新版本取代目前版本。請保留原有的 `snowlight/` 目錄。

開發時可執行 `npm ci`、`npm run build` 及 `npm run check`；WordPress 部署不需要 Node.js。

詳細設定、建置與移轉說明請參閱[使用與開發文件](docs/usage.md)。

## 授權與致謝

GNU General Public License v2 or later（[GPL-2.0-or-later](LICENSE)）。

感謝 Sakurairo 的貢獻者與社群。
