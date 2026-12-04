<div align="center">

  <img src="https://lakasir.com/assets/logo/image.png" alt="logo" width="200" height="auto" />
  <h1>Lakasir Web App</h1>

  <p>Lakasir 是一款销售点（POS）应用：API 使用 Laravel 构建，Web 管理端使用 Filament，移动端使用 Flutter。</p>

</div>

> 本分支在原版 Lakasir 的基础上完成了 Laravel 12 升级、简体中文本地化，并针对本地开发做了性能优化。具体改动见[本次定制改动](#本次定制改动)。

## 项目来源与版权

本项目是开源项目 **Lakasir** 的 Fork，并非原项目的官方版本。

- 原项目仓库：<https://github.com/lakasir/lakasir>
- 原项目官网：<https://lakasir.com>
- 本 Fork 仓库：<https://github.com/liu9422/lakasir>

原始项目的代码、名称、文档及相关内容的版权归 Lakasir 原作者及所有贡献者所有。本仓库仅在此基础上进行 Laravel 12 升级、简体中文本地化、界面文案完善和本地性能优化。

本项目与原项目一样采用 **GPL-3.0** 许可证发布。复制、修改、分发或再发布本项目时，请保留原始版权声明、许可证文本和本来源说明；如果分发修改后的版本，请同时提供对应的源代码。README 的中文翻译基于原项目 README，原始英文说明可查看上游仓库。

## 环境要求

* PHP 8.3 及以上（本分支已在 PHP 8.3.36 上验证）
* MySQL 5.7 或更高版本（也兼容 MariaDB）
* 满足 Laravel 要求的 PHP 扩展

## 功能

- **角色管理**：为用户定义角色和权限。
- **交易管理**：顺畅处理销售交易。
- **商品管理**：高效管理库存和商品。
- **单位价格**：同一商品可按不同基础单位设置不同价格。
- **折扣**：支持单品折扣或整单折扣。
- **采购管理**：管理采购订单和供应商关系。
- **库存盘点**：通过盘点核对库存，确保数据准确。
- **应收账款**：跟踪和管理企业应收及应付账款。
- **支付方式管理**：定义并管理多种支付方式。
- **优惠券管理**：创建、发放并跟踪优惠券的使用情况。
- **报表**：生成销售和经营分析报表。
- **简单会计**：提供收入、支出和利润等基础会计功能。
- **实时仪表盘**：实时监控经营指标和业绩。
- **Web USB 直接打印**：支持通过浏览器（Chrome、Firefox）的 USB 功能连接热敏打印机。
- **条码支持**：可在库存盘点、采购和 POS 中使用条码。

## 截图

<div style="display:inline-block" align="center">
  <img src="./readme/Screenshot/cashier-menu.png" alt="Product Detail" width="400" />
  &emsp;
  <img src="./readme/Screenshot/product-detail.png" alt="Product Detail" width="400"/>  
</div>
<!-- ![Lakasir Screenshot](./readme/Screenshot/product-detail.png) -->

## 技术栈

* **后端**：[Laravel](https://laravel.com)
* **Web 前端**：[Filament Admin Panel](https://filamentphp.com)
* **移动端**：[Flutter](https://flutter.github.io)

## 安装

1. 克隆仓库：

   ```bash
   git clone https://github.com/lakasir/lakasir.git
   cd lakasir
   ```

2. 安装 PHP 依赖：

   ```bash
   composer install
   ```

3. 配置环境：

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   然后根据本机环境修改 `.env` 中的数据库等配置。

4. 初始化数据库：

   ```bash
   php artisan migrate --seed
   ```

5. 发布前端资源：

   ```bash
   php artisan filament:assets
   php artisan livewire:publish --assets
   ```

6. 安装并构建前端依赖：

   ```bash
   npm install
   npm run build
   ```

   开发时也可以使用 `npm run dev`。

7. 创建后台用户：

   ```bash
   php artisan app:create-user
   ```

> `npm install` 会把扫码库复制到 `public/vendor/html5-qrcode/`。该目录属于生成资源，不需要提交到仓库。

## 使用

* API：`http://你的域名/api/test`
* Web 管理端：`http://你的域名/member/login`

## 本次定制改动

### 1. 升级到 Laravel 12

* Laravel Framework 升级到 12.x（当前为 12.75.0）。
* Filament 3、Livewire 3 和 Volt 同步适配 Laravel 12。
* `composer.json` 的 PHP 版本约束调整为 `^8.3`。
* 已在 PHP 8.3.36 下通过 Composer 平台依赖检查。

### 2. 简体中文本地化

* 新增 `zh_CN` 语言，并加入 `config/app.php` 的 `supported_locales`。
* 支持在个人资料页切换语言；登录后由本地化中间件按用户配置设置语言。
* 可通过 `APP_LOCAL=zh_CN` 设置默认语言。
* 语言文件包括：
  * `lang/zh_CN.json`
  * `lang/zh_CN/*.php`（校验、认证、分页、密码重置、通知等）
  * 同步维护 `lang/en.json`、`lang/id.json`，避免影响英文和印尼语页面
* 汉化范围：
  * Filament 后台菜单、表单、表格、通知和错误提示
  * API 返回的用户可见消息
  * 收银台、销售详情、采购、库存盘点、会员、角色和用户页面
  * 小票、ESC/POS 打印、打印机设置提示
  * 报表标题和日期格式
  * 首页、SEO 信息和页脚
  * 应用更新、云许可证和设置相关提示
* 内部标识保持英文，避免破坏数据和权限：
  * 权限名、路由名、状态值、SKU、POS V2 等仍使用英文内部值
  * 状态常量的显示标题通过 `App\Constants\Constant` 翻译，数据库存储值不变
* 日期统一使用 Carbon 的 `translatedFormat()`，月份按当前语言显示。
* JavaScript 提示通过 `window.lakasirTranslations` 复用后端翻译，不在脚本中硬编码中文。
* 新增回归测试，检查中文 key 覆盖、占位符一致性，以及中文值不能直接复制英文。

### 3. 外部资源与性能优化

* 扫码库不再从 `unpkg.com` 全局加载：
  * 改为按需加载本地文件 `/vendor/html5-qrcode/html5-qrcode.min.js`
  * 只有打开摄像头或二维码扫描时才加载
  * `package.json` 的 `postinstall` 会从 `node_modules` 自动复制该文件
* 后台更新检查增加超时和失败缓存：
  * 连接超时 3 秒，总超时 5 秒
  * 成功结果缓存 8 小时
  * 失败结果缓存 10 分钟，避免网络不可用时每个页面都等待
* 手动更新下载请求增加超时。
* 首页 YouTube 视频改为 `loading="lazy"`，不在页面打开时立即请求外部视频。
* 字体使用本地 Figtree（`@fontsource/figtree`），不依赖外部字体服务。

### 4. 测试

本次改动新增或补充了以下测试：

* `tests/Feature/LocalizationTest.php`：游客和登录用户的语言切换、中文后台导航。
* `tests/Unit/SimplifiedChineseTest.php`：中文语言包覆盖、占位符、PHP 语言组和未翻译英文检查。
* `tests/Unit/ConstantTest.php`：常量显示标题本地化且存储值不变。
* `tests/Unit/Services/UpdateCheckerTest.php`：更新检查缓存和失败缓存。
* 现有商品、库存、收银、打印、报表和许可证测试继续保留。

运行测试：

```bash
php artisan test
```

测试使用 MySQL，并需要单独的测试数据库。具体配置见 `AGENTS.md`，`.env.testing` 为每台机器本地配置，不应提交。

## 本地开发与性能建议

* 建议为 PHP 启用 OPcache。未启用时，每个请求都会重新编译大量 PHP 文件，本地页面会明显变慢。
* 不需要调试时，可以把 Xdebug 设为 `xdebug.mode=off`，减少开发环境开销。
* 修改 JavaScript 后执行 `npm run build`；修改 Filament 资源后执行 `php artisan filament:assets`。
* 浏览器缓存了旧脚本时，使用 `Ctrl+F5` 强制刷新。
* 永远不要提交 `.env`、`.env.testing`、日志、IDE 配置或任何真实密钥。

## 贡献

欢迎社区贡献！如果你想为 Lakasir 做出贡献，请按以下步骤操作：

1. 关注[路线图](https://github.com/orgs/lakasir/discussions/321)。
2. Fork 本仓库。
3. 创建新分支（`git checkout -b feature/new-feature`）。
4. 修改并提交（`git commit -am 'Add new feature'`）。
5. 推送到你的分支（`git push origin feature/new-feature`）。
6. 创建 Pull Request。

参与贡献时，请关注 GitHub 上的项目功能看板，了解正在进行和计划中的功能。

## 许可证

本项目使用 GPL-3.0 许可证，详情请查看 [LICENSE](https://github.com/lakasir/lakasir?tab=GPL-3.0-1-ov-file)。

## 联系方式

如有疑问或需要支持，可发送邮件至 lakasirapp@gmail.com，或在讨论区发起讨论。

## 赞助

[<img src="https://trakteer.id/images/v2/trakteer-logo.png" alt="drawing" width="100"/>](https://trakteer.id/sheenazien8/tip?quantity=1)
<a href="https://www.buymeacoffee.com/sheenazien8" target="_blank"><img src="https://cdn.buymeacoffee.com/buttons/v2/default-green.png" alt="Buy Me A Coffee" style="height: 20px !important;width: 100px !important;" ></a>

## Star History

<a href="https://star-history.dera.page/#lakasir/lakasir&Date">
 <picture>
   <source media="(prefers-color-scheme: dark)" srcset="https://star-history.dera.page/svg?repos=lakasir/lakasir&type=Date&theme=dark" />
   <source media="(prefers-color-scheme: light)" srcset="https://star-history.dera.page/svg?repos=lakasir/lakasir&type=Date" />
   <img alt="Star History Chart" src="https://star-history.dera.page/svg?repos=lakasir/lakasir&type=Date" />
 </picture>
</a>
