[简体中文](README.md) · [繁體中文](README.zh-TW.md) · [日本語](README.ja.md) · [English](README.en.md)

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/DazaiYuki/snowlight/main/docs/brand/snowlight-brand-dark.svg">
  <source media="(prefers-color-scheme: light)" srcset="https://raw.githubusercontent.com/DazaiYuki/snowlight/main/docs/brand/snowlight-brand-light.svg">
  <img alt="SnowLight · YukiRa (ユキラ) — WordPress theme" src="https://raw.githubusercontent.com/DazaiYuki/snowlight/main/docs/brand/snowlight-brand-light.svg" width="100%">
</picture>

SnowLight 是一款面向个人博客和作品集的 WordPress 主题。雪蓝、轻透的毛玻璃、舒展的文章排版，是它最鲜明的视觉特点。阅读、配色、统计和 AI 功能都可以按需调整，让网站保留自己的个性。

本主题开发过程中使用了 Neon 和 Astra 6.3 进行 AI 辅助，由作者负责设计、测试与维护。

![SnowLight 主题预览](https://raw.githubusercontent.com/DazaiYuki/snowlight/main/docs/brand/site-preview.png)

[查看预览图](https://github.com/DazaiYuki/snowlight/blob/main/docs/brand/site-preview.png) · [宣传封面](https://github.com/DazaiYuki/snowlight/blob/main/docs/brand/snowlight-cover.png) · [全屏封面预览](https://github.com/DazaiYuki/snowlight/blob/main/docs/brand/fullscreen-preview.png) · [全屏手机预览](https://github.com/DazaiYuki/snowlight/blob/main/docs/brand/fullscreen-mobile.png)

> **1.2.7** · 正式版本

## 特点

- **灵活头图**：电影感封面可全屏显示，或留出约四成屏幕展示正文。封面与背景可共用一张图，并可选择柔光、压暗、细点、水平扫描线、方格、斜纹或暗角，编辑式左右分栏可单独选择底色，文字与按钮自动适配对比度。
- **柔和配色**：雪光蓝、森林绿、雾樱粉、暮紫、暖杏和中性灰，可选自定义强调色；所有预设均支持明暗模式，默认仍为原雪光蓝。
- **版式与外观**：自适应阅读岛导航、四款首页头图（经典、电影感、编辑式、轮播）、可选的首页展示区（支持多组服务或作品入口卡片，默认关闭且不加载额外样式）、明暗配色、自定义壁纸、媒体库随机图库、独立的桌面/移动外链图源、首页全屏封面与全站背景同步、页脚图标与自定义内容。
- **内容与阅读**：支持原生文章、分类、归档、作者页与友情链接，提供数字分页与无刷新加载；内置自动目录、大图灯箱和楼中楼评论（头像与设备信息可独立开关）。
- **头像与静态加速（可选）**：站内头像插件优先；未安装头像插件时支持在个人资料页从媒体库选图并方形裁剪，不修改原图。原生头像遵循 WordPress 与既有插件设置。静态资源可选 jsDelivr 正式版标签或自定义 HTTPS 前缀，仅分发经 SHA-256 校验的非关键增强文件，带 SRI 与同源回退，核心首屏始终保留本站。
- **原生配置**：提供独立主题设置页，同时直接复用 WordPress 原生的站点身份、菜单与媒体库。
- **可选阅读统计**：内置站内去重计数（同浏览器同文章每日最多计一次，可选停留时长门槛、累计阅读量使用 WordPress 文章自定义字段），也支持 Google Analytics 4 或两者并行（外部统计需访客同意）。
- **可选 AI 辅助**：支持文章摘要与术语注解，共用 API 并独立设置提示词；采用后台异步生成与缓存，支持批量管理与手动编辑，不阻塞保存，访客不直连模型，密钥在服务端加密保存或由 `wp-config.php` 提供。
- **轻量运行**：按页面加载预构建的 CSS/JS，使用系统字体、响应式图片与延迟加载，不依赖外部字体或前端框架，也无需页面缓存插件。支持系统减少动态效果偏好。
- **安全与隐私**：统计与自动 AI 生成默认关闭，管理操作检查权限与 nonce，AI 请求仅通过受限的服务器端 HTTPS 接口发起。独立安全回归和冷缓存 Lighthouse 测试见[使用说明](docs/usage.md)。
- **多语言界面**：内置简体中文、繁体中文、英语与日语。

## 安装部署

在「外观 → SnowLight → 更新设置」可开关 GitHub 稳定版更新检查；安装与自动更新由 WordPress 原生机制管理。

1. 前往 [Releases](https://github.com/DazaiYuki/snowlight/releases) 下载 `snowlight-v1.2.7.zip`，在 WordPress 后台的「外观 → 主题 → 安装主题 → 上传主题」安装。
2. 在后台「外观 → 主题」启用 SnowLight。
3. 在「外观 → SnowLight」配置首页、阅读、评论、页脚及可选的统计与 AI 功能，菜单、站点身份与媒体沿用 WordPress 原生设置。

最低要求：WordPress 6.0+、PHP 7.4+。当前测试环境为 WordPress 7.2 / PHP 8.4。已有站点更换主题前，请先备份。

开发时可运行 `npm ci`、`npm run build` 和 `npm run check`；WordPress 部署不需要 Node.js。

详细配置、构建和迁移说明见 [使用与开发文档](docs/usage.md)。

## 许可与致谢

GNU General Public License v2 or later（[GPL-2.0-or-later](LICENSE)）。

感谢 Sakurairo 的贡献者与社区。
