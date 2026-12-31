# AGENTS.md — 聘AI / HireAIPeople 官网（HAP-2026）

> 本文件是接手本项目的唯一可靠记忆。Codex CLI 启动时自动读取。
> 每次迭代结束必须更新「变更记录」和「已知坑」。
>
> **修订说明（Echo 修改 2026-11-13）**：本文件已由 Echo 对照真实仓库（`/tmp/codex-projects/hireaipeople-theme`）与线上站点（hireaipeople.com）逐条核验。文中带「（Echo 修改 2026-11-13…）」标注的条目为本次更正；核验一致的部分未作改动。

---

## 1. 项目概况

| 项 | 内容 |
| -------- | -------- |
| 项目 | 聘AI（HireAIPeople）官网 = AURELIAN AI 品牌站 |
| 域名 | https://hireaipeople.com |
| 仓库 | `git@github.com:sasha2026-git/HAP-2026.git` |
| 工作分支 | **main**（WordPress 跟踪 main，不是 dev） |
| 本地工作副本 | `/tmp/codex-projects/hireaipeople-theme`（**仓库根 = 主题根**） |
| 当前版本 | **v3.14.38**（2026-12-31 发布：全站关键页面速度优化 + 商城分类筛选条 A 方案；上一版 v3.14.37 为首页速度优化 A+C；以 `style.css` 的 `Version:` 为唯一来源） |
| 线上实际生效版本 | **v3.14.35**（2026-12-29 实测：`/en/ai-employees-2/` 加载 `style.css?ver=3.14.35`，Hero 仍为旧文案）。**工作区已到 v3.14.36，待发布并由 Sasha 在 WP 后台更新主题、reload `php-fpm-84.service` 后回填线上状态**（Echo 修改 2026-11-13，Codex 回填 2026-12-06 / 2026-12-07 / 2026-12-24 / 2026-12-25 / 2026-12-29 更新说明） |
| 部署环境 | 阿里云香港 ECS + 宝塔面板（IP / SSH / 面板凭据**只找 Sasha**，禁止写进仓库） |
| 负责人 | Sasha（决策/发布）；Echo（内容/运营）；Codex CLI（代码） |

⚠️ **安全红线：服务器 IP、SSH、面板密码、API Token 一律不写进本文件、不写进任何提交。**

---

## 2. 技术栈

| 层 | 选型 |
| -------- | -------- |
| CMS | WordPress + 自定义**子主题** `HireAIPeople Child`（`Template: hello-elementor`） |
| 主题性质 | ⚠️ **子主题**，父主题 = hello-elementor。不要当独立主题改，不要动父主题 |
| 可视化编辑 | ACF（字段组 + Options Page）+ 短码；全站图文必须后台可改 |
| 多语言 | Polylang（已启用，`/{lang}/` 前缀；中英双物理页架构，见 §7） |
| 电商 | WooCommerce（`woocommerce/` 下有模板覆盖） |
| 更新分发 | Plugin Update Checker（`lib/Puc`）→ GitHub Release 自动检测 |
| 设计系统 | Playfair Display（英）/ Noto Serif SC（中）+ Inter + Noto Sans SC（本地 woff2）；**浅底金棕 VI**：底色 #F9F9F9 / 主文字 #1A1C1C / 品牌金 #775A19 / 亮金 #E9C176 / 浅灰面板 #F4F3F3 / 细线 #E8E5DF（Echo 修改 2026-11-13：原稿写「象牙白 #F5F0E8 / 炭黑 #1A1A2E / 香槟金 #C9A96E」属黑金旧版，与主题 `:root` 及线上首页实测不符，已按现行 VI 更正） |

---

## 3. 目录结构（真实）

```text
HAP-2026/                      # ← 仓库根 == 主题根（没有 hireaipeople-theme/ 子目录）
├── style.css                  # 主题头 + 全站样式；Version 字段是版本唯一来源
├── functions.php              # 核心：ACF 注册、helper、Polylang 迁移、缓存 hook（108 个函数）
├── front-page.php             # 首页（不是短码）
├── header.php / footer.php
├── page-about.php             # 关于我们
├── page-ai-employees.php      # AI 数字员工列表
├── page-employee-detail.php   # 数字员工详情
├── page-ai-solutions.php      # AI 解决方案
├── page-cases-insights.php    # 案例&观点
├── page-faq.php               # FAQ
├── page-contact.php           # 联系
├── category-cases.php         # 分类：案例
├── category-insights.php      # 分类：洞察
├── category.php / archive.php / single.php / page.php / 404.php
├── template-parts/            # 卡片/行/CTA/FAQ 片段（含 fallback-* 无数据兜底）
├── lib/                       # Puc（更新器）、plugin-update-checker、faq-data.php、load-v5p7.php
├── assets/                    # fonts(本地woff2) / css / js / img / content
├── woocommerce/               # WooCommerce 模板覆盖
├── aurelian-faq-plugin/       # FAQ 插件源码（v3.0.1）
├── aurelian-blog-plugin/      # 案例&观点插件源码（v2.1.1）
├── scripts/publish-wp-theme.sh# ★ 唯一发布脚本 v2.0（9 步门禁）
├── audit-reports/             # 历史审计证据（只增不改）
├── qa-report-*.md             # 各版本 QA 报告（根目录，只增不改）
├── design-qa.md               # 设计验收记录
└── PUBLISH-V300.sh            # ⚠️ 老脚本，已废弃，勿用
```

**禁止**：改 `assets/` 编译产物；覆盖 `audit-reports/`、`qa-report-*.md`（历史证据）。

---

## 4. 短码（真实存在的只有这些）

| 短码 | 来源 | 用途 |
| -------- | -------- | -------- |
| `[aurelian_faq]` | aurelian-faq-plugin v3.0.1 | FAQ 手风琴 |
| `[aurelian_blog]` | aurelian-blog-plugin v2.1.1 | 案例&观点列表 |

⚠️ **没有 `[aurelian_home]`**。首页走 `front-page.php` 模板，不要去找短码。
⚠️ **没有 `[aurelian_blog_header]`**（Echo 修改 2026-11-13：全仓 `add_shortcode` 只有 `aurelian_blog` 与 `aurelian_faq` 两个，原稿多列了此项；列表页头部由 `page-cases-insights.php` 直接输出）。

---

## 5. 字段层：10 个必需 helper（⛔ 禁止删除）

`functions.php` 中以下函数被 header/footer/各页面/模板片段广泛调用，**删除或重命名任意一个 = 整站白屏（v3.0.8 事故）**：

```
hireai_lang_suffix      hireai_field        hireai_field_lang
hireai_image            hireai_image_lang   hireai_link
hireai_link_lang        site_field          site_link
site_image_url
```

改 `functions.php` 后必做：
```bash
git diff functions.php | grep '^-function '     # 列出所有被删函数
git grep -n "被删函数名("                        # 确认无调用才能删
```
**觉得重复就用 alias / wrapper，绝不删。**

---

## 6. 设计系统铁律（视觉差异最显眼，后台一刷新就看到）

- 字体：Playfair Display（英标题）+ **Noto Serif SC（中文标题）** + Inter（英正文）+ **Noto Sans SC（中文正文）**，**必须 `assets/fonts/` 本地 woff2 + `font-display: swap`**
- 已本地化字体文件：`PlayfairDisplay-Variable` / `InterVariable(+Italic)` / `NotoSansSC-Regular|Bold` / `NotoSerifSC-Regular|Bold|Variable` / `HankenGrotesk-Variable` / `Manrope-Variable`（Codex 补 2026-11-13：原 §6 只写 Playfair+Inter，与 §2 及实际 `assets/fonts/` 不一致）
- ⛔ 禁用 `fonts.googleapis.com` / `fonts.gstatic.com`（被墙）
- ⛔ 禁用 `cdn.tailwindcss.com`（被墙）
- ⛔ 禁用 Material Symbols 字形引用 → **一律内联 SVG**（CDN 失败会变豆腐块）
- 留白：`.hireai-fp__section` 之间固定 **120px**，不用 `clamp()` 模糊值
- 前端 Baseline 目标：**Baseline 2023**；Limited availability 特性必须双写 fallback，禁止用 `max-height` 模拟自适应高度
- 自检（必须全部返回 0 行）：
```bash
grep -rE "material-symbols-outlined|<span class=\"material" *.php template-parts/*.php
grep -rE "fonts.googleapis|fonts.gstatic|cdn.tailwindcss" *.php functions.php
```

---

## 7. Polylang 多语言铁律（v3.5.7-p25 血坑）

- Polylang 会**自动创建翻译分类**：给中文文章挂 `cases`(cat 51) → 自动建 `cases-en`(cat 136) → 文章被移走
- ⛔ **WP_Query 禁止写死 `category_name => 'xxx'`**
- ✅ 一律用 `tax_query` + 多 slug IN（slug 比 cat ID 稳定）：
```php
'tax_query' => [[
    'taxonomy' => 'category',
    'field'    => 'slug',
    'terms'    => ['cases', 'cases-en', '案例', '案例&洞察'],
    'operator' => 'IN',
]]
```
- `save_post` 清缓存白名单用 **cat ID 数组**，不用 slug 数组
- ⛔ 不要靠"禁用 Polylang sync"解决（影响面太大）
- 双物理页架构见 `functions.php` 的 `hireai_polylang_*` 系列（`hireai_polylang_pages_migrate()` / `_rollback()`）

---

## 8. 发布流程（每次发版照抄，一步不能漏）

### 8.1 标准命令
```bash
cd /tmp/codex-projects/hireaipeople-theme
# 1) 先同步 style.css Version 字段 = 目标版本
# 2) 跑脚本（自动 9 步门禁）
bash scripts/publish-wp-theme.sh
```

### 8.2 分支铁律
`commit → push main → 打 tag → push tag → Release → ZIP`
（WP 只认 main；提交到别的分支 = 后台永远看不到更新）

### 8.3 三重验证（发布后立刻跑，禁止凭印象宣布成功）
```bash
git ls-remote origin "refs/tags/vX.Y.Z^{}"        # tag 必须指向含代码的 commit
gh release view vX.Y.Z --json isDraft,isLatest    # 必须 isDraft=false, isLatest=true
grep '^Version' style.css                          # 必须 == tag 去掉 v
unzip -l HAP-2026-vX.Y.Z.zip | grep -E "front-page|functions|page-faq"
```

### 8.4 血泪清单
- `gh release create` 默认可能 draft → 必须显式 `--draft=false`
- 旧版 Release 必须 `--latest=false`，否则用户拉到旧版
- ZIP 必须含真实代码（不是 1 行 .gitignore）
- 发布后**只回 Release 链接**，Sasha 没说要 ZIP 就不要发 ZIP

---

## 9. 缓存 / PHP-FPM（"更新了但页面没变化" 90% 是这里）

- 真实环境：**PHP 8.4** + **服务名 `php-fpm-84.service`**（Sasha 2026-11-13 实测确认 ✅）。⚠️ 原稿写的 `php-fpm-80.service` 是旧 PHP 8.0 时代的服务名，**已作废，不要再照抄**（Echo 修改 2026-11-13）。
- 标准命令（Sasha 2026-11-13 确认服务名为 `php-fpm-84.service`）：
```bash
sudo systemctl reload php-fpm-84.service
```
- 改完代码 / 主题升级后页面无变化 → 让 Sasha 执行上面的 reload
- 原因：opcache + PHP-FPM 多子进程下 `opcache_reset()` / `opcache_invalidate()` **只影响当前子进程**，不可靠（`functions.php:4696` 有完整注释）
- ⛔ 不要先猜"LiteSpeed 缓存""缓存插件"——先 reload

---

## 10. 已知坑（踩过的，别再踩）

