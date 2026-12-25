# SnowLight Avatar & Static CDN Verification Plan

由于本次实现环境受限未执行终端或浏览器命令，请主线程按以下清单依次运行构建、静态检查、隔离单测与真实 WordPress 端到端验证。

## 1. 构建、依赖与静态检查
```bash
npm ci --ignore-scripts --no-audit --no-fund
npm audit --audit-level=moderate --ignore-scripts
npm run build
npm run check
git ls-files -z -- '*.php' | xargs -0 -r -n 1 php -l
```
并重建 `.mo` 二进制翻译文件（如 `msgfmt`）：
```bash
for po in languages/*.po; do msgfmt -c -o "${po%.po}.mo" "$po"; done
```
> 注意：`assets/reading.css`、`assets/reading.js` 及 5 个 CDN 可分发 JS 源码与 `tools/build-css.cjs` / `tools/build-js.cjs` 已更新，必须执行 `npm run build` 刷新 `*.min.*`、`assets/css-manifest.php`（新增 `version` 与各变体 `sha256`）和 `assets/js-manifest.php`（新增 `version`），然后再运行 `npm run check`。

## 2. 隔离单元与安全测试（无需真实站点）
```bash
php tests/run-php-tests.php
node tests/cdn-fallback.test.mjs
```
覆盖范围：
- 常见头像插件检测（Simple Local Avatars、One User Avatar、User Profile Picture、Avatar Manager、Basic User Avatars、Local Profile Pics）及第三方 `get_avatar`/`get_avatar_url`/`get_avatar_data` 钩子检测
- WordPress core 默认钩子与 SnowLight 自身钩子零误判
- `snowlight_known_avatar_plugins` / `snowlight_ignored_avatar_hook_callbacks` / `snowlight_has_external_avatar_plugin` 开发者扩展过滤器
- 权限与安全边界：`edit_user`、`upload_files`、`read_post`、绑定目标用户的 nonce、伪造附件 ID、SVG 拒绝、uploads 目录外路径拒绝、私密父文章附件拒绝、裁剪坐标越界/负值/非正方形拒绝
- 派生附件生成不破坏原图；移除/替换仅删除 `_snowlight_avatar_derived_for` 属于当前用户且无他用户引用的派生附件
- 匿名访客评论严格 local-only，不通过未验证邮箱解析注册用户头像，不向外部镜像泄漏邮箱/哈希
- 静态 CDN（默认关闭 / jsDelivr 官方生产节点 `@v1.0.1` / 自定义 HTTPS 前缀）核心首屏强制留本站、非关键资源 SRI + `crossorigin="anonymous"`、开发目录/`.git`/非正式版本/源文件篡改/构建产物篡改/缺失 SHA-256/后台与登录页自动回退本地
- 浏览器侧 CDN 回退脚本：CSS 级联顺序保持、脚本网络/SRI 失败回退、防止双重执行、拒绝跨域回退 URL

## 3. 真实 WordPress 与浏览器端到端检查（主线程执行）
1. **资料页头像全流程（桌面 + 移动端）**：
   - 以管理员（有 `upload_files`）访问 `profile.php` / `user-edit.php`：选择非方形本地图片 -> 拖动/滑块调整方形选区 -> 应用方形裁剪 -> 检查媒体库新增独立方形附件且原图未改动 -> 更新资料 -> 验证页头账户、文章作者栏、作者简介、作者归档、文章卡片、注册用户评论 6 处一致显示。
   - 重新选择并保存 -> 核实旧派生附件被清理、原图保留；移除头像并保存 -> 核实恢复原生/占位且原图保留。
   - 以订阅者（无 `upload_files`）访问 `profile.php`：核实未授予上传能力、未加载 `wp.media`；管理员为其设置本地头像后，订阅者保存个人简介不会丢失头像，也可主动点击移除。
2. **第三方头像插件共存**：
   - 激活 Simple Local Avatars（或 One User Avatar）-> 核实「外观 → SnowLight → 外观」显示已检测到插件、资料页不再出现 SnowLight 重复头像控件、插件头像优先显示且原有 `_snowlight_local_avatar` 不被覆盖。
3. **匿名访客与隐私边界**：
   - 匿名访客浏览首页/文章/作者页/评论区：确认前台不加载 `admin-profile-avatar.*` 或 `wp.media`；匿名评论填写注册作者邮箱时仅显示本地 SVG 占位，无外链头像请求；第三方头像插件的加速设置保持原样。
4. **静态 CDN 正常 / 失败 / 错误哈希 / 慢网络 / 无 JS / 严格 CSP（Chromium）**：
   - 用打包后的发布目录（无 `.git`、`SCRIPT_DEBUG=false`）开启 jsDelivr 模式：核实核心 CSS/JS 仍来自同源，仅 `image-viewer` / `annotations` / `comment-threads` / `load-more` / `hero-carousel` 指向 `https://cdn.jsdelivr.net/gh/DazaiYuki/snowlight@v1.0.1/...` 且带 `integrity="sha256-..." crossorigin="anonymous"`。
   - 使用浏览器拦截模拟 `cdn.jsdelivr.net` 失败或篡改响应触发 SRI 失败：核实同源回退脚本自动加载本地资源、功能正常且只执行一次。
   - 禁用 JS：核实正文阅读、原生分页链接、评论展开、术语词汇表和首张幻灯片均可用。
