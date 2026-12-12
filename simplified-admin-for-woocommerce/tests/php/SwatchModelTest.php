<?php
/**
 * Tests for the storefront swatch rules.
 *
 * @package SimplifiedAdmin
 */

use PHPUnit\Framework\TestCase;
use SimplifiedAdmin\Storefront\SwatchModel;

/**
 * SwatchModel decides when swatches show and how values are ordered.
 */
final class SwatchModelTest extends TestCase {

	/**
	 * Dropdowns and long lists stay dropdowns.
	 */
	public function test_use_swatches(): void {
		$this->assertTrue( SwatchModel::use_swatches( 'color', 3, 12 ) );
		$this->assertTrue( SwatchModel::use_swatches( 'buttons', 12, 12 ) );
		$this->assertFalse( SwatchModel::use_swatches( 'buttons', 13, 12 ) );
		$this->assertFalse( SwatchModel::use_swatches( 'dropdown', 3, 12 ) );
		$this->assertFalse( SwatchModel::use_swatches( 'color', 0, 12 ) );
		$this->assertFalse( SwatchModel::use_swatches( 'something', 2, 12 ) );
	}

	/**
	 * URL names drop the prefixes unless WordPress already uses the name.
	 */
	public function test_short_name(): void {
		$this->assertSame( 'color', SwatchModel::short_name( 'attribute_pa_color' ) );
		$this->assertSame( 'size', SwatchModel::short_name( 'attribute_size' ) );
		$this->assertSame( 'attribute_pa_name', SwatchModel::short_name( 'attribute_pa_name', array( 'name', 'p' ) ) );
		$this->assertSame( 'attribute_', SwatchModel::short_name( 'attribute_' ) );
	}

	/**
	 * Only very light colours get an outline.
	 */
	public function test_is_light(): void {
		$this->assertTrue( SwatchModel::is_light( '#ffffff' ) );
		$this->assertTrue( SwatchModel::is_light( '#F5F5F0' ) );
		$this->assertFalse( SwatchModel::is_light( '#1a1a1a' ) );
		$this->assertFalse( SwatchModel::is_light( '#d6c4a8' ) );
		$this->assertFalse( SwatchModel::is_light( 'white' ) );
	}

	/**
	 * Low stock needs tracked stock above zero and at or under the threshold.
	 */
	public function test_is_low(): void {
		$this->assertTrue( SwatchModel::is_low( 3, 5 ) );
		$this->assertTrue( SwatchModel::is_low( 5, 5 ) );
		$this->assertFalse( SwatchModel::is_low( 6, 5 ) );
		$this->assertFalse( SwatchModel::is_low( 0, 5 ) );
		$this->assertFalse( SwatchModel::is_low( null, 5 ) );
	}

	/**
	 * Editor order wins; values the editor does not know come last as text.
	 */
	public function test_ordered_values(): void {
		$values = array(
			array( 'key' => 'black', 'label' => 'Black', 'color' => '#111111' ),
			array( 'key' => 'white', 'label' => 'White', 'color' => '#ffffff' ),
			array( 'key' => 'sand', 'label' => 'Sand', 'color' => '#d6c4a8' ),
		);
		$out    = SwatchModel::ordered_values( $values, array( 'sand', 'extra', 'black' ) );
		$this->assertSame( array( 'black', 'sand', 'extra' ), array_column( $out, 'key' ) );
		$this->assertNull( $out[2]['color'] );
		$this->assertSame( 'extra', $out[2]['label'] );
	}
}
