# 聘AI 首页重图片重压缩清单（2026-12-30）

> 说明：沙箱对 `/root/.openclaw/workspace-personal/echo/projects/pin-ai/网站运维/` 为只读，因此本次实际产出写到 `/tmp/pin-ai-图片优化-20261230/`；完整副本同时保存在仓库 `docs/图片优化-20261230/`（`MANIFEST.md`、`optimized/` 10 张 WebP、`metrics.json`、2 张对比图）。未上传到线上 WordPress、未改数据库、未改页面引用。

## 编码与验收参数

- 编码：Pillow / libwebp，`quality=80`，`method=6`；所有输出保持原像素尺寸不变，未覆盖原文件。
- 下载：按线上实际浏览器 URL 下载；3 张 passthru 图片线上返回 `image/webp`，体积按实际响应计，源文件为对应 PNG。
- 抽样：已生成 `qa-compare-en-hero-1to1.png` 与 `qa-compare-agriculture-1to1.png` 做 1:1 对比，肉眼未见明显损失。
- 指标：PSNR / SSIM 基于解码后的原文件与重编码文件计算，仅作相对质量参考。
- 合计：原图 1,192,402 B → 629,680 B，节省 562,722 B（47.2%）。
- 文件位置：`/tmp/pin-ai-图片优化-20261230/`（含 `originals/` 原件）与仓库 `docs/图片优化-20261230/`（优化产物与检验材料）。

## 汇总表

| # | 新文件名 | 原体积 | 新体积 | 节省 | 像素尺寸 | PSNR / SSIM | 使用位置 |
| ---: | --- | ---: | ---: | ---: | --- | --- | --- |
| 1 | `en-hero-1028-1536x864-q80.webp` | 308,444 B | 109,706 B | -198,738 B (64.4%) | 1536×864 | 38.64 dB / 0.9654 | 英文首页 Hero（LCP，`/en/home-2/`） |
| 2 | `insight-agriculture-771x1024-q80.webp` | 285,006 B | 123,788 B | -161,218 B (56.6%) | 771×1024 | 36.29 dB / 0.9608 | 中/英首页「洞察」第 2 张（农业品牌） |
| 3 | `insight-ai-readable-600x750-q80.webp` | 86,738 B | 29,856 B | -56,882 B (65.6%) | 600×750 | 39.38 dB / 0.9646 | 中/英首页「洞察」第 1 张（AI 可读网站）的 600w 响应图 |
| 4 | `case-cosmetics-line-600x336-q80.webp` | 66,674 B | 29,242 B | -37,432 B (56.1%) | 600×336 | 36.71 dB / 0.9701 | 中文首页「案例」侧卡 2（制造业 OEM/ODM）的 600w 响应图 |
| 5 | `home-team-group-1536x864-q80.webp` | 140,250 B | 100,938 B | -39,312 B (28.0%) | 1536×864 | 40.04 dB / 0.977 | 中/英首页「AI 数字员工」区 5 人合影 |
| 6 | `insight-unilever-771x1024-q80.webp` | 113,588 B | 86,464 B | -27,124 B (23.9%) | 771×1024 | 38.85 dB / 0.9739 | 中/英首页「洞察」第 3 张（联合利华 AI 营销） |
| 7 | `solution-b2b-1024x574-q80.webp` | 70,684 B | 56,014 B | -14,670 B (20.8%) | 1024×574 | 39.97 dB / 0.9863 | 中/英首页「AI 解决方案」第 1 张（企业官网定制） |
| 8 | `solution-copywriting-1024x574-q80.webp` | 47,102 B | 37,204 B | -9,898 B (21.0%) | 1024×574 | 41.87 dB / 0.9839 | 中/英首页「AI 解决方案」第 4 张（文案创作） |
| 9 | `solution-marketing-1024x574-q80.webp` | 37,926 B | 28,958 B | -8,968 B (23.6%) | 1024×574 | 42.04 dB / 0.9845 | 中/英首页「AI 解决方案」第 3 张（品牌营销整合） |
| 10 | `case-manufacturing-600x336-q80.webp` | 35,990 B | 27,510 B | -8,480 B (23.6%) | 600×336 | 37.85 dB / 0.9788 | 英文首页「案例」侧卡 2（制造业 OEM/ODM）的 600w 响应图 |

