<?php

/**
 * Plugin Name:       Mai Embed Fixer
 * Plugin URI:        https://bizbudding.com/
 * Description:       Attempts to fix twitter/x and instagram embeds that aren't working in WordPress.
 * Version:           0.3.2
 * Requires at least: 6.2
 * Tested up to:      7.2
 * Requires PHP:      8.1
 *
 * Author:            BizBudding
 * Author URI:        https://bizbudding.com
 */

declare(strict_types=1);

namespace Mai\EmbedFixer;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) exit;

if (
	is_readable( __DIR__ . '/php-guard.php' )
	&& ! ( require __DIR__ . '/php-guard.php' )(
		'8.1',
		'Mai Embed Fixer'
	)
) {
	return;
}

// This file must parse on PHP 7.4 so the guard above can run. Code lives in inc/.
define( 'MAI_EMBED_FIXER_FILE', __FILE__ );

// Load vendor files.
require_once __DIR__ . '/vendor/autoload.php';

// Load plugin files.
require_once __DIR__ . '/inc/classes/Network.php';
require_once __DIR__ . '/inc/functions.php';
