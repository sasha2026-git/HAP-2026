<?php
/**
 * Template Name: 联系我们 · Contact
 *
 * Aurelian luxury system — Contact page
 *
 * Structure (per Stitch design):
 *   1. Hero (centered kicker + bilingual title + italic intro)
 *   2. Decorative banner image
 *   3. Inquiry form + Direct Concierge (7 / 5 grid)
 *   4. Invite & Earn
 *
 * Data sources:
 *   - ACF group_page_contact (registered in functions.php)
 *   - hireai_handle_contact() form processor (admin-post.php?action=hireai_contact)
 *
 * Style:
 *   - Uses existing hp-* utility classes (hp-form-input, hp-form-textarea, hp-form-label,
 *     hp-btn, hp-btn--primary) + a small <style> block for layout-specific rules.
 *   - No Tailwind, no CDN, no template-string residue.
 *
 * @package HireAI
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

/* --------------------------------------------------------------------
 * 1. LANGUAGE
 * -------------------------------------------------------------------- */
$suffix = function_exists('hireai_lang_suffix') ? hireai_lang_suffix() : '';
$is_en  = ($suffix === '_en');
$language = $is_en ? 'en' : 'zh';
$page_id = get_the_ID();

/* --------------------------------------------------------------------
 * 2. HERO FIELDS  (ACF group_page_contact)
 * -------------------------------------------------------------------- */
$hero_kicker_default = $is_en ? 'Start Your Intelligent Upgrade' : '开启您的智能升级';
$hero_kicker = function_exists('hireai_field_lang')
    ? hireai_field_lang('header_kicker', $language, $hero_kicker_default, $page_id)
    : hireai_field('header_kicker_' . $language, $hero_kicker_default, $page_id);

// Single-language title — each page renders only its own language.
$title_zh = function_exists('hireai_field_lang')
    ? hireai_field_lang('header_title', 'zh', '即刻对话，专属定制', $page_id)
    : hireai_field('header_title_zh', '即刻对话，专属定制', $page_id);
$title_en = function_exists('hireai_field_lang')
    ? hireai_field_lang('header_title', 'en', 'Connect Now, Tailored for You', $page_id)
    : hireai_field('header_title_en', 'Connect Now, Tailored for You', $page_id);

$hero_subtitle_default = $is_en
    ? 'Submit your needs; a dedicated consultant will respond within 24 hours.'
    : '提交您的业务需求，人工顾问将在24小时内响应';
$hero_subtitle = function_exists('hireai_field_lang')
    ? hireai_field_lang('header_subtitle', $language, $hero_subtitle_default, $page_id)
    : hireai_field('header_subtitle_' . $language, $hero_subtitle_default, $page_id);

/* 底部 CTA（v3.14.23） */
$contact_cta_kicker = hireai_field('contact_cta_kicker', $is_en ? 'Ready to Elevate Your Intelligent Productivity?' : '准备好提升智能生产力了吗', $page_id);
$contact_cta_title = hireai_field('contact_cta_title', $is_en ? "Let's Explore the Possibilities of AI Together." : '让我们一起探索 AI 的无限可能', $page_id);
$contact_cta_subtitle = hireai_field('contact_cta_subtitle', $is_en
    ? 'Discover our specialist team and service offerings to find the right way to work together.'
    : '了解我们的专业团队与服务方案，找到适合您的合作方式', $page_id);
$contact_cta_primary_label = hireai_field('contact_cta_primary_label', $is_en ? 'Explore FAQs' : '常见问题', $page_id);
$contact_cta_primary_url = hireai_field('contact_cta_primary_url', $is_en ? '/en/faq-3/' : '/zh/faq/', $page_id);
$contact_cta_secondary_label = hireai_field('contact_cta_secondary_label', $is_en ? 'Explore Solutions & Pricing' : '方案&价格', $page_id);
$contact_cta_secondary_url = hireai_field('contact_cta_secondary_url', $is_en ? '/en/ai-solutions-2/' : '/zh/ai-solutions/', $page_id);

// Decorative banner image — v3.7.5: 新增 ACF 字段 contact_hero_image，空白回退内置图
$hero_image = function_exists('hireai_image')
    ? hireai_image('contact_hero_image', get_stylesheet_directory_uri() . '/assets/img/defaults/hero-home.jpg')
    : get_stylesheet_directory_uri() . '/assets/img/defaults/hero-home.jpg';

/* --------------------------------------------------------------------
 * 3. DIRECT CONCIERGE FIELDS
 * -------------------------------------------------------------------- */