## 逐张明细

### 1. `en-hero-1028-1536x864-q80.webp`

- **原 URL**：https://hireaipeople.com/wp-content/uploads/2026/10/%E9%A6%96%E5%9B%BEHero1028_%E5%89%AF%E6%9C%AC.webp
- **原文件名**：`首图Hero1028_副本.webp`
- **线上实际响应**：`image/webp`
- **原体积**：308,444 B（301.2 KB）
- **新文件名**：`en-hero-1028-1536x864-q80.webp`
- **新体积**：109,706 B（107.1 KB）
- **节省**：198,738 B（64.4%）
- **像素尺寸**：1536×864（尺寸不变）
- **用在哪**：英文首页 Hero（LCP，`/en/home-2/`）
- **画质抽检**：PSNR 38.64 dB，SSIM 0.9654；重编码未变大（`larger_than_original=false`）
- **替换建议**：替换英文首页 Hero 图片字段（`fp_hero_image_en` / 对应 Hero ACF 字段）；不要改中文首页 `hero-home-2026.webp`。上传后在 WP 中确认附件 ID 已更新或替换原附件。

### 2. `insight-agriculture-771x1024-q80.webp`

- **原 URL**：https://hireaipeople.com/wp-content/webpc-passthru.php?src=https://hireaipeople.com/wp-content/uploads/2026/12/ai2023_wi_A_professional_mood_board_cover_for_agricultural_prod_cd3c6edf-b4e6-44fa-bdc4-ec82dadb205a-771x1024.png&nocache=1
- **原文件名**：`ai2023_wi_A_professional_mood_board_cover_for_agricultural_prod_cd3c6edf-b4e6-44fa-bdc4-ec82dadb205a-771x1024.png`（源 PNG；线上经 `webpc-passthru.php` 返回 WebP）
- **线上实际响应**：`image/webp`
- **原体积**：285,006 B（278.3 KB）
- **新文件名**：`insight-agriculture-771x1024-q80.webp`
- **新体积**：123,788 B（120.9 KB）
- **节省**：161,218 B（56.6%）
- **像素尺寸**：771×1024（尺寸不变）
- **用在哪**：中/英首页「洞察」第 2 张（农业品牌）
- **画质抽检**：PSNR 36.29 dB，SSIM 0.9608；重编码未变大（`larger_than_original=false`）
- **替换建议**：上传为媒体库新文件，替换农业品牌洞察文章的 `insight_cover_image` 或特色图。该图目前经 `webpc-passthru.php` 返回 WebP；替换成静态 WebP 后可直接命中浏览器缓存。

### 3. `insight-ai-readable-600x750-q80.webp`

- **原 URL**：https://hireaipeople.com/wp-content/webpc-passthru.php?src=https://hireaipeople.com/wp-content/uploads/2026/12/ai-readable-cover-4x5-20261227-600x750.png&nocache=1
- **原文件名**：`ai-readable-cover-4x5-20261227-600x750.png`（源 PNG；线上经 `webpc-passthru.php` 返回 WebP）
- **线上实际响应**：`image/webp`
- **原体积**：86,738 B（84.7 KB）
- **新文件名**：`insight-ai-readable-600x750-q80.webp`
- **新体积**：29,856 B（29.2 KB）
- **节省**：56,882 B（65.6%）
- **像素尺寸**：600×750（尺寸不变）
- **用在哪**：中/英首页「洞察」第 1 张（AI 可读网站）的 600w 响应图
- **画质抽检**：PSNR 39.38 dB，SSIM 0.9646；重编码未变大（`larger_than_original=false`）
- **替换建议**：上传为媒体库新文件，替换 AI 可读网站洞察文章的 `insight_cover_image` 或特色图；该文件对应 600×750 srcset 候选。

### 4. `case-cosmetics-line-600x336-q80.webp`

