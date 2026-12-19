<?php

declare(strict_types=1);

namespace Mai\EmbedFixer;

use WP_HTML_Tag_Processor;
use YahnisElsts\PluginUpdateChecker\v6\PucFactory;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Get the embed markup for a url, or null if the url isn't a post we can embed.
 *
 * @since 0.2.0
 * @since 0.3.0 Takes only a url, and returns null for urls we don't handle.
 *
 * @param string $url The url.
 *
 * @return string|null
 */
function get_embed( string $url ): ?string {
	$network   = Network::from_url( $url );
	$permalink = $network?->permalink( $url );

	return $permalink ? $network->embed( $permalink ) : null;
}

add_filter( 'render_block_core/embed', __NAMESPACE__ . '\convert_embeds', 20, 2 );
/**
 * Convert embed blocks to their social media equivalents.
 *
 * Instagram's oEmbed endpoint is gone and Twitter's is unreliable, so the
 * saved block often holds nothing but the bare url. We swap the whole block
 * for the network's own blockquote markup, which its script turns into the
 * real embed in the browser.
 *
 * The block's url attribute is the source of truth, so the incoming content
 * is replaced outright and never needs to be a string.
 *
 * @since 0.1.0
 * @since 0.3.0 Handles x.com and mobile. hosts, and skips urls that aren't a single post.
 *
 * @param mixed $block_content The content of the block.
 * @param array $block         The block data.
 *
 * @return mixed The content of the block.
 */
function convert_embeds( mixed $block_content, array $block ): mixed {
	return get_embed( (string) ( $block['attrs']['url'] ?? '' ) ) ?? $block_content;
}

add_filter( 'do_shortcode_tag', __NAMESPACE__ . '\convert_embed_shortcode', 10, 4 );
/**
 * Convert the [embed] shortcode to the proper social media embed format.
 *
 * Classic content goes through the shortcode instead of the block, so it
 * needs the same swap. The url is the shortcode's content, or its `src`
 * attribute, the same places core reads it from. We don't read it from the
 * output, because when oEmbed works the first link there can be a hashtag
 * or mention instead of the post.
 *
 * @since 0.2.0
 * @since 0.3.0 Reads the url from the shortcode, and returns the original output for urls we don't handle.
 *
 * @param mixed        $output The output from the shortcode. Any shortcode's callback lands here, and some return null or false.
 * @param string       $tag    The name of the shortcode.
 * @param array|string $attr   The shortcode attributes, or an empty string when there are none.
 * @param array        $m      The regex match for the shortcode. Index 5 is its content.
 *
 * @return mixed The modified output.
 */
function convert_embed_shortcode( mixed $output, string $tag, array|string $attr = '', array $m = [] ): mixed {
	if ( 'embed' !== $tag ) {
		return $output;
	}

	$url = trim( (string) ( $m[5] ?? '' ) ) ?: (string) ( is_array( $attr ) ? $attr['src'] ?? '' : '' );

	return get_embed( $url ) ?? $output;
}

add_filter( 'the_content', __NAMESPACE__ . '\add_scripts', 30, 1 );
/**
 * Add each network's script to singular posts that have one of its embeds.
 *
 * Embeds pasted from the networks often bring their own script tag, so a
 * post can end up loading the same script several times. We remove every
 * copy and add one back, before the first of our embeds, or at the end if
 * there is none of ours (e.g. only a custom HTML embed).
 *
 * If a regex fails (a huge post can hit PCRE's limits), the post is
 * returned untouched rather than blanked.
 *
 * @since 0.1.0
 * @since 0.3.0 Returns the original content if a regex fails.
 *
 * @param mixed $content The content of the post. Another filter may have broken it, so it isn't trusted to be a string.
 *
 * @return mixed The content of the post.
 */
function add_scripts( mixed $content ): mixed {
	if ( ! is_string( $content ) || ! is_main_query() || ! in_the_loop() || ! is_singular() ) {
		return $content;
	}

	$original = $content;

	foreach ( Network::cases() as $network ) {
		$tags = new WP_HTML_Tag_Processor( $content );

		if ( ! $tags->next_tag( [ 'tag_name' => 'blockquote', 'class_name' => $network->blockquote_class() ] ) ) {
			continue;
		}

		// Remove every existing copy of the script. We add one back below.
		$content = preg_replace( '/<script[^>]*src="[^"]*' . $network->script_pattern() . '[^"]*"[^>]*><\/script>/', '', $content );

		if ( null === $content ) {
			return $original;
		}

		// Add the script before our first embed figure, or at the end if there isn't one.
		$figure  = '/(<figure[^>]*class="[^"]*wp-embed-' . $network->value . '[^"]*"[^>]*>)/';
		$updated = preg_replace( $figure, $network->script() . '$1', $content, 1 );

		if ( null === $updated ) {
			return $original;
		}

		$content = $updated === $content ? $content . $network->script() : $updated;
	}

	return $content;
}

add_action( 'plugins_loaded', __NAMESPACE__ . '\updater' );
/**
 * Setup the updater.
 *
 * composer require yahnis-elsts/plugin-update-checker
 *
 * @since 0.1.0
 *
 * @uses https://github.com/YahnisElsts/plugin-update-checker/
 *
 * @return void
 */
function updater(): void {
	// Setup the updater.
	$updater = PucFactory::buildUpdateChecker( 'https://github.com/maithemewp/mai-embed-fixer/', MAI_EMBED_FIXER_FILE, 'mai-embed-fixer' );

	// Maybe set github api token.
	if ( defined( 'MAI_GITHUB_API_TOKEN' ) ) {
		$updater->setAuthentication( MAI_GITHUB_API_TOKEN );
	}

	// Add icons for Dashboard > Updates screen.
	if ( function_exists( 'mai_get_updater_icons' ) && $icons = mai_get_updater_icons() ) {
		$updater->addResultFilter(
			function ( $info ) use ( $icons ) {
				$info->icons = $icons;
				return $info;
			}
		);
	}
}
