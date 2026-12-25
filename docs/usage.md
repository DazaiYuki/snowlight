# SnowLight（YukiRa / ユキラ）使用与升级说明

SnowLight 是一个面向中文个人站点的独立经典 WordPress 主题，可从公开仓库下载并安装，不代表已通过 WordPress.org 官方主题目录审核。早期 RC40 已在 WordPress 7.2 + PHP 8.4.29 上实际运行官方 Theme Check（20260901）；该次检查提示目录提交要求的 screenshot.png、readme.txt 及其他建议和警告，不是无警告通过。本版已补入 screenshot.png；目录提交专用的 readme.txt 未添加，安装与设置说明见本 README.md。

## 运行环境与已测边界
- 主题声明：`Requires at least: 6.0`，`Tested up to: 7.2`，`Requires PHP: 7.4`。
- 实际已验证环境：WordPress 7.2 + PHP 8.4.29（原生激活、核心钩子、编辑器样式与自定义器），不依赖任何第三方插件。
- 未测试范围：尚未在 WP 6.0–7.1 或 PHP 7.4–8.3 下实测，亦不保证兼容所有第三方插件。

## 安装与升级
1. 首次安装：进入后台「外观 -> 主题 -> 添加主题 -> 上传主题」，上传主题 ZIP 并启用。
2. 覆盖升级：升级前请先备份数据库与旧版主题包，再进入「外观 -> 主题 -> 添加主题 -> 上传主题」，上传新版 ZIP 并确认替换当前主题。

### 上线前检查与回滚
- 先在独立测试站使用目标 WordPress/PHP/数据库版本验证，保存正式站数据库、wp-content/uploads、现用主题和插件的可恢复备份；安全保管 wp-config.php 与用于 AI 密钥加密的 Key/Salt（不要放进主题仓库）。不要将测试数据库或演示内容覆盖正式站。
- 将新主题放在独立的 wp-content/themes/snowlight/，保留旧主题的目录和设置。若用仓库 ZIP，确认安装目录最终是 snowlight 而非带分支名称的嵌套目录。覆盖升级只替换 SnowLight 自身目录，并保留上一版完整目录备份。
- 启用后检查「外观 → SnowLight → 概览」的旧模板提示，原生菜单（尤其页脚）、首页/文章/移动端、图片及短代码、评论、第三方插件、搜索分页和无缓存访问；确认空模板页面已补内容。个人资源或插件不属于主题安装包，请单独备份、安装和检查旧评论的显示。
- 启用统计或 AI 前确认实际环境的 HTTPS、同源 REST、WP-Cron 和代理地址解析；先用少量普通文章测试，避免自动批量提交未经复查的旧文章。启用 GA4 时检查真实衡量 ID、访客授权与隐私声明，避免重复安装同一 Google 标签。切换或升级完成后清理相应页面缓存和 CDN 缓存，再检查几条实际文章。
- 若新主题影响使用，先在「外观 → 主题」切回仍保留的原主题，并清理相关缓存；不要为普通主题回滚直接恢复旧数据库，以免覆盖切换后新发布的文章和评论。SnowLight 的设置及累计阅读数保留，去重临时标记在切换时清理（同一访客重新启用当天可能再计一次）。仅当数据库确有损坏并核对后续写入影响时才从备份恢复。
- 本候选版已在独立空站 WordPress 7.2 + PHP 8.4（SQLite Integration 测试库）实际执行安装、旧主题→SnowLight→旧主题→SnowLight、统计写入及后台设置保存/复位。文章、评论、原生菜单、旧模板赋值、既有文章元数据、两边主题设置及累计阅读数均保留；测试不代表目标 MySQL/MariaDB、缓存或所有第三方插件已经验收。