| 现象 | 根因 | 解法 |
| -------- | -------- | -------- |
| XML-RPC 报 500「标题摘要为空」 | 用了 `title`/`description` | 用 `post_title`/`post_content`/`post_excerpt` |
| REST 建 `product`/`menu-items` 报 403 | `rest_cannot_create` | 改用 page + parent；菜单走 `wp_navigation` |
| product 打 category 成功但 count=0 | `category` 默认只注册给 post | `register_taxonomy_for_object_type()` |
| `_elementor_data` 写入后 REST 看不到 | protected meta | 查 DB 确认；改父级要删重建一次性写入 |
| 整站 0 字节响应 / OS 卡死 | MySQL OOM（4G 内存无 swap） | buffer 256M、max_connections 30、加 swap、关 snapd |
| 主题升级后前台无变化 | opcache / PHP-FPM 子进程 | `sudo systemctl reload php-fpm-84.service`（PHP 8.4，Sasha 2026-11-13 确认） |
| 文章挂了分类但不显示 | Polylang 自动建翻译 cat | `tax_query` 多 slug IN（见 §7） |
| 升级后白屏 Fatal error | `functions.php` 函数被删 | 见 §5，10 个 helper 禁删 |
| 图标显示成方块 | Material Symbols CDN 被墙 | 改内联 SVG（见 §6） |
| Echo 看不到 plugins.php | 角色权限受限 | 插件/设置类操作交给 Codex 或 Sasha |
| 英文 About 改了 ACF 不生效 | `hireai_custom_template_canonical_id()` 的 static cache 只按模板名做 key，同请求内先把中文页 ID 缓存给英文页；Polylang 翻译映射缺失时也会回退中文页 | cache key 必须含 `post_id + 语言`；所有 return 路径统一写 cache；英文物理页语言与规范页不同时返回本页 ID（见 `functions.php:3149`） |
| ACF 保存后前台仍读旧值 | v3.9.4 重构只 `acf_get_store('values')->reset()`，丢了 v3.9.3 的 post_meta / acf_field_values 对象缓存清理；LiteSpeed/Redis 下会回归 | `acf/save_post` 同时清 ACF store、`wp_cache_delete_group('acf_field_values')`、`post_meta` / `posts` 并 `clean_post_cache()`（见 `functions.php:815`） |
| ACF 媒体弹窗看不到 WebP（仅个别页面） | 可能是附件 `post_mime_type` 非 `image/*`、`post_parent` 被“上传到此页面”筛选隐藏，或插件过滤；主题代码无 `mime_types` 限制 | 先看「工具 → 聘AI · ACF 诊断」第 3 节附件盘点；主题已补 `upload_mimes` + `wp_check_filetype_and_ext` WebP 兜底（见 `functions.php:844`） |
| FAQ 页 hero 大图横向贴边满屏 | 共享 `.container` 在 `@media (min-width:768px)` 被统一改成 `padding-inline:0`，页内 hero 直接用了它 | 页内 hero 改用自有容器（`max-width:1440px` + `padding-inline:24px`，对齐 about 容器）；FAQ 页内 `.container` 单独补回 24px（见 `page-faq.php` v3.11.16） |
| FAQ 移动端分类筛选要横向滑动/溢出屏幕 | `@media (max-width:899px)` 把分类列表改成 `flex-wrap:nowrap` + `overflow-x:auto` | ≤767px 隐藏横排列表，改用 `.hireai-faq-filter` 自定义下拉；768px 以上保持原横排按钮（见 `page-faq.php` v3.11.17） |
| 商品页 / Elementor 页嵌 `[hireai_checkup]` 无样式或无计分 | 资源原本只在 `page-site-rescue.php` 模板入队；Elementor 把内容存 `_elementor_data`，`has_shortcode(post_content)` 看不到 | 入队条件加 `is_product()`、`has_shortcode`、`_elementor_data` 命中，并在 `hireai_checkup_render()` 内幂等 `wp_enqueue_*` 兜底（`functions.php:2251`、`4298`） |
| FAQ 移动端下拉触发器 tap 后变玫红/洋红底白字 | 父主题 Hello Elementor `assets/css/reset.css` 的 `[type="button"]:hover/:focus, button:hover/:focus { background-color:#c36; color:#fff }`（`#c36` = `#CC3366`，权重 0,2,0）压过页面内单类选择器，且 reset.css 在子主题 CSS 之后加载；iOS 的 `:hover` 会粘滞 | 下拉相关规则统一加 `.hireai-faq-page` 作用域，hover/focus/active 用 (0,3,0) 覆盖并显式写 `background-image`；不要用 `!important`（见 `page-faq.php` v3.11.18） |
| 商品详情页写了 `remove_action` 仍输出原生标题/价格 | `remove_action()` 只按“同 callback + 同优先级”移除；WooCommerce 11.1.0 标题注册在 5、价格在 10，模板却按 10 / 30 移除，全部落空 | `remove_action` 的优先级必须与核心真实注册一致（标题 5、价格 10）；见 `woocommerce/single-product.php:109-110` |
| 「我的账户」游客 404、管理员登录后能打开 | WooCommerce 账户页（page 10）`post_status` 不是 `publish`（page 9/10/11 匿名 REST 均 401，公开页列表 22 条里只有 cart），Polylang 下游客查询直接 404 | v3.11.27 一次性迁移 `hireai_account_page_fix_v1()`（`init` 20，option 守卫 `hireai_account_page_fix_v1`）：publish + 补 slug + 写回 option + 开注册 + 软刷新 rewrite；**先看 error_log 的 `[hireai account fix] complete:` 回填真实 old_status**；仍 404 再「设置 → 固定链接」保存 + reload `php-fpm-84.service` |
| WooCommerce 页（购物车/账户）页脚 logo 巨大，其它页正常 | 不是模板/Elementor 差异（cart 与首页 footer markup 完全一致、同属 `footer.php:8-9`）：WC `woocommerce.css` 的 `.woocommerce img{height:auto;max-width:100%}` 权重 (0,1,1) 压过 `.hai-footer__logo` (0,1,0)，`height:56/72px` 失效、按图片原始尺寸撑满 | `body.woocommerce .hai-footer__logo, body.woocommerce-page .hai-footer__logo` 用 (0,2,1) 补回 56px / ≥768px 72px（`style.css:5047`）。**与 CSS 加载顺序无关，别去调 enqueue 顺序**；WC CSS 实测在子主题之前（见 qa-report-v31127） |
| 我的账户内容区文字叠在一起、无排版 | 主题原先没有 `woocommerce/myaccount/` 覆盖，走 WC 默认模板；WC 自带 float 两栏 + 主题 `.page-content` 900px 上限挤压 | v3.11.27 新增 `woocommerce/myaccount/` 9 个模板 + `body.woocommerce-account` 作用域 CSS；`.page-content` 在账户页放宽到 1200px。**改模板必须先跑 hook/nonce 对照（见 qa-report-v31127 §4）** |
| 版权页链接按 `/copyright/` 写死会 404 | 站点 Polylang 中文物理路径带 `/zh/` 前缀，`home_url('/copyright/')` 不带前缀 | v3.11.30 起 feed/页脚解析优先用已发布页 permalink；未发布兜底路径写 `/zh/copyright/`。页脚 ACF 默认值仍按需求单写 `/copyright/`（页面发布后自动解析为真实 permalink） |
| 单产品页内容贴左、说明区 900px、右侧摘要被裁切 | 全站 `.container` 在 1440 下 width 1440 + padding 0，产品页直接复用它；`.product-single__description` 固定 `max-width:900px` | v3.11.32 只在 `.hireai-wc-scope` 下覆盖 `.container`（max-width 1280、`padding-inline:clamp(20px,4vw,48px)`），说明区改 `max-width:100%`；不动全局 `.container`（见 `style.css:2474` 起、`qa-report-v31132.md`） |
| 相关产品卡片竖排、每张 1440 宽 | WooCommerce 输出 `<ul class="products columns-3">` 但 `content-product.php` 直接输出 `<article class="product-card">`（缺 `<li>`，HTML 非法）；主题原只给 `.hireai-product-grid` 写 grid | 在 `.hireai-wc-scope .related.products ul.products` 上用 CSS grid `repeat(3,minmax(0,1fr))`，直接子 `.product-card` 设 `width:auto` + `float:none`；不改全站卡片模板（见 `style.css:2633` 起） |
| 说明区表格首行边框仍是父主题灰色 `rgba(128,128,128,.5)` | Hello Elementor `reset.css` 的 `table thead:first-child tr:first-child th/td { border-block-start:... }` 权重更高 | 用 `.hireai-wc-scope .product-single__description table thead:first-child tr:first-child th/td` 显式覆盖 `border-block-start-color` / `border-top-color` 为 `#E8E5DF`；验证 computed 值应为 `rgb(232,229,223)`（见 `style.css:2611`） |
| 方案/商店筛选器与商品卡 badge 仍显示分类旧名 | `custom` 的名称有两个来源：筛选器读 ACF Options `solution_tag_filters` 的 `label_zh/label_en`，商品卡读 `product_cat` term name；Polylang 英文翻译 term 也可能保留旧名 | 改数据源而非 CSS/JS：ACF 只改 `tag_slug=custom` 行；Polylang 只重命名已存在的英文翻译 term（不新建、不改中文 term、不改 `custom` slug）；模板统一走 `hireai_solution_scene_display_label()` / `hireai_product_category_display_name()`（见 `functions.php:2255`、`functions.php:7060`） |
| 英文 About Hero 标题在 ACF 改了不生效（meta 有 4 条重复） | 同一 meta key 存在多行时，`get_field()` / `get_post_meta(..., true)` 只读第一行；XML-RPC 等写入是 append，新值排在末尾 | `page-about.php` 的 Hero 标题按语言键读 `get_post_meta(..., false)` 的最后一条非空值，再回退 `hireai_field()`；ACF 保存会更新全部同 key 行，后续编辑仍生效。只改读取逻辑，不清库、不删 meta |
| 中文 FAQ 页没有「Why HireAIPeople?」，英文页正常 | v3.11.40 的 `get_pages(['number'=>1])` 默认按 `post_title` 排序，英文标题 `FAQ` 排在中文 `常见问题` 前，迁移把 `_zh`/`_en` 都写到英文页；中文页字段为空只能走默认内容。成功后 option `hireai_faq_why_seed_v1` 已写入，`maybe_seed()` 首行短路，升级后不会自动重跑 | v3.11.41 按语言分别定位物理页并只写当前语言字段；后台会出现「FAQ 新板块尚未植入」提示，点「点此诊断并植入」或访问 `/wp-admin/?hireai_faq_seed=force`。先 `debug` 确认 `zh_target=686 en_target=2521`、`en` 已 `at_index_0=yes`，再 `force`；不要重复手工改 ACF |
| FAQ 首组（why-hireai）灰底 + 左侧金条，与其余组不一致 | 分类 ACF `featured=true` 触发 v3.11.39 的强调样式（`hireai-faq-intro--featured` + `data-faq-featured="1"`） | v3.13.1 删除两组强调 CSS 与输出逻辑，字段保留但前端不读；首组与其他组只差 kicker/intro 文案。改后勿再按 `featured` 恢复背景/边框 |
| FAQ 后台改不了（有内容但 ACF 字段组不显示） | 站点是 **ACF Free 6.8.10**，`group_page_faq_data_v2` 用了 Pro 独有 `repeater`，字段组不渲染；`update_field()`/`get_field()` 仍能读写，造成「前台有、后台改不了」 | v3.14.0 起 FAQ 改「文章模式」：一篇文章 = 一道问答，`faq_group` taxonomy 分组，`menu_order` 排序；`page-faq.php` 优先读文章，repeater 仅作回退。**不要再把文章数据写回 repeater 当作唯一数据源**；`?hireai_faq_seed=debug` 看 `FAQ_MODE`/`REPEATER_SUPPORTED` |
| 首页 FAQ 只有 5 条 / 后台改 FAQ 文章首页不变 | `lib/faq-home.php` 未 require、home 分组种子未跑，或 posts 查询为空后走了旧 ACF 兜底 | 确认 `functions.php` 在 `faq-data.php` 后 require `faq-home.php`；init 22/26/27 已挂；看 error_log `[hireai faq home seed] complete: created=… skipped=…`；option `hireai_faq_home_posts_v3142` 存在即已跑过 |
| FAQ 标题出现「1.1 1. 问题」式双重编号 | 后台标题手工写了 1. / 1.1 / 1、前缀，与渲染层预期编号叠加 | 渲染前统一过 `hireai_faq_home_strip_manual_number()`；首页 FAQ 模板本身不输出可见编号，只负责剥离手工前缀 |
| `/faq/` 落地页首组多出「首页常见问题 / Home FAQ」，并与 why-hireai 重复 | `faq_group=home` 也是普通 `faq_group` term，`hireai_faq_group_terms_for_lang()` 未区分首页专用组 | v3.14.5 起该函数内部直接内联判断并排除 home（term meta `faq_group_key=home` 或 slug `home` / `home-zh` / `home-en`），不依赖 `lib/` helper；只隐藏不删 term/文章。首页 `hireai_faq_home_get_items()` 走 `hireai_faq_group_find_term()`，不受影响 |
| home 组仍残留 v3.14.2 重复 FAQ 文章 | v3.14.2 首页种子在多个 PHP-FPM worker 并发时重复插入；v3.14.3 只回退代码，没有清库 | v3.14.6 一次性后台清理：`admin_init` 30 + option `hireai_faq_home_dedupe_v3146`；只处理 home 组（meta `faq_group_key=home` 或 slug `home` / `home-zh` / `home-en`）且仅属于 home 组的已发布文章。组外同题同文（rule 1）或组内同题同文（rule 2，保留最小 ID）→ `wp_trash_post()`，绝不永久删除、不碰正常组、不删 term；失败写 1 小时 transient 冷却重试；日志前缀 `[hireai faq home dedupe]` |
| `/en/my-account/` 301 回中文 / 账户子页 404 | 账户页长期是单物理页例外，Polylang 没有英文翻译页；中英页面共用 `my-account` slug 时，`pagename` 可能先解析到另一语言的页面 | v3.14.13 一次性迁移 `hireai_account_en_page_migrate_v1()`（`init` 21，option `hireai_account_en_page_v1`）创建/修复英文物理页并建立翻译关系；`request` 过滤器对 `my-account` 路径直接钉对应 `page_id`；`wp_unique_post_slug` 用 `_hireai_account_en_page` 标记保住英文页 slug。`?lang=` 仅在英文页不存在时降级，成功建页后不再生成 |
| 首页案例卡仍是「Aurelian Prime / 电商视觉革命 55% / 未来交响乐」旧占位 | 线上实际走 legacy `fp_case1/2_*` fallback，不是 `fp_cases_minor_repeater`；只改 repeater 或只改模板默认值都不够 | v3.14.14 一次性迁移 `hireai_home_cases_content_v1()`（`init` 24，option `hireai_home_cases_v1`）同时写 `fp_case_major_*`、`fp_cases_minor_repeater`（含 `url_zh`/`url_en`）和 legacy `fp_case1/2_*`；成功日志 `[hireai home cases] done`。改完仍显示旧卡先看 option 是否已写、再 reload `php-fpm-84.service` |
| 英文首页机器人/制造业案例卡仍指向 `/en/cases-insights-2/` | v3.14.14 改版时两篇英文文章（3307/3308）尚未发布，英文主案例与制造业侧卡只写了列表页 URL；美妆侧卡已指向 2986 | v3.14.15 一次性迁移 `hireai_home_cases_en_links_v1()`（`init` 25，option `hireai_home_cases_en_links_v1`）：只改英文首页 `fp_case_major_url_en` → post 3307、`fp_case2_url_en` 与 repeater 制造业行 `url_en` → post 3308，美妆保持 post 2986；同步 `functions.php` ACF 默认值与 `front-page.php` fallback；成功日志 `[hireai home cases en links] done` |
| 首页案例区主/侧卡顺序改回旧版 | v3.14.14 迁移同时写了 `fp_case_major_*`、`fp_case1/2_*` 和 `fp_cases_minor_repeater`；只改 ACF 默认值或 `front-page.php` fallback 不会覆盖已存数据，且 repeater 在模板里优先于 legacy 字段 | v3.14.20 一次性迁移 `hireai_home_cases_swap_v31420()`（`init` 26，option `hireai_home_cases_swap_v31420`）：写 `fp_case_major_* = 美妆`、`fp_case1_* = 机器人`、`fp_case2_* = 制造业`（中英各一套），并 `delete_field` 清空 `fp_cases_minor_repeater`，让前台走 legacy 字段/代码默认；成功日志 `[hireai home cases swap] done` |
| 首页案例卡标签/制造业标题改了默认值但不生效 | ACF meta 已被 v3.14.14/v3.14.20 迁移写入，`get_field()` 优先返回旧值，字段 `default_value` 只在无 meta 时生效 | v3.14.21 一次性迁移 `hireai_home_cases_labels_v31421()`（`init` 27，option `hireai_home_cases_labels_v31421`）：直接更新 `fp_case_major_label_*` / `fp_case1_tag_*` / `fp_case2_tag_*` / `fp_case2_title_*`，并同步仍存在的 repeater 行；成功日志 `[hireai home cases labels] done` |
| 后台文章已开「首页展示」，首页案例区仍是旧卡 | v3.14.22 的查询要求同时存在 `case_on_home=1` 与 `case_home_order` meta；迁移未跑、文章没有排序值，或页面缓存未清都会落回默认 | 看 error_log `[hireai case home] done` 与 option `hireai_case_home_v1`；确认 6 篇的 `case_home_order` 为 1/2/3、语言正确；再 reload `php-fpm-84.service`。字段组 `group_case_home_fields` 位于所有 post 编辑页 |
| 改了「首页标题」字段但首页案例卡不变 | v3.14.24 起卡片标题一律读文章原标题 `get_the_title()`，`case_home_title_zh/en` 字段保留但不再参与渲染（后台说明已标「已弃用」）；同时 `$major_case` / `$side_cases` 的 fallback 默认值已同步为三篇文章原标题 | 要改标题请直接改文章标题；若前台仍是旧标题，先确认文章是否命中 `case_on_home=1` + `case_home_order`，再 reload `php-fpm-84.service`。不要再通过 `case_home_title_*` 维护第二套标题 |
| 改了 hero 文案但前台仍显示旧版 / 底部 CTA 文案跑到 hero | v3.14.18 的 `hireai_hero_cta_v1` 把底部 CTA 定稿写进了 12 个物理页的 hero meta；v3.14.23 的 `hireai_hero_restore_v1` 又按快照给首页 678/2506 写回一套 hero meta。只回滚模板/ACF 默认值不够，`get_field()` 仍优先读 meta | v3.14.25 `hireai_hero_meta_clean_v1()`（`init` 31，option `hireai_hero_meta_clean_v1`）：14 个物理页的 hero 中英 key 全部 `delete_post_meta`，包括首页 678/2506 的 `fp_hero_*`；底部 CTA key（`fp_cta_*` / `about_cta_*` / `employees_cta_*` / `final_cta_*` / `ci_consult_*` / `cta_*` / `contact_cta_*`）不动。看 error_log `[hireai hero meta clean] done` / `deleted=N`；`hireai_hero_cta_v1` 和 `hireai_hero_restore_v1` 均已加 clean option 守卫，不会再回写。改完 reload `php-fpm-84.service` |
| AI 数字员工页 Hero 改了文案，前台仍显示旧版 | 同一 meta key 存在多行（旧值在第一行、新值追加在后），`get_post_meta(..., true)` 只读第一行 | v3.14.27 `hireai_employees_hero_meta_sync_v1()`（`init` 32，option `hireai_employees_hero_meta_sync_v1`）：仅 680/2513 的 `lookbook_hero_title|subtitle|note_{zh,en}` 六个 key 用 `update_post_meta()` 把全部重复行更新为目标值；看 error_log `[hireai employees hero sync]` 的 `before_count/after_count/final_value`；改完 reload `php-fpm-84.service` |
| AI 数字员工页 Hero 三行仍显示旧值（眉题还是「复杂止于幕后」） | v3.14.27 只写了 `lookbook_hero_title|subtitle|note`，没有覆盖 `employees_*` 前缀和 `kicker`；模板 `hireai_employees_page_field()` 优先读 `employees_*`，且同一 key 仍有多行 | v3.14.28 `hireai_employees_hero_meta_final_v1()`（`init` 33，option `hireai_employees_hero_meta_final_v1`）：仅 680/2513 的 `employees_hero_*` 与 `lookbook_hero_*` 共 12 个 `kicker/title/subtitle` key，用 `update_post_meta()` 把全部重复行统一写成最终三行文案；看 error_log `[hireai employees hero final]` 的 `before_count/after_count/final_value`；改完 reload `php-fpm-84.service` |
| ACF 图片仍输出单张原图、没有 `srcset` / `width` / `height` | 模板直接拼 `<img src>`，没有走统一输出函数；`hireai_image()` 只返回 URL，不负责 `<img>` 属性 | v3.14.29 起卡片/Hero 统一走 `hireai_image_tag()`：有 attachment ID 时调用 `wp_get_attachment_image()`（自动 `srcset` / `sizes` / `width` / `height`）；只有 URL 时按 URL 回退并解析 attachment ID。改模板后仍无 `srcset`，先确认 URL 能 `attachment_url_to_postid()` 命中，再 reload `php-fpm-84.service` |
| 首页/内容页仍加载 WooCommerce CSS/JS | WC 在 `wp_enqueue_scripts` 默认优先级注册资源；主题 dequeue 挂在 99，若其它插件在 99 之后重新入队则会被加回来 | 非 WC 页面保留卸载：`woocommerce-layout` / `woocommerce-smallscreen` / `woocommerce-general` / `wc-add-to-cart` / `wc-cart-fragments` / `woocommerce` / `wc-order-attribution` / `sourcebuster-js` / `js-cookie`；商品、分类、购物车、结账、账户、商店页不卸载。主题页头/页脚没有 mini-cart，`wc-cart-fragments` 可安全移除；若以后加 mini-cart，必须保留该脚本 |
| 改了 logo 但页头/页脚仍引用旧 `logo.png` | ACF Options `header_logo` / `footer_logo` 可能已保存旧 bundled 路径；只改模板默认值不会覆盖 | v3.14.29 起 `hireai_brand_logo_url()` 只在后台值为空或仍指向 `/assets/img/logo.png` / `logo@2x.png` 时回退 `assets/img/logo.svg`；自定义上传 logo 原样保留。页头、移动抽屉、页脚共用同一 URL；改完 reload `php-fpm-84.service` |
| 首页 ACF 字段在后台出现两份/多份重复值 | XML-RPC `metaWeblog.editPost` 会 append custom_fields，同一 meta key 被重复写入；ACF 只读第一行所以前台暂时正常 | v3.14.30 `hireai_perf_meta_migration_v1()`（`init` 34，option `hireai_perf_meta_migration_v1_done`，transient 锁）：仅处理 post 678，按 key 分组，只删「同 key 多行且值完全相同」的重复行（保留最小 `meta_id`，用 `delete_metadata_by_mid`，绝不整组删），值不同的多行保留；删除前备份到 `wp-content/uploads/hireai-meta-dedupe-20261212.json`（已存在则加时间戳后缀）；随后 6 组图片字段按新附件 ID 写入。看 error_log `[hireai v3.14.30] meta migration`；改完 reload `php-fpm-84.service` |
| 首页「AI数字员工」区块新增能力卡，但线上仍显示旧区块头部 / 新字段后台为空 | 线上页面已存旧 `fp_products_*` meta，只改模板或 ACF 默认值不会覆盖；ACF Free 6.8.10 没有 repeater，不能用 repeater 承载四格 | v3.14.31 `hireai_home_cap_card_migration_v1()`（`init` 35，option `hireai_home_cap_card_v1_done` + 10 分钟 transient 锁）：用 `page_on_front` + `pll_get_post` 解析中英首页并 678/2506 兜底；为中文页写 `_zh`、英文页写 `_en` 共 11 个能力卡字段（固定字段，无 repeater）；仅当 `fp_products_kicker|title|subtitle` 当前值等于旧默认值时同步新头部文案，自定义值不动；写前把旧 meta 备份到 option `hireai_home_cap_card_v1_backup`；看 error_log `[hireai home cap card] done`，失败保留锁冷却重试；改完 reload `php-fpm-84.service` |
| 首页洞察文章勾了「首页展示」却挤进上方案例位，或案例文章掉进下方洞察排 | `case_on_home` / `case_home_order` 是案例与洞察共用的一组 meta；只按 `case_on_home=1` 查会把两类文章混在一起 | 必须用当前语言分类 ID 路由：主案例 `zh=156 / en=165` 且 `NOT IN` 洞察类 `zh=45 / en=171`；下方洞察只查 `zh=45 / en=171`，并加 Polylang `lang` |
| 首页洞察排不是固定 3 张 / 0 篇或不足 3 篇勾选时布局异常 | 洞察分类当前只有 2 篇，且「有勾选」与「无勾选」需要不同兜底 | v3.14.33：0 篇勾选 → 当前语言最新 3 篇已发布洞察；1–2 篇勾选 → 已勾选按排序展示，剩余用洞察页同款静态占位补到 3 张；3 篇 → 按 `case_home_order` 升序 3 篇。占位卡 4:5、链接到洞察分类页 |
| 首页数字员工区新增团队合影后，旧三卡字段是否删除 | 线上已有 `fp_prod1/2/3_*` 字段和历史数据；直接删字段/改字段名会丢旧内容 | 保留旧字段与数据但模板不再渲染三卡；新增 `fp_products_group_image`（ACF Free image 字段，默认附件 755）并一次性只填空值迁移；模板回退 755 → 1030，整图链接与「探索更多」一致 |
| 英文首页 Hero 主标题 72px 压屏（5 行 484px）且多出第三行 Productivity | 英文 H1 沿用 `--sz-d`（`clamp(40px,6vw,72px)`）；`$hero_accent_secondary` 与 ACF `fp_hero_accent_secondary` 的 en 默认值均为 `Productivity`，meta 为空时回退显示 | v3.14.34：`front-page.php` 加 `html[lang^="en"] .hireai-fp-hero__title{font-size:clamp(34px,4.55vw,49px);line-height:1.15;letter-spacing:-.03em;text-wrap:balance;}`，`≤767px` 加 `font-size:clamp(32px,8vw,40px);letter-spacing:-.02em`；`$hero_accent_secondary` 默认改 `''`、ACF en 默认改 `''`（不写库/不迁移）。字距用 `-0.03em` 而非 `-0.015em`：1440 容器内容宽 776px、1600+ 为 760px，49px/-0.015em 实测 779.5/783.3px 会折 3 行 169px，-0.03em 实测 763.8/766.1px 可稳定 2 行 112.7px。zh Hero 42px 与 CTA 里的 Productivity 文案不动 |
| Playwright 截首页区块时画面里重复出现站点导航 | `.hai-header` / `#site-header` 是 `position: sticky`，元素截图滚动后 sticky 导航会压进区块图 | 仅 QA 截图时执行 `page.add_style_tag({content:'#site-header{display:none!important}'})` 临时隐藏导航再截 `.hireai-fp-products`，不改代码/不影响线上；另保留一张正常含 header 的页首参考图（v3.14.35 实测见 `/tmp/hireai-home-capcard-compact-v31435b-after/`） |
| 后台保存 AI 数字员工页 Hero 后提示成功但值立刻回弹为旧值 | `hireai_employees_hero_meta_sync_v1()`（`init` 32）与 `hireai_employees_hero_meta_final_v1()`（`init` 33）把 `update_post_meta()` 的 `false` 一律当失败。WP 在已有值相同时返回 `false`（单行同值直接短路，多行同值时 MySQL 0 行变更），导致 `$errors` 永远非空、done option 永远不写，每次请求都覆盖 Hero；重复 postmeta 只是叠加现象，不是主因 | v3.14.36 改为先逐行比较现有值，只有存在差异才调用 `update_post_meta()`，写后回读全部行验证；验证通过才写 done option 并清 10 分钟 transient 锁，失败保留锁重试。EN 最终值同步改为 H1 `AI Does the Work, We Deliver the craft`、副标题 `Complexity Stays Backstage`。看 error_log `[hireai employees hero sync]` / `[hireai employees hero final]`，改完 reload `php-fpm-84.service` |
| post 2513 / 680 同一 Hero key 存在多条同值 postmeta | 历史 XML-RPC / ACF 写入追加了重复行；ACF 与模板默认只读第一行，但重复行会让后续维护和排查误判 | v3.14.36 新增一次性 `hireai_employees_hero_meta_dedupe_v31436()`（`init` 37，option `hireai_employees_hero_meta_dedupe_v31436_done` + 10 分钟 transient 锁）：仅处理 680/2513，按 key 分组，只删除「同 key 且值完全相同」的重复行并保留最小 `meta_id`；不同值的多行一律不动；删除前备份到 option `hireai_employees_hero_meta_dedupe_v31436_backup`；成功后清缓存并写 option，失败保留锁重试。看 error_log `[hireai employees hero dedupe] done` |
| 英文页仍下载 Noto Sans SC / 中文页重复加载 Noto Serif Regular+Bold / 首页仍加载旧 `.fp-*` CSS | 全局 `--font-body` / `--font-label` / `--font-serif` 都带中文 Web 字体，英文页 `lang="en-US"` 又匹配不到旧的精确选择器 `html[lang="en"]`；首页仍 enqueue 已被新首页模板取代的 `assets/css/front-page.css` | 2026-12-30 A 优化：`style.css` 删除 `NotoSerifSC-Regular.woff2` / `NotoSerifSC-Bold.woff2` 两个 `@font-face`（保留 Variable 200–900），新增 `html[lang^="en"]` 覆盖 Latin-first 字体栈（`--font-body-en` / `--font-label-en` 补系统 CJK fallback 保证“中”字）；`front-page.php` 内联 CSS 的 `--f-*` 改为继承 `--font-*`；`functions.php` 仅在首页移除 `front-page.css` enqueue。别再恢复精确 `html[lang="en"]` 作为唯一英文选择器 |
| 首页解决方案 4 图 / 洞察 2 图只有单张 `src`，没有 `srcset` / `width` / `height` | 模板用 `get_the_post_thumbnail_url()` 或 ACF 图片 URL 再传 `hireai_image_tag()`，URL fallback 分支无法生成响应式属性；带 `-WxH` 尺寸后缀的 URL 也可能反查不到附件 ID | 2026-12-30 A 优化：解决方案商品 DTO 增补 `image_id`，洞察卡从 ACF 图片值/特色图解析 `attachment_id` 并传给 `hireai_image_tag()`；`hireai_attachment_id_from_url()` 增加剥离 `-WxH` 后缀与 query 后反查附件 ID。解决方案图保持 `size=large`，洞察图沿用 `full` + `sizes` 由浏览器选候选；改完检查 `<img>` 的 `srcset`/`sizes`/`width`/`height` |
| 英文文章正文标题仍触发 `NotoSerifSC-Variable.woff2`（约 345 KB）下载 | 英文文章正文复制自中文模板，5 个 `<h2>` 内联 `style="font-family: 'Noto Serif SC',..."`；英文页 `html[lang^="en"]` 字体变量覆盖不到内联 style | 2026-12-30 全站速度优化：`style.css` 新增 `html[lang^="en"] .hireai-prose :is(h1,h2,h3,h4,h5,h6)[style*="Noto Serif SC"] { font-family: var(--font-serif) !important; }`，英文正文标题回 Playfair Display（不改正文/ACF）。上线后看 `/en/agri-brand-upgrade-five-countries-en/` 是否只请求 Inter + Playfair，并 reload `php-fpm-84.service` |
| 正文/FAQ/联系/员工图片缺 `srcset`/`width`/`height`；非 Woo 页仍加载 Woo Wallet CSS、`woocommerce-inline`、`wp-emoji` | 正文历史图片无 `wp-image-*` class 且 `src` 是 `webpc-passthru.php?src=...`，`hireai_attachment_id_from_url()` 反查失败；FAQ/contact/employee 模板直接拼 `<img>`；`wp-emoji` 与 Woo 资源在非 WC 页也会入队 | 2026-12-30 全站速度优化：`hireai_attachment_id_from_url()` 解码 HTML 实体并解析 passthru 内层 `src`；新增 `hireai_enhance_content_image_tag()` 挂 `wp_content_img_tag`（仅 `is_singular('post')`，`WP_HTML_Tag_Processor` 只补缺失属性）；`page-contact.php` / `page-faq.php` / `page-employee-detail.php` / `single.php` 员工分支改走 `hireai_image_tag()`；非 WC 页额外 dequeue `woocommerce-inline` / `partial-payment-blocks-integration-css`；`init` 移除 wp-emoji 检测脚本/样式；consult/site-rescue 脚本加 defer。上线后 reload `php-fpm-84.service` |
| 商城筛选条打开 `?solution_tag=all` 时无书签选中且商品为空；英文 721–899px 标签行溢出 | `hireai_get_solution_filter_state()` 把 `all` 放进 filters，旧校验误把 `all` 当有效 `product_tag`；英文完整标签总宽约 804px，平板容器只有 681–728px | 2026-12-31 A 方案：书签有效 slug 只收固定分组与 `custom`，`all`/未知值统一归一化为空；英文 ≤899px 用 `All / Services / Ready / Custom` 短标签，桌面仍用完整英文，并用 `aria-label` 保住完整无障碍名称。测试判断可见文案要用 `innerText`，不要用包含 `display:none` 的 `textContent` |
| 新筛选项「可复用行业方案 / 行业调研报告」点开后无商品，但页面不白屏 | `hireai_get_solution_products_result()` 在 `product_cat` / `product_tag` 找不到 slug 时回退按 `product_tag` 查询，结果为空 | 新分类不在代码里创建；由 Echo/Sasha 在后台建 `product_cat` 或 `product_tag`（建议 slug：`reusable-industry-solutions`、`industry-research-reports`，父级如需：`professional-services`、`ready-solutions`），并在「站点设置 → 解决方案标签」补齐中英标签。筛选条仍用 `?solution_tag=slug`，建好后自动生效 |
| 底部 CTA 各页金色/字体不一致（黄色 `#D4AF37`、深金 `#735C00`、斜体渐变标题） | 各页面模板自带内联 CTA 样式，`style.css` 在 head 先加载，同权重规则被正文 `<style>` 覆盖 | 2026-12-31 在 `style.css` 末尾新增 CTA 归一化块（`html body :is(...)` 提高权重）：浅底 `#775A19` + 墨黑主按钮/深金描边，深底 `#775A19` + `#E9C176` 描边，标题 serif 40/48px 600 normal，副标题 18/16px，按钮 14/13px 600 药丸。只改样式，不改模板文案/链接/ACF；改完 reload `php-fpm-84.service` |
| 商城分类书签卡高度改了，但选中/展开/移动端或内部细节仍不协调 | 高度分散在 `page-ai-solutions.php` 内联 CSS 多处：容器/item、未选中、选中+展开、`is-menu-open` 回落，以及 ≤720px 媒体查询；`clip-path` 切角、`::after` 短线、`padding-top` 与高度强相关。另：`.sols-bookmark-menu .sols-bookmark-option` 的 `min-height:53px` 是下拉项高度，不是标签卡高度 | 改高度必须成套同步：桌面容器/item 53、未选中 47、选中/展开 53、`is-menu-open` 47；移动 46 / 42 / 46 / 42；切角桌面 9→7px / 移动 7→6px；短线桌面 `15px/10px→12px/8px`、移动 `10px/8px→8px/6px`；`padding-top` 未选 4→3px / 选中 8→6px、移动 3→2px / 6→5px。下拉 `top:100%` 与移动端 JS `--sols-bookmark-menu-top` 跟随高度自动贴合，不要写死菜单 top；改完 reload `php-fpm-84.service` |
| 标题/标签仍出现黄色渐变字或 `#D4AF37` / `#735C00` 等旧金色 | 旧模板内联 `<style>` 有多组 `linear-gradient(... #fed488 ...)+background-clip:text`，且 `style.css` 自身也有重复渐变覆盖；`page-ai-solutions.php` 的 `sols-bookmark-*` 商城筛选条色板是有意例外 | 2026-12-31 审计：全站浅底金色文字改纯色 `#775A19`，去 `background-clip:text` / `text-fill-color:transparent`；CSV/渐变/阴影旧金统一 `#775A19`（浅底）或 `#E9C176`（深底），`rgba(212,175,55,…)`→`rgba(119,90,25,…)`；保留 `sols-bookmark-*` 色板。改完 grep 旧色与 `background-clip` 应为 0；`#4d4635` 等暖灰中性 token 不动 |
| 字体回退混进 `'Montserrat'` / `'Inter'` / `'Playfair Display'`，或页面标题意外斜体 | 模板与两个站内插件有内联 `font-family` 写死，权重高于 `style.css`；部分标题/kicker/标签误加 `font-style:italic` | 2026-12-31 审计：标题统一 `var(--font-serif)`，正文/标签 `var(--font-body)` / `var(--font-label)`；插件内联改带主题变量的 fallback；清掉 `'Montserrat'` 与意外 italic。保留语义 `<em>`、About 引用块、英文首页 Hero 副标题 italic（既定设计）。改完 reload `php-fpm-84.service` |

