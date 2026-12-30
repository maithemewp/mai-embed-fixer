<?php

declare(strict_types=1);

namespace Mai\EmbedFixer;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * The social networks this plugin knows how to embed.
 *
 * Everything that differs between networks lives here, so adding a network
 * means adding a case and its match arms. None of the matches has a default,
 * so a missing arm throws UnhandledMatchError instead of quietly doing nothing.
 *
 * @since 0.3.0
 */
enum Network: string {
	case Instagram = 'instagram';
	case Twitter   = 'twitter';

	/**
	 * Get the network for a url, from its host.
	 *
	 * x.com is the same network as twitter.com since the rebrand, and links
	 * pasted today almost always use x.com, so both map to Twitter.
	 *
	 * @since 0.3.0
	 *
	 * @param string $url The url to check.
	 *
	 * @return self|null The network, or null if the host isn't one we handle.
	 */
	public static function from_url( string $url ): ?self {
		$host = strtolower( (string) parse_url( $url, PHP_URL_HOST ) );
		$host = (string) preg_replace( '/^(www|mobile)\./', '', $host );

		return match ( $host ) {
			'instagram.com'        => self::Instagram,
			'twitter.com', 'x.com' => self::Twitter,
			default                => null,
		};
	}

	/**
	 * Get the url the network's script can embed, or null if the url isn't a single post.
	 *
	 * Profile, hashtag and explore links share the host but have nothing to
	 * embed, so converting them would leave an empty frame. Those return null
	 * and the original content is kept.
	 *
	 * Instagram's script builds its iframe from the url plus `embed/captioned/`.
	 * Its share button gives links with the account name in the path, like
	 * `instagram.com/{user}/p/{id}/`, and the embed page for that shape 404s,
	 * redirects to the homepage, and is refused in an iframe. The same is true
	 * of `/reels/{id}/`. So Instagram urls are rewritten to
	 * `https://www.instagram.com/{p|reel|tv}/{id}/`, dropping everything after the id.
	 *
	 * @since 0.3.0
	 *
	 * @param string $url The url.
	 *
	 * @return string|null
	 */
	public function permalink( string $url ): ?string {
		$path = (string) parse_url( $url, PHP_URL_PATH );

		return match ( $this ) {
			self::Instagram => preg_match( '#^/(?:[^/]+/)?(p|reels?|tv)/([A-Za-z0-9_-]+)#', $path, $matches )
				? sprintf( 'https://www.instagram.com/%s/%s/', 'reels' === $matches[1] ? 'reel' : $matches[1], $matches[2] )
				: null,
			self::Twitter   => preg_match( '#^/(?:[^/]+|i/web)/status(?:es)?/\d+#', $path ) ? $url : null,
		};
	}

	/**
	 * Get the blockquote class the network's script looks for.
	 *
	 * @since 0.3.0
	 *
	 * @return string
	 */
	public function blockquote_class(): string {
		return match ( $this ) {
			self::Instagram => 'instagram-media',
			self::Twitter   => 'twitter-tweet',
		};
	}

	/**
	 * Get the script tag that turns the blockquotes into embeds.
	 *
	 * @since 0.3.0
	 *
	 * @return string
	 */
	public function script(): string {
		return match ( $this ) {
			self::Instagram => '<script async class="mai-instagram-script" src="//www.instagram.com/embed.js" charset="utf-8"></script>',
			self::Twitter   => '<script async class="mai-twitter-script" src="https://platform.twitter.com/widgets.js" charset="utf-8"></script>',
		};
	}

	/**
	 * Get a regex fragment that matches the script's src, for finding copies already in the content.
	 *
	 * @since 0.3.0
	 *
	 * @return string
	 */
	public function script_pattern(): string {
		return match ( $this ) {
			self::Instagram => 'www\.instagram\.com\/embed\.js',
			self::Twitter   => 'platform\.twitter\.com\/widgets\.js',
		};
	}

	/**
	 * Get the embed markup for a permalink.
	 *
	 * The url is also the link text inside the blockquote, so readers still
	 * get a link to the post when an ad blocker or consent tool stops the
	 * network's script.
	 *
	 * @since 0.3.0
	 *
	 * @param string $permalink A url from permalink().
	 *
	 * @return string
	 */
	public function embed( string $permalink ): string {
		$attributes = match ( $this ) {
			self::Instagram => sprintf( ' data-instgrm-captioned data-instgrm-permalink="%s" data-instgrm-version="14"', esc_url( $permalink ) ),
			self::Twitter   => ' data-lang="en"',
		};

		return sprintf(
			'<figure class="wp-embed-%1$s" style="width:100%%;max-width:540px;"><blockquote class="%2$s" style="width:100%%;"%3$s><a href="%4$s">%5$s</a></blockquote></figure>',
			$this->value,
			$this->blockquote_class(),
			$attributes,
			esc_url( $permalink ),
			esc_html( $permalink )
		);
	}
}