## 切换主题后的手动检查（无自动迁移）
WordPress 保留原有文章、评论、页面、用户及菜单数据；主题不会自动改写 Iro 专属设置。切换前备份数据库并在测试站核对。启用后请检查：
1. 导航菜单：进入「外观 -> 菜单 -> 管理位置」，手动为「主导航」（primary）和「页脚导航」（footer）指定菜单；主导航未指定时会回退到已发布页面。
2. 归档与按年筛选页：进入「页面 -> 所有页面」打开原归档页，在编辑页右侧「页面 -> 模板」中重新确认或选择模板。可选「归档页（兼容）」（`user/page-archive.php`）和「时间轴归档（兼容）」（`user/page-timeline.php`）。旧版的根目录路径 `page-archive.php` 也兼容，但不重复列在模板选项中。

3. 外观：主题设置各自独立，重新核对站点标识、首页头图、壁纸、分页、目录、评论显示和页脚备注。头图与壁纸使用媒体库图片，页脚备注支持纯文本。
4. 文章和作者：自动精选使用原生特色图片，核对旧文章未迁移的自定义缩略图、作者信息和 WordPress 原生头像。
5. Iro 的第三方账号展示模板（如 `user/page-steam.php`、`user/page-followVideos.php`、`user/page-bilibiliFavList.php`、`user/page-bangumi.php`）不由 SnowLight 复刻。原页面、模板赋值及内容不会被改写；切换后由 WordPress 原生页面显示现有正文。若正文为空，建议先补充独立内容或保留相关展示插件，避免产生空页面。不要迁移第三方 Cookie 或 API 密钥。「外观 → SnowLight → 概览」会列出已发布且当前主题缺少模板的页面，方便逐项检查（最多 20 条）；此工具只读。