---

## 11. 改码流程（硬性）

1. **建站 / 改站 / 改代码一律由 Codex CLI + `auto-site-builder` + product-design 审计完成**
2. 职责按 agent 拆开（Codex 补 2026-11-13：Echo 上一版把两者混写，容易误读）：
   - **Codex agent**：派发 Codex CLI 任务、监控、**接管发布动作**（`git push` / `gh release create` / ZIP 上传，因沙箱无网络）、写文档
   - **Echo / 其他 OpenClaw agent**：派发任务、监控、内容验收、写文档。⛔ **不做 `git push`、不打 tag、不建 Release**（2026-11-11 铁律）
   - **所有人**：⛔ 不手写 `.php` / `.css` 代码（见第 3 条）
3. ⛔ **禁止因为 Codex 慢就手写代码代替**（v3.0.2 事故）
4. Codex 卡住 → 至少等 30 分钟 → 反馈 Sasha 决定，不自行 kill 后手改
5. 每次改完必须过 product-design 审计再交付

---

## 12. Git 安全自检（每次 push 前）

```bash
git ls-files | grep -iE "wp-config|secret|\.env|api[_-]?key|credential|settings"   # 必须为空
```
`.gitignore` 已含：`wp-config.php` `*.sql` `*.pem` `*.key` `.env*` `settings.yml` `*.orig` `/specs-review/` `/V305-FIX-SUMMARY.md` `/WORKSPACE-NAV.md` `*.bak-*`
Codex 调试产生的临时文件（`*-SUMMARY.md`、`specs-review/`、`*.bak`）**绝不入库**；dirty 自动 commit 用 `git add -u`，不用 `git add -A`。

---

## 13. 验收标准

- [ ] 全站图文 WP 后台可视化编辑（ACF / Customizer）
- [ ] 移动端 + 桌面端响应式正常，无横向溢出
- [ ] 对照 `design-qa.md` 通过
- [ ] 字体本地化 + 无被墙 CDN + 无 Material Symbols 字形
- [ ] section 留白 120px 达标
- [ ] 多语言切换中英双向正常，分类文章都能显示
- [ ] 性能：资源压缩、WebP、缓存
- [ ] SEO：title/description/canonical/sitemap/schema
- [ ] `php -l` 全部通过；10 个 helper 函数存在
- [ ] 交付：main 已同步 + tag + Release（非 draft / Latest）+ ZIP 含真实代码 + 变更说明

---

## 14. 品牌与内容约定

- 数字员工 5 人（**Sasha 2026-11-13 确认名单无误**；内容在 WP 后台 ACF 字段维护，代码里不硬编码）：灵韵 Lyra / 韦特 Victor / 泰拉 Tara / 安然 Ann / 程杰 Jay；旧名字全部过期
- 出图：浅香槟金 + 灰银，禁暖黄；人物克制简洁
- 出图色值（Echo 修改 2026-11-13 补充）：亮金 `#E9C176` / 品牌金 `#775A19` / 底色 `#F9F9F9` / 主文字 `#1A1C1C`；金为缎面哑光，禁镜面反射与高饱和橙金
- 对外文案：温和理性，不贬低同行与用户；发布前过「中文去 AI 味」

---

## 15. 变更记录

