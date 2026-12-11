<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../' );
}

$GLOBALS['__wp_options']    = array();
$GLOBALS['__wp_actions']    = array();

function get_option( string $option, mixed $default = false ): mixed {
	return $GLOBALS['__wp_options'][ $option ] ?? $default;
}

function add_option( string $option, mixed $value = '', string $deprecated = '', bool|string $autoload = true ): bool {
	if ( isset( $GLOBALS['__wp_options'][ $option ] ) ) {
		return false;
	}
	$GLOBALS['__wp_options'][ $option ] = $value;
	return true;
}

function update_option( string $option, mixed $value, bool|string|null $autoload = null ): bool {
	$GLOBALS['__wp_options'][ $option ] = $value;
	return true;
}

function delete_option( string $option ): bool {
	unset( $GLOBALS['__wp_options'][ $option ] );
	return true;
}

function sanitize_text_field( string $str ): string {
	return trim( strip_tags( $str ) );
}

function sanitize_textarea_field( string $str ): string {
	return trim( strip_tags( $str ) );
}

function sanitize_key( string $key ): string {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) ) ?? '';
}

function sanitize_title( string $title ): string {
	$clean = preg_replace( '/[^a-z0-9\s\-]/', '', strtolower( $title ) ) ?? '';
	$clean = preg_replace( '/[\s\-]+/', '-', trim( $clean ) ) ?? '';
	return trim( $clean, '-' );
}

function sanitize_hex_color( string $color ): ?string {
	if ( preg_match( '/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', trim( $color ), $m ) ) {
		return '#' . strtolower( $m[1] );
	}
	return null;
}

function esc_url_raw( string $url ): string {
	$url = trim( $url );
	return filter_var( $url, FILTER_VALIDATE_URL ) ? $url : '';
}

function esc_url( string $url ): string {
	return htmlspecialchars( esc_url_raw( $url ), ENT_QUOTES, 'UTF-8' );
}

function esc_html( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_attr( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html_e( string $text, string $domain = 'default' ): void {
	echo esc_html( $text );
}

function esc_attr_e( string $text, string $domain = 'default' ): void {
	echo esc_attr( $text );
}

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

function wp_kses_post( string $data ): string {
	return strip_tags( $data, '<p><br><strong><em><b><i><ul><ol><li><a><code><h3><h4><blockquote><img>' );
}

function wp_strip_all_tags( string $text ): string {
	return trim( strip_tags( $text ) );
}

function wpautop( string $text ): string {
	$text = trim( $text );
	if ( '' === $text ) {
		return '';
	}
	if ( str_starts_with( $text, '<p>' ) ) {
		return $text;
	}
	return '<p>' . $text . '</p>';
}

function wp_json_encode( mixed $data, int $flags = 0, int $depth = 512 ): string|false {
	return json_encode( $data, $flags, $depth );
}

function add_action( string $hook, callable $callback, int $priority = 10, int $accepted_args = 1 ): void {
	$GLOBALS['__wp_actions'][ $hook ][] = $callback;
}

function is_admin(): bool {
	return false;
}

function wp_enqueue_style( string $handle ): void {}
function wp_enqueue_script( string $handle ): void {}
function wp_register_style( string $handle, string $src, array $deps = array(), string|bool $ver = false ): void {}
function wp_register_script( string $handle, string $src, array $deps = array(), string|bool $ver = false, bool $in_footer = false ): void {}
function wp_add_inline_style( string $handle, string $data ): void {}
function wp_localize_script( string $handle, string $name, array $data ): void {}
function is_singular(): bool {
	return true;
}