$contact_email  = hireai_field('contact_email', 'concierge@hireaipeople.com');
$contact_wechat = hireai_field('contact_wechat', 'hireai-official');
/* v3.7.5: 新增可视化编辑字段 —— 表单标题/电话/微信标签、管家区、社交链接 */
$form_heading   = hireai_field('form_heading',   $is_en ? 'Inquiry Form' : '咨询表单');
$label_phone    = hireai_field('form_phone_label', $is_en ? 'Phone' : '电话');
$label_wechat   = hireai_field('form_wechat_label', $is_en ? 'WeChat' : '微信');
$concierge_head = hireai_field('concierge_heading', 'Direct Concierge');
$concierge_desc = hireai_field('concierge_desc', $is_en
    ? 'For immediate assistance or bespoke inquiries.'
    : '如有即时需求或定制咨询，请直接联系专属管家。');
$invite_kicker        = hireai_contact_invite_field('invite_kicker', $language, $is_en ? 'INVITE & EARN' : '邀约礼遇', $page_id);
$invite_title         = hireai_contact_invite_field('invite_title', $language, $is_en ? 'Invite & Earn' : '邀约礼遇 / Invite & Earn', $page_id);
$invite_subtitle      = hireai_contact_invite_field('invite_subtitle', $language, $is_en ? 'Share your invite link or promo code with friends.' : '把您的专属邀请链接/优惠码分享给朋友。', $page_id);
$invite_copy_text     = hireai_contact_invite_field('invite_copy_text', $language, $is_en ? 'Copy Link' : '复制链接', $page_id);
$invite_reward_amount = hireai_contact_invite_field('invite_reward_amount', $language, '5%', $page_id);
$invite_reward_label  = hireai_contact_invite_field('invite_reward_label', $language, $is_en
    ? 'Your friend gets 5% off their first order; once their first order is completed, you earn 5% of the amount paid as in-site reward credit.'
    : '好友首单立减 5%；好友完成首单后，您可获得实付金额 5% 的站内奖励金。', $page_id);
$invite_settlement_note = hireai_contact_invite_field('invite_settlement_note', $language, $is_en
    ? 'Rewards settle within 7 business days after project delivery is completed and payment is received (postponed on statutory holidays); refunds before settlement are not counted.'
    : '奖励金于项目交付完成且收款后 7 个工作日结算（遇法定节假日顺延）；结算前退款则不计入。', $page_id);
$invite_steps_label   = hireai_contact_invite_field('invite_steps_label', $language, $is_en ? 'How It Works' : '如何运作', $page_id);
$invite_steps         = hireai_contact_invite_steps($language, $page_id);

$is_logged_in       = is_user_logged_in();
$invite_user_code   = '';
$invite_public_url  = '';
$invite_account_url = '';
$invite_signup_url  = '';

if ($is_logged_in) {
    if (function_exists('hireai_invite_user_code') && function_exists('hireai_invite_public_url')) {
        $invite_user_code  = hireai_invite_user_code(get_current_user_id());
        $invite_public_url = $invite_user_code !== '' ? hireai_invite_public_url($invite_user_code, $language) : '';
    }
    $invite_account_url = function_exists('hireai_invite_endpoint_url')
        ? hireai_invite_endpoint_url()
        : (function_exists('hireai_account_page_url') ? hireai_account_page_url($language) : home_url('/'));
} else {
    $invite_signup_url = function_exists('hireai_invite_signup_url')
        ? hireai_invite_signup_url('', $language)
        : (function_exists('hireai_account_page_url') ? hireai_account_page_url($language) : home_url('/'));
}

$invite_has_link = $is_logged_in && $invite_public_url !== '';

// QR codes (admin upload) — fallback empty box if not set.
// zh: 企业微信 + 咨询顾问个人微信; en: WhatsApp only.
$qr_items = [];
if ($is_en) {
    $qr_items[] = [
        'image' => hireai_image('whatsapp_qr', ''),
        'label' => 'WHATSAPP',
        'alt'   => 'WhatsApp QR code',
    ];
} else {
    $qr_items[] = [
        'image' => hireai_image('wechat_qr', ''),
        'label' => 'WECHAT (企业微信)',
        'alt'   => '企业微信二维码',
    ];
    $qr_items[] = [
        'image' => hireai_image('wechat_personal_qr', ''),
        'label' => 'WECHAT (咨询顾问个人微信)',
        'alt'   => '咨询顾问个人微信二维码',
    ];
}

/* --------------------------------------------------------------------
 * 4. FORM LABELS & MESSAGES
 * -------------------------------------------------------------------- */
$label_name    = hireai_field('form_name_label',    $is_en ? 'Name' : '姓名');
$label_email   = hireai_field('form_email_label',   $is_en ? 'Email' : '邮箱');
$label_msg     = hireai_field('form_message_label', $is_en ? 'Inquiry Details' : '需求描述');
$label_submit  = hireai_field('form_submit_label',  $is_en ? 'Send Inquiry' : '提交咨询');

