<?php if (!defined('ABSPATH')) exit;
?>
</main>

<?php
$suffix    = function_exists('hireai_lang_suffix') ? hireai_lang_suffix() : '';
$is_en     = ($suffix === '_en');
$logo_url  = function_exists('hireai_brand_logo_url')
    ? hireai_brand_logo_url('option')
    : get_stylesheet_directory_uri() . '/assets/img/logo.svg';
$copyright = function_exists('hireai_field')
    ? hireai_field('footer_copyright',
        $is_en ? '© 2026 Hire AI People. All rights reserved.' : '© 2026 聘AI（Hire AI People）。保留所有权利。',
        'option')
    : ($is_en ? '© 2026 Hire AI People. All rights reserved.' : '© 2026 聘AI（Hire AI People）。保留所有权利。');

/* 页脚导航 aria */
$footer_nav_aria = function_exists('hireai_field_lang')
    ? hireai_field_lang('footer_nav_aria', $is_en ? 'en' : 'zh',
        $is_en ? 'Footer navigation' : '页脚导航', 'option')
    : ($is_en ? 'Footer navigation' : '页脚导航');

$social_urls = function_exists('hireai_field') ? [
    'public'  => hireai_field('footer_social_public_url', '', 'option'),
    'diamond' => hireai_field('footer_social_diamond_url', '', 'option'),
    'token'   => hireai_field('footer_social_token_url', '', 'option'),
] : [];
$social_links = [];
foreach ($social_urls as $icon => $url) {
    if (is_string($url) && trim($url) !== '') {
        $aria_field = 'footer_social_' . $icon . '_aria';
        $aria_fallback = $is_en ? ucfirst($icon) : ['public' => '公开', 'diamond' => '钻石', 'token' => '代币'][$icon];
        $aria_label = function_exists('hireai_field_lang')
            ? hireai_field_lang($aria_field, $is_en ? 'en' : 'zh', $aria_fallback, 'option')
            : $aria_fallback;
        $social_links[$icon] = [
            'url'   => $url,
            'aria'  => $aria_label,
        ];
    }
}

/* 隐私政策优先解析已发布的 /privacy/ 页面，避免落到已失效的历史页面 */
$privacy_policy_url = function_exists('hireai_privacy_policy_url') ? hireai_privacy_policy_url() : '';

/* 页脚法务链接的 label + url（hireai_field_lang 中英文 fallback） */
$fallback_links = [
    'privacy-policy' => [
        'label' => function_exists('hireai_field_lang')
            ? hireai_field_lang('footer_privacy_label', $is_en ? 'en' : 'zh',
                $is_en ? 'Privacy Policy' : '隐私政策', 'option')
            : ($is_en ? 'Privacy Policy' : '隐私政策'),
        'url'   => $privacy_policy_url !== ''
            ? $privacy_policy_url
            : (function_exists('hireai_field_lang')
                ? hireai_field_lang('footer_privacy_url', $is_en ? 'en' : 'zh',
                    $is_en ? '/privacy-policy/' : '/privacy-policy/', 'option')
                : '/privacy-policy/'),
    ],
    'terms' => [
        'label' => function_exists('hireai_field_lang')
            ? hireai_field_lang('footer_terms_label', $is_en ? 'en' : 'zh',
                $is_en ? 'Terms of Service' : '服务条款', 'option')
            : ($is_en ? 'Terms of Service' : '服务条款'),
        'url'   => function_exists('hireai_field_lang')
            ? hireai_field_lang('footer_terms_url', $is_en ? 'en' : 'zh',
                $is_en ? '/terms/' : '/terms/', 'option')
            : '/terms/',
    ],
    'refund-policy' => [
        'label' => function_exists('hireai_field_lang')
            ? hireai_field_lang('footer_refund_label', $is_en ? 'en' : 'zh',
                $is_en ? 'Refund Policy' : '退换政策', 'option')
            : ($is_en ? 'Refund Policy' : '退换政策'),
        'url'   => function_exists('hireai_field_lang')
            ? hireai_field_lang('footer_refund_url', $is_en ? 'en' : 'zh',
                $is_en ? '/refund-policy/' : '/refund-policy/', 'option')
            : '/refund-policy/',
    ],
    'legal' => [
        'label' => function_exists('hireai_field_lang')
            ? hireai_field_lang('footer_legal_label', $is_en ? 'en' : 'zh',
                $is_en ? 'Legal Notice' : '法律声明', 'option')
            : ($is_en ? 'Legal Notice' : '法律声明'),
        'url'   => function_exists('hireai_field_lang')
            ? hireai_field_lang('footer_legal_url', $is_en ? 'en' : 'zh',
                $is_en ? '/legal/' : '/legal/', 'option')
            : '/legal/',
    ],
    'invite-earn' => [
        'label' => function_exists('hireai_footer_invite_label')
            ? hireai_footer_invite_label()
            : ($is_en ? 'Invite & Earn' : '邀约礼遇'),
        'url'   => function_exists('hireai_footer_invite_url')
            ? hireai_footer_invite_url()
            : home_url(($is_en ? '/en' : '/zh') . '/contact/#invite-earn'),
    ],
];