| 日期 | 变更 | 执行者 |
| -------- | -------- | -------- |
| 2026-11-13 | Tech 创建初版草稿（未入库） | Tech |
| 2026-11-13 | Codex 核对真实仓库后改正：目录结构、子主题属性、短码、发布脚本、移除服务器 IP、补齐 Polylang/PHP-FPM/helper/安全/发布三重验证等铁律 | Codex |
| 2026-11-13 | **Echo 交叉核对（真实仓库 + 线上站点）后修正 6 处**：①§2 设计系统色值由黑金旧版改为现行浅底金棕（#F9F9F9/#1A1C1C/#775A19/#E9C176）②§4 删除不存在的 `[aurelian_blog_header]` ③§2 字体栈补 Noto Sans SC / Noto Serif SC ④§11 删除 Echo 的 git push / gh release 权限（与 2026-11-11 铁律冲突）。另新增：§1「线上实际生效版本」字段、§14 出图色值。⑤§9 + §10 按 Sasha 确认更正：PHP 版本为 **8.4**，原 `php-fpm-80.service` 服务名作废 ⑥§1 线上版本已由 Sasha 升级至 v3.11.14，Echo 实测确认一致 | Echo |
| 2026-11-13 | **Codex 二次复核 Echo 版**：逐条实测验证 Echo 的 6 处修正（色值 `#f9f9f9/#1a1c1c/#775a19/#e9c176/#f4f3f3/#e8e5df` 全部命中 style.css、旧黑金 3 值 0 命中；`add_shortcode` 全仓只有 `aurelian_blog`/`aurelian_faq`，确认 `[aurelian_blog_header]` 不存在；Noto Sans/Serif SC woff2 已本地化；线上 `style.css?ver=3.11.14` 实测一致）→ **Echo 6 处全部正确**。另补 3 处：§6 字体清单补 Noto 并列出实际 woff2 文件、§11 拆分 Codex/Echo 职责避免误读、§9 标注 php-fpm 服务名为待验证项 | Codex |
| 2026-11-13 | Sasha 确认 php-fpm 服务名 = **`php-fpm-84.service`**（PHP 8.4），§9 / §10 已按实测值定稿（取消「待验证」标注） | Sasha + Codex |
| 2026-11-13 | **v3.11.15（内容编辑版）已撤回**，改由 ACF 字段承载（revert e413256）；同日 v3.11.15 重新分配给 About ACF 热修复，见下行 | Codex |
| 2026-11-14 | **v3.11.15 About ACF 热修复**：①修 `hireai_custom_template_canonical_id()` static cache key 忽略 `post_id` 的跨语言污染，英文 About 页改回读自己的 meta ②`acf/save_post` 恢复对象缓存清理 ③补 WebP `upload_mimes` / `wp_check_filetype_and_ext` 兜底 ④新增只读「工具 → 聘AI · ACF 诊断」（字段组来源/图片 mime、About 双语页 canonical/meta、附件 MIME/父页面盘点） | Codex |
| 2026-11-24 | **v3.11.16 FAQ 页修复（未发布）**：①hero banner 从共享 `.container` 改为 `.hireai-faq-banner__inner`（max-width 1440 + padding-inline 24px，与 about 容器一致），FAQ 页内 `.container` 补回 24px ②7 个硬编码 UI 文案改为 ACF 双语字段：`faq_all_label` / `faq_prev_label` / `faq_next_label` / `faq_status_template` / `faq_body_heading` / `faq_sidebar_aria_label` / `faq_pagination_aria_label`；未删任何函数（^function 117→117） | Codex |
| 2026-11-24 | **v3.11.17 FAQ 移动端分类下拉（未发布）**：①≤767px 分类筛选由横向滑动按钮改为自定义下拉（触发器 + 纵向面板 + 内联 SVG 箭头），768px 以上桌面/平板横排按钮保持不变 ②下拉复用 `$all_label` / `$faq_categories[*]['label']` 与既有筛选 JS，同步桌面按钮、移动选项和触发器文案 ③支持点击外部/Esc 收起、方向键/Home/End、`aria-haspopup/expanded/controls`，选项触点 ≥48px ④不改 `functions.php` 与 ACF 字段；`style.css` 版本 3.11.16→3.11.17 | Codex |
| 2026-11-24 | **v3.11.18 FAQ 移动端下拉配色修复（未发布）**：①根因 = Hello Elementor 父主题 `assets/css/reset.css` 的 `[type="button"]:hover/:focus, button:hover/:focus`（`background-color:#c36`，即 `#CC3366`；权重 0,2,0）压过原 `.hireai-faq-filter__trigger`（0,1,0），iOS tap 后 `:hover` 粘滞就显示玫红 ②下拉全部规则加 `.hireai-faq-page` 作用域，hover/focus/active 提到 (0,3,0)，全程不用 `!important` ③触发器统一 PC 选中态金色渐变 `linear-gradient(135deg,#775a19 0%,#fed488 50%,#775a19 100%)` + 白字；面板白底 + 金边 `rgba(119,90,25,.35)`；选中项浅金底 `rgba(233,193,118,.22)` + 深金字 `#775a19` + 3px 金色左竖条 ④仅动 ≤767px 下拉，1440px 下 PC 横排按钮 computed style 不变 ⑤Playwright 390×844 验证 idle/hover/expanded/选中后均无 `rgb(204,51,102)`；`php -l` 165 个文件全过，`^function` 117→117；`style.css` 3.11.17→3.11.18 | Codex |
| 2026-11-26 | **商品详情页重复 H1 修复（未发版，建议 v3.11.19）**：`woocommerce/single-product.php:109` 的 `remove_action` 优先级 10→5，与 WooCommerce 11.1.0 核心注册一致；保留模板第 64 行金色装饰 H1 为唯一标题，不改结构/样式/文案。全仓 h1 行数 22→22（无新增遗漏），`php -l` 通过，钩子模拟旧写法 h1=2、新写法 h1=1。另发现价格重复（核心价格 10 未移除 + 手动调用一次），不在本次范围，未改 | Codex |
| 2026-11-26 | **v3.11.20 商品详情页重复 price 修复（未发版）**：①`woocommerce/single-product.php:110` 的 `remove_action('woocommerce_single_product_summary','woocommerce_template_single_price')` 优先级 30→10，与 WooCommerce 11.1.0 核心注册一致 ②保留 `product-single__price-line`（起步档 + 金色价格）为唯一价格输出，位置/字号/样式不变 ③钩子仿真：改前 `class="price"`=2，改后=1；加购按钮、`product_meta`、ACF 特色卡、相关商品均 =1，core tabs/upsell/related 仍为 0（其 remove_action 优先级 10/15/20 本就正确）④`php -l` 通过，全仓 `woocommerce_template_single_price` 仅手动调用 1 处 + remove_action 1 处 ⑤`style.css` 3.11.19→3.11.20 | Codex |
| 2026-11-26 | **v3.11.21 AI 方案商城改版（未发版）**：①删除 `page-ai-solutions.php` Hero 的 `.sols-page-hero__actions` 渲染（「定制方案」「查看案例」按钮下线），ACF 字段 `hero_cta_primary_*` / `hero_cta_secondary_*` 保留 ②`hireai_list_solution_categories()` 改为线上实际存在的 6 个场景 product_cat：`web-ecommerce` / `visual-design` / `content-video` / `pr-compliance` / `brand-marketing` / `custom`（旧 `brand-ip`/`marketing`/`ecommerce`/`crisis`/`copywriting` 已 404）③`hireai_get_solution_filter_state()` 在 ACF 未配置有效行时回退到该 6 个场景，输出「全部 + 6」共 7 项；已配置行仍优先 ④init 自动建 term 列表同步为 6 个新 slug，`term_exists` 跳过已有 term ⑤商城筛选 ≥768px 横排 `.sols-tab` chip（`flex-wrap`，无横向滚动），<768px 自定义下拉（`<a href>` 直链、无 AJAX，金色渐变触发器 + 白底金边面板 + 选中浅金底/深金字/3px 左竖条、触点 ≥48px）⑥下拉规则加 `.sols-tabs-wrap` 作用域至 (0,3,0)，规避 Hello Elementor `reset.css` 的 `#c36` hover/focus 陷阱，未用 `!important` ⑦`php -l` 通过，`^function` 117→117，全仓 `<h1` 22→22 ⑧`style.css` 3.11.20→3.11.21 | Codex |
| 2026-11-27 | **v3.11.23 四页 Hero 文案中英改写（未发版）**：①`page-ai-solutions.php` kicker/title/subtitle 中英默认值改为「清晰透明的合作模式 / Transparent Collaboration Models」「按需配置，弹性交付 / Tailored Scale, Flexible Delivery」「告别冗余人力成本，每一分投入皆见成效 / Eliminate overhead costs; make every investment count.」②`page-cases-insights.php` `ci_hero_kicker` / `ci_hero_h1_pre_zh` / `ci_hero_h1_em_zh` / `ci_hero_p_zh` 双语默认值改为「见证真实商业增长 / Witness Real Business Growth」「实战沉淀，前沿洞察 / Proven Execution, Frontier Insights」「探索AI重塑业务流的标杆实践与深度思考 / Explore benchmark practices and deep insights reshaping workflows.」，保留 `.zh`/`.en` span 与 `<em>` 结构（h1 按逗号拆为 pre+em）③`page-faq.php` 三项改为「全方位合作指南 / Comprehensive Partnership Guide」「化繁为简，即刻解惑 / Clarity First, Instant Answers」「从安全合规到交付标准，了解您关心的每一个细节 / From security compliance to delivery standards, get every detail covered.」④`page-contact.php` 三项改为「开启您的智能升级 / Start Your Intelligent Upgrade」「即刻对话，专属定制 / Connect Now, Tailored for You」「提交您的业务需求，人工顾问将在24小时内响应 / Submit your needs; a dedicated consultant will respond within 24 hours.」⑤`functions.php` 同步 4 个 ACF 字段组 `default_value`（`group_page_ai_solutions` / `group_page_cases_insights` / `group_page_faq` / `group_page_contact`），字段名与字段数量不变 ⑥另把已上线 v3.11.22（`61e6022`）的筛选顺序与 `.sols-tab` 激活态金色渐变并入本工作区，避免发布时回退线上样式；本工作区原停在 v3.11.21 ⑦`php -l` 5 个文件通过，`^function` 117→117，全仓 `<h1` 22→22 ⑧`style.css` 3.11.22→3.11.23（v3.11.22 已被线上占用，不能复用） | Codex |
| 2026-11-27 | **v3.11.24 英文站 4 个 Hero 修正 + ACF 存量文案同步（未发版）**：①cases 页 `$ci_bi()` 增加可选 `$force_lang`，仅 hero kicker/H1/副标按 `$ci_lang` 服务端只输出当前语言一侧，英文页 DOM 不再输出中文或重复双语，其余区块保持原样 ②contact 页英文物理页 H1 只输出 `header_title_en`，中文页保留 `中文 / English`；kicker/subtitle 改为显式 `hireai_field_lang($language)`，杜绝英文页回退中文 ③`functions.php` 新增 `hireai_hero_copy_sync_v31122()`（`init` 优先级 20）：按 8 个 slug 定位页面，仅写 14 个白名单 hero meta；当前值为空或精确命中旧值清单才写，自定义值跳过并 `error_log`；完成后写 `hireai_hero_copy_sync_v31122=1`，异常捕获不 fatal ④同步覆盖 solutions/cases/faq/contact 四组中英新文案 ⑤`php -l` 5 个文件通过，`^function` 117→118，全仓 `<h1` 22→22，stub 测试旧值替换/自定义跳过/二次执行零写入通过 ⑥`style.css` 3.11.23→3.11.24 | Codex |
| 2026-11-27 | **v3.11.25 联系页 H1 单语化（未发版）**：①`page-contact.php` hero `<h1 id="hireai-c-title">` 由「中文页输出 `$title_zh` + `/` + `$title_en`」改为按 `$is_en` 三目只输出一侧（`<span>` 与 id 保留，结构与样式不变）②`/zh/contact/` H1 = `即刻对话，专属定制`，`/en/contact-2/` H1 = `Connect Now, Tailored for You` ③同步把上方 `// Bilingual title` 注释改为单语说明，未改 ACF 字段、文案默认值、CSS 或其它区块 ④全仓同类排查：其余 21 处 `<h1>` 均为单语；`page-ai-employees.php:581` 与 `template-parts/lookbook-*.php` 的 ` / ` 是「序号 / 头衔」装饰分隔，非双语标题，未改 ⑤`php -l page-contact.php` 通过，`^function` 118→118，全仓 `<h1` 22→22 ⑥`style.css` 3.11.24→3.11.25 | Codex |
| 2026-11-27 | **v3.11.26 案例&洞察页空缓存自愈（未发版）**：①根因 = `hireai_get_cases_insights_posts()` 把空数组当有效缓存返回、且无条件 `set_transient`，任一上下文（后台预览 / 语言上下文 / 文章下架）查询为空都会把全局 key 写成 `[]`，前台随后 5 分钟全部走静态兜底；旧 key 还跨语言共用 ②空结果不再写缓存，读到 `[]` 视为未命中并删除 ③查询改为三级兜底：`tax_query` slug IN → `get_term_by(slug/name)` 解析 term_id → `lang=""` 全语言重查（第 3 级结果再按当前语言过滤，英文页无英文文章时仍走静态兜底，不会被全语言查询塞进中文卡片；未分配语言的旧文章放行） ④缓存 key 按语言隔离（`_zh`/`_en`），旧 key 不再读取，发版即自愈 ⑤缓存 ID 校验 `post_type=post` + `post_status=publish`，删除/下架自动重查 ⑥`save_post` 清理覆盖 `cases-en`/`insights-en` 及下架/回收站，统一走 `hireai_delete_cases_insights_cache()` ⑦模板在数据层返回空时绕过缓存再直查一次，仍空才静态兜底；移除 `category_name` 查询 ⑧新增 `?hireai_ci_diag=1`（仅 `manage_options`）页尾 HTML 注释：transient/term/查询链/语言诊断，只读不写缓存 ⑨`php -l` 通过，`^function` 118→125（新增 7 个），全仓 `<h1` 22→22 ⑩`style.css` 3.11.25→3.11.26 | Codex |

| 2026-11-27 | **v3.11.27 WooCommerce 我的账户页修复 + 主题化（未发版）**：①新增 `hireai_account_page_id()` / `hireai_account_page_url()`，页头桌面+移动账户链接改走真实账户页 URL（my-account 走 `hireai_single_physical_url()` 直出，其余 permalink 经 `hireai_localized_url()`，失败回退旧 `/my-account/`）②新增一次性迁移 `hireai_account_page_fix_v1()`（`init` 优先级 20，option 守卫）：优先读 `woocommerce_myaccount_page_id`，回退 slug `my-account` 查询；非 `publish` 改 publish；空 `post_name` 修 `my-account`；写回 option；`woocommerce_enable_myaccount_registration` 非 `yes` 则开启；`flush_rewrite_rules(false)` 一次；Polylang 翻译只报告不建页；找不到账户页时不置完成、每小时最多记一条日志，便于后续重试；全程 `try/catch(Throwable)` + `error_log('[hireai account fix] ...')`③迁移额外打印 `template`（`_wp_page_template`）、`parent`、`content_length`、`candidates`（同 slug 页面的 ID/slug/status/parent/language/permalink）供排查页 10 真实状态；页面正文完全为空且无 `[woocommerce_my_account]` 时补写该短码（仅在 `trim(post_content)===''` 时，非空内容一律不动）④新增 `woocommerce/myaccount/` 覆盖：`my-account.php`（`.hireai-account` 网格壳 + `woocommerce_account_navigation` / `woocommerce_account_content`）、`navigation.php`（仪表盘/订单/下载/地址/账户详情/退出 中英双语，复用 `wc_get_account_menu_items` 等）、`dashboard.php`、`orders.php`、`downloads.php`、`my-address.php`、`form-edit-address.php`、`form-edit-account.php`、`form-login.php`（登录/注册双栏，移动单栏）；所有 WooCommerce do_action / nonce / input name / submit name 逐条保留⑤`style.css` 新增 `.hireai-account` 账户样式（1440/768/390 响应式、表格移动端卡片化、通知/按钮/空态）+ WooCommerce 页脚 logo 修复：`body.woocommerce .hai-footer__logo` 用 (0,2,1) 覆盖 WC `.woocommerce img`(0,1,1) 的 `height:auto`，恢复 56/72px⑥`php -l` 通过，`^function` 125→128（新增 3 个），全仓 `<h1` 22→22⑦`style.css` 3.11.26→3.11.27 | Codex |
| 2026-11-28 | **v3.11.28 注册表单改造（未发版）**：①`form-login.php` 注册区改为 邮箱/密码/确认密码 + honeypot `hireai_hp`，移除 username 与「设置密码链接」提示，保留 `woocommerce-register-nonce`、3 个 register do_action、`name="register"`，登录区未动 ②`functions.php` 新增 19 函数（128→147，0 删除）：`woocommerce_new_customer_data` 注入 `user_pass`（不 unslash，规避 WC #23922）、邮箱前缀生成唯一 `user_login`、`woocommerce_register_post` 校验两次一致/≥8/非邮箱前缀/非纯数字、`init:20` 一次性 option 迁移 `woocommerce_registration_generate_password=no` + `generate_username=yes`（守卫 `hireai_registration_settings_v31128`）、`wp_loaded:19` preflight 每次提交强制 + honeypot 静默拒绝 ③防滥用：同 IP 5 次/小时 transient 计数、honeypot 命中静默 `wp_safe_redirect`+`error_log`、21 个一次性邮箱域名黑名单（`hireai_registration_blocked_email_domains` filter 可扩）④新增 `form-lost-password.php` + `form-reset-password.php` 主题覆盖，lost/reset nonce、`account_*`/`password_*` 字段、全部 do_action 保留 ⑤`style.css` 补 submit-row 右对齐、列 `min-width:0`、hint/switch/按钮 44–48px、honeypot `clip-path` 隐藏、`input:user-invalid` 错误描边 ⑥邮件结论：注册后仅发「新账户通知」，不含密码、不含设置密码链接（`$password_generated=false` 时 WC 不输出该块；WC 无独立设置密码邮件）⑦英语账户页 URL 修正：`hireai_account_page_url()` 的 my-account 分支保持 `/zh/my-account/` 物理路径 + `?lang=en`，避免 `/my-account/?lang=en` 301 把注册 POST 降级为 GET；新增 `hireai_account_form_action()`，注册表单 action 回投当前 200 URL ⑧`php -l` 4 文件通过、`^function` 128→147（0 删除）、全仓 `<h1` 22→22、Playwright 1440/768/390 overflow=0、URL 单测 9 项全过 ⑨`style.css` 3.11.27→3.11.28 | Codex |
| 2026-11-28 | **v3.11.29 页头账户文字 + 发票申请（未发版）**：①**需求 1 根因实测**：`header.php` 一直输出「我的账户」文字，桌面没文字是 `style.css` 的 `@media (min-width:1024px) and (max-width:1279px)` 把 `.hai-header__account.hai-header__account` 设为 `width/height:24px` + `font-size:0`，1280px 以下桌面窗口全部塌成图标；≥1280px 正常。②`header.php` 账户链接加 `aria-label`，文字包 `.hai-header__account-text`，`$account_label` trim 后空值回退「我的账户」/「MY ACCOUNT」；`style.css` ≥1024px 加 `gap:8px`、icon `flex:0 0 auto`，1024–1279px 改为 `width/height:auto` + `font-size:11px` + 18px 图标；<1024px 仍 `font-size:0` 只显图标。③**需求 2**：新增 `woocommerce/myaccount/invoice.php`（表单 + 历史列表 + 详情）；`functions.php` 新增 32 个 `hireai_invoice_*` 函数（147→179，0 删除）+ `HIREAI_INVOICE_VERSION`：CPT `hireai_invoice`（public/show_ui/show_in_rest 全 false）、`add_rewrite_endpoint('invoice', EP_ROOT|EP_PAGES)` + `query_vars` 注册 + `woocommerce_account_menu_items` 插到 `edit-account` 前 + `woocommerce_account_invoice_endpoint` 动作；rewrite 只在 `hireai_invoice_rewrite_version` 选项不匹配时 flush（`init:99`，换主题删 option），不在每次请求 flush。④表单：类型/公司/税号（15–20 位）/收票邮箱/关联订单（仅本人 completed+processing）/备注；专票 4 个地址银行字段条件必填（前端 JS 切 `hidden`+`required`，服务端再校验）；nonce `hireai_invoice_submit` + `hireai_invoice_nonce`，`wp_safe_redirect` 回同 endpoint，`wc_add_notice` 提示；同用户 5 分钟最多 3 次（transient）。⑤权限三道防线：列表 `WP_Query author=当前用户`、详情 `hireai_invoice_user_can_view()`（作者或 `manage_woocommerce`）、`template_redirect:9` 对他人/非法 ID `set_404()`。⑥邮件：新申请 → `admin_email` + 用户 `invoice_email` 回执；后台状态改为 issued/rejected 且状态变化 → 通知用户（含状态/备注）；`wp_mail()` 失败只 `error_log`。⑦后台 WooCommerce → 发票申请（`manage_woocommerce`）：状态筛选列表 + 详情改状态/`invoice_admin_note`，`load-{hook}` 处理 POST + nonce。⑧自检：`php -l` 改动文件全过；`^function` 147→179（0 删除）；全仓 `<h1` 22→22（后台标题用 `h2.wp-heading-inline`）；`style.css` 3.11.28→3.11.29 | Codex |
| 2026-11-29 | **v3.11.30 版权体系站点级改动（未发版）**：①`footer.php` 在 `$fallback_links` 末尾追加 `copyright` 项（`footer_license_label` / `footer_license_url`，zh `版权与转载` / en `Copyright & Reuse`），仅 `!$is_en` 时加入渲染数组，英文站不显示；HTML/class/循环未动 ②`functions.php` `group_site_options` 在 `footer_legal_url` 后新增两条 ACF 字段（默认 zh/en 均为 `/copyright/`）③新增 `hireai_copyright_license_url()`：`get_page_by_path('copyright')` 且 publish → permalink，否则 `get_post(2967)` 且 publish → permalink，否则返回空 ④新增 `hireai_output_license_link()`（`wp_head` 5）：`is_singular() && !is_admin() && !is_feed() && hireai_lang_suffix() !== '_en'` 时输出 `<link rel="license" href="...">`，未发布不输出 ⑤新增 `hireai_rss_copyright_fields()`（`rss2_head`）：`<copyright>© {date_i18n('Y')} 聘AI（Hire AI People）。保留所有权利。</copyright>` + `<atom:link rel="license" ... />`；页面未发布时退化为 `home_url('/zh/copyright/')`（保留字段，发布后自动切真实 permalink）⑥`php -l functions.php/footer.php` 通过；`^function` 179→182（0 删除）；`style.css` 3.11.29→3.11.30 ⑦未动 canonical（Rank Math 接管）、未加 schema `license`/`copyrightHolder`、未动 noindex | Codex |
| 2026-12-02 | **v3.11.32 WooCommerce 单产品页排版修复（未发版）**：①**根因**：全站 `.container` 在 1440 下 width 1440、padding 0；`.product-single__description` 固定 900px；摘要列贴右；WooCommerce 相关产品 `<ul class="products">` 直接装 `<article>`，`display:block` 导致卡片竖排且 1440 宽。②`style.css` 新增 `.hireai-wc-scope` 作用域：`.container` `max-width:min(100%,1280px)` + 居中 + `padding-inline:clamp(20px,4vw,48px)`；只作用于单产品页，不改全局 `.container`。③说明区 `max-width:100%`；H2/H3 套 serif、H2 26–28px、3px `#E9C176` 左竖线、`40px 0 18px`；表格 `width:100%;table-layout:fixed;border-collapse:collapse`，th/td 11px 12px、`word-break:break-word`、`vertical-align:top`，表头 `#F4F3F3`、1px `#E8E5DF`；补父主题 `reset.css` 的 `thead:first-child` 顶边覆盖。④相关产品 `ul.products` 改 `repeat(3,minmax(0,1fr))` + `gap:var(--gutter)`，卡片 `width:auto`、图片 `clamp(220px,24vw,260px)`；≤1024 两列、≤767 一列。⑤`woocommerce/single-product.php` 给 `the_content()` 加 `.product-single__description-body`，≤767 表格在该层横向滚动，页面本身不横滚。⑥Playwright 注入线上页面实测（B2B+B2C）：1440 `scrollWidth=1440`、container 80–1360/padding 48、desc 128–1312、summary 845–1312、相关 3 列 373px；1024 单列、相关 2 列 455px；390 container padding 20、desc 20–370、表格滚动区 560、相关 1 列 350、页面 `scrollWidth=390`；表头边框 computed `rgb(232,229,223)`。⑦首页/商店/方案/案例四页注入前后几何完全一致（`scope=false`）。⑧`php -l` 177 文件通过、`^function` 182→182、全仓 `<h1` 22→22、禁 CDN/图标检查 0 命中。⑨截图见 `qa-screens/wc-single-v31132/`，详细数据见 `qa-report-v31132.md`。**未发布线上，待 Sasha 更新** | Codex |
| 2026-12-03 | **商店/方案分类筛选「定制」改名（未发版、未打 tag）**：①数据源确认：筛选器 = ACF Options `solution_tag_filters`（`tag_slug=custom` 的 `label_zh` / `label_en`）+ PHP fallback map；商品卡 badge = `product_cat` term name。②新增 `hireai_solution_scene_display_label()` / `hireai_product_category_display_name()`：custom 中文固定 `定制/月度/年度`、英文固定 `Custom / Monthly / Annual`；其它分类只把英文站指向已有 Polylang 英文翻译，不改名称。③一次性迁移 `hireai_solution_custom_category_sync_v1()`（`init` 20、option 守卫）只改 custom ACF 行，且仅重命名已存在的 Polylang 英文翻译 term；不新建 term、不改中文 term、不改 `custom` slug。④`woocommerce/content-product.php`、`template-parts/solution-card.php`、`woocommerce/single-product.php` 的 badge/breadcrumb 统一走语言化 helper。⑤`php -l` 4 文件、`git diff --check`、stub 测试通过；`^function` 182→185；禁 CDN / Material Symbols 0 命中。线上未验证（按要求不发布） | Codex |
| 2026-12-06 | **v3.11.37 首页案例 & 洞察第 4 张卡片（未发版、未打 tag）**：①`front-page.php` 网格新增 `.hireai-fp-cases__left` 包裹大卡 + 第 1 张小卡，`.hireai-fp-cases__side` 保留后 2 张小卡；≥1024px 仍为 8+4 栏，左小卡为横排图文，<1024px 按「大卡 → 左小卡 → 右两张」单列堆叠 ②`fp_cases_minor_repeater` 最多读取 3 条，不足时用默认值补齐；新增第 3 条洞察「农产品品牌升级：从论斤卖到按口味卖 / Agricultural Brand Upgrade: From Selling by Weight to Selling by Flavour」，链接分别指向 `/zh/agri-brand-upgrade-insight/` 与 `/en/agri-brand-upgrade-five-countries-en/` ③所有卡片标题、标签、描述、图片 alt 按当前语言输出，大卡与兜底卡链接统一走 `hireai_localized_url(..., $lang)` ④`php -l front-page.php` 与 `git diff --check` 通过；截图见 `qa-screens/front-page-cases-v31137/`；`style.css` 3.11.36→3.11.37 | Codex |
| 2026-12-06 | **v3.11.38 首页案例 & 洞察 PC 版式与封面比例（未发版、未打 tag）**：①`front-page.php` 新增 `$hireai_case_kind`：tag 命中「案例 / CASE」→ `is-case`，命中「洞察 / INSIGHT」→ `is-insight`，默认 `is-case`；大卡固定 `is-case`，左小卡与右列两张按标签加类 ②封面比例全端生效（含移动端）：案例 media `16/9`、洞察 media `3/4`；`.hireai-fp-case-side__media` 设 `position:relative`，图片 `position:absolute;inset:0;width/height:100%;object-fit:cover`，原始图比例不一时也不撑破容器、不变形 ③≥1024px：左列小卡 `order:-1`（DOM 仍大卡在前），改为图片在上、文字在下、宽 75%；左列 `justify-content:space-between` ④右列 `height:100%` + `justify-content:space-between`，两张洞察卡宽 71% 居中；PC 下右列洞察卡取消描述 2 行截断，避免窄卡出现省略号 ⑤Playwright 注入线上页实测（1440/1024 × 中英）：左右列底部误差均 0px；案例图 ratio 1.778、洞察图 0.750；390 顺序仍为「大卡 → 左小卡 → 右两张」，`scrollWidth=390` 无横向滚动 ⑥`php -l front-page.php`、`git diff --check` 通过；截图见 `/tmp/qa-home-cases-v31138/`（未入库）；`style.css` 3.11.37→3.11.38 | Codex |
| 2026-12-07 | **v3.11.39 FAQ 新增「Why HireAIPeople?」分类（未发版、未打 tag）**：①`lib/faq-data.php` 为 `faq_data_categories_zh/en` 分类行新增 4 个可选子字段 `category_key` / `kicker` / `intro` / `featured`（双语独立 key，旧行留空即为不渲染，不影响存量）②`page-faq.php` repeater 解析读取新字段；分类有 kicker/intro 时在首条问答前渲染 `.hireai-faq-intro`；`featured=true` 的分类问答卡加 `data-faq-featured="1"`（淡色底 `--surface-container-low` + 左侧 3px `#775a19` 金条），intro 仅在 featured 时加底/条；过滤/分页 JS 同步显隐 intro，`prefers-reduced-motion` 关闭过渡 ③新增幂等 seeder `scripts/seed-faq-why-hap.php`：按 `page-faq.php` 模板 + 中英 slug 定位页面，`category_key=why-hireai` 已存在则输出 `[SKIP]`，`--force` 覆盖并置顶；写入中英各 6 条 Q&A、kicker `THE DIFFERENCE`、intro 品牌主张 ④新增 `docs/faq-why-hap-content.md` 纯文本备份 ⑤`php -l` 通过、`git diff --check` 通过、禁 CDN/外部字体 0 命中；`style.css` 3.11.38→3.11.39 | 执行侧 |
| 2026-12-07 | **v3.11.40 FAQ「Why HireAIPeople?」自动入库迁移（未发版、未打 tag）**：①`lib/faq-data.php` 抽出唯一内容源 `hireai_faq_why_hireai_seed_payload()`（中英各 6 条 + category label/kicker/intro/featured），`scripts/seed-faq-why-hap.php` 改为调用该函数，不再保留第二份内容 ②`functions.php` 新增 `hireai_faq_why_hireai_maybe_seed()`（`init` 20）：option `hireai_faq_why_seed_v1` 成功后短路；找不到 FAQ 页/ACF 不可用时写 `hireai_faq_why_seed_cooldown` 冷却 1 小时；只写 `faq_data_categories_zh/en`，`why-hireai` 固定第 0 位，已在第 0 位则保留后台微调不覆盖 ③写前把原值 JSON 备份到 `hireai_faq_why_seed_backup_v1`，提供 `hireai_faq_why_hireai_restore_backup()` 回滚 ④新增一次性 `admin_notices` 提示 + nonce 关闭（`hireai_faq_why_notice_dismissed`）⑤stub 测试覆盖首次插入/二次短路/删 option 不重写/原位移动/备份回滚/页面缺失冷却，27 项全过；`style.css` 3.11.39→3.11.40 | Codex |
| 2026-12-07 | **v3.11.40 补充 About 页 Hero 标题重复 postmeta 读取修复（未发版、未打 tag）**：①`/en/about-2/` Hero 仍显示 `You Bring the Expertise. We Bridge the AI.`，根因是 `about_hero_heading_en` 有 4 条重复 postmeta，ACF / `get_field()` 只读第一条旧值，XML-RPC 新值被 append 到末尾 ②`page-about.php` 的 Hero 标题改为按当前语言键（`about_hero_heading_en` / `about_hero_heading_zh`）读取 `get_post_meta($page_id, $key, false)` 的最后一条非空值，再回退 `hireai_field()` ③不清库、不删 postmeta；ACF 保存会更新全部同 key 行，后续 ACF 编辑仍能生效 ④只改 Hero 标题读取，其它 ACF 字段不动 ⑤`php -l page-about.php` 通过；stub 覆盖中英重复行、空值回退、ACF 重存、缺失本地化键 5 项全过 | Codex |
| 2026-12-07 | **v3.11.41 FAQ 板块未生效修复：双语物理页定位 + 管理员 debug/force 植入（未发版、未打 tag）**：①根因 = v3.11.40 迁移用 `get_pages(['number'=>1])` 默认按 `post_title` 排序，英文 `FAQ`(2521) 排在中文 `常见问题`(686) 前，把 `_zh`/`_en` 都写到英文页；中文页 `faq_data_categories_zh` 为空 → 不渲染「Why HireAIPeople?」；成功后 option `hireai_faq_why_seed_v1` 已写，`maybe_seed()` 首行短路不再重跑。②`hireai_faq_why_hireai_page_candidates()` 五级兜底定位：`_wp_page_template=page-faq.php` → 已知 slug（faq/faq-en/faq-zh/常见问题/faq-2/faq-3 + 全语言扫描）→ 正文 `LIKE %hireai_faq%` → 常量 `HIREAI_FAQ_PAGE_ID` → option `hireai_faq_page_id`；失败把各策略计数写 error_log。③`hireai_faq_why_hireai_language_pages()` 按语言选各自物理页，`_execute_seed()` 只写当前语言字段（单页站仍回退同页写两语言），备份新增可选 `pages` 映射兼容旧 `page_id`/`fields`。④新增 admin-only 入口 `admin_init`：`/wp-admin/?hireai_faq_seed=debug`（纯文本：版本/候选页/option/transient/每语言行数+category_key/ACF 状态/下一步）与 `?hireai_faq_seed=force`（先 delete option → delete transient → 植入 → 写 option，输出前后行数/written/最终 option/缓存状态）。⑤`admin_notices`：未两种语言齐全时警告并给诊断/植入按钮，齐全时可关闭成功提示。⑥植入成功后 LiteSpeed purge_all（类/钩子）+ `wp_cache_flush()`。⑦`php -l functions.php` 通过，`^function` 无删除，临时 stub 17/17 + debug/force 文本走查通过；`style.css` 3.11.40→3.11.41 | Codex |

