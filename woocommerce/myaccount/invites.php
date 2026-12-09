<?php
/**
 * My Account — My Invites & Rewards (Invite & Earn MVP).
 *
 * Rendered by hireai_invite_render_account_endpoint() through the
 * `woocommerce_account_invites_endpoint` action.
 *
 * @package HireAIPeople
 * @version 1.0.0
 */

defined('ABSPATH') || exit;

if (!is_user_logged_in()) {
    return;
}

$is_en = function_exists('hireai_invite_is_en') && hireai_invite_is_en();
$t = static function ($en, $zh) use ($is_en) {
    return $is_en ? $en : $zh;
};

$user_id = get_current_user_id();
$code = function_exists('hireai_invite_user_code') ? hireai_invite_user_code($user_id) : '';
$link = ($code !== '' && function_exists('hireai_invite_public_url'))
    ? hireai_invite_public_url($code, $is_en ? 'en' : 'zh')
    : '';
?>

<section class="hireai-invite-card" aria-labelledby="hireai-invite-card-title">
    <header class="hireai-invite-card__header">
        <span class="hireai-invite-card__kicker"><?php echo esc_html($t('INVITE & EARN', '邀约礼遇')); ?></span>
        <h2 id="hireai-invite-card-title"><?php echo esc_html($t('My Invites & Rewards', '我的邀请&优惠')); ?></h2>
        <p class="hireai-invite-card__intro">
            <?php echo esc_html($t(
                'Share your invite link or promo code with friends.',
                '把您的专属邀请链接/优惠码分享给朋友。'
            )); ?>
        </p>
    </header>

    <?php if ($code === '' || $link === '') : ?>
        <p class="hireai-invite-card__empty">
            <?php echo esc_html($t(
                'Your invite code is not available right now. Please refresh the page or contact support.',
                '暂时无法生成您的邀请码，请刷新页面或联系客服。'
            )); ?>
        </p>
    <?php else : ?>
        <div class="hireai-invite-card__code-panel">
            <div class="hireai-invite-card__code-block">
                <span class="hireai-invite-card__label"><?php echo esc_html($t('Your invite code', '您的邀请码')); ?></span>
                <code class="hireai-invite-card__code"><?php echo esc_html($code); ?></code>
            </div>
            <button
                class="button hireai-invite-card__copy"
                type="button"
                data-copy="<?php echo esc_attr($code); ?>"
                data-copied="<?php echo esc_attr($t('Copied', '已复制')); ?>"
                data-copy-failed="<?php echo esc_attr($t('Copy failed', '复制失败')); ?>"
            >
                <span data-copy-label><?php echo esc_html($t('Copy code', '复制邀请码')); ?></span>
            </button>
        </div>

        <div class="hireai-invite-card__link-block">
            <label class="hireai-invite-card__label" for="hireai-invite-link"><?php echo esc_html($t('Your invite link', '您的邀请链接')); ?></label>
            <div class="hireai-invite-card__link-row">
                <input
                    id="hireai-invite-link"
                    class="hireai-invite-card__link-input"
                    type="text"
                    value="<?php echo esc_attr($link); ?>"
                    readonly
                    aria-label="<?php echo esc_attr($t('Your invite link', '您的邀请链接')); ?>"
                />
                <button
                    class="button hireai-invite-card__copy"
                    type="button"
                    data-copy="<?php echo esc_attr($link); ?>"
                    data-copied="<?php echo esc_attr($t('Copied', '已复制')); ?>"
                    data-copy-failed="<?php echo esc_attr($t('Copy failed', '复制失败')); ?>"
                >
                    <span data-copy-label><?php echo esc_html($t('Copy link', '复制链接')); ?></span>
                </button>
            </div>
        </div>
    <?php endif; ?>

    <p class="hireai-invite-card__rules">
        <?php echo esc_html($t(
            'Friends enjoy 5% off their first order, and you will receive 5% of the invited customer\'s actual paid product amount as in-site reward credit. Rewards are calculated on the paid product amount, excluding shipping and taxes, are for on-site use only, and cannot be withdrawn.',
            '好友首单享 5% 折扣，您也将获得受邀用户实际付商品金额 5% 的站内奖励金；奖励金按实付商品金额计算，不含运费与税费，仅限站内使用，不可提现。'
        )); ?>
    </p>

    <ol class="hireai-invite-card__steps">
        <li class="hireai-invite-card__step">
            <span class="hireai-invite-card__step-no">01</span>
            <div>
                <h3><?php echo esc_html($t('Share', '分享')); ?></h3>
                <p><?php echo esc_html($t(
                    'Send your personal invite link to a friend.',
                    '把您的专属邀请链接分享给朋友。'
                )); ?></p>
            </div>
        </li>
        <li class="hireai-invite-card__step">
            <span class="hireai-invite-card__step-no">02</span>
            <div>
                <h3><?php echo esc_html($t('Friend orders', '好友下单')); ?></h3>
                <p><?php echo esc_html($t(
                    'Your friend registers through the link and completes a first order with 5% off.',
                    '好友通过链接注册，并完成首单，享 5% 折扣。'
                )); ?></p>
            </div>
        </li>
        <li class="hireai-invite-card__step">
            <span class="hireai-invite-card__step-no">03</span>
            <div>
                <h3><?php echo esc_html($t('Both benefit', '双方获益')); ?></h3>
                <p><?php echo esc_html($t(
                    'You earn 5% in-site credit, settled 7 business days after project delivery is confirmed and payment is received (public holidays postponed).',
                    '您获得实付商品金额 5% 的站内奖励金；项目交付结束（人工确认）并收到款项后，7 个工作日（节假日顺延）结算。'
                )); ?></p>
            </div>
        </li>
    </ol>

    <ul class="hireai-invite-card__terms">
        <li><?php echo esc_html($t(
            'Rewards are calculated on the paid product amount, excluding shipping and taxes.',
            '奖励金按实付商品金额计算，不含运费与税费。'
        )); ?></li>
        <li><?php echo esc_html($t(
            'If a refund occurs before settlement, the reward is void.',
            '结算前发生退款，奖励金作废。'
        )); ?></li>
        <li><?php echo esc_html($t(
            'Credit can only be used on this site and cannot be withdrawn.',
            '奖励金仅限站内使用，不可提现。'
        )); ?></li>
    </ul>

    <div class="hireai-invite-card__placeholder" role="status">
        <span class="hireai-invite-card__placeholder-dot" aria-hidden="true"></span>
        <div>
            <strong><?php echo esc_html($t('Rewards are coming soon', '奖励金功能即将上线')); ?></strong>
            <span><?php echo esc_html($t(
                'Your reward balance and invite history will appear here once rewards go live.',
                '奖励金上线后，余额与邀请记录将在这里显示。'
            )); ?></span>
        </div>
    </div>