- **原 URL**：https://hireaipeople.com/wp-content/webpc-passthru.php?src=https://hireaipeople.com/wp-content/uploads/2026/11/ai2023_wi_an_empty_cosmetics_filling_line_at_dawn_stainless_ste_0455a5f3-f7f3-48fd-a884-5ddca998ad51-600x336.png&nocache=1
- **原文件名**：`ai2023_wi_an_empty_cosmetics_filling_line_at_dawn_stainless_ste_0455a5f3-f7f3-48fd-a884-5ddca998ad51-600x336.png`（源 PNG；线上经 `webpc-passthru.php` 返回 WebP）
- **线上实际响应**：`image/webp`
- **原体积**：66,674 B（65.1 KB）
- **新文件名**：`case-cosmetics-line-600x336-q80.webp`
- **新体积**：29,242 B（28.6 KB）
- **节省**：37,432 B（56.1%）
- **像素尺寸**：600×336（尺寸不变）
- **用在哪**：中文首页「案例」侧卡 2（制造业 OEM/ODM）的 600w 响应图
- **画质抽检**：PSNR 36.71 dB，SSIM 0.9701；重编码未变大（`larger_than_original=false`）
- **替换建议**：上传为媒体库新文件，替换中文首页制造业案例文章的特色图 / 对应案例图字段；当前为 passthru PNG→WebP，替换成静态 WebP 后可去掉运行时转换。

### 5. `home-team-group-1536x864-q80.webp`

- **原 URL**：https://hireaipeople.com/wp-content/uploads/2026/08/5_%E5%89%AF%E6%9C%AC-1536x864.webp
- **原文件名**：`5_副本-1536x864.webp`
- **线上实际响应**：`image/webp`
- **原体积**：140,250 B（137.0 KB）
- **新文件名**：`home-team-group-1536x864-q80.webp`
- **新体积**：100,938 B（98.6 KB）
- **节省**：39,312 B（28.0%）
- **像素尺寸**：1536×864（尺寸不变）
- **用在哪**：中/英首页「AI 数字员工」区 5 人合影
- **画质抽检**：PSNR 40.04 dB，SSIM 0.977；重编码未变大（`larger_than_original=false`）
- **替换建议**：替换中/英首页「AI 数字员工」区 5 人合影字段（`fp_products_group_image_*` / 对应 ACF 图片字段）；文件已被主题用附件 ID 输出，保留同一附件 ID 时可直接复用。

### 6. `insight-unilever-771x1024-q80.webp`

- **原 URL**：https://hireaipeople.com/wp-content/uploads/2026/11/%E8%81%94%E5%90%88%E5%88%A9%E5%8D%8E%E5%B0%81%E9%9D%A23%E5%89%AF%E6%9C%AC-771x1024.webp
- **原文件名**：`联合利华封面3副本-771x1024.webp`
- **线上实际响应**：`image/webp`
- **原体积**：113,588 B（110.9 KB）
- **新文件名**：`insight-unilever-771x1024-q80.webp`
- **新体积**：86,464 B（84.4 KB）
- **节省**：27,124 B（23.9%）
- **像素尺寸**：771×1024（尺寸不变）
- **用在哪**：中/英首页「洞察」第 3 张（联合利华 AI 营销）
- **画质抽检**：PSNR 38.85 dB，SSIM 0.9739；重编码未变大（`larger_than_original=false`）
- **替换建议**：上传为媒体库新文件，替换联合利华洞察文章的 `insight_cover_image` 或特色图。

### 7. `solution-b2b-1024x574-q80.webp`

- **原 URL**：https://hireaipeople.com/wp-content/uploads/2026/12/b2b-website-cover-2026-1024x574.webp
- **原文件名**：`b2b-website-cover-2026-1024x574.webp`
- **线上实际响应**：`image/webp`
- **原体积**：70,684 B（69.0 KB）
- **新文件名**：`solution-b2b-1024x574-q80.webp`
- **新体积**：56,014 B（54.7 KB）
- **节省**：14,670 B（20.8%）
- **像素尺寸**：1024×574（尺寸不变）
- **用在哪**：中/英首页「AI 解决方案」第 1 张（企业官网定制）
- **画质抽检**：PSNR 39.97 dB，SSIM 0.9863；重编码未变大（`larger_than_original=false`）
- **替换建议**：替换企业官网定制解决方案商品（WooCommerce product）的特色图；主题已改为按附件 ID 输出，替换后会自动生成 `srcset` / `sizes` / `width` / `height`。