| 2026-12-07 | **v3.12.0 数字人「案例&洞察」场景入口 + 案例页按场景筛选 + 底部 CTA 双按钮（未发版、未打 tag）**：①`functions.php` 新增固定 6 场景 helper（`hireai_case_scenes` / `hireai_case_scene_label` / `hireai_cases_insights_page_url` / `hireai_case_scene_link` / `hireai_case_scene_counts`）②新增 ACF 单值 select：文章 `case_scene`（`group_case_scene_meta`，cases/insights）与员工 `employee_scene`（`group_employee_scene_meta`，ai-employee）；中英共用，不新建 taxonomy ③`hireai_employee_scene*` 读取/初判/URL 映射；一次性 `hireai_v312_scene_seed_v1`（`init` 21，option 守卫）只给空值员工写初判并 `error_log` 供复核 ④`page-employee-detail.php` 定价卡与底部 CTA 各加第二个描边按钮；CTA 主按钮修正为 `lookbook_cta_contact_url`（原错读 `lookbook_cta_url`）⑤`page-ai-employees.php` 列表卡片加「案例&洞察」次按钮、底部 CTA 加次按钮，≤640/768px 堆叠 ⑥`single.php` 员工分支补「案例&洞察」ghost 按钮 ⑦`page-cases-insights.php` 新增 `?scene=` 服务端筛选下拉（动态选项、激活提示、清除筛选、友好空状态、独立分页保参），全部沿用 `tax_query` 多 slug IN，无 `category_name` ⑧`page-faq.php` CTA 双按钮默认值 + `#why-hireai` 分类容器锚点 + hash 自动切分类并滚动 ⑨`template-parts/cta.php` 默认双按钮（全仓 0 调用）⑩`hireai_v312_cta_sync_v1`（`init` 22）一次性迁移旧 CTA 默认值，自定义值跳过并 `error_log` ⑪`style.css` 3.11.41→3.12.0 | Codex |
| 2026-12-07 | **v3.12.0 REV2（Sasha 修订，未发版、未打 tag）**：①`case_scene` 由 select 改为 **ACF checkbox 多选**（`functions.php:4142-4185`，6 场景选项不变，可留空），一稿可标多个场景；查询改为「命中任一即出现」②新增 `hireai_case_scene_values()`（`:9860-9895`）归一化旧单选字符串/新数组；新增 `hireai_case_scene_meta_query()`（`:9897-9925`）用 `relation=OR` + 带引号 `LIKE '"slug"'`（避免 `visual-design` 误命中 `visual-design-2`）+ 等值分支兼容旧字符串，不用 `IN`③`page-cases-insights.php:413` / `:667` 换用新 helper，`offset` 分页逻辑不变；`hireai_case_scene_counts()` 改为按每个选中值各计一次④`hireai_employee_scene()` 留空返回 `''`（`:10013-10029`），`hireai_employee_scene_by_url()` 不再按标题猜（`:10031-10045`），`hireai_employee_scene_link()` 空场景跳案例页基础 URL 不带 `?scene=`（`:10047-10052`）⑤`hireai_v312_scene_seed_v1()` 停用写入（`:10105-10123`，保留函数）：仅把历史 option 标为 `deprecated`，不删/不覆盖已有 `employee_scene`；初判值如有误请员工编辑页手动改⑥案例页空状态拆分「该场景下暂无案例/洞察」与通用空状态（`:505-533`、`:757-772`）⑦`style.css` 保持 3.12.0 | Codex |
| 2026-12-07 | **v3.13.0 商品页双 CTA + 咨询弹层 + 网站改造落地页（未发版、未打 tag）**：①商品页 `woocommerce/single-product.php:187-223` 新增 `div.product-single__actions`，「立即咨询」(`data-consult-open`，携带商品名/价格) 与原生 WooCommerce「立即购买/加入购物车」平级并列，移动端 ≤767px 全宽堆叠；原生加购流程不变，仅临时 filter 改按钮文案；`template-parts/stitch-product-detail.php` 不存在，唯一入口即此文件 ②`functions.php:1628-1819` 新增咨询 helper（`hireai_consult_config/ready/copy/whatsapp_url/wa_text`）与 `wp_footer` 弹层；ACF Options「咨询通道」(`hireai-consult`, `manage_options`)：`consult_wechat_qr`/`consult_wechat_link`(优先生效)/`consult_whatsapp`/`consult_form_url`/`consult_enabled`；三通道任一为空对应块隐藏，全空或总开关关闭 → 咨询按钮隐藏（`has_*` 判定 `functions.php:1676-1688`） ③新增 `assets/css/consult.css` + `assets/js/consult-modal.js`：遮罩/ESC/关闭按钮关闭、焦点锁、移动端全屏、二维码 60vw；WhatsApp 仅 `functions.php:1712` 一处拼接 `wa.me`，表单兜底带 `?product=&price=` ④新增 `page-site-rescue.php` + `assets/css/site-rescue.css` + `assets/js/site-rescue.js`：9 区块（Hero/症状/四步/5 行价格/对比/交付边界/4 异议/免费体检/底部 CTA），文案价格全部 ACF `group_site_rescue`；体检 10 题纯本地计分（0–3 危险 / 4–6 亚健康 / 7–8 良好 / 9–10 健康，3 条建议优先取未勾选题的逐题建议、不足时用已达标建议补齐） ⑤`page-contact.php:130-137,347` 读取 `?product/?price` 预填需求描述 ⑥`style.css` 3.12.0→3.13.0；`php -l` 全过、`node --check` 通过、`^function` 无删除、`wa.me` 仅 1 处、`front-page.php` 零改动 | Codex |
| 2026-12-07 | **v3.13.0 免费体检抽成 `[hireai_checkup]` 短码（未发版、未打 tag）**：①`functions.php` 新增 `hireai_checkup_field` / `hireai_checkup_enqueue_assets` / `hireai_checkup_default_cta_url` / `hireai_checkup_render` / `hireai_checkup_shortcode`（2209 / 2251 / 2283 / 2324 / 2480），`add_shortcode('hireai_checkup')` 注册于 2497；`page-site-rescue.php:270-272` 改为调用同一渲染函数，体检 HTML 全仓只有一份 ②参数 `title` / `cta_url` / `cta_label` / `compact`（`compact="1"` 只保留分数 + 3 条建议）③多实例：每实例 `wp_unique_id('hireai-checkup-')` 生成唯一容器 id（2394），section id 首个 `sr-check`、后续 `sr-check-2/3…`（2395）；`site-rescue.js` 以 `initCheckup(root)` + `querySelectorAll('.hireai-checkup')` 遍历初始化（25 / 135），所有查询走 `root.querySelector` ④CTA 默认：落地页 `#sr-pricing`、商品页按当前语言取联系页 permalink、其他 `/site-rescue/#sr-pricing`；`cta_url` 可覆盖 ⑤文案读取顺序：当前页 ACF → 落地页同语言 ACF → 字段注册默认值 → 硬编码兜底 ⑥资源入队：落地页 / 商品页 / 正文含短码 / Elementor `_elementor_data` 命中，渲染函数内再幂等兜底（4298-4312、2329）⑦商品页 `.hireai-prose` 的 h2/h3 装饰与链接色在组件内覆盖（`site-rescue.css:415-448`）⑧`php -l` 全仓通过、`node --check` 通过、`git diff functions.php \| grep '^-function '` 为空；`style.css` 保持 3.13.0 | Codex |
| 2026-12-08 | **v3.13.1 数字人双按钮统一 + FAQ 首组去灰底（未发版、未打 tag）**：①`page-employee-detail.php:279-285` Hero/价格区/底部 CTA 三组容器 `flex-wrap:nowrap; align-items:stretch; gap:16px`，按钮 `flex:1 1 0; min-width:0; white-space:nowrap` + 统一 `padding:14px 20px`，`≤640px`（`:343-345`）纵向堆叠、子按钮 100% 宽 ②`page-ai-employees.php:459-477` 卡片 `.lb-row__actions` 同样等分；主按钮补 1px 透明边框；`≤900px`（`:566-576`）堆叠（769–900px 文字列仅约 250–300px，英文并排会溢出）③`single.php:89-99` 新增 `.hireai-single-employee__actions-row` 包住双按钮，`:132-139` 等宽 + `≤640px` 堆叠，「请求定制」文本链接留在行外 ④`page-faq.php:588-592` 删除 `.hireai-faq-intro--featured` 与 `:625-640` 删除 `data-faq-featured` 卡片强调样式，渲染 `:862` / `:882` 不再输出 featured 类与属性；kicker/intro 文案保留 ⑤`lib/faq-data.php:285-293` / `:358-366` `featured` 字段保留、说明改为「保留字段，当前版本不使用」 ⑥`php -l` 5 文件通过、`^function` 无删除、`front-page.php` 零改动；`style.css` 3.13.0→3.13.1 | Codex |
| 2026-12-08 | **v3.14.0 FAQ 数据迁到文章模式（未发版、未打 tag）**：①根因 = ACF Free 6.8.10 无 `repeater`，`group_page_faq_data_v2` 后台不渲染 ②`functions.php:6557` 注册 `faq_group` taxonomy（挂 `post`，public=false / show_ui=true / show_in_rest=true / hierarchical=false）+ term meta `faq_group_order` / `faq_group_key` / `faq_group_kicker` / `faq_group_lang`；`init` 21 幂等种下 7 个中英分组（option `hireai_faq_group_seeded_v1`）③term 编辑页加「语言 + 侧边栏排序」输入；文章列表加「FAQ 分组」列；文章编辑页加「FAQ 组内排序」side metabox（写 `menu_order`，走 `wp_insert_post_data` 不递归）④`page-faq.php:110-210` 新增 posts-first：`WP_Query` + `faq_group` term_id `IN` + `menu_order ASC, title ASC` + `lang`；回退链保留：文章 → `faq_data_categories_*` repeater（`:215`）→ legacy `faq_items_*`（`:245`）→ `category=faq` 多 slug `tax_query`（`:275`）→ 内置默认（`:321`）；旧 `category_name` 单 slug 已移除 ⑤`single.php` FAQ 判定兼容 `faq_group` ⑥新增 `scripts/migrate-faq-to-posts.php`（WP-CLI eval-file，幂等键 `_hireai_faq_key=<lang>:<group>:<index>`，支持 `--dry-run`）⑦`?hireai_faq_seed=debug` 增加 `ACF_VERSION` / `ACF_PRO` / `REPEATER_SUPPORTED` / 各语言 posts/groups/repeater 对比 / `FAQ_MODE` ⑧`php -l` 4 文件通过、`^function` 无删除、`front-page.php` 零改动；`style.css` 3.13.1→3.14.0；交付说明 `FAQ-POSTS-MIGRATION-2026-12-08.md` | Codex |
| 2026-12-09 | **v3.14.2 首页 FAQ 改 6 条文章数据层（待发布、未打 tag）**：①`functions.php` 在 `lib/faq-data.php` 后 require `lib/faq-home.php` ②`front-page.php` 首页 FAQ 优先 `hireai_faq_home_get_items($lang)`（`faq_group=home`，最多 6 条，新增第 1 条「AI员工+人工专家」），posts 为空才回退旧 ACF repeater / `fp_faq1..5`，HTML 结构与 class 不变 ③渲染前统一 `hireai_faq_home_strip_manual_number()` 剥离 1./1.1/1、 前缀，并修正原正则把「1.1 问题」剥成「1 问题」的问题 ④lib 末尾 3 个 init 钩子 22/26/27：home 分组、6 条种子（`_hireai_faq_key` 幂等）、why-hireai 标题修复（只改标题、不建文章、不动正文）⑤`style.css` 3.14.1→3.14.2；`php -l` 全仓通过、`^function` 无删除、10 个 helper 完整 | Codex |
| 2026-12-09 | **v3.14.2 补充修复：`/faq/` 隐藏首页 FAQ 组（待发布、未打 tag）**：①`hireai_faq_group_terms_for_lang()` 在语言过滤前用 `hireai_faq_group_is_home_term()` 跳过 home term，覆盖 term meta `faq_group_key=home` 与 slug `home` / `home-zh` / `home-en` ②`page-faq.php` 零改动，排除点在最上游，诊断等其他调用方同步受益 ③`hireai_faq_home_get_items()` 仍走 `hireai_faq_group_find_term()`，首页 6 条数据不受影响 ④`php -l functions.php/page-faq.php/front-page.php` 通过、`git diff functions.php \| grep '^-function '` 为空；stub harness 验证 `/faq/` 分组只剩 101/102/103（zh）与 302（en），首页仍返回 6 条 | Codex |
| 2026-12-09 | **v3.14.3 回退 v3.14.2（待发布、未打 tag）**：①代码整体回到 v3.14.1（a904f72）：`functions.php` / `front-page.php` 由 v3.14.1 还原，删除 `lib/faq-home.php`；`git diff v3.14.1 -- functions.php front-page.php lib/` 为空 ②`style.css` Version 3.14.2→3.14.3；此版本号是「回退包」，代码等同 3.14.1，必须高于 3.14.2 才能让 PUC 提示更新 ③AGENTS.md 保留 v3.14.2 两条变更记录作为历史；v3.14.2 新增的三条首页 FAQ「已知坑」条目同样保留作历史，但对应代码已回退、当前版本不适用 ④10 个 helper 完整，`php -l` 通过 | Codex |
| 2026-12-09 | **v3.14.5 `/faq/` 去首页组 + 1–9 / 1.1 编号（待发布、未打 tag）**：①`hireai_faq_group_terms_for_lang()` 内联排除 `faq_group_key=home` 或 slug `home` / `home-zh` / `home-en`，侧栏、筛选 chips、内容区同步消失；只隐藏不删数据 ②`page-faq.php` 侧栏与筛选 chips 按 `$faq_category_numbers` 输出 `1.`–`9.`，内容区按主题重置 `$category_item_number` 输出 `1.1` / `1.2` / `2.1`；`$qid` 继续用全局 `$item_number` 保证唯一 ③编号独立 `<span class="hireai-faq-item__num">` + `hireai-faq-cat-num`，不塞进标题文本；`style.css` 3.14.4→3.14.5 ④公网 REST 诊断：`/faq/` 52 条 = 9 个主题 41 条 + home 组 11 条；「聘AI（HireAIPeople）是如何运作的?」有 3 篇独立文章（3130/3128 在 home 组且正文完全相同，3123 在 getting-started），排除 home 后只剩 1 条 ⑤`php -l functions.php/page-faq.php` 通过、`^function` 无删除、`front-page.php` 本次零改动 | Codex |
| 2026-12-09 | **v3.14.6 home 组 FAQ 重复文章清理（待发布、未打 tag）**：①`functions.php` 末尾新增一次性幂等清理：`admin_init` 30，option `hireai_faq_home_dedupe_v3146` 成功后短路，失败写 1 小时 transient 冷却；只处理 home 组（term meta `faq_group_key=home` 或 slug `home` / `home-zh` / `home-en`）且仅属于 home 组的已发布文章 ②重复判定：组外任一已发布 FAQ 同题同文（rule 1）或同组另一篇同题同文（rule 2，保留最小 ID）；统一 `wp_trash_post()`，逐条 `error_log('[hireai faq home dedupe] trashed post=<ID> title=<title>')` ③混合分组文章（同时挂 home 与正常组）跳过不碰；home 组清空后不删 term ④`lang => ''` 关闭 Polylang 语言过滤，中英 home 组一次处理 ⑤stub：3 篇同题同文 home + 1 篇组外同题异文，只 trash 2 篇重复、保留最小 ID、组外不动；二次执行零删除 ⑥`style.css` 3.14.5→3.14.6 | Codex |
| 2026-12-10 | **v3.14.13 账户页改中英双物理页（待发布、未打 tag）**：①`functions.php` 新增 `hireai_account_en_page_migrate_v1()`（`init` 21，option `hireai_account_en_page_v1`）：定位 WooCommerce 中文账户页 → `pll_get_post($zh,'en')` → 不存在则建 `My Account` / `my-account` / `publish` 页面，空正文补 `[woocommerce_my_account]`，模板取中文页同值；存在则只补缺失项（状态/标题/空正文/自动后缀 slug/模板），再用 `pll_save_post_translations()` 建关系，最后 `flush_rewrite_rules(false)` + 写 option ②`wp_unique_post_slug` 过滤器对带 `_hireai_account_en_page` 标记的英文页固定 `my-account` slug（WP 默认会因中文页占用而改成 `my-account-2`） ③`request` 过滤器对 `my-account` 路径直接钉当前语言物理页 `page_id`，避免同 slug 下 `pagename` 解析到错误语言；英文页不存在时不钉，保留旧降级 ④`hireai_account_page_url()` 英文改走 `get_permalink($en_id)`；`hireai_language_switch_url()` 的账户分支同步改走物理页 permalink + endpoint；`hireai_account_endpoint_url_en()` 把 WC endpoint 的 zh 基址改写为 en；`woocommerce_get_myaccount_page_id` 在英文请求返回 en 页 ID；`?lang=en` 仅保留为建页失败时的降级，`/en/my-account/` 301 同样只在英文页缺失时生效 ⑤`switch_to_locale('en_US')` 只在英文页缺失时执行；`the_title` / `document_title_parts` 保留，但端点页不再强制 `My Account` ⑥`navigation.php` 的 `woo-wallet => My Wallet` 保留 ⑦stub 验证：建页/幂等/已存在页修复/WC 调用链/降级/建页失败均无 fatal；`php -l` 全仓通过、`^function` 无删除；`style.css` 3.14.12→3.14.13 | Codex |
| 2026-12-11 | **v3.14.14 首页案例&洞察三张真实案例（中英，待发布、未打 tag）**：①新增一次性迁移 `hireai_home_cases_content_v1()`（`init` 24，option `hireai_home_cases_v1`，成功 `error_log('[hireai home cases] done')`，失败 10 分钟 transient 冷却）：中文首页 678 写 `_zh`、英文首页 2506 写 `_en`（`page_on_front` + `pll_get_post` 解析，678/2506 兜底）；主案例 = 机器人 post 2638 / 封面 2648，侧卡 = 美妆 post 2907 / 封面 2921、制造业 post 2884 / 封面 3294；英文机器人/制造业链接 `/en/cases-insights-2/`，美妆链接 post 2986 ②`fp_cases_minor_repeater` 增加 `url_zh` / `url_en` 子字段，保留 `url` 兼容；`front-page.php` 侧卡按语言取 URL，图片统一走 `site_image_url_resolve()`（兼容 array/ID/URL）③`functions.php` 的 `fp_case_major_*` / `fp_case1_*` / `fp_case2_*` 默认值与 `front-page.php` major/side fallback 全部换成新案例，英文 fallback 全英文；迁移同步写 legacy `fp_case1/2_*`，防止 repeater 读失败时旧占位卡复活；封面 `<img alt="">` 改装饰图，避免标题在 alt + 标题中重复出现 ④不改版面/CSS/class；离线 stub harness 21 项全过（中英三标题、三个封面、URL、英文可见文字无汉字、option/done 日志），`php -l functions.php front-page.php` 通过，10 个 helper 完整；`style.css` 3.14.13→3.14.14 | Codex |
| 2026-12-11 | **v3.14.15 英文首页案例卡直链英文文章（待发布、未打 tag）**：①新增一次性迁移 `hireai_home_cases_en_links_v1()`（`init` 25，option `hireai_home_cases_en_links_v1`，成功 `error_log('[hireai home cases en links] done')`，失败 10 分钟 transient 冷却）：解析英文首页（`page_on_front` + `pll_get_post` / `home-2` / 2506 兜底），仅写 `_en` 值；`fp_case_major_url_en` → post 3307 `/en/robotics-brand-visual-deck-templates/`，`fp_case2_url_en` 与 repeater 制造业行 `url_en`/`url` → post 3308 `/en/manufacturing-30-year-oem-brand/`，美妆行保持 post 2986 ②同步 `functions.php` ACF 默认值（`fp_case_major_url` / `fp_case2_url`）与 `front-page.php` major/manufacturing fallback；中文站数据、标题/描述/图片、版式/CSS 均未改 ③stub 验证迁移写入、美妆行不变、option 守卫二次执行短路；`php -l functions.php front-page.php` 通过，10 个 helper 完整；`style.css` 3.14.14→3.14.15 | Codex |
| 2026-12-12 | **v3.14.30 首页 postmeta 去重 + 图片 WebP 迁移（待发布、未打 tag）**：①新增 `hireai_perf_meta_migration_v1()`（`init` 34，option `hireai_perf_meta_migration_v1_done`，transient 锁）：仅处理 post 678；按 meta_key 分组，只删除「同 key 多行且值完全相同」的重复行，保留最小 `meta_id`，用 `delete_metadata_by_mid()` 逐行删除（保留 ACF `_key` 引用行），值不同的多行不动 ②删除前把待删行（meta_id / key / value）备份到 `wp-content/uploads/hireai-meta-dedupe-20261212.json`，文件已存在则追加时间戳后缀 ③删除后回读校验每个去重 key 只剩 1 行，失败即中止不写 option ④6 组图片字段写新附件：hero 3340、prod1 3341、prod2 3342、prod3 3343、case2 3332、case_major 3333；写前校验 `wp_get_attachment_url()` 非空 + `get_post_mime_type()` 为 `image/webp`，不满足跳过并 error_log；`_en` key 不存在则跳过不新建 ⑤清 `clean_post_cache` / ACF value cache / 前台缓存，日志 `[hireai v3.14.30] meta migration`；`style.css` 3.14.29→3.14.30 ⑥线上尚未生效，需 Sasha 后台更新并 reload `php-fpm-84.service` 后迁移才执行 | Codex |

