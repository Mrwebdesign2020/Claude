<?php
/**
 * Status (Figma-component): neutrale pil met een gekleurde stip. Klantlabel uit mrw_kolommen.
 *
 * @var array $args sleutel, label
 */
defined( 'ABSPATH' ) || exit;
?>
<span class="status status--<?php echo esc_attr( sanitize_html_class( $args['sleutel'] ?? '' ) ); ?>"><?php echo esc_html( $args['label'] ?? '' ); ?></span>
