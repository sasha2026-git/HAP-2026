# 可维护性验收 — HireAIPeople v3.14.1

日期：2026-12-08
站点：聘AI（hireaipeople.com）
范围：FAQ 数据从 ACF Repeater → 文章（posts）+ FAQ 分组 taxonomy；咨询按钮默认可见

## 后台可见性

- **FAQ 内容已改为文章**：`post_type=post` + taxonomy `faq_group`（`functions.php` 注册，`show_ui=true`）。文章列表可见、可按分组筛选、可批量操作。
- **不再依赖 ACF Repeater**：站上 ACF 为免费版 6.8.10，不渲染 `repeater`。新渲染路径（`page-faq.php`）读取文章与 `faq_group`，不读 repeater；repeater 仅保留为只读兜底，不影响编辑。
- **咨询通道配置**：`咨询通道` 选项页，字段为 text / image / url / true_false，均为免费版支持类型。
- **迁移入口**：主题更新后 `init` 自动执行一次（`lib/faq-migrate.php`），幂等，无需服务器操作。

## 内容可编辑性

- FAQ 增删改：`文章 → 新建/编辑`，标题=问题、正文=答案，右侧勾 `FAQ 分组`，`排序` 决定顺序。
- FAQ 分组增删：`文章 → FAQ 分组`，可新增组、改名称；侧边栏顺序由组排序值决定。
- 咨询通道：微信二维码图 / 微信客服链接 / WhatsApp 号码 / 表单地址，后台可改；表单地址默认 `/contact/`，无需配置即显示按钮；`consult_enabled` 可整体关闭。
- 站点文案、图片沿用既有 ACF 文本/图片字段（免费版支持）。
- 已知限制：本版**未包含**「首页 FAQ 第 6 条」与「论文式编号」—— 属下一版（3.14.2），不影响本版可维护性判断。

## 更新与回滚

- 更新：WP 后台 → 外观 → 主题 → 检查更新（PUC 从 GitHub Release 拉取），已接入 `enableReleaseAssets`。
- 回滚：Release 历史保留全部 tag，可安装上一版本 ZIP；迁移前原 repeater 值备份在 option `hireai_faq_posts_backup_v1`，可恢复。
- 迁移幂等：重复触发不会产生重复文章（`_hireai_faq_key` 唯一键）。

MAINTAINABILITY: PASS