$msg_success = hireai_field(
    'form_success',
    $is_en
        ? "Your inquiry has been sent. We'll be in touch shortly."
        : '您的咨询已发送，我们将尽快与您联系。'
);
$msg_invalid = hireai_field(
    'form_invalid',
    $is_en
        ? 'Please provide a valid name, email, and message.'
        : '请填写正确的姓名、邮箱与需求描述。'
);
$msg_error = hireai_field(
    'form_error',
    $is_en
        ? 'Something went wrong. Please retry or email us directly.'
        : '发送失败，请稍后重试或直接邮件联系我们。'
);

/* --------------------------------------------------------------------
 * 5. FORM SUBMISSION FEEDBACK (sent=success|invalid|error)
 * -------------------------------------------------------------------- */
$sent_status = isset($_GET['sent']) ? sanitize_text_field(wp_unslash($_GET['sent'])) : '';
$form_action = esc_url(admin_url('admin-post.php'));

/* v3.13.0 商品页咨询弹层的表单兜底：/contact/?product=<名称>&price=<价格> 预填需求描述 */
$prefill_product = isset($_GET['product']) ? sanitize_text_field(wp_unslash($_GET['product'])) : '';
$prefill_price   = isset($_GET['price']) ? sanitize_text_field(wp_unslash($_GET['price'])) : '';
$prefill_msg     = '';
if ($prefill_product !== '') {
    $prefill_msg = $is_en
        ? sprintf('I would like to know more about %s%s.', $prefill_product, $prefill_price !== '' ? ' (' . $prefill_price . ')' : '')
        : sprintf('我想了解「%s」%s。', $prefill_product, $prefill_price !== '' ? '（' . $prefill_price . '）' : '');
}

/* --------------------------------------------------------------------
 * 6. PAGE-SPECIFIC STYLES
 *    Uses --hp-* variables from style.css. No CDN, no Tailwind.
 * -------------------------------------------------------------------- */