- v3.11.19（2026-11-26）：商品详情页重复 H1 修复（woocommerce_template_single_title 移除优先级 10→5，WC 11.x 实际注册在 5）

## 16. v3.14.16 变更记录

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-11 | **v3.14.16 Hero CTA 全量核对（待发布、未打 tag）**：①7 页 × 中英文共 14 个物理页的 eyebrow / headline / subheadline / 双按钮文案与链接统一为目标文案；首页 headline 按 `fp_hero_static + fp_hero_accent_primary/secondary` 语义拆行，案例页 h1 按 `ci_hero_h1_pre/em` 拆分 ②`functions.php` 同步 ACF `default_value`，关于/数字员工/案例/FAQ/联系页新增 Hero 双按钮字段；`page-about.php`、`page-ai-employees.php`、`page-ai-solutions.php`、`page-cases-insights.php`、`page-faq.php`、`page-contact.php` 补模板 fallback 与双按钮输出 ③新增一次性迁移 `hireai_hero_cta_v1()`（`init` 21，option `hireai_hero_cta_v1`，14 页 `update_field()`，成功 `error_log('[hireai hero cta] done')`，失败不写 option 便于重试）④`admin_enqueue_scripts` 仅在 `edit.php` 且 `$screen->base === 'edit'` 注入列表 CSS：标题列 36%/340px、Rank Math 列 110px、≤1400px 隐藏 keyword/links、Polylang `column-language_*` 60px、单元格 `vertical-align:top` ⑤`php -l` 8 个 PHP 文件通过，静态核对 14 页 104 个字段值与模板 fallback 全部一致；`style.css` 3.14.15→3.14.16 | Codex |

## 17. v3.14.20 变更记录

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-11 | **v3.14.20 首页案例区主/侧卡对调（待发布、未打 tag）**：①`front-page.php` 主卡 fallback 改为美妆（标题/描述/封面 2921/中文 post 2907/英文 `beauty-ecommerce-dtc-visual-design-case`），侧卡 1 改为机器人（封面 2648、中文 post 2638、英文 `robotics-brand-visual-deck-templates`），侧卡 2 制造业不变（封面 3294、中文 post 2884、英文 `manufacturing-30-year-oem-brand`）；中英各一套 ②`functions.php` 同步 `fp_case_major_*` / `fp_case1_*` 的 ACF `default_value` 与 URL 默认值，`fp_case2_*` 保持制造业 ③新增一次性迁移 `hireai_home_cases_swap_v31420()`（`init` 26，option `hireai_home_cases_swap_v31420`，失败 10 分钟 transient 冷却）：中英首页分别写 `fp_case_major_* = 美妆`、`fp_case1_* = 机器人`、`fp_case2_* = 制造业`，并清空 v3.14.14 种子留下的 `fp_cases_minor_repeater`，避免 repeater 优先于 legacy 字段导致旧顺序复活；成功日志 `[hireai home cases swap] done` ④离线 harness 执行真实 `front-page.php` 案例块与迁移函数：空 ACF、旧种子数据、迁移后三种状态的中英主卡/侧卡 1/侧卡 2 标题、封面、链接全部通过，迁移二次执行短路 ⑤`php -l front-page.php functions.php` 通过，禁 CDN / Material Symbols 0 命中；`style.css` 3.14.19→3.14.20 | Codex |

## 18. v3.14.21 变更记录

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-11 | **v3.14.21 首页案例卡标签与制造业标题更新（待发布、未打 tag）**：①`front-page.php` 主卡 label fallback 改 `合作案例 / Partnership Case`，侧卡 1/2 tag fallback 同步；制造业侧卡默认标题改 `制造业\|OEM/ODM代工厂品牌升级案例` / `Manufacturing \| OEM/ODM Brand Upgrade Case` ②`functions.php` 同步 `fp_case_major_label` / `fp_case1_tag` / `fp_case2_tag` / `fp_case2_title` 的 ACF `default_value`，并同步 v3.14.14/v3.14.20 迁移种子，避免旧迁移重试时把旧文案写回 ③新增一次性迁移 `hireai_home_cases_labels_v31421()`（`init` 27，option `hireai_home_cases_labels_v31421`，失败 10 分钟 transient 冷却）：中英首页分别更新三条标签与制造业标题；若 `fp_cases_minor_repeater` 仍存在，按标题含「制造业 / Manufacturing」匹配并同步双语标签/标题；成功日志 `[hireai home cases labels] done` ④不改卡片结构/样式/链接/图片；`php -l` 184 个 PHP 文件通过，10 个 helper 完整，禁 CDN / Material Symbols 0 命中；`style.css` 3.14.20→3.14.21 | Codex |

## 19. v3.14.22 变更记录

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-11 | **v3.14.22 文章「首页展示 + 排序 + 自定义标题/描述」（待发布、未打 tag）**：①`functions.php` 新增 ACF 字段组 `group_case_home_fields`（location = post_type `post`，全部文章可见）：`case_on_home`（true_false，UI「首页展示」）、`case_home_order`（number，默认 10）、`case_home_title_zh/en`、`case_home_desc_zh/en`（textarea 2 行）②文章列表在标题后新增「首页」（✅ / —）与「排序」（数字）两列，过滤器优先级 12，不改其它列 ③`front-page.php` 案例区优先查询 `post_type=post, post_status=publish, case_on_home=1`，按 `case_home_order` `meta_value_num` ASC 取 3 篇，并按 Polylang `lang` 过滤；第 1 篇主卡，第 2/3 篇侧卡；标题/描述优先用文章首页字段，否则回退 `post_title` / 摘要（60 字截断）；图片用特色图，无图回退现有默认；标签固定「合作案例 / Partnership Case」④不足 3 篇时按现有 `$major_case` / `$side_cases` 顺序补位并按 URL/标题去重；0 篇时完全保留原默认逻辑 ⑤新增一次性迁移 `hireai_case_home_v1()`（`init` 28，option `hireai_case_home_v1`，失败 10 分钟 transient 冷却）：给 2907/2638/2884（中文）与 2986/3307/3308（英文）写入 `case_on_home=1`、排序 1/2/3 和对应语言标题/描述；成功日志 `[hireai case home] done` ⑥离线 harness 执行真实 `front-page.php` 案例块：中英 3 篇顺序、单篇补位去重、0 篇默认、摘要 60 字截断、无特色图回退全部通过；迁移 harness 6 篇 × 4 字段写入、二次执行短路通过 ⑦`php -l` 184 个 PHP 文件通过，10 个 helper 完整，禁 CDN / Material Symbols 0 命中；`style.css` 3.14.21→3.14.22 | Codex |

## 20. v3.14.23 变更记录

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-11 | **v3.14.23 7 页中英 Hero 恢复 + 底部 CTA 定稿（待发布、未打 tag）**：①`front-page.php` 与 6 个 `page-*.php` 的 hero 字段 fallback、hero 按钮 markup 恢复为 `13b0fab^` 基线（首页 hero 标题/副标题/双按钮仍走 ACF meta，模板默认值不变）②`functions.php` 的 hero ACF `default_value` 同步恢复，并移除 v3.14.18 误加的 6 页 hero CTA 字段注册；首页保留 `fp_hero_cta_*`③7 页底部 CTA（首页 `fp_cta_*`、关于 `about_cta_*`、员工 `employees_cta_*`（模板经 `lookbook_*` alias 读取）、方案 `final_cta_*`、案例 `ci_consult_*`、FAQ `cta_*`、联系 `contact_cta_*`）模板 fallback、ACF 默认值、迁移值三处统一为定稿文案；所有 CTA 按钮统一过 `hireai_localized_url()`④新增 `hireai_hero_restore_v1()`（`init` 29，option `hireai_hero_restore_v1`）：删除 `hireai_hero_cta_v1` 写入的 12 个物理页 hero meta（中英 key 全删），首页 678/2506 写回原文案并校验，成功日志 `[hireai hero restore] done`⑤新增 `hireai_bottom_cta_v1()`（`init` 30，option `hireai_bottom_cta_v1`）：向 14 个物理页写入底部 CTA 中英双份 meta 并校验，成功日志 `[hireai bottom cta] done` / `fields=N`；失败不写 option、下请求重试⑥`hireai_hero_cta_v1()` 增加 `hireai_hero_restore_v1` 守卫，避免清理后被旧迁移重新覆盖⑦`php -l` 8 个改动 PHP 文件全部通过，10 个 helper 完整，禁 CDN / Material Symbols 0 命中；`style.css` 3.14.22→3.14.23 | Codex |
## 21. v3.14.24 变更记录

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-11 | **v3.14.24 首页案例卡标题一律使用文章原标题（待发布、未打 tag）**：①`front-page.php` 文章案例路径不再读取 `case_home_title_zh/en`，主卡与侧卡统一改为 `get_the_title($case_id)`（Polylang 查询已按 `lang` 过滤，取到的即当前语言文章标题）②`$major_case` / `$side_cases` 的 fallback 默认标题同步为三篇文章原标题：中文「美妆电商｜B2C/D2C独立站视觉设计案例｜全案拆解」「机器人行业｜视觉设计案例｜品牌视觉与 PPT 模板创作」「制造业\|OEM/ODM代工厂品牌升级案例」；英文「Beauty E-commerce \| DTC Visual Design Case \| KV, Homepage and PDP」「Robotics \| Visual Design Case \| Brand Visual & Deck Templates」「Manufacturing \| OEM/ODM Brand Upgrade Case」③`functions.php` 同步 `fp_case_major_title` / `fp_case1_title` ACF `default_value`，并给 `case_home_title_zh/en` 字段加「已弃用：卡片标题沿用文章标题」说明 ④描述逻辑不变：优先 `case_home_desc_{lang}`，为空回退摘要（60 字截断）；标签保持「合作案例 / Partnership Case」；卡片高度、行数与样式零改动 ⑤离线 harness 执行真实 `front-page.php` 案例块：中英文章路径 3 张卡标题 = 文章原标题（故意写入旧 `case_home_title` meta 仍被忽略）、无文章时 3 张 fallback 卡标题 = 文章原标题、标签/描述逻辑全部通过 ⑥`php -l front-page.php functions.php` 通过；`style.css` 3.14.23→3.14.24 | Codex |

