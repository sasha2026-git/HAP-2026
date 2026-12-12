<?php
/**
 * 数字员工行（文章驱动版） — Lookbook V2
 * @param array $args { index: 序号(1起) }
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$index  = isset( $args['index'] ) ? (int) $args['index'] : 1;
$suffix = function_exists( 'hireai_lang_suffix' ) ? hireai_lang_suffix() : '';
$is_zh  = ( '_zh' === $suffix );

$kicker  = '';
$cats    = get_the_category();
foreach ( (array) $cats as $c ) { if ( 'ai-employee' === $c->slug ) { $kicker = $c->name; break; } }
$kicker  = lookbook_field( 'lookbook_kicker', $kicker ? $kicker : ( $is_zh ? '数字员工' : 'Digital Employee' ) );
$btn     = lookbook_field( 'lookbook_button_text', $is_zh ? '了解详情' : 'Learn More' );
$style   = get_field( 'lookbook_button_style' ); if ( empty( $style ) ) { $style = 'auto'; }
if ( 'auto' === $style ) { $style = ( 0 === $index % 2 ) ? 'outline' : 'primary'; }
// hireai_link() 自动追加 _zh/_en 后缀 — 中文/英文按钮可指向不同 URL
$link_arr = function_exists( 'hireai_link' ) ? hireai_link( 'lookbook_link', '', $is_zh ? '了解详情' : 'Learn More' ) : null;
if ( ! empty( $link_arr['url'] ) ) {
    $url = $link_arr['url'];
} elseif ( get_the_ID() ) {
    // 数字员工卡片默认跳转：/employee/<post_name>/ (Aurelian Prime 详情页)
    $url = hireai_localized_url( home_url( '/employee/' . get_post_field( 'post_name', get_the_ID() ) . '/' ) );
} else {
    $url = get_permalink();
}
$img = get_the_post_thumbnail_url( get_the_ID(), 'large' );
if ( ! $img ) { $img = lookbook_img( 'service-' . min( $index, 5 ) . '.png' ); }
$title = get_the_title();
$desc  = get_the_excerpt();
if ( empty( $desc ) ) { $desc = wp_trim_words( strip_tags( get_the_content() ), 34, '…' ); }
$num   = str_pad( (string) $index, 2, '0', STR_PAD_LEFT );
?>
<article class="lb-row <?php echo ( 0 === $index % 2 ) ? 'lb-row--reverse' : ''; ?>" data-lb-reveal>
	<div class="lb-row__media">
		<div class="lb-row__border" aria-hidden="true"></div>
		<?php echo hireai_image_tag([
			'src'      => $img,
			'alt'      => $title,
			'class'    => 'lb-row__image',
			'sizes'    => '(max-width: 782px) 100vw, 50vw',
			'loading'  => 'lazy',
			'decoding' => 'async',
		]); ?>
	</div>
	<div class="lb-row__text">
		<p class="lb-row__kicker"><span><?php echo esc_html( $num ); ?></span><span aria-hidden="true"> / </span><span><?php echo esc_html( $kicker ); ?></span></p>
		<h2 class="lb-row__title"><?php echo esc_html( $title ); ?></h2>
		<p class="lb-row__desc"><?php echo esc_html( $desc ); ?></p>
		<a class="lb-btn <?php echo esc_attr( $style === 'outline' ? 'lb-btn--outline' : 'lb-btn--primary' ); ?>" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $btn ); ?></a>
	</div>
</article>
