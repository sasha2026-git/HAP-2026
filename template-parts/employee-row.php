<?php if (!defined('ABSPATH')) exit;
$index        = isset($args['index']) ? absint($args['index']) : 1;
$kicker       = isset($args['kicker']) ? $args['kicker'] : '';
$button_text  = isset($args['button_text']) ? $args['button_text'] : '';
$button_style = isset($args['button_style']) ? $args['button_style'] : 'filled';
$link         = isset($args['link']) && is_array($args['link']) ? $args['link'] : ['url' => get_permalink(), 'title' => $button_text, 'target' => ''];
$image        = isset($args['image']) ? $args['image'] : '';
$excerpt      = isset($args['excerpt']) ? $args['excerpt'] : '';
$reverse      = !empty($args['reverse']);
$style_class  = $button_style === 'outline' ? 'lookbook-row__button--outline' : 'lookbook-row__button';
$title        = get_the_title();
?>
<article class="lookbook-row<?php echo $reverse ? ' lookbook-row--reverse' : ''; ?>" data-reveal>
	<div class="lookbook-row__media">
		<span class="lookbook-row__frame" aria-hidden="true"></span>
		<a class="lookbook-row__image" href="<?php echo esc_url($link['url']); ?>"<?php echo !empty($link['target']) ? ' target="' . esc_attr($link['target']) . '" rel="noopener"' : ''; ?>>
			<?php echo hireai_image_tag([
				'src'      => $image,
				'alt'      => '',
				'class'    => 'lookbook-row__photo',
				'sizes'    => '(max-width: 782px) 100vw, 50vw',
				'loading'  => 'lazy',
				'decoding' => 'async',
			]); ?>
		</a>
	</div>
	<div class="lookbook-row__content">
		<p class="lookbook-row__eyebrow"><span class="lookbook-row__num"><?php echo esc_html(str_pad($index, 2, '0', STR_PAD_LEFT)); ?></span><span class="lookbook-row__separator" aria-hidden="true">/</span><?php echo esc_html($kicker); ?></p>
		<h2 class="lookbook-row__title"><a href="<?php echo esc_url($link['url']); ?>"<?php echo !empty($link['target']) ? ' target="' . esc_attr($link['target']) . '" rel="noopener"' : ''; ?>><?php echo esc_html($title); ?></a></h2>
		<p class="lookbook-row__description"><?php echo esc_html($excerpt); ?></p>
		<a class="lookbook-row__button <?php echo esc_attr($style_class); ?>" href="<?php echo esc_url($link['url']); ?>"<?php echo !empty($link['target']) ? ' target="' . esc_attr($link['target']) . '" rel="noopener"' : ''; ?>><?php echo esc_html($button_text); ?> <?php echo hireai_svg('east', 16); ?></a>
	</div>
</article>
