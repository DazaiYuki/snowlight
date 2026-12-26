# Wordfence 版本兼容检查

「外观 → SnowLight → 登录设置」的只读面板反映 Wordfence 的**站点设置**。开关开启并不能说明某个账号已经绑定或可以登录。请在 Wordfence 中管理策略。

当前核对的是 WordPress.org 完整版 Wordfence 9.2.1，构建号 1796832765，Login Security 模块 9.2.1。所用方法在这个版本中公开可调用，未承诺跨版本稳定。状态面板只在渲染管理员设置页时读取，不参与认证。不要用这里的适配结果放宽登录兼容性检查。

## 每次提交可运行的离线检查

在仓库根目录用 PHP 8.3 或更新版本执行。下列命令也可放在 CI 的普通 shell 步骤中，任一失败就停止。

~~~sh
set -e
php tests/test-wordfence-status.php
php tests/test-wordfence-status.php --future
php tests/test-wordfence-status.php --build
~~~

这些用例使用固定的模拟接口，涵盖权限、四种开关组合、角色分组、独立插件、接口缺失和版本变化。通过这些用例不能确认新版插件兼容。

## 遇到新版 Wordfence

1. 在独立测试站用合成数据验证。记录 WordPress、PHP、Wordfence 完整版及登录安全模块的版本和构建号。用 WordPress.org 的插件包与校验清单核对安装文件，例如使用 WP-CLI 的 wp plugin verify-checksums wordfence。不要复制真实用户、密钥或登录记录。
2. 先用未修改的主题检查。未启用显示「未启用」，未核对的版本、构建或独立 Login Security 应显示「未知」。不能从旧选项或插件名称推断开关。
3. 对照 Wordfence 自己的登录安全设置页。复核 modules/login-security/classes/controller 下 permissions.php 的 can_manage_settings，settings.php 的 are_passkeys_enabled、is_2fa_enabled、get_required_passkey_role_activation_time，以及 javascript.php 中构造 passkeyRoleOptions 时采用的角色能力。确认返回类型和语义一致。若没有可靠的公开读取方法，保留未知状态。
4. 只在独立分支调整 inc/admin-wordfence.php 的显示适配和对应模拟接口。单站点上依次在 Wordfence 中设置两项均关、仅双重验证、两项均开、仅通行密钥。每次保存后刷新 SnowLight 设置页，核对两个开关。通行密钥关闭时隐藏角色列表，开启时核对必需、可选、未开放三组。多站点不从单站点角色推断策略。
5. 核对只有具有主题、站点和 Wordfence 设置管理权限的人能看到具体策略。前台和其他设置页不显示面板。检查键盘展开、手机窄屏、深浅色与五种语言。比较查看前后的主题配置、角色和 Wordfence 两项设置，应保持一致。
6. 留存版本、校验结果、开关组合和不含账号数据的截图。任何不一致都应保留「未知」并单独复核。显示适配与认证兼容性分别验收。