## 22. v3.14.25 变更记录

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-11 | **v3.14.25 严格按 tag `v3.14.13` 恢复 7 页 Hero，底部 CTA 保持 v3.14.23 定稿（待发布、未打 tag）**：①7 个模板（`front-page.php` / `page-about.php` / `page-ai-employees.php` / `page-ai-solutions.php` / `page-cases-insights.php` / `page-faq.php` / `page-contact.php`）hero 变量、hero markup、fallback 与 `v3.14.13` 逐段核对；`git diff v3.14.13 -- <7 files>` 的 hero 专有行数为 0，`page-about.php` 的 `^[+-].*hero` 为 0 ②首页 hero 双按钮恢复 `esc_url($hero_cta_1_url)` / `esc_url($hero_cta_2_url)`，去掉 v3.14.18 重复的 `hireai_localized_url()` 包装（`hireai_field()` 对 `_url` 字段已本地化）③`functions.php` 33 条 hero ACF `default_value` 与 `v3.14.13` 逐行 diff 为空，无需改动 ④新增 `hireai_hero_meta_clean_v1()`（`init` 31，option `hireai_hero_meta_clean_v1`）：删除 14 个物理页 212 条 hero meta（含首页 678/2506 的 `fp_hero_*` 中英 key），日志 `[hireai hero meta clean] done` / `deleted=212 skipped=`；失败不写 option、下请求重试；无 hero 迁移 option 时跳过，避免误删手工 hero meta ⑤`hireai_hero_cta_v1()` 与 `hireai_hero_restore_v1()` 均加 clean option 守卫，清理后不再回写 ⑥底部 CTA 完全保留：`hireai_bottom_cta_v1()` 与 7 页底部 CTA 模板/ACF 默认值未回滚 ⑦离线 harness：212 条 hero meta 全删、42 条底部 CTA key 保留、手动 hero meta 不动、二次执行短路、`init` 31 注册与 done 日志均通过 ⑧`php -l` 8 个改动 PHP 文件通过，10 个 helper 完整，禁 CDN / Material Symbols 0 命中；`style.css` 3.14.24→3.14.25 | Codex |

## 23. v3.14.27 变更记录

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-11 | **v3.14.27 AI 数字员工页 Hero 三字段重复 postmeta 同步（待发布、未打 tag）**：①新增 `hireai_employees_hero_meta_sync_v1()`（`init` 32，option `hireai_employees_hero_meta_sync_v1`），仅处理 680 的 `lookbook_hero_title_zh` / `lookbook_hero_subtitle_zh` / `lookbook_hero_note_zh` 与 2513 的 `lookbook_hero_title_en` / `lookbook_hero_subtitle_en` / `lookbook_hero_note_en` 六个 key ②用 `update_post_meta()` 把同一 key 的所有重复行统一更新为目标值，不新增 `add_post_meta`、不删除历史行、不动其它 ACF 字段和模板读取逻辑 ③日志 `[hireai employees hero sync]` + `wp_json_encode($report)`，逐 key 记录 `before_count` / `after_count` / `final_value`；全部通过后才写 option，失败下请求重试 ④本地 stub 验证：旧值在首行 + 新值追加的多行 meta 执行后每行均为目标值，二次执行 `update_post_meta` 调用数为 0，除六个白名单 key 外无任何 postmeta 写入 ⑤`php -l functions.php` 通过；`style.css` 3.14.26→3.14.27 | Codex |

## 24. v3.14.28 变更记录

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-11 | **v3.14.28 AI 数字员工页 Hero 三行最终文案（待发布、未打 tag）**：①新增 `hireai_employees_hero_meta_final_v1()`（`init` 33，option `hireai_employees_hero_meta_final_v1`），仅处理页面 680（zh）与 2513（en）②白名单 12 个 key：`employees_hero_kicker|title|subtitle_{zh,en}` 与 `lookbook_hero_kicker|title|subtitle_{zh,en}`，两套前缀写相同最终值，避免模板任一读取顺序出现差异③目标值：眉题 `认识你的AI智能团队 / Meet your AI teammates`，标题 `AI 交付作业，我们交付作品 / AI Does the Work. We Deliver the craft.`，副标题 `复杂止于幕后 / Complexity Stays Backstage.`④全部用 `update_post_meta()` 统一同 key 的全部重复行，不 `add_post_meta`、不 `delete_post_meta`、不动模板渲染与其它字段⑤日志 `[hireai employees hero final]` + `wp_json_encode($report)`，逐 key 记录 `before_count` / `after_count` / `final_value`；失败不写 option、下请求重试⑥本地 stub 验证：12 个 key 各 3 行旧值执行后全部变为目标值，写入集合恰为这 12 个 key，哨兵 meta 不动，option 置位，二次执行 meta/option 写入均为 0⑦`php -l functions.php` 通过；`style.css` 3.14.27→3.14.28 | Codex |

## 25. v3.14.29 变更记录

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-12 | **v3.14.29 主题性能优化（只改主题代码，不动数据）**：①`functions.php` 新增 `site_image_value()` / `hireai_image_attachment_id()` / `hireai_attachment_id_from_url()` / `hireai_image_tag()` / `hireai_image_field_tag()`；有 attachment ID 时走 `wp_get_attachment_image()` 自动输出 `srcset`、`sizes`、`width`、`height`，无 ID 时保持 URL 回退；非首屏 `loading="lazy" decoding="async"`，Hero `fetchpriority="high"` 且不 lazy ②首页 Hero 新增 `hireai_preload_home_hero_image()`（`wp_head` 优先级 2），仅 `is_front_page()` 且 hero 图存在时输出 `<link rel="preload" as="image" ... imagesrcset ... imagesizes="100vw">` ③`front-page.php` / `page-about.php` / `page-ai-employees.php` / `page-ai-solutions.php` / `page-cases-insights.php` / `template-parts/*` 的图片输出统一到 `hireai_image_tag()`，sizes 按布局：Hero `100vw`、数字人/案例 `50vw`、三列卡 `33vw`；未改任何 ACF 字段值 / post meta / 文案 / 价格 ④logo：新增 `assets/img/logo.svg`（内嵌 960×266 压缩 PNG）与 `assets/img/logo@2x.png`（480×133，约 5.8KB）；`hireai_brand_logo_url()` 统一页头、移动抽屉、页脚，后台自定义 logo 保留，旧 bundled `logo.png` 自动切到 `logo.svg`；三处 `img` 补 `width="480" height="133" decoding="async"`，页头不 lazy、页脚 lazy ⑤非 WooCommerce 页面在 `wp_enqueue_scripts` 优先级 99 `wp_dequeue_*`：`woocommerce-layout` / `woocommerce-smallscreen` / `woocommerce-general` / `wc-add-to-cart` / `wc-cart-fragments` / `woocommerce` / `wc-order-attribution` / `sourcebuster-js` / `js-cookie`；商品、分类、购物车、结账、账户、商店页保留；主题无 mini-cart，`wc-cart-fragments` 可安全移除并在代码注释写明 ⑥`style.css` 3.14.28→3.14.29 ⑦线上尚未生效，需 Sasha 在 WP 后台点更新并 reload `php-fpm-84.service` 后回填「线上实际生效版本」 | Codex |

## 26. v3.14.30 变更记录

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-12 | **v3.14.30 首页 postmeta 去重 + 图片迁移（一次性迁移）**：①`functions.php` 新增 `hireai_perf_meta_migration_v1()`（`init` 34，option `hireai_perf_meta_migration_v1_done`，transient 锁 10 分钟），只处理 post 678 ②去重规则保守：按 meta_key 分组，仅当同 key 多行且值完全相同时保留最小 `meta_id`，其余用 `delete_metadata_by_mid('post', $meta_id)` 逐行删除；值不同的多行原样保留；`_key` 引用行同样只在重复时去重，绝不整组删除 ③删除前把待删行（meta_id / key / value）写入 `wp-content/uploads/hireai-meta-dedupe-20261212.json`，文件已存在则追加时间戳后缀；写失败直接中止 ④删除后 `get_post_meta()` 回读，逐 key 打印 `key: before=N after=1`，任一去重 key 仍多于 1 行则中止且不写 option ⑤6 组图片字段：`fp_hero_image_{zh,en}`→3340、`fp_prod1_image_{zh,en}`→3341、`fp_prod2_image_{zh,en}`→3342、`fp_prod3_image_{zh,en}`→3343、`fp_case2_image_{zh,en}`→3332、`fp_case_major_image_{zh,en}`→3333；只写已存在的 key（`_en` 缺失跳过不新建），写前校验 `wp_get_attachment_url()` 非空且 `get_post_mime_type()` 为 `image/webp`，不满足跳过并 error_log ⑥清 `clean_post_cache(678)`、`wp_cache_delete_group('acf_field_values')`、ACF values store、`acf_flush_value_cache(678)`（存在时）和前台缓存；成功日志 `[hireai v3.14.30] meta migration` 含去重 key 数、删除行数、多样值 key、回读结果、旧值→新值、备份路径 ⑦本地 stub 验证：6 个同值重复 key 各删 1 行、合法多值 key 保留 2 行、缺失 key 不新建、6 组图片按预期更新、二次执行零写入 ⑧`php -l functions.php` 通过；`style.css` 3.14.29→3.14.30 ⑨线上尚未生效，需 Sasha 在后台更新主题并 reload `php-fpm-84.service` 后迁移才执行 | Codex |

## 27. v3.14.31 变更记录

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-23 | **v3.14.31 首页「AI数字员工」区块新增双语能力卡（待发布、未打 tag）**：①`functions.php` 首页字段组新增 11 个非 repeater 双语字段：`fp_cap_card_title` / `fp_cap_card_sub` / `fp_cap_1_title`–`fp_cap_4_desc` / `fp_cap_directions`（共 22 个 `_zh`/`_en` meta；ACF Free 6.8.10 无 repeater）；同步更新 `fp_products_kicker|title|subtitle` ACF 默认值为新定稿文案 ②`front-page.php` 在 `.hireai-fp-products__head` 与 `.hireai-fp-products__grid` 之间插入白色圆角能力卡：`article` → `header` + `h3` 标题 + 副标题 → `ul[role=list]` 2×2 固定四格（每格 `h4` + 说明 + 内联 stroke SVG 图标）→ `footer` 分割线与「专业方向」行；全部文案走 `hireai_field_lang(..., $lang, 默认值, $front_page_id)`；未新增 `h1` ③响应式：桌面 2 列、`≤782px` 单列、内边距 clamp 收缩，320–1440px 实测无横向溢出、四格不重叠 ④新增一次性迁移 `hireai_home_cap_card_migration_v1()`（`init` 35，option `hireai_home_cap_card_v1_done`，option 备份 `hireai_home_cap_card_v1_backup`，10 分钟 transient 锁）：仅装 ACF + Polylang 时执行，用 `page_on_front` + `pll_get_post` 解析中文首页与英文首页并 678/2506 兜底；中文页写 `_zh`、英文页写 `_en` 共 11 个新字段；`fp_products_kicker|title|subtitle` 仅在当前值等于旧默认值时同步新文案，自定义值保留；写前备份旧值 JSON 到 option；失败保留锁冷却重试，成功清 post/ACF/前台缓存并写 `[hireai home cap card] done` ⑤本地 stub 验证：首次写入 27 个 meta（22 个新字段 + 5 个命中旧默认的头部字段），自定义头部值、哨兵 meta 与跨语言 key 不受影响；二次执行 0 写入；失败不写 done option 且锁保留 10 分钟；缺 ACF/Polylang 安全跳过 ⑥Chromium/Playwright 中英双语渲染：文案逐字命中，四格 4 个内联 SVG，无 Material Symbols/CDN；782px 单列、783px 2 列；`php -l` 改动文件通过，`^function` 224→225 无删除；`style.css` 3.14.30→3.14.31 ⑦product-design 审计：桌面/移动/断点截图已核对，视觉层级、留白、边框、图标、双语文案与响应式未见阻断问题；仅截图无法验证屏幕阅读器实际朗读 | Codex |

## 28. v3.14.32 变更记录

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-24 | **v3.14.32 首页三个区块导语排版加宽（中英同步，待发布、未打 tag）**：①`front-page.php` 仅调宽度：`.hireai-fp-products__head-text` / `.hireai-fp-solutions__head-text` / `.hireai-fp-cases__head-text` 统一 `max-width:900px`，三个 `__sub` 同步 `max-width:900px`（原 products/solutions sub 为 560px，solutions/cases head 为 640px）；既有 `≤767px` 块补三组 head-text `width:100%;min-width:0;max-width:100%` 与 sub `width:100%;max-width:100%`，不改文案/ACF/HTML/class ②Playwright（Chromium 1208，线上页面注入本地 `front-page.php` 内联 CSS；zh `/zh/` 与 en `/en/` × 1440/1024/768/390/320）：改前 `__sub` 宽（products/solutions/cases）1440/1024 = 560/560/640px、768 = 560/560/640px、390 = 350/350/350px、320 = 280/280/280px；改后 1440/1024 = 900/900/900px、768 = 691.2/691.2/691.2px、390 = 350/350/350px、320 = 280/280/280px，三组 head-text 与 sub 同宽且左缘一致 ③行数改前→改后：zh 1440/1024 = 3/3/2→2/2/1，768 = 3/3/2→3/2/2，390 = 5/4/3→5/4/3，320 = 6/6/4→6/6/4；en 1440/1024 = 6/3/3→4/2/2，768 = 6/3/3→5/3/2，390 = 9/5/5→9/5/5，320 = 11/6/5→11/6/5；中英同视口几何一致，行数差异仅来自语言文本 ④全视口 `document.documentElement.scrollWidth === innerWidth`（1440/1024/768/390/320 均无横向溢出），320px 无异常换行 ⑤成品截图与 head 裁图见 `/tmp/hireai-intro-width-v31432/`，原始数据见 `metrics-before-live.json` / `metrics-after-local.json` ⑥`php -l front-page.php`、`git diff --check` 通过；`style.css` 3.14.31→3.14.32；不 push/tag/release，待 Echo 发布 | Codex |

## 29. v3.14.33 变更记录

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-24 | **v3.14.33 首页数字员工改 5 人合影 + 案例区新增 3 张洞察卡（中英同步，待发布、未打 tag）**：①`functions.php` 在 `group_front_page_v375` 新增 `fp_products_group_image`（`image`，`return_format=array`，默认附件 755），旧 `fp_prod1/2/3_*` 字段和数据保持不动；新增 `hireai_home_group_image_migration_v1()`（`init` 36，option `hireai_home_group_image_v1_done`，10 分钟 transient 锁），按 `page_on_front` + `pll_get_post` 解析中英首页并 678/2506 兜底，仅空值写入 755，日志 `[hireai home group image]` ②`front-page.php` 删除 3 张 `.hireai-fp-product` 渲染，改为单张 `.hireai-fp-products__group` 整图链接（目标与「探索更多」一致），`hireai_image_tag()` 输出 `srcset/sizes`、本地化真实 alt、`loading=lazy`/`decoding=async`，16:9、`object-fit:cover`、20px 圆角，回退 755→1030 ③⑤区保留原 1 大 2 小案例，主案例查询限定当前语言案例分类（zh 156 / en 165）且显式排除洞察分类（45/171）；`.hireai-fp-cases__grid` 后、CTA 前新增 `.hireai-fp-insights` 3 列洞察排，洞察查询限定 zh 45 / en 171 并按 `case_home_order` 升序取 3；0 篇勾选回退当前语言最新 3 篇已发布洞察，1–2 篇勾选用洞察页同款静态占位补齐到 3 张，占位为第三张 Strategy / 新白手套并链接洞察分类页；封面优先 `insight_cover_image` → 特色图，标签/摘要/阅读时长/链接沿用文章字段逻辑；4:5 封面，PC 3 列、≤767px 单列 max 420px ④`group_case_home_fields` 标题/说明改为「文章 — 首页展示（案例 / 洞察）」及按分类自动分配说明，key/name 保持 `case_on_home` / `case_home_order` 不变 ⑤QA：`php -l front-page.php functions.php`、`git diff --check`、无删函数、无被墙 CDN/Material Symbols 通过；ACF 结构核对 12 项通过（当前无已登录后台会话，未做编辑页肉眼截图）；路由 harness 14 场景通过（zh/en、0/1/2/3 篇洞察、仅案例、案例排序、跨分类隔离）；迁移 harness 6 场景通过（首写/自定义保留/失败冷却/缺页/en 首页/无 Polylang）；Playwright Chromium 10 组（zh/en × 1440/1024/768/390/320）全部通过：无旧三卡、合影 16:9、图链=CTA、案例仍 1 大 2 小、洞察 3 张且 4:5 比例 1.25、无横向溢出；截图 `/tmp/hireai-home-group-insights-v31433/` ⑥`style.css` 3.14.31→3.14.33（含 v3.14.32）；未 push/tag/release，待 Echo 发布 | Codex |