## 常用外观与功能设置
常用选项在「外观 → SnowLight」管理；原生站点身份、菜单及支持的外观项也可在 WordPress 自定义器中配置：
- 「站点身份」：检查原生站点标题、标识和图标。
- 「首页头图」：默认「自动精选文章」，可选「站点封面」，也可自选头图媒体和短标题。
- 「站点壁纸」：可选本地 JPEG/PNG/WebP/AVIF 图片，调节显色强度；默认无壁纸。
- 「页脚设置」：可填写纯文本页脚备注。
- 「分页设置」：默认为数字分页，可切换为「更早的文章」。
- 「阅读」：自动生成文章目录（TOC）默认开启；关闭后不再显示目录界面，但前端脚本仍会保留自动生成的标题锚点。
- 「评论」：头像、浏览器类别、系统类别默认显示，可分别关闭；设备信息仅基于现有评论 User-Agent 做粗粒度识别，不显示版本号；评论展示不额外收集信息，也不展示 IP 或地理位置。评论框使用 WordPress 原生扩展接口，兼容独立评论插件。
- 阅读量：外观 → SnowLight → 阅读，分别控制显示和访问统计，来源可选站内去重、Google Analytics 4 或两者。统计默认关闭。启用后仅对公开、无密码文章，默认打开可见文章即发出一次同源请求；也可打开「阅读停留时间限制」，累计可见约 12 秒后再计数。两种模式均保留去重：每浏览器、每文章、每 UTC 日最多记录一次。累计阅读量统一保存在 WordPress 文章自定义字段 `views` 中；已存在的累计值不会清零，升级时待合并的本地计数通过事务写入，重复执行不会重复累计。遇到非法、重复或溢出的数据不会覆盖原值，后台提示完成处理后再切换主题。统计近似阅读次数，并非独立用户。随机标识每日轮换，服务器仅保留短期按文章与日期派生的散列；短时网络散列用于限流，不保存原始 IP。需要正常运行 WP-Cron（或服务器定时调用 wp-cron.php）清理过期去重记录和 WordPress 临时限流数据。停用主题会清除临时去重标记，但禁用统计或切换主题都不会清除累计值。CDN / 反向代理部署时，请由服务器正确解析可信代理转发的访客地址，否则共享地址可能触发限流；主题不会自行信任客户端传入的转发头。页面缓存可能让显示值延迟更新，但计数请求不缓存。 Google Analytics 4 仅在选择对应来源、启用统计并设置 G- 开头的衡量 ID 后可用；访客必须在页脚主动选择允许才会从 Google 加载脚本，之后可在同处撤回；已打开的同源标签页同步撤回，恢复到原页面时也会复查授权。浏览器的 DNT/GPC 会阻止加载。搜索、密码保护、非公开内容和编辑者预览不会加载。Google 统计另见其后台，不回填公开阅读量，也不受站内停留开关影响。只选 GA4 时，既有站内累计数仍保留但不再增加；Google 的 Views 可能包含重复浏览，不能替代站内去重计数。Google 可能使用 Cookie；站长仍需披露实际隐私安排，避免同时由其他插件注入同一 Google 标签。外部统计无需服务器保存 API 密钥。 配置说明参见 [Google tag 文档](https://developers.google.com/tag-platform/gtagjs/configure)；如希望在公开页面展示 Google 报表数据，需要另外配置具备读取权限的 [GA Data API](https://developers.google.com/analytics/devguides/reporting/data/v1)，并使用服务器端缓存，主题此处不冒充这些数据。
- 隐私与外部依赖：默认优先本站头像，无本站头像时按 WordPress 原生设置获取；包括评论在内的原生头像可能由访客浏览器请求外部头像服务。可在「外观」切换为仅原生或仅本站头像。未启用的 AI 与外部统计不发起相关请求，不包含外部翻译接口。

## 多语言说明
- 主题界面源码为简体中文，内置 `en_US`、`zh_TW`、`zh_HK`、`ja` 翻译文件。
- 在后台「设置 -> 常规 -> 站点语言」切换站点语言；WordPress 核心语言包需在 WordPress 后台单独安装。
- 实测边界：官方 WP 7.2 的 `zh_CN`、`zh_TW`、`ja` 核心语言包已验证；当前精确 WP 7.2 版本无可用官方 `zh_HK` 核心语言包，选择 `zh_HK` 时仅主题界面生效，WordPress 核心文本可能回退为其他语言。

## 性能与兼容性
CSS 保留可维护的源文件，并随包提供预构建的压缩版本；开发时启用 SCRIPT_DEBUG 或移除压缩文件即可回退。修改 CSS 后在具备 PostCSS 8.4.49 的开发环境运行 node tools/build-css.cjs 更新产物，并运行 node tools/build-css.cjs --check 检查源文件与构建产物精确一致。首页文章列表、分类、标签、日期、作者归档及搜索结果使用去除原生评论区及明确只用于单篇文章或页面的规则的轻量版本；需要在列表中显示原生评论区或单篇内容的插件可通过 snowlight_use_listing_styles 过滤器返回 false。
主题自带的前端脚本（`assets/reading.js`、`assets/load-more.js`、`assets/comment-threads.js`、`assets/js/hero-carousel.js`）同样保留可维护源文件并提供离线压缩版本，启用 SCRIPT_DEBUG 或产物缺失/过期时自动回退源文件；修改脚本后在具备 Terser 5.38.0 的开发环境运行 node tools/build-js.cjs 更新产物，并运行 node tools/build-js.cjs --check 校验一致性。
主题不依赖静态页面缓存插件才能正常运行；已有无页面缓存的独立样例测试。实际速度仍取决于服务器、图片、网络和插件，不承诺 PageSpeed 固定分数。

标准单篇文章与标准非首页页面另外使用精简的 `reading.singular.min.css`，只移除明确属于文章列表的规则。自定义页面模板、子主题或插件覆盖的模板、自定义器预览以及构建产物缺失时均回退到原完整样式；插件若在标准文章里插入列表，可通过 `snowlight_use_singular_styles` 过滤器返回 false。桌面导航的原生搜索披露在 JS 尚未加载或禁用时仍可访问，不需要重复渲染搜索表单；移动端继续使用菜单内的原生搜索。

### 1.0 RC 实测记录（2026-12-25）

独立 WordPress 7.2 / PHP 8.4 / SQLite 样例，Raspberry Pi 400 同时承担源站与 Chromium，Lighthouse 12.8.2 冷启动。以下为本地实验室结果，不是 PageSpeed Insights 的公开 URL 实地数据；预览站有意禁止索引，未将 SEO 分数视为正式站表现。

启用 HTTP gzip，未启用页面缓存、CDN 或暖浏览器缓存：

| 页面 | 手机性能分（3 次中位数及范围） | 桌面性能分（单次） | 手机 LCP（中位数） | 手机传输总量 |
| --- | ---: | ---: | ---: | ---: |
| 首页 | 85（83–85） | 98 | 1.8 秒 | 124 KiB |
| 带封面文章 | 75（74–76） | 89 | 2.3 秒 | 163 KiB |

首轮四种页面/设备组合的无障碍与最佳实践均为 100。 随后的文章专用 CSS 对照以同一带封面文章在原版与候选间交替运行三次：原 CSS HTTP gzip 传输 21,671 B，文章版 18,882 B（减少约 2.7 KiB）；两组手机性能中位数均为 76，LCP 中位数 2.3 → 2.2 秒，TBT 910 → 870 ms。这个小幅变化不足以保证整体分数提升，确定收益是减少标准文章不需要的 CSS。低端设备文章页的主线程阻塞仍有优化余地；实际 MySQL/MariaDB、服务器压缩、图片内容和第三方插件会改变结果。用 Nginx / Apache 等宿主服务的文本压缩功能（gzip / Brotli）减少 CSS、JS、HTML 的传输；这不等于启用页面缓存。

安全验收：31 个 PHP 文件语法检查，CSS/JS 19 个构建产物一致性检查；146 项隔离断言通过，覆盖公开内容/隐藏片段边界、管理员设置与非法接口校验、加密与篡改、队列重试和锁释放、阅读去重与清理。外部 AI 请求均在隔离环境拦截模拟，没有使用真实密钥。测试范围不包括宿主系统、WordPress 核心或任意第三方插件的完整安全认证。
原生 Gutenberg 组件与评论流程已经测试，但旧主题及第三方插件的特殊短代码、滑块等不属于本主题的兼容性保证。正式站切换前建议在测试站核对典型页面。

## 许可说明
`style.css` 当前声明 GNU General Public License v2 or later，附带未修改的 GPL v2 许可正文（`LICENSE`）。原有主题元数据与归属声明保持不变。


## 后台主题设置
在「外观 → SnowLight」集中管理站点图标和标志、原生菜单入口、首页头图/轮播/分页、壁纸与页脚、阅读目录与大图查看器、评论展示。原生 WordPress 选项和 theme_mod 与自定义器共享同一份数据；性能页只显示实际环境状态。设置保存需要主题编辑权限与 nonce，不提交的字段保持不变。大图查看器不预载原图，也不接管对比滑块或普通导航链接。

### AI article summaries (RC71)
SnowLight reads Iro's existing ai_summon_excerpt metadata; manually written excerpts take precedence in listings. Appearance → SnowLight → AI Summary lets a site administrator set an OpenAI-compatible HTTPS Chat Completions endpoint, model, prompt and exclusions, enable auto-generation, and manage existing summaries. The optional SNOWLIGHT_AI_API_KEY wp-config.php constant takes precedence over the server-side stored key. Auto-generation is opt-in, only public non-password-protected posts are sent, and saving merely queues WP-Cron. Run WordPress cron regularly (via system cron if page caching or low traffic prevents automatic triggering). Frontend rendering reads only stored text, never requests or polls the API. If a cron event disappears or a worker is interrupted, use Regenerate in the relevant management screen: it restores missing jobs without duplicating a scheduled retry or active worker. Existing summaries, including Iro imports or caches created before stricter source filtering, are not automatically rescreened. Review spoiler-sensitive existing summaries before enabling their display; the article and listing switches can be changed separately without deleting cached data. When no AI or manually written excerpt is used, the fallback excerpt excludes recognized hidden/spoiler content. Superseded results are not shown for changed content. Requests are bounded to 5–60 seconds with at most two delayed retries for transport errors, 429 and 5xx. Configure the real provider before using generation. Use a trusted public HTTPS provider address on port 443 (explicit or implicit). Userinfo, fragments, queries, ambiguous numeric hosts, private and loopback addresses are rejected. The saved address is revalidated prior to every request; redirects are disabled. Hosting-level outbound network policy remains recommended to prevent access to internal services regardless of DNS changes.

RC72: author archive uses the queried WordPress profile's public display name, native description and website. Empty biographies are omitted. Avatar display respects WordPress's avatar setting; 1.0.1 adds the native registered-author provider, with a local-only option and no remote guest email lookup. Summary extraction omits recognized spoiler blocks and legacy spoiler shortcodes before contacting the configured provider.

### RC73: AI content management
Settings use authenticated encryption (XChaCha20-Poly1305 when available; AES-256-GCM otherwise). The encryption secret is derived only from explicit non-placeholder wp-config.php WordPress keys/salts or a separate SNOWLIGHT_AI_ENCRYPTION_KEY constant (at least 32 bytes). No database-stored salt fallback is allowed. Legacy plaintext is migrated on an administrator request when possible; if encryption is unavailable, generation cannot use the old plaintext and the admin can remove/re-enter it. A SNOWLIGHT_AI_API_KEY constant can provide the key directly without storing it in the database. Back up the encryption material securely; changing it may require re-entering the API key. The separate Posts → AI Summary Management and Posts → Term Annotation Management pages provide search, filters, date sorting, 30 posts per page, bulk generation/regeneration, status, edit and clear. Bulk work is staggered into WordPress Cron; the reader never calls the API. Annotation data reuses iro_chatgpt_annotations, includes only actual visible terms and is rendered as a native glossary with optional, keyboard-accessible inline explanation popovers. No external assets or provider calls on frontend. Spoiler and explicit hidden containers, closed native Details disclosures (including their summaries), inert subtrees, and visibility:collapse sections are removed from provider input; open Details remain eligible.

### RC74: Shared AI provider and independent prompts
Both jobs use one endpoint, model and encrypted API key. Each has its own editable, localized default prompt. Restore either prompt without changing the other, then save; a blank prompt resolves to the built-in default. Plain-text summaries and JSON annotations retain their output contracts even when the prompt is customized. Saved articles and cached outputs are unchanged until an independent background regeneration is requested.

#### REST API read-only summary field
`post` REST responses expose a read-only `snowlight_ai_summary` field (`type: "string"`, `readonly: true`, `context: ["view"]`). Request it explicitly via `_fields`, for example `GET /wp-json/wp/v2/posts/:id?_fields=id,date,title,content,snowlight_ai_summary`. Ordinary requests without `snowlight_ai_summary` in `_fields` return an empty string without extra lookup or hashing work. Only publicly published, non-password-protected `post` items with "显示文章 AI 摘要" enabled and a valid current summary cache return the same plain-text summary as `single.php` (including existing compatible `ai_summon_excerpt` entries without a stored hash); stale caches, disabled display, private/draft/password posts, pages, and non-`view` contexts (including `edit`) return `""`. No update callback is registered, and no raw meta, hash, API key, provider config, HTTP request, or cron job is exposed or triggered.

## 友情链接
兼容 Iro 的根目录 `page-links.php` 与 3.x 的 `user/page-links.php` 两种已保存模板路径。原 WordPress 链接及分类可继续显示，无需迁移。站内配置的头像按需加载；外部头像默认由首字图标替代，避免跨站请求。新站可通过原生 WordPress 链接管理功能维护书签。

## 版本发布和更新检查

WordPress 安装目录须为  snowlight/；主题启用后（包括以 SnowLight 为父主题的子主题），「外观 → SnowLight → 更新设置」可开关 GitHub 稳定版检查并手动刷新。升级操作位于 WordPress 自带的更新页面；是否自动安装由用户在 WordPress 中选择。未启用主题时，主题自身代码无法运行，需手动更新或启用后检查。无需填写 GitHub Token。正常检查缓存 6 小时，错误缓存 30 分钟，不从访客页面访问 GitHub。网络受限或校验失败时，保留现有安装。

维护者发布正式版前，把 style.css 的 Version 设为 X.Y.Z（不含 v），同步 package.json 版本、执行 npm run build 和 npm run check 并提交生成文件，再推送与版本严格一致的 vX.Y.Z 标签。GitHub Actions 将进行构建、PHP lint、白名单打包、ZIP 完整性与 SHA-256 检查，生成 snowlight-vX.Y.Z.zip 及对应的 .zip.sha256，最后附加到正式 GitHub Release。theme ZIP 解压根目录为 snowlight/。普通 main 提交和 Actions 手动运行不会发布新版本；手动运行只生成供检查的 artifact，允许 RC 版本。更新检查忽略草稿、预发布、源码快照，下载时验证发布附件 SHA-256；此验证用于传输完整性，不能代替对发布者身份、仓库和发布流程的保护。

### 封面、背景与页脚自定义

- 在「外观 → SnowLight → 首页 / 外观」选择单张媒体库图片、媒体库随机图库（最多 60 张）或 HTTPS 外链图片/API。图库按宽高比适配横屏与竖屏，不需要另外上传目录。外链可分别配置电脑和手机，留空回退到已有图源；外部请求由访客浏览器发出，默认不启用。请使用可信的图片服务。
- 随机图库可通过 `/wp-json/snowlight/v1/gallery?pool=hero&orientation=wide&format=json` 获取一张已配置的本地图片；`pool=wallpaper` 对应背景，`orientation=long` 对应竖图，`format=redirect` 直接返回图片重定向。仅在对应池启用媒体库随机图库时可用，不接受任意 URL 或路径。页面缓存可能固定该页所选图片；接口响应不缓存。
- 「外观」中的页脚自定义内容使用 WordPress 编辑器，可以填写版权、合作方、站点声明等内容，添加链接和图标。默认留空；不执行脚本、嵌入或短代码。原纯文本备注和页脚图标仍可使用。

### 站内用户头像

- **优先级与插件兼容**：已激活常见头像插件（Simple Local Avatars、One User Avatar / WP User Avatar、User Profile Picture、Avatar Manager、Basic User Avatars、Local Profile Pics 等）或注册了第三方头像钩子时，主题不添加重复的资料页头像编辑项，也不覆盖插件输出；不误判 WordPress 核心默认钩子。站点开发者可通过 `snowlight_known_avatar_plugins`、`snowlight_ignored_avatar_hook_callbacks` 和 `snowlight_has_external_avatar_plugin` 显式扩展或调整检测。
- **内置资料页选图与裁剪**：未检测到头像插件时，具备 `edit_user` 与 `upload_files` 权限的用户可在 WordPress 个人资料页从媒体库选择本地位图（JPG、PNG、WebP、GIF、AVIF，禁止 SVG 和外链）并进行方形裁剪。服务端通过 WordPress 原生图像编辑器生成独立方形派生附件，保留原图不变；用户移除或替换头像时仅清理该用户对应的主题派生附件，不删除原图。主题仅写入命名空间 user meta（`_snowlight_local_avatar`），不迁移或改写其他插件数据。没有 `upload_files` 权限的用户不会被授予上传能力。
- **前台头像来源**：页头账户、文章作者、作者归档及评论采用同一设置。默认本站头像优先，缺少本站头像时沿用 WordPress 原生头像与已有插件；也可选择仅 WordPress 原生或仅本站。匿名评论使用 WordPress 原生头像机制，不以未验证邮箱绑定主题内注册用户本地头像。原生头像请求仅从浏览器发出，并使用 no-referrer；无头像时使用本站占位。

### 可选静态资源 CDN（默认关闭）

- 在「外观 → SnowLight → 性能」可选仅本站（默认）、jsDelivr 官方生产节点（`https://cdn.jsdelivr.net/gh/DazaiYuki/snowlight@vX.Y.Z/...`，不使用 fastly/gcore/testing 等测试端点）或自定义公网 HTTPS 前缀。不影响站点已有的服务器或反向代理 CDN。
- **范围与约束**：仅分发发布包内经 manifest SHA-256 校验的非关键前端增强资源（`image-viewer.css/js`、`annotations.css/js`、`comment-threads.js`、`load-more.js`、`hero-carousel.js`）。核心首屏 CSS/JS（`site.css`、`style.css`、`reading.css`、`home-nav.css`、`hero-styles.css`、`archives.css`、`reading.js`）、统计脚本（`ga4.js`、`reader-count.js`）、后台/登录页及所有用户内容始终保留本站。
- **完整性校验与降级**：处于 `SCRIPT_DEBUG`、Git 开发目录、非正式版本标签、子主题覆盖路径、源文件或压缩产物与 manifest SHA-256 不一致时，服务端自动回退本站。走 CDN 的标签均附带 `integrity="sha256-..."` 与 `crossorigin="anonymous"`；网络异常或 SRI 不匹配时由同源捕获脚本自动加载本站原文件并防止双重执行。禁用 JS 时上述增强资源均具备原生无脚本可用性。若站点启用了严格 CSP，需放行所选 CDN 域名或保持仅本站模式。
- **网络说明**：jsDelivr 虽然拥有 Near China 节点，但无法保证中国大陆各运营商的持续可用性与延迟，建议结合目标访客网络实测后再决定是否开启。

### 首页与背景图源

「首页封面图源」控制顶部封面，「全站背景图源」控制页面背景。在外观中选择「跟随首页封面（全屏）」，并将首页头图样式设为「电影感全幅图」，两者使用同一次图片选择。切换到轮播等其他样式时会回退为纯色背景；切回独立背景来源即可恢复原配置。媒体库支持 CDN 或对象存储插件提供的公开位图附件地址，主题不主动通过服务器抓取外部图源。

### 首页展示区（默认关闭）

- **入口与用途**：在「外观 → SnowLight → 首页展示区」配置，适合作品集、专栏导航、企业或公共服务入口及常用指引。轮播适合时效公告，展示区用于相对固定的长期入口。配置独立保存在 `snowlight_home_showcase` 选项中（不自动加载），未添加或全部停用时前台不输出任何节点，也不加载 `assets/css/showcase.css` 或前端脚本。
- **模块与卡片**：最多支持 6 组展示区，每组最多 12 张卡片；展示区和卡片均可单独启用/停用、通过键盘按钮调整顺序，删除前提供二次确认。每组可选择显示位置（「头图之后、文章之前」或「文章之后」）、桌面列数（自适应 / 2 / 3 / 4 列）与移动端列数（单列默认，可选双列且在超窄屏自动回退单列）。1–2 张卡片会自动居中平衡，不拉伸为异常大图。
- **卡片内容与图片**：支持纯文本标题和说明（不支持 HTML、脚本或短代码）、有限内置线性图标、无图简洁卡片、媒体库位图（复用附件安全校验，支持 CDN / 对象存储插件，不支持 SVG）或访客侧加载的公开 HTTPS 外链图片（带 `referrerpolicy="no-referrer"` 与懒加载，不经服务器抓取）。目标链接可选已公开且未加密的站内页面/文章，或安全的相对路径与 `http(s)` 链接（默认同页打开，自定义链接可选新标签页并自动附加 `rel="noopener noreferrer"`）。
- **显示边界**：仅在站点首页第 1 页显示，支持默认文章首页与标准静态首页（`page.php`）；不在第 2 页及后续分页、搜索、分类/标签/作者/日期归档或独立文章页重复渲染，也不干扰「更早的文章」无刷新加载。单项字段校验失败时会明确提示对应展示区与卡片并保留原有效值，其余有效修改正常保存。


### 站点配色（1.2）

在「外观 → SnowLight → 外观」选择六种预设之一。预设同时配置浅色和深色，不改变访客已有的明暗偏好。可选填 #RRGGBB 自定义强调色，保存后自动协调饱和度与文字/按钮对比；清空可恢复预设。原雪光蓝为默认，未更改时不增加前台样式或请求。后台颜色样片仅预览预设，实际自定义强调色保存后应用。


### 全屏封面与编辑式底色（1.2）

电影感头图选择「跟随首页封面（全屏）」且有可用头图时，封面占满首屏，背景同步；普通电影感头图保留原高度。编辑式左右分栏头图保留原布局，后台首页头图设置可选择独立底色（#RRGGBB），留空使用站点配色，保存后自动调整文字、按钮与顶部导航对比。其他头图模式不使用该自定义色。
