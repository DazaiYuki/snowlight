[简体中文](README.md) · [繁體中文](README.zh-TW.md) · [日本語](README.ja.md) · [English](README.en.md)

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/DazaiYuki/SnowLight/main/docs/brand/snowlight-brand-dark.svg">
  <source media="(prefers-color-scheme: light)" srcset="https://raw.githubusercontent.com/DazaiYuki/SnowLight/main/docs/brand/snowlight-brand-light.svg">
  <img alt="SnowLight · YukiRa (ユキラ) — WordPress theme" src="https://raw.githubusercontent.com/DazaiYuki/SnowLight/main/docs/brand/snowlight-brand-light.svg" width="100%">
</picture>

SnowLight 是一款面向个人博客与作品集的现代 WordPress 主题，注重性能优先与持续维护的安全性。雪蓝、轻透的毛玻璃与舒展的排版带来克制清爽的阅读体验，视觉、统计与 AI 功能均可按需开启。

本主题开发过程中使用了 Neon 和 Astra 6.3 进行 AI 辅助，由作者负责设计、测试与维护。

![SnowLight 主题预览](docs/brand/site-preview.webp)

[查看预览图](docs/brand/site-preview.webp) · [宣传封面](docs/brand/snowlight-cover.webp) · [全屏封面预览](docs/brand/fullscreen-preview.webp) · [全屏手机预览](docs/brand/fullscreen-mobile.webp)

> **1.3.6** · 正式版本

在「登录设置」里，可以沿用站点标志和首页封面、另选图片，或切回 WordPress 原生外观。通行密钥默认关闭。HTTPS 单站点启用后，用户可在个人资料中添加，默认先输入用户名或邮箱，再通过设备验证。也可直接在设备上选择已绑定的通行密钥。登录与评论的人机验证可分别设置，默认均关闭。始终保留密码登录。如果插件已经接管验证，请继续使用插件。主题设置备份不含凭据。

大图可捏合缩放、拖动查看或用键盘切换。文末作者卡可在「阅读」中关闭。「评论」可启用单击验证、数字加减或 Cloudflare Turnstile，默认不验证。管理员可在「备份与恢复」中导出本站设置。请保留原媒体库、站点地址和 WordPress 安全密钥，备份不含服务密钥。

## 特点

- **灵活头图**：电影感封面可全屏显示，或留出约四成屏幕展示正文。封面与背景可共用一张图，并可选择柔光、压暗、细点、水平扫描线、方格、斜纹或暗角，编辑式左右分栏可单独选择底色，文字与按钮自动适配对比度。
- **柔和配色**：雪光蓝、森林绿、雾樱粉、暮紫、暖杏和中性灰，可选自定义强调色；所有预设均支持明暗模式，默认仍为原雪光蓝。
- **版式与外观**：自适应阅读岛导航、四款首页头图（经典、电影感、编辑式、轮播）、可选的首页展示区（支持多组服务或作品入口卡片，默认关闭且不加载额外样式）、明暗配色、自定义壁纸、媒体库随机图库、独立的桌面/移动外链图源、首页全屏封面与全站背景同步、页脚图标与自定义内容。
- **内容与阅读**：支持原生文章、分类、归档、作者页与友情链接，提供数字分页与无刷新加载；内置自动目录、大图灯箱和楼中楼评论（头像与设备信息可独立开关）。
- **头像与静态加速（可选）**：站内头像插件优先；未安装头像插件时支持在个人资料页从媒体库选图并方形裁剪，不修改原图。原生头像遵循 WordPress 与既有插件设置。静态资源可选 jsDelivr 正式版标签或自定义 HTTPS 前缀，仅分发经 SHA-256 校验的非关键增强文件，带 SRI 与同源回退，核心首屏始终保留本站。
- **原生配置**：提供独立主题设置页，同时直接复用 WordPress 原生的站点身份、菜单与媒体库。
- **可选阅读统计**：内置站内去重计数（同浏览器同文章每日最多计一次，可选停留时长门槛、累计阅读量使用 WordPress 文章自定义字段），也支持 Google Analytics 4 或两者并行（外部统计需访客同意）。
- **可选 AI 功能**：支持文章摘要与术语注解，共用服务商配置（含自定义 OpenAI Chat 兼容接口），提供仅针对已保存配置的手动接口测试；两项功能各自独立设置提示词与单篇生成模式，后台异步生成并缓存，支持批量管理与手动编辑，不阻塞保存。术语表采用每页 6 条的渐进增强分页；访客不直连模型，密钥在服务端加密保存或由 `wp-config.php` 提供。
- **轻量运行**：按页面加载预构建的 CSS/JS，使用系统字体、响应式图片与延迟加载，不依赖外部字体或前端框架，未启用页面缓存插件也可顺畅运行。支持系统减少动态效果偏好。
- **安全与隐私**：统计与自动 AI 生成默认关闭，管理操作校验权限与 nonce，AI 请求仅通过受限的服务端 HTTPS 出口发起并持续维护安全边界。独立安全回归与冷缓存 Lighthouse 实测范围见[使用说明](docs/usage.md)。
- **多语言界面**：内置简体中文、繁体中文、英语与日语。

## 安装部署

在「外观 → SnowLight → 更新设置」可开关 GitHub 稳定版更新检查；安装与自动更新由 WordPress 原生机制管理。

1. 在[最新正式版](https://github.com/DazaiYuki/SnowLight/releases/latest)的 **Assets** 下下载主题安装包 `snowlight-php83-v*.zip`。请勿选择 GitHub 自动生成的 `Source code (zip)`。在 WordPress 后台依次选择「外观 → 主题 → 安装主题 → 上传主题」，上传安装包。
2. 在后台「外观 → 主题」启用 SnowLight。
3. 在「外观 → SnowLight」配置首页、阅读、评论、页脚及可选的统计与 AI 功能，菜单、站点身份与媒体沿用 WordPress 原生设置。

最低要求：WordPress 6.0+、PHP 8.3+，建议使用最新补丁版 PHP 8.4 或 8.5；当前完整测试仅覆盖 WordPress 7.2 / PHP 8.4。

从 1.3.2 或更早版本升级时，旧版可能无法识别更名后的仓库。请先备份并确认 PHP 版本，再按上面的步骤上传一次新版 ZIP，选择用上传的版本替换当前版本。保留原来的 `snowlight/` 目录。

开发时可运行 `npm ci`、`npm run build` 和 `npm run check`；WordPress 部署不需要 Node.js。

详细配置、构建和迁移说明见 [使用与开发文档](docs/usage.md)。

## 许可与致谢

GNU General Public License v2 or later（[GPL-2.0-or-later](LICENSE)）。

感谢 Sakurairo 的贡献者与社区。
