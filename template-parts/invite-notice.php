<?php
/**
 * Friendly invite landing notice — invalid code / format error / rate limit.
 *
 * Rendered by hireai_invite_render_notice() from lib/invite.php.
 *
 * @package HireAIPeople
 * @version 1.0.0
 */

defined('ABSPATH') || exit;

$reason = isset($args['reason']) ? (string) $args['reason'] : 'invalid';
$lang   = isset($args['lang']) && in_array($args['lang'], ['zh', 'en'], true)
    ? $args['lang']
    : (function_exists('hireai_invite_lang') ? hireai_invite_lang() : 'zh');
$is_en  = $lang === 'en';
$t      = static function ($en, $zh) use ($is_en) {
    return $is_en ? $en : $zh;
};

$is_rate_limited = $reason === 'rate_limited';
$home_url = function_exists('hireai_language_home_url')
    ? hireai_language_home_url($lang)
    : home_url('/');
$signup_url = function_exists('hireai_invite_signup_url')
    ? hireai_invite_signup_url('', $lang)
    : $home_url;

$title = $is_rate_limited
    ? $t('Too many requests', '请求过于频繁')
    : $t("This invite link isn't available", '此邀请链接不可用');
$description = $is_rate_limited
    ? $t(
        'Please wait a minute and try again. No invite code was saved.',
        '操作过于频繁，请等待一分钟后再试。您的邀请码没有被记录。'
    )
    : $t(
        'The link may be expired, mistyped, or the invite code format is invalid. You can still create an account and our team will help confirm the invitation.',
        '链接可能已过期、拼写有误，或邀请码格式不正确。您仍可以直接注册，稍后由客服协助确认邀请关系。'
    );
?>

<div id="hireai-invite-page" class="hireai-invite-page">
    <section class="hireai-invite-page__section" aria-labelledby="hireai-invite-page-title">
        <div class="hireai-invite-page__inner">
            <div class="hireai-invite-page__card">
                <span class="hireai-invite-page__kicker"><?php echo esc_html($t('INVITE & EARN', '邀约礼遇')); ?></span>

                <span class="hireai-invite-page__icon" aria-hidden="true">
                    <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true">
                        <path d="M10.5 13.5l3-3"/>
                        <path d="M7.5 16.5l-1 1a3.5 3.5 0 01-5-5l3-3a3.5 3.5 0 015 0"/>
                        <path d="M16.5 7.5l1-1a3.5 3.5 0 015 5l-3 3a3.5 3.5 0 01-5 0"/>
                    </svg>
                </span>

                <h1 id="hireai-invite-page-title" class="hireai-invite-page__title"><?php echo esc_html($title); ?></h1>
                <p class="hireai-invite-page__desc"><?php echo esc_html($description); ?></p>

                <div class="hireai-invite-page__actions">
                    <a class="hireai-invite-page__button hireai-invite-page__button--primary" href="<?php echo esc_url($signup_url); ?>">
                        <?php echo esc_html($t('Create an account', '去注册')); ?>
                    </a>
                    <a class="hireai-invite-page__button hireai-invite-page__button--secondary" href="<?php echo esc_url($home_url); ?>">
                        <?php echo esc_html($t('Back to home', '返回首页')); ?>
                    </a>
                </div>

                <p class="hireai-invite-page__note">
                    <?php echo esc_html($t(
                        'Invite rewards are for on-site use only and cannot be withdrawn.',
                        '邀请奖励仅限站内使用，不可提现。'
                    )); ?>
                </p>
            </div>
        </div>
    </section>
</div>
