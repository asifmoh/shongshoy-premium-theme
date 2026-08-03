<?php
/**
 * Social locale fixes without touching Knowledge Base routing.
 */
defined( 'ABSPATH' ) || exit;

add_filter(
	'rank_math/opengraph/facebook/og_locale',
	function() {
		return 'bn_BD';
	},
	20
);

add_filter(
	'wpseo_locale',
	function() {
		return 'bn_BD';
	},
	20
);