?>
<style>
/* ===== Hero ===== */
.hireai-c-hero{padding:clamp(72px,9vw,128px) clamp(20px,5vw,80px) clamp(40px,5vw,72px);text-align:center;background:var(--hp-surface,#faf9f9);}
.hireai-c-kicker{display:block;font-family:var(--hp-font-body);font-size:var(--fs-label);font-weight:700;letter-spacing:.4em;text-transform:uppercase;color:var(--hp-on-surface-var);margin:0 0 28px;}
.hireai-c-title{margin:0;font-family:var(--hp-font-serif);font-weight:600;font-size:clamp(48px,7vw,88px);line-height:1.05;letter-spacing:-.01em;}
.hireai-c-title__zh{display:inline-block;background:linear-gradient(135deg,#775a19 0%,#fed488 50%,#775a19 100%);-webkit-background-clip:text;background-clip:text;color:transparent;font-weight:700;}
.hireai-c-title__sep{display:inline-block;margin:0 .35em;color:var(--hp-secondary);opacity:.55;font-weight:300;}
/* v3.5.7: Contact 英文标题加粗非斜体（font-weight 500→700 + 移除 italic，与其他 4 页 .hero h1 字节级一致）— Sasha brief 2026-09-01 */
.hireai-c-title__en{display:inline-block;background:linear-gradient(135deg,#775a19 0%,#fed488 50%,#775a19 100%);-webkit-background-clip:text;background-clip:text;color:transparent;font-style:normal;font-weight:700;}
.hireai-c-subtitle{margin:28px auto 0;max-width:680px;font-family:var(--font-body-en,'Inter'),sans-serif;font-size:16px;font-style:normal !important;line-height:1.65;color:var(--on-surface,#1a1c1c);}

/* ===== Decorative banner ===== */
.hireai-c-banner{padding:0 clamp(20px,5vw,80px);background:var(--hp-surface,#faf9f9);}
.hireai-c-banner__inner{position:relative;width:100%;max-width:1200px;margin:0 auto;border-radius:var(--hp-radius-md,.75rem);overflow:hidden;border:1px solid rgba(119,90,25,.12);box-shadow:0 30px 80px rgba(0,0,0,.07);}
.hireai-c-banner__inner img{display:block;width:100%;height:auto;object-fit:cover;max-height:480px;}

/* ===== Form section ===== */
.hireai-c-section{padding:clamp(72px,8vw,120px) clamp(20px,5vw,80px);background:var(--hp-surface,#faf9f9);}
.hireai-c-grid{display:grid;grid-template-columns:1fr;gap:clamp(40px,5vw,72px);max-width:1280px;margin:0 auto;}
@media(min-width:1024px){.hireai-c-grid{grid-template-columns:7fr 5fr;align-items:start;}}

/* ----- Form card ----- */
.hireai-c-form-card{background:#fff;border:1px solid rgba(119,90,25,.1);border-radius:var(--hp-radius-md,.75rem);padding:clamp(32px,4vw,56px);box-shadow:0 25px 60px rgba(0,0,0,.05);}
.hireai-c-form-card h2{margin:0 0 36px;font-family:var(--hp-font-serif);font-weight:500;font-size:clamp(24px,2vw,32px);color:var(--hp-on-surface,#1a1c1c);}

/* Honeypot — hidden from real users */
.hireai-c-honeypot{position:absolute !important;left:-10000px;width:1px;height:1px;overflow:hidden;}

.hireai-c-form{display:flex;flex-direction:column;gap:36px;}
.hireai-c-form__row{display:grid;grid-template-columns:1fr;gap:36px;}
@media(min-width:640px){.hireai-c-form__row{grid-template-columns:1fr 1fr;}}

/* Inline alert */
.hireai-c-alert{margin:0 0 28px;padding:14px 20px;border-radius:8px;font-family:var(--hp-font-body);font-size:14px;line-height:1.55;}
.hireai-c-alert--ok{background:rgba(119,90,25,.07);border:1px solid rgba(119,90,25,.25);color:var(--hp-secondary,#775a19);}
.hireai-c-alert--err{background:rgba(119,90,25,.07);border:1px solid rgba(119,90,25,.25);color:#1a1c1c;}

/* Submit row alignment */
.hireai-c-form__actions{display:flex;justify-content:flex-end;margin-top:8px;padding-top:32px;border-top:1px solid rgba(196,199,199,.5);}
html body .hireai-c-form__actions .hireai-c-form__submit{background:linear-gradient(135deg,#775a19 0%,#8d6a1d 100%) !important;border:1px solid #e9c176 !important;color:#fff !important;-webkit-text-fill-color:#fff !important;}
html body .hireai-c-form__actions .hireai-c-form__submit:hover,html body .hireai-c-form__actions .hireai-c-form__submit:focus-visible{background:linear-gradient(135deg,#8d6a1d 0%,#775a19 100%) !important;border-color:#e9c176 !important;box-shadow:0 0 20px rgba(233,193,118,.45) !important;color:#fff !important;-webkit-text-fill-color:#fff !important;}

/* ----- Direct Concierge ----- */
.hireai-c-concierge{padding:clamp(24px,3vw,40px) 0;}
.hireai-c-concierge h3{margin:0 0 16px;font-family:var(--hp-font-serif);font-weight:500;font-size:clamp(20px,1.8vw,24px);color:var(--hp-on-surface,#1a1c1c);}
.hireai-c-concierge__desc{margin:0 0 24px;font-family:var(--hp-font-body);font-size:15px;line-height:1.6;color:var(--hp-on-surface-var);}

/* Email link */
.hireai-c-email{display:inline-flex;align-items:center;gap:8px;margin:0 0 36px;padding-bottom:8px;border-bottom:1px solid rgba(119,90,25,.35);font-family:var(--hp-font-body);font-size:15px;color:var(--hp-secondary,#775a19);text-decoration:none;transition:border-color .25s;}
.hireai-c-email:hover{border-bottom-color:var(--hp-secondary);}

/* QR row */
.hireai-c-qr-row{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin:0 0 40px;}
.hireai-c-qr-row--single{grid-template-columns:128px;justify-content:center;}
.hireai-c-qr-item{display:flex;flex-direction:column;align-items:center;text-align:center;gap:12px;}
.hireai-c-qr-box{width:128px;height:128px;background:var(--hp-surface-low,#f4f3f3);border:1px solid rgba(196,199,199,.4);border-radius:var(--hp-radius-md,.75rem);display:flex;align-items:center;justify-content:center;padding:8px;overflow:hidden;}
.hireai-c-qr-box img{width:100%;height:100%;object-fit:contain;mix-blend-mode:multiply;opacity:.85;}
.hireai-c-qr-placeholder{font-family:var(--hp-font-body);font-size:11px;color:var(--hp-on-surface-var);opacity:.55;letter-spacing:.1em;}
.hireai-c-qr-label{font-family:var(--hp-font-body);font-size:11px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:var(--hp-on-surface-var);}

.hireai-c-cta{margin:0 clamp(20px,5vw,80px) clamp(72px,9vw,120px);padding:clamp(56px,7vw,88px) clamp(24px,5vw,64px);border:1px solid rgba(119,90,25,.18);border-radius:var(--hp-radius-lg,1rem);background:linear-gradient(180deg,#fff 0%,rgba(233,193,118,.12) 100%);text-align:center;}
.hireai-c-cta__kicker{display:inline-block;margin-bottom:14px;color:var(--hp-secondary,#775a19);font-family:var(--hp-font-body);font-size:12px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;}
.hireai-c-cta__title{margin:0 0 14px;font-family:var(--hp-font-serif);font-size:clamp(30px,4vw,52px);line-height:1.15;font-weight:700;color:var(--hp-on-surface,#1a1c1c);}
.hireai-c-cta__subtitle{max-width:640px;margin:0 auto 38px;font-family:var(--hp-font-body);font-size:16px;line-height:1.7;color:var(--hp-on-surface-var);}
.hireai-c-cta__actions{display:flex;justify-content:center;align-items:center;gap:14px;flex-wrap:wrap;}
.hireai-c-cta__btn{display:inline-flex;align-items:center;justify-content:center;padding:16px 32px;border-radius:10px;font-family:var(--hp-font-body);font-size:13px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;text-decoration:none;transition:all .3s ease;}
.hireai-c-cta__btn--primary{border:1px solid #e9c176;background:linear-gradient(135deg,#775a19 0%,#8d6a1d 100%);color:#fff;}
.hireai-c-cta__btn--primary:hover,.hireai-c-cta__btn--primary:focus-visible{background:linear-gradient(135deg,#8d6a1d 0%,#775a19 100%);color:#fff;box-shadow:0 0 20px rgba(233,193,118,.45);}
.hireai-c-cta__btn--ghost{border:1px solid rgba(119,90,25,.4);background:transparent;color:var(--hp-on-surface,#1a1c1c);}
.hireai-c-cta__btn--ghost:hover,.hireai-c-cta__btn--ghost:focus-visible{border-color:var(--hp-secondary,#775a19);color:var(--hp-secondary,#775a19);background:rgba(119,90,25,.05);}
.hireai-c-invite{margin:0 clamp(20px,5vw,80px) clamp(72px,9vw,120px);padding:clamp(56px,7vw,88px) clamp(24px,5vw,64px);border:1px solid rgba(119,90,25,.18);border-radius:var(--hp-radius-lg,1rem);background:rgba(250,249,249,.72);text-align:center;}
.hireai-c-invite__kicker{display:inline-block;margin-bottom:14px;color:var(--hp-secondary,#775a19);font-family:var(--hp-font-body);font-size:12px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;}
.hireai-c-invite__title{margin:0 0 14px;font-family:var(--hp-font-serif);font-size:clamp(30px,4vw,52px);line-height:1.15;font-weight:700;color:var(--hp-on-surface,#1a1c1c);}
.hireai-c-invite__subtitle{max-width:640px;margin:0 auto 40px;font-family:var(--hp-font-body);font-size:16px;line-height:1.7;color:var(--hp-on-surface-var);}
.hireai-c-invite__row{display:flex;flex-direction:column;justify-content:center;gap:14px;max-width:720px;margin:0 auto 38px;min-width:0;}
.hireai-c-invite__code{flex:1 1 auto;display:flex;align-items:center;justify-content:center;min-width:0;max-width:100%;min-height:58px;padding:16px 22px;border:1px solid rgba(119,90,25,.35);border-radius:10px;background:#fff;overflow:hidden;}
.hireai-c-invite__code code{display:block;max-width:100%;font-family:var(--hp-font-mono,monospace);font-size:15px;line-height:1.5;word-break:break-all;overflow-wrap:anywhere;white-space:normal;}
.hireai-c-invite__code--hint{border-style:dashed;background:rgba(244,243,243,.7);}
.hireai-c-invite__code--hint span{font-family:var(--hp-font-body);font-size:14px;line-height:1.6;color:var(--hp-on-surface-var);}
.hireai-c-invite__copy,.hireai-c-invite__cta{display:inline-flex;align-items:center;justify-content:center;gap:10px;max-width:100%;padding:16px 32px;border-radius:10px;font-family:var(--hp-font-body);font-size:13px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;text-decoration:none;white-space:nowrap;cursor:pointer;transition:all .3s ease;}
.hireai-c-invite__copy{border:1px solid rgba(119,90,25,.4);background:transparent;color:var(--hp-on-surface,#1a1c1c);}
.hireai-c-invite__copy:hover{border-color:var(--hp-secondary,#775a19);color:var(--hp-secondary,#775a19);background:rgba(119,90,25,.05);}
.hireai-c-invite__cta--primary{border:1px solid #e9c176;background:linear-gradient(135deg,#775a19 0%,#8d6a1d 100%);color:#fff;}
.hireai-c-invite__cta--primary:hover,.hireai-c-invite__cta--primary:focus-visible{background:linear-gradient(135deg,#8d6a1d 0%,#775a19 100%);color:#fff;box-shadow:0 0 20px rgba(233,193,118,.45);}
.hireai-c-invite__cta--ghost{border:1px solid rgba(119,90,25,.4);background:transparent;color:var(--hp-on-surface,#1a1c1c);}
.hireai-c-invite__cta--ghost:hover,.hireai-c-invite__cta--ghost:focus-visible{border-color:var(--hp-secondary,#775a19);color:var(--hp-secondary,#775a19);background:rgba(119,90,25,.05);}
.hireai-c-invite__reward-label{max-width:640px;margin:-18px auto 10px;font-family:var(--hp-font-body);font-size:14px;line-height:1.6;color:var(--hp-on-surface-var);}
.hireai-c-invite__settlement{max-width:640px;margin:0 auto 38px;font-family:var(--hp-font-body);font-size:12px;line-height:1.6;color:var(--hp-on-surface-var);opacity:.8;}
.hireai-c-invite__steps{max-width:720px;margin:0 auto;padding:0;list-style:none;text-align:left;display:flex;flex-direction:column;gap:22px;}
.hireai-c-invite__step{display:flex;gap:22px;align-items:flex-start;}
.hireai-c-invite__step-no{min-width:56px;font-family:var(--hp-font-serif);font-size:32px;line-height:1;color:var(--hp-secondary,#775a19);opacity:.55;}
.hireai-c-invite__step-text{margin:0;padding-top:6px;font-family:var(--hp-font-body);font-size:15px;line-height:1.7;color:var(--hp-on-surface-var);}
.hireai-c-invite__reward{color:var(--hp-secondary,#775a19);font-weight:700;}
@media (min-width:720px){.hireai-c-invite__row{flex-direction:row;}}
@media (max-width:640px){.hireai-c-cta__actions{flex-direction:column}.hireai-c-cta__btn{width:100%;}}
</style>

<main class="hireai-contact">

  <!-- ============================================================
       1. HERO
       ============================================================ -->
  <section class="hireai-page-hero" aria-labelledby="hireai-c-title">
    <p class="kicker"><?php echo esc_html($hero_kicker); ?></p>
    <h1 id="hireai-c-title">
      <span><?php echo esc_html($is_en ? $title_en : $title_zh); ?></span>
    </h1>
    <p><?php echo esc_html($hero_subtitle); ?></p>
    <div style="width:1px;height:40px;background:linear-gradient(180deg,#775a19,transparent);margin:20px auto 0"></div>
  </section>

  <!-- ============================================================
       2. DECORATIVE BANNER
       ============================================================ -->
  <?php if ($hero_image !== '') : ?>
  <section class="hireai-c-banner" aria-hidden="true">
    <div class="hireai-c-banner__inner">
      <?php echo hireai_image_tag([
          'src'      => $hero_image,
          'alt'      => '',
          'sizes'    => '(max-width: 1240px) calc(100vw - 40px), 1200px',
          'loading'  => 'lazy',
          'decoding' => 'async',
          'width'    => 1600,
          'height'   => 900,
      ]); ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- ============================================================
       3. INQUIRY FORM + DIRECT CONCIERGE  (7 / 5 grid)
       ============================================================ -->
  <section class="hireai-c-section" aria-label="<?php echo esc_attr($is_en ? 'Contact form' : '联系表单'); ?>">
    <div class="hireai-c-grid">

      <!-- LEFT: Inquiry Form -->
      <div class="hireai-c-form-card">
        <h2><?php echo esc_html($form_heading); ?></h2>

        <?php if ($sent_status === 'success') : ?>
          <div class="hireai-c-alert hireai-c-alert--ok" role="status">
            <?php echo esc_html($msg_success); ?>
          </div>
        <?php elseif ($sent_status === 'invalid') : ?>
          <div class="hireai-c-alert hireai-c-alert--err" role="alert">
            <?php echo esc_html($msg_invalid); ?>
          </div>
        <?php elseif ($sent_status === 'error') : ?>
          <div class="hireai-c-alert hireai-c-alert--err" role="alert">
            <?php echo esc_html($msg_error); ?>
          </div>
        <?php endif; ?>

        <form class="hireai-c-form" action="<?php echo $form_action; ?>" method="post">
          <input type="hidden" name="action" value="hireai_contact">
          <?php wp_nonce_field('hireai_contact', 'hireai_nonce'); ?>

          <!-- Honeypot: real users never fill this. -->
          <input type="text"
                 name="website"
                 value=""
                 class="hireai-c-honeypot"
                 tabindex="-1"
                 autocomplete="off"
                 aria-hidden="true">

          <div class="hireai-c-form__row">
            <div class="hp-form-group">
              <label class="hp-form-label" for="hireai-c-name">
                <?php echo esc_html($label_name); ?> <span>(姓名)</span>
              </label>
              <input id="hireai-c-name"
                     class="hp-form-input"
                     type="text"
                     name="name"
                     placeholder="<?php echo esc_attr($is_en ? 'Your full name' : '您的姓名'); ?>"
                     required
                     autocomplete="name">
            </div>
            <div class="hp-form-group">
              <label class="hp-form-label" for="hireai-c-email">
                <?php echo esc_html($label_email); ?> <span>(邮箱)</span>
              </label>
              <input id="hireai-c-email"
                     class="hp-form-input"
                     type="email"
                     name="email"
                     placeholder="<?php echo esc_attr('your@email.com'); ?>"
                     required
                     autocomplete="email">
            </div>
          </div>

          <div class="hireai-c-form__row">
            <div class="hp-form-group">
              <label class="hp-form-label" for="hireai-c-phone"><?php echo esc_html($label_phone); ?></label>
              <input id="hireai-c-phone"
                     class="hp-form-input"
                     type="tel"
                     name="phone"
                     placeholder="+1..."
                     autocomplete="tel">
            </div>
            <div class="hp-form-group">
              <label class="hp-form-label" for="hireai-c-wechat"><?php echo esc_html($label_wechat); ?></label>
              <input id="hireai-c-wechat"
                     class="hp-form-input"
                     type="text"
                     name="wechat"
                     placeholder="WeChat ID"
                     autocomplete="off">
            </div>
          </div>

          <div class="hp-form-group">
            <label class="hp-form-label" for="hireai-c-msg">
              <?php echo esc_html($label_msg); ?> <span>(需求描述)</span>
            </label>
            <textarea id="hireai-c-msg"
                      class="hp-form-textarea"
                      name="message"
                      rows="4"
                      placeholder="<?php echo esc_attr($is_en ? 'Tell us about your digital human needs…' : '告诉我们您的数字员工需求…'); ?>"
                      required><?php echo esc_textarea($prefill_msg); ?></textarea>
          </div>

          <div class="hireai-c-form__actions">
            <button class="hp-btn hp-btn--primary hireai-c-form__submit" type="submit">
              <?php echo esc_html($label_submit); ?> / 提交
            </button>
          </div>
        </form>
      </div>

      <!-- RIGHT: Direct Concierge -->
      <aside class="hireai-c-concierge" aria-label="<?php echo esc_attr($is_en ? 'Direct concierge' : '专属管家'); ?>">
        <h3><?php echo esc_html($concierge_head); ?></h3>
        <p class="hireai-c-concierge__desc">
          <?php echo esc_html($concierge_desc); ?>
        </p>

        <a class="hireai-c-email" href="mailto:<?php echo esc_attr($contact_email); ?>">
          <span aria-hidden="true">✉</span>
          <?php echo esc_html($contact_email); ?>
        </a>

        <div class="hireai-c-qr-row<?php echo count($qr_items) === 1 ? ' hireai-c-qr-row--single' : ''; ?>">
          <?php foreach ($qr_items as $qr_item) : ?>
          <div class="hireai-c-qr-item">
            <div class="hireai-c-qr-box">
              <?php if ($qr_item['image'] !== '') : ?>
                <?php echo hireai_image_tag([
                    'src'      => $qr_item['image'],
                    'alt'      => $qr_item['alt'],
                    'sizes'    => '128px',
                    'loading'  => 'lazy',
                    'decoding' => 'async',
                    'width'    => 128,
                    'height'   => 128,
                ]); ?>
              <?php else : ?>
                <span class="hireai-c-qr-placeholder">[QR]</span>
              <?php endif; ?>
            </div>
            <span class="hireai-c-qr-label"><?php echo esc_html($qr_item['label']); ?></span>
          </div>
          <?php endforeach; ?>
        </div>

      </aside>

    </div>
  </section>

  <!-- ============================================================
       3b. Bottom CTA — v3.14.23
       ============================================================ -->
  <section class="hireai-c-cta" aria-labelledby="hireai-c-cta-title">
    <span class="hireai-c-cta__kicker"><?php echo esc_html($contact_cta_kicker); ?></span>
    <h2 id="hireai-c-cta-title" class="hireai-c-cta__title"><?php echo esc_html($contact_cta_title); ?></h2>
    <p class="hireai-c-cta__subtitle"><?php echo esc_html($contact_cta_subtitle); ?></p>
    <div class="hireai-c-cta__actions">
      <a class="hireai-c-cta__btn hireai-c-cta__btn--primary" href="<?php echo esc_url(hireai_localized_url($contact_cta_primary_url)); ?>"><?php echo esc_html($contact_cta_primary_label); ?></a>
      <a class="hireai-c-cta__btn hireai-c-cta__btn--ghost" href="<?php echo esc_url(hireai_localized_url($contact_cta_secondary_url)); ?>"><?php echo esc_html($contact_cta_secondary_label); ?></a>
    </div>
  </section>

  <!-- ============================================================
       4. Invite & Earn — 联系页底部
       ============================================================ -->
  <section class="hireai-c-invite" id="invite-earn" aria-labelledby="hireai-c-invite-title">
    <header>
      <span class="hireai-c-invite__kicker"><?php echo esc_html($invite_kicker); ?></span>
      <h2 id="hireai-c-invite-title" class="hireai-c-invite__title"><?php echo esc_html($invite_title); ?></h2>
      <p class="hireai-c-invite__subtitle"><?php echo esc_html($invite_subtitle); ?></p>
    </header>

    <div class="hireai-c-invite__row">
      <?php if ($invite_has_link) : ?>
        <div class="hireai-c-invite__code">
          <code id="hireai-invite-code"><?php echo esc_html($invite_public_url); ?></code>
        </div>
        <button class="hireai-c-invite__copy" type="button" data-copy-value="<?php echo esc_attr($invite_public_url); ?>" data-copied="<?php echo esc_attr($is_en ? 'Copied' : '已复制'); ?>">
          <?php echo function_exists('hireai_svg') ? hireai_svg('content-copy', 14) : ''; ?>
          <span><?php echo esc_html($invite_copy_text); ?></span>
        </button>
        <?php if ($invite_account_url !== '') : ?>
          <a class="hireai-c-invite__cta hireai-c-invite__cta--ghost" href="<?php echo esc_url($invite_account_url); ?>"><?php echo esc_html($is_en ? 'View My Invites' : '查看我的邀请'); ?></a>
        <?php endif; ?>
      <?php else : ?>
        <div class="hireai-c-invite__code hireai-c-invite__code--hint">
          <span><?php echo esc_html($is_logged_in
            ? ($is_en ? 'Open My Invites to view your exclusive invite code.' : '请前往「我的邀请」查看您的专属邀请码。')
            : ($is_en ? 'Sign up to get your exclusive invite code' : '注册后即可获取您的专属邀请码')); ?></span>
        </div>
        <?php if ($is_logged_in && $invite_account_url !== '') : ?>
          <a class="hireai-c-invite__cta hireai-c-invite__cta--primary" href="<?php echo esc_url($invite_account_url); ?>"><?php echo esc_html($is_en ? 'View My Invites' : '查看我的邀请'); ?></a>
        <?php elseif (!$is_logged_in) : ?>
          <a class="hireai-c-invite__cta hireai-c-invite__cta--primary" href="<?php echo esc_url($invite_signup_url); ?>"><?php echo esc_html($is_en ? 'Sign Up / Log In' : '注册 / 登录'); ?></a>
        <?php endif; ?>
      <?php endif; ?>
    </div>

    <p class="hireai-c-invite__reward-label">
      <?php
      $reward_label_html = $invite_reward_amount !== '' && strpos($invite_reward_label, $invite_reward_amount) !== false
        ? str_replace(esc_html($invite_reward_amount), '<span class="hireai-c-invite__reward">' . esc_html($invite_reward_amount) . '</span>', esc_html($invite_reward_label))
        : esc_html($invite_reward_label);
      echo wp_kses($reward_label_html, ['span' => ['class' => []]]);
      ?>
    </p>

    <?php if ($invite_settlement_note !== '') : ?>
      <p class="hireai-c-invite__settlement"><?php echo esc_html($invite_settlement_note); ?></p>
    <?php endif; ?>

    <ol class="hireai-c-invite__steps" aria-label="<?php echo esc_attr($invite_steps_label); ?>">
      <?php foreach ($invite_steps as $step) :
        $step_no = (string) ($step['step_no'] ?? '');
        $step_text = (string) ($is_en ? ($step['step_en'] ?? '') : ($step['step_zh'] ?? ''));
        if ($invite_reward_amount !== '' && strpos($step_text, $invite_reward_amount) !== false) {
          $rendered = str_replace(
            esc_html($invite_reward_amount),
            '<span class="hireai-c-invite__reward">' . esc_html($invite_reward_amount) . '</span>',
            esc_html($step_text)
          );
        } else {
          $rendered = esc_html($step_text);
        }
      ?>
        <li class="hireai-c-invite__step">
          <span class="hireai-c-invite__step-no"><?php echo esc_html($step_no); ?></span>
          <p class="hireai-c-invite__step-text"><?php echo wp_kses($rendered, ['span' => ['class' => []]]); ?></p>
        </li>
      <?php endforeach; ?>
    </ol>
  </section>

</main>

<script>
(function () {
  var button = document.querySelector('.hireai-c-invite__copy');
  if (!button) return;
  button.addEventListener('click', function () {
    var text = button.getAttribute('data-copy-value') || '';
    if (!text) {
      var target = document.getElementById(button.getAttribute('data-copy-target') || '');
      text = target ? (target.textContent || '').trim() : '';
    }
    if (!text) return;
    function done() {
      var label = button.querySelector('span');
      if (!label) return;
      var original = label.textContent;
      label.textContent = button.getAttribute('data-copied') || 'Copied';
      window.setTimeout(function () { label.textContent = original; }, 1800);
    }
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(done).catch(function () {
        var textarea = document.createElement('textarea');
        textarea.value = text;
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        textarea.remove();
        done();
      });
      return;
    }
    var textarea = document.createElement('textarea');
    textarea.value = text;
    document.body.appendChild(textarea);
    textarea.select();
    document.execCommand('copy');
    textarea.remove();
    done();
  });
})();
</script>

<?php
get_footer();
