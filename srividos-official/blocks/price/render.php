<?php
/**
 * The library price.
 *
 * @package SriVideos
 *
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$sv_settings = sri_videos_settings();
$sv_price    = (float) $sv_settings['price'];
$sv_was      = (float) $sv_settings['was_price'];
$sv_kind     = (string) $attributes['kind'];
$sv_dec      = ! empty( $attributes['decimals'] );

if ( 'was' === $sv_kind ) {
	if ( $sv_was <= $sv_price ) {
		return;
	}

	printf(
		'<s %1$s>%2$s</s>',
		get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput
		esc_html( sri_videos_price( $sv_was, $sv_dec ) )
	);
	return;
}

if ( 'saving' === $sv_kind ) {
	if ( $sv_was <= $sv_price ) {
		return;
	}

	printf(
		'<span %1$s>%2$s</span>',
		get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput
		esc_html( sri_videos_price( $sv_was - $sv_price, $sv_dec ) )
	);
	return;
}

$sv_was_html = '';

if ( ! empty( $attributes['showWas'] ) && $sv_was > $sv_price ) {
	$sv_was_html = '<small>' . esc_html( sri_videos_price( $sv_was, $sv_dec ) ) . '</small>';
}

printf(
	'<span %1$s>%2$s%3$s</span>',
	get_block_wrapper_attributes( array( 'class' => empty( $attributes['inline'] ) ? 'access-price' : '' ) ), // phpcs:ignore WordPress.Security.EscapeOutput
	esc_html( sri_videos_price( $sv_price, $sv_dec ) ),
	$sv_was_html // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
);