## 30. v3.14.34 变更记录

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-24 | **v3.14.34 英文首页 Hero 主标题字号收敛（仓库改动 + 增量补丁，未 push/tag/release）**：①`front-page.php` 内联 CSS 新增 `html[lang^="en"] .hireai-fp-hero__title{font-size:clamp(34px,4.55vw,49px);line-height:1.15;letter-spacing:-.03em;text-wrap:balance;}`，`@media(max-width:767px)` 新增 `html[lang^="en"] .hireai-fp-hero__title{font-size:clamp(32px,8vw,40px);letter-spacing:-.02em;}`；未改 `.hireai-fp-hero__inner` 宽度/padding、H2/正文/副标题/按钮或中文 Hero（zh 42px 不变）。字距取 `-0.03em`：Playwright 实测 1440 标题内容宽 776px（1600+ 为 760px），49px 配 `-0.015em` 时两行自然宽 779.48/783.28px → 折 3 行 169.03px，达不到 2 行/约 113px；`-0.03em` 时 763.81/766.14px 在 1440/1600/1920/2560 均稳定 2 行 112.69px（craft floor 建议 -0.02～-0.03em）；移动端 `-0.02em` 保持原 390 断行节奏（否则 `-0.015em` 会让首句多折一行）②删除英文 Hero 第三行 Productivity：`front-page.php` 的 `$hero_accent_secondary` fallback 由 `$is_en ? 'Productivity' : ''` 改为 `''`（中英都空），`functions.php` 的 ACF 字段 `fp_hero_accent_secondary` en 默认值 `'Productivity'` → `''`（zh 默认、数据库 meta、迁移均不动）；模板 `if ('' !== $hero_accent_secondary)` 已在空值时不输出 span；其它 Productivity（CTA `fp_cta_title`、`contact_cta_kicker`、兼容字段 `fp_hero_accent` 等）未改 ③Playwright（Chromium 1208，线上页面注入本地 `front-page.php` 内联 CSS，EN 按模板逻辑移除第三 span；记录 `.hireai-fp-hero__title` computed / 每个 `.hireai-fp-hero__title-line` Range 行数 / `.hireai-fp-products__title` H2）：EN 改前→改后 — 1440：72px / lh 80.64 / 5 行（3+2+1）/ h 483.75 / H2 48 / 比值 1.50 → 49px / lh 56.35 / **2 行（1+1）/ h 112.69** / H2 48 / **比值 1.0208**；1024：61.44 / 5 行 / h 343.98 / 比值 1.3333 → 46.592 / lh 53.5808 / 2 行（1+1）/ h 107.16 / H2 46.08 / 比值 1.0111；768：46.08 / 5 行 / h 257.97 → 34.944 / lh 40.1856 / 2 行（1+1）/ h 80.34 / H2 34.56 / 比值 1.0111；390：32 / 5 行 / h 179.14 → 32 / lh 36.8 / 4 行（2+2）/ h 147.19 / H2 32 / 比值 1.0；320：32 / 6 行 / h 214.97 → 32 / 5 行（3+2）/ h 183.98 / H2 32 / 比值 1.0；宽屏补充 1600/1920/2560 均 49px、2 行（1+1）、h 112.69。ZH 改前=改后：1440 42px / lh 50.4 / 2 行（1+1）/ h 100.78 / H2 38 / 比值 1.1053；1024 35.84 / 2 行；768/390/320 均 28px / 2 行（站点既有 zh h1 规则）④全部目标视口（en/zh × 1440/1024/768/390/320）`document.documentElement.scrollWidth <= innerWidth` 为 true，无横向滚动；EN 1440 Hero 仅 2 行且无 Productivity ⑤`php -l front-page.php`、`php -l functions.php`、`git diff --check` 通过；`impeccable detect --json --scope type front-page.php` 仅报既有 `overused-font`（Inter，front-page.php:798，现行 VI 正文字体、与本次无关，按规范保留并说明）⑥改前后截图与原始数据见 `/tmp/hireai-en-hero-type-v31434/`（`before|after-en-1440.png`、`-1024.png`、`-390.png`、`zh-1440.png` 为 Hero 区块整块截图，完整视口图在 `viewport/`；`metrics-before.json` / `metrics-after.json` / `metrics-wide.json`）⑦`style.css` 3.14.33→3.14.34；当前沙箱 `.git` 只读导致 commit 未生成，已导出增量补丁 `/tmp/hireai-en-hero-type-v31434/v3.14.34.patch`；不 push/tag/release | Codex |

## 31. v3.14.35 变更记录

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-25 | **v3.14.35 首页能力卡收尾（待发布、未 push/tag/release）**：①`front-page.php` products 区块重排为「区块标题/导语 → 5 人合影 `.hireai-fp-products__group` → 能力卡 `.hireai-fp-cap-card` → 探索更多 `.hireai-fp-products__cta`」；合影 URL 为空时能力卡仍在 CTA 前 ②内联 CSS 紧凑化：桌面 padding 34px、标题 `clamp(22px,1.9vw,28px)`、头部下距 `clamp(14px,1.5vw,20px)`；`≥1024px` 四列 `repeat(4,minmax(0,1fr))`，基础/≤1023 两列 2×2，`≤782px` 每个 item 纵向（图标上、文字下）、描述 ≥14px、条目标题 ≥14.5px；合影下距 `clamp(20px,3vw,32px)`、能力卡下距 `clamp(24px,3vw,40px)` ③Playwright 在线上 `/zh/`、`/en/` 注入本次本地 CSS 与最终 DOM 顺序后实测（线上当前仍 v3.14.34）：1440=4 列、1024=4 列、768/390/320=2 列；DOM `headTop < groupTop < cardTop < ctaTop` 全 true，移除合影后能力卡仍在 CTA 前；高度改前→改后 — zh 1440 **495.55 → 277.13px**、en 1440 **548.33 → 322.13px**（目标 ≤340px）、zh 390 **698.55 → 404.58px**、en 390 **834.22 → 572.59px**（目标 ≤580px）；zh/en 320 为 463.28/686.45px，五视口中英均 `document.documentElement.scrollWidth <= innerWidth`、文字与卡片无溢出、`≤782px` item 全部纵向 ④截图 `/tmp/hireai-home-capcard-compact-v31435b-after/`（zh/en × 1440/390 为隐藏 sticky 导航后的区块图 + `reference-header-zh-1440.png` 正常页首参考）；原始指标 `metrics-after.json` ⑤`php -l front-page.php`、`git diff --check`、`^function` 无减少通过 ⑥`style.css` 3.14.34→3.14.35；当前沙箱 `.git` 只读，`git commit` 无法写入 index/ref，改动保留在工作区并导出增量补丁 `/tmp/hireai-home-capcard-compact-v31435b-after/v3.14.35.patch`；不 push/tag/release | Codex |

## 32. v3.14.36 变更记录

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-29 | **v3.14.36 AI 数字员工页 Hero 保存失效修复 + EN 文案（待发布）**：①根因确认：v3.14.27 `hireai_employees_hero_meta_sync_v1()` 与 v3.14.28 `hireai_employees_hero_meta_final_v1()` 将 `update_post_meta()` 返回 `false` 当失败；当字段已是目标值（单行同值短路或多行同值 0 行变更），`$errors` 非空、done option 不写，导致每次 `init` 覆盖 Hero，后台保存后立即回弹 ②两个迁移均加 10 分钟 transient 锁，改为先比较所有现有行，仅在值有差异时更新，再回读逐行验证；验证通过才写 option/清锁，失败保留锁冷却重试 ③EN 最终文案写入 `employees_hero_title_en` / `lookbook_hero_title_en` = `AI Does the Work, We Deliver the craft`，`employees_hero_subtitle_en` / `lookbook_hero_subtitle_en` = `Complexity Stays Backstage`；kicker、中文 680 与其它字段不改 ④新增一次性去重 `hireai_employees_hero_meta_dedupe_v31436()`（`init` 37，option + 10 分钟锁）：只处理 680/2513 的同值重复行，保留最小 `meta_id`，删除前写 option 备份，不同值行不动；处理后清 post/ACF/前台缓存 ⑤`php -l functions.php`、`git diff --check`、线上 Meta 快照本地 stub 全部通过：2513 395→387 行、680 284→277 行，二次请求 0 更新/0 删除，模拟 ACF 保存后不再回弹，失败路径不写 option 并保留锁，异值重复行保留 ⑥`style.css` 3.14.35→3.14.36；待发布 v3.14.36 并由 Sasha 在 WP 后台更新主题后完成线上复测 | Codex |

## 33. v3.14.37（2026-12-30）首页速度优化 A+C 变更记录

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-30 | **首页速度优化 A（主题代码）+ C（重图片重压缩，未发版、未打 tag）**：依据 `网站运维/首页速度检查-20261230.md`。A：①`style.css` 删除 `NotoSerifSC-Regular/Bold` 两个 `@font-face`，保留 `NotoSerifSC-Variable`（200–900），@font-face 6 个；新增 `html[lang^="en"]` 字体变量覆盖，英文页不再引用 Noto Sans/Serif SC，语言按钮“中”字走系统 CJK fallback ②`front-page.php` 内联 CSS `--f-*` 继承 `--font-*`；删除确认零引用的 `.hireai-fp__section` / `.hireai-fp-products__grid` / `.hireai-fp-product*`；解决方案图 DTO 传 `attachment_id`（`size=large`），洞察图从 ACF/特色图取 `attachment_id`，6 张图补齐 `srcset`/`sizes`/`width`/`height` ③`functions.php` 仅在首页移除旧 `assets/css/front-page.css` enqueue；`hireaipeople-main` 加 `strategy=defer`；商品 DTO 增补 `image_id`；`hireai_attachment_id_from_url()` 支持剥离 `-WxH` 尺寸后缀与 query 反查。自检：`php -l functions.php`、`php -l front-page.php`、`git diff --check`、禁用 CDN/字体 grep 全通过；Playwright 本地路由实测 EN `/en/home-2/` 仅加载 Inter + Playfair（不加载 Noto Sans SC），ZH `/zh/home/` 加载 NotoSerifSC-Variable + NotoSansSC（不再加载 NotoSerifSC-Regular/Bold），英文语言按钮“中”字显示正常。C：10 张首页重图片 q80/method=6 重编码，1,192,402 B → 629,680 B（-47.2%），尺寸不变，PSNR 36.29–42.04 dB / SSIM 0.9608–0.9863，产出在 `/tmp/pin-ai-图片优化-20261230/` 并镜像到仓库 `docs/图片优化-20261230/`；未上传线上/未改库/未改页面引用。`style.css` 保持 3.14.36 未 bump，建议 Echo 发布时定为 v3.14.37；上线后需 Sasha 更新主题并 `sudo systemctl reload php-fpm-84.service` | Codex |

## 34. 全站速度优化（2026-12-30，未发版、未 bump；建议 Echo 发布时定为 v3.14.38）

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-30 | **全站关键页速度体检 + 模板级同类优化（未发版、未打 tag、未 bump）**：①实测 16 页中英（首页/案例洞察列表/案例详情/洞察详情/数字员工/关于/方案/联系）+ 中英 FAQ；`curl` 每页 3 次 TTFB 普遍 1.5–2.9s（中位数 1.52–2.30s），响应头无任何页面缓存标记，`/wp-json/wp/v2/pages/684` 也 1.41s → 确认为服务端动态 HTML/无页面缓存问题，需 Tech/Sasha 做全页缓存/对象缓存/OPcache/PHP-FPM/DB 优化，主题代码无法修 TTFB ②`functions.php`：`hireai_attachment_id_from_url()` 支持 HTML 实体 + `webpc-passthru.php?src=` 内层 URL 反查；新增 `hireai_enhance_content_image_tag()` 挂 `wp_content_img_tag`（仅 singular post，只补缺失 `width`/`height`/`srcset`/`sizes`）；咨询 QR 改走 `hireai_image_tag()`；consult/site-rescue 脚本加 defer；非 WC 页 dequeue `woocommerce-inline` / `partial-payment-blocks-integration-css`；`init` 移除 wp-emoji 检测脚本/样式 ③`page-contact.php` / `page-faq.php` / `page-employee-detail.php` / `single.php` 员工分支裸 `<img>` 改走 `hireai_image_tag()` ④`style.css` 新增英文正文标题规则，阻止 `en-insight` 因内联 Noto Serif SC 下载 345 KB 中文字体 ⑤Playwright 注入对比：CSS 6→5、外部 JS 2→1、内联 JS 约 -3.4 KB/页、内联 CSS -451 B/页；`en-insight` 字体 689.4→382.1 KB；`zh-insight`/`en-insight` 缺 `srcset`/宽高 9→0，桌面图片 2,583.7→1,472.7 KB（-43.0%）、移动 966.7 KB（-62.6%）；`zh-contact` 移动 73.8→7.4 KB、`en-contact` 1,143.3→223.2 KB、`zh-faq` 209.4→28.3 KB；15 页 `scrollHeight` 不变，`en-insight` +1px（标题字体切换为 Playfair，仍衬线）⑥`php -l` 5 文件通过、`git diff --check`、10 helper 完整、禁用 CDN/图标 grep 0 命中、stub 18 项全通过 ⑦`style.css` 保持 `Version: 3.14.37` 未 bump；报告 `/tmp/全站页面优化-20261230.md`；沙箱 `.git` 只读（`git add` 报 `index.lock: Read-only file system`），未 commit/push，改动保留工作区并导出补丁 `/tmp/全站页面优化-20261230.patch` | Codex |

## 35. 商城分类筛选条改版（2026-12-31，A 方案；未发版、未 bump）

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-31 | **商城列表页分类筛选条 A 方案（仅 `page-ai-solutions.php`；未 bump `style.css`、未打 tag、未写库）**：①顶部替换为 4 个直角书签：`全部 / 专业服务 / 即用方案 / 定制方案`；默认 `全部` 选中，`专业服务` 与 `即用方案` 为下拉，`定制方案` 直接选中/跳转 ②菜单保持 `?solution_tag=slug` 服务端筛选与分页：专业服务 5 项、即用方案 2 项；保留既有商品字段、商品卡、页面文案与筛选以外模板输出 ③A 方案样式：未选中 `#FFFDF8→#F4E7CE` / `#AF8431` / `#725415`，选中与展开 `108deg #765418→#9B6F20→#DFB55F` 反白；下拉白底、`#D9CDB7` 描边、顶部 2px `#A97E2A`、行间 `#ECE6DB`；桌面 59/66px、移动 52/57px，继续使用站内 Inter/Noto 字体栈，不新增字体 ④JS 交互：点击开合、互斥关闭、外部点击、Esc 回焦、方向键/Home/End、Tab 关闭、移动端滚动/缩放重定位；英文 ≤899px 用短标签并通过 `aria-label` 保留完整名称 ⑤异常状态：`?solution_tag=all` 与未知 slug 归一化为「全部」，无分类/无商品继续走现有 `.sols-empty`，不白屏 ⑥验证：`php -l page-ai-solutions.php`、`git diff --check`、禁用 CDN/字体 grep 通过；Playwright 桌面 1440、英文平板 768、中文/英文移动端 390 全通过，无横向滚动；字体 computed 与线上一致（筛选 14px/600，卡片与 H1 未变）；本地截图 `/tmp/商城分类筛选条截图-20261231/`，摘要 `/tmp/商城分类筛选条实现-20261231.md` ⑦本地 `.git` 只读，无法直接 add；已通过临时克隆提交并推送 `main`，未 bump/tag；改动保留工作区并导出补丁 `/tmp/商城分类筛选条实现-20261231.patch` | Codex |

## 36. 底部 CTA 视觉一致性（2026-12-31；未发版、未 bump；建议 Echo 发布时定为 v3.14.39）

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-31 | **全站底部 CTA 中英一致化（仅改 `style.css`；未 bump/tag/写库/改文案）**：①覆盖 9 个 CTA scope：`.hireai-fp-cta`（首页）、`.sols-cta`（方案/商城）、`.lb-cta`（数字员工 + FAQ）、`.hireai-about-cta`、`.hireai-c-cta`（联系）、`.consult`（案例洞察）、`.emp-prime__cta`（员工详情）、`.sr-cta`（site-rescue）、`.cta-band`（共享 partial） ②统一 VI 金色：浅底文字/描边 `#775A19`，深底点缀/描边 `#E9C176`；移除 `#D4AF37` / `#735C00` / `#fed488` 等非 VI 金；浅底装饰径向/渐变改用 `rgba(119,90,25,…)`，深底 glow 统一 `rgba(233,193,118,…)` + `rgba(119,90,25,…)` ③按钮统一药丸（999px / 52px）：深底主按钮 `#775A19` + `#E9C176` 描边白字、副按钮亮金描边白字；浅底按浅底参考稿统一墨黑主按钮 + `#775A19` 描边副按钮；hover 用 VI 深金/亮金提亮 ④字体统一：kicker 12px/600/.16em；标题 serif 600 normal（zh 40 / en 48px，移动 zh 28 / en 32px），去掉 employees/FAQ 意外 italic 与渐变字；副标题 18px（移动 16px）；按钮 14px（移动 13px）/600/.1em；移动端按钮全宽、操作行 max-width 420px 居中 ⑤验证：Playwright 1440 + 390 覆盖中英 7 组线上页面（首页/方案/员工/案例/关于/FAQ/联系）和员工详情、site-rescue 本地模板 harness；全部文本逐字段比对无变化、无横向滚动、无 italic；报告 `/tmp/CTA一致性检查-20261231.md`，截图 `/tmp/CTA一致性检查-20261231/{before,after}/{desktop,mobile}/` | Codex |

## 37. 商城分类标签卡高度缩短 20%（2026-12-31；未发版、未 bump；建议 Echo 发布时定为 v3.14.40）

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-31 | **商城分类书签筛选条高度整体缩短约 20%（仅 `page-ai-solutions.php` 内联 CSS；未 bump/tag/写库/改 ACF）**：①桌面：容器/单项 `66→53px`，未选中 `59→47px`，选中/展开 `66→53px`，`is-menu-open` 回落 `59→47px`；`padding-top` 未选 `4→3px`、选中 `8→6px`；`clip-path` 切角 `9→7px`；`::after` 短线 `inset 15px/10px→12px/8px`（宽 26px 不变）②移动（≤720px）：容器/单项 `57→46px`，未选中 `52→42px`，选中/展开 `57→46px`，`is-menu-open` `52→42px`；`padding-top` 未选 `3→2px`、选中 `6→5px`；切角 `7→6px`；短线 `10px/8px→8px/6px` ③颜色/渐变/描边/字体字号/文案/链接/下拉项/选中逻辑/商品卡均未变 ④Playwright 1440+390 中英实测：容器 66→53（-19.7%）、标签 59→47（-20.3%）、移动 57→46 / 52→42（约 -19.3% / -19.2%）；四个标签底边对齐、无横向滚动、无文字截断；下拉菜单桌面间距 0 / 移动 0.3px 仍紧贴标签底部且视口内 ⑤`php -l page-ai-solutions.php`、`git diff --check` 通过；摘要 `/tmp/商城分类标签卡高度-20261231.md`，截图 `/tmp/商城分类标签卡高度-20261231/` | Codex |

## 38. 全站文字字体与颜色审计（2026-12-31；未发版、未 bump；建议 Echo 发 v3.14.40）

| 日期 | 变更 | 执行者 |
| --- | --- | --- |
| 2026-12-31 | **全站字体/颜色审计（去非 VI 黄色 + 字体 token 统一；未 bump/tag/写库）**：①非 VI 黄色清理：26 处 `#fed488` 标题/按钮渐变字改纯色 `#775A19` 并移除 `background-clip:text` / `text-fill-color:transparent`；`#d4af37` `#e9c349` `#735c00` `#5c4a00` `#8d6a1d` `#a6842d` `#785a1a` `#5c4613` `#ffdea5` `#f4dba8` `#b58a2b` `#554300` 及 `rgba(212,175,55,…)` / `rgba(233,195,73,…)` 统一 VI 金（浅底 `#775A19` / 深底 `#E9C176` / 阴影 `rgba(119,90,25,…)`）；CSS token `--primary` / `--primary-container` / `--on-primary-container` / `--inverse-primary` / `--gold-leaf` / `--gold-pale` / `--gold-accent` 对齐 VI ②字体：清除 `'Montserrat'` fallback，标题统一 `var(--font-serif)`、正文/标签 `var(--font-body)` / `var(--font-label)`，两个站内插件内联字体改主题 token；移除标题/标签/员工详情等意外 italic，保留语义 `<em>`、About 引用块、英文首页 Hero 副标题 italic（既定设计）③例外：`page-ai-solutions.php` `sols-bookmark-*` 商城筛选条 A 方案色板保留；`#4d4635` 等暖灰中性 token 不动 ④验证：改动 PHP 全部 `php -l` 通过、`git diff --check` 通过；旧黄色/旧金/`background-clip:text`/`Montserrat` grep 均 0；Playwright 中英各 7 页（首页/方案/员工/案例/关于/FAQ/联系）×1440+390 共 28 张截图，横向溢出 0 / 非 VI 黄色文字 0 / 渐变字 0 / 旧金色背景 0；字体 loaded ⑤提交：`64364c0`（颜色）、`fb34935`（字体/斜体）、`3e9470b`（补漏 `#554300`）；报告 `/tmp/字体颜色一致性检查-20261231.md`，截图 `/tmp/字体颜色一致性检查-20261231/`；`style.css` 未 bump，待 Echo 发版后 reload `php-fpm-84.service` | Codex |