### 8. `solution-copywriting-1024x574-q80.webp`

- **原 URL**：https://hireaipeople.com/wp-content/uploads/2026/12/copywriting-cover-2026-1024x574.webp
- **原文件名**：`copywriting-cover-2026-1024x574.webp`
- **线上实际响应**：`image/webp`
- **原体积**：47,102 B（46.0 KB）
- **新文件名**：`solution-copywriting-1024x574-q80.webp`
- **新体积**：37,204 B（36.3 KB）
- **节省**：9,898 B（21.0%）
- **像素尺寸**：1024×574（尺寸不变）
- **用在哪**：中/英首页「AI 解决方案」第 4 张（文案创作）
- **画质抽检**：PSNR 41.87 dB，SSIM 0.9839；重编码未变大（`larger_than_original=false`）
- **替换建议**：替换文案创作解决方案商品的特色图；保留原副标题和页面引用，替换后由附件 ID 自动生成响应式图片属性。

### 9. `solution-marketing-1024x574-q80.webp`

- **原 URL**：https://hireaipeople.com/wp-content/uploads/2026/12/marketing-cover-2026-1024x574.webp
- **原文件名**：`marketing-cover-2026-1024x574.webp`
- **线上实际响应**：`image/webp`
- **原体积**：37,926 B（37.0 KB）
- **新文件名**：`solution-marketing-1024x574-q80.webp`
- **新体积**：28,958 B（28.3 KB）
- **节省**：8,968 B（23.6%）
- **像素尺寸**：1024×574（尺寸不变）
- **用在哪**：中/英首页「AI 解决方案」第 3 张（品牌营销整合）
- **画质抽检**：PSNR 42.04 dB，SSIM 0.9845；重编码未变大（`larger_than_original=false`）
- **替换建议**：替换品牌营销整合解决方案商品的特色图；替换后由附件 ID 自动生成响应式图片属性。

### 10. `case-manufacturing-600x336-q80.webp`

- **原 URL**：https://hireaipeople.com/wp-content/uploads/2026/12/manufacturing-oem-cover-2026-600x336.webp
- **原文件名**：`manufacturing-oem-cover-2026-600x336.webp`
- **线上实际响应**：`image/webp`
- **原体积**：35,990 B（35.1 KB）
- **新文件名**：`case-manufacturing-600x336-q80.webp`
- **新体积**：27,510 B（26.9 KB）
- **节省**：8,480 B（23.6%）
- **像素尺寸**：600×336（尺寸不变）
- **用在哪**：英文首页「案例」侧卡 2（制造业 OEM/ODM）的 600w 响应图
- **画质抽检**：PSNR 37.85 dB，SSIM 0.9788；重编码未变大（`larger_than_original=false`）
- **替换建议**：上传为媒体库新文件，替换英文首页制造业案例文章的特色图 / `insight_cover_image`；当前为 600×336 响应图。

## 替换注意事项

- 主题端已按附件 ID 输出响应式图片（4 张解决方案图、2 张洞察图）；优先使用「替换媒体文件」保持附件 ID 不变，或上传新文件后在 ACF / 商品特色图 / 文章特色图中替换引用。
- 三张 passthru 图（农业洞察、AI 可读洞察、中文首页制造业案例）已有静态 WebP 后，可上传为静态 `.webp` 并在 WP 中替换原图；原 PNG fallback 如保留，不会影响本次模板代码。
- 线上替换前请先备份媒体库与对应 ACF / 特色图字段；替换后按项目规范 reload `php-fpm-84.service`。
- 部署后建议抽查中英文首页的 `<img>`：4 张解决方案图和 2 张洞察图应带 `srcset`、`sizes`、`width`、`height`。