</section>

<script>
(function () {
    var buttons = document.querySelectorAll('.hireai-invite-card__copy');
    if (!buttons.length) return;

    function fallbackCopy(text) {
        var textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.setAttribute('readonly', '');
        textarea.style.position = 'fixed';
        textarea.style.top = '-9999px';
        document.body.appendChild(textarea);
        textarea.select();
        var ok = false;
        try {
            ok = document.execCommand('copy');
        } catch (error) {
            ok = false;
        }
        textarea.remove();
        return ok;
    }

    buttons.forEach(function (button) {
        button.addEventListener('click', function () {
            var text = button.getAttribute('data-copy') || '';
            var label = button.querySelector('[data-copy-label]');
            var original = label ? label.textContent : '';

            function done() {
                if (!label) return;
                label.textContent = button.getAttribute('data-copied') || original;
                window.setTimeout(function () {
                    label.textContent = original;
                }, 1800);
            }

            function failed() {
                if (!label) return;
                label.textContent = button.getAttribute('data-copy-failed') || original;
                window.setTimeout(function () {
                    label.textContent = original;
                }, 1800);
            }

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done).catch(function () {
                    fallbackCopy(text) ? done() : failed();
                });
                return;
            }

            fallbackCopy(text) ? done() : failed();
        });
    });
})();
</script>