/* 版权与转载：仅中文站显示（英文站不加入渲染数组） */
if (!$is_en) {
    $fallback_links['copyright'] = [
        'label' => function_exists('hireai_field_lang')
            ? hireai_field_lang('footer_license_label', $is_en ? 'en' : 'zh',
                $is_en ? 'Copyright & Reuse' : '版权与转载', 'option')
            : ($is_en ? 'Copyright & Reuse' : '版权与转载'),
        'url'   => function_exists('hireai_field_lang')
            ? hireai_field_lang('footer_license_url', $is_en ? 'en' : 'zh',
                $is_en ? '/copyright/' : '/copyright/', 'option')
            : '/copyright/',
    ];
}

/* 用 hireai_link_lang 解析（如果有自定义链接则优先 ACF） */
function hireai_footer_resolve_link($slug, $fallback_url) {
    $field = 'footer_link_' . str_replace('-', '_', $slug);
    if (function_exists('hireai_link_lang')) {
        $is_en = (function_exists('hireai_lang_suffix') && hireai_lang_suffix() === '_en');
        $r = hireai_link_lang($field, $is_en ? 'en' : 'zh', $fallback_url, '', 'option');
        if (!empty($r['url']) && $r['url'] !== '#') return $r['url'];
        if (!empty($r['url'])) return $r['url'];
    }
    $page = get_page_by_path($slug);
    return $page instanceof WP_Post ? hireai_localized_url(get_permalink($page)) : $fallback_url;
}
?>

<footer class="hai-footer" id="site-footer">
  <div class="hai-footer__inner">
    <!-- Centered logo -->
    <div class="hai-footer__logo-wrap">
      <img class="hai-footer__logo" src="<?php echo esc_url($logo_url); ?>" alt="Hire AI People" width="480" height="133" loading="lazy" decoding="async">
    </div>

    <!-- Policy links: WP menu fallback to 4 hardcoded links (多语言字段驱动) -->
    <nav class="hai-footer__nav" aria-label="<?php echo esc_attr($footer_nav_aria); ?>">
      <?php
      $has_footer_menu = has_nav_menu('footer');
      if ($has_footer_menu) {
          wp_nav_menu([
              'theme_location' => 'footer',
              'container'      => false,
              'menu_class'     => 'hai-footer__nav-list',
              'fallback_cb'    => 'hireai_fallback_footer_nav',
              'depth'          => 1,
          ]);
      } else {
          echo '<ul class="hai-footer__nav-list">';
          foreach ($fallback_links as $slug => $item) {
              $url = ($slug === 'invite-earn')
                  ? $item['url']
                  : hireai_footer_resolve_link($slug, $item['url']);
              echo '<li><a href="' . esc_url($url) . '">' . esc_html($item['label']) . '</a></li>';
          }
          echo '</ul>';
      }
      ?>
    </nav>

    <!-- Social icons row with top/bottom borders (aria-labels 多语言驱动) -->
    <?php if (!empty($social_links)) : ?>
    <div class="hai-footer__social">
      <?php foreach ($social_links as $icon => $link) : ?>
      <a class="hai-footer__social-link" href="<?php echo esc_url($link['url']); ?>" aria-label="<?php echo esc_attr($link['aria']); ?>"><?php echo hireai_svg($icon, 18, "hai-footer__social-icon"); ?></a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Copyright -->
    <p class="hai-footer__copyright"><?php echo esc_html($copyright); ?></p>
  </div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
