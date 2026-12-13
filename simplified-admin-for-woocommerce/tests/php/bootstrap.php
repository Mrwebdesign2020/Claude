<?php
/**
 * PHPUnit bootstrap: pure classes only, no WordPress needed.
 *
 * @package SimplifiedAdmin
 */

require_once dirname( __DIR__, 2 ) . '/vendor/autoload.php';
require_once dirname( __DIR__, 2 ) . '/includes/Palette.php';
require_once dirname( __DIR__, 2 ) . '/includes/Menu/MenuBuilder.php';
require_once dirname( __DIR__, 2 ) . '/includes/Menu/Presets.php';
require_once dirname( __DIR__, 2 ) . '/includes/Menu/Profiles.php';
require_once dirname( __DIR__, 2 ) . '/includes/Menu/Catalog.php';
require_once dirname( __DIR__, 2 ) . '/includes/Setup/Plan.php';
require_once __DIR__ . '/MenuBuilderTest.php';
require_once dirname( __DIR__, 2 ) . '/includes/Variations/Payload.php';
require_once dirname( __DIR__, 2 ) . '/includes/Products/StockSummary.php';
require_once dirname( __DIR__, 2 ) . '/includes/Storefront/SwatchModel.php';
require_once dirname( __DIR__, 2 ) . '/includes/Orders/OrderFormat.php';
require_once dirname( __DIR__, 2 ) . '/includes/Usage/Report.php';
