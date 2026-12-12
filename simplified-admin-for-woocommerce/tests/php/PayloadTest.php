<?php
/**
 * Tests for the variations editor payload validation.
 *
 * @package SimplifiedAdmin
 */

use PHPUnit\Framework\TestCase;
use SimplifiedAdmin\Variations\Payload;

/**
 * Payload::normalize and its helpers.
 */
final class PayloadTest extends TestCase {

	/**
	 * A T-shirt with colour (global) and size (custom).
	 */
	private function tshirt(): array {
		return array(
			'attributes' => array(
				array(
					'uid'      => 'pa_color',
					'name'     => 'Color',
					'taxonomy' => 'pa_color',
					'display'  => 'color',
					'values'   => array(
						array( 'key' => 'black', 'label' => 'Black', 'color' => '#1d2327' ),
						array( 'key' => 'Sand', 'label' => 'Sand', 'color' => 'nope' ),
					),
				),
				array(
					'uid'    => 'size',
					'name'   => 'Size',
					'values' => array(
						array( 'key' => 'S', 'label' => 'S' ),
						array( 'key' => 'M', 'label' => 'M' ),
					),
				),
			),
			'variations' => array(
				array(
					'id'            => 12,
					'attributes'    => array( 'pa_color' => 'black', 'size' => 'S' ),
					'regular_price' => '29.95',
					'sale_price'    => '',
					'sku'           => 'TS-BLK-S',
					'stock'         => '18',
				),
				array(
					'attributes'    => array( 'pa_color' => 'Sand', 'size' => 'M' ),
					'regular_price' => '34.95',
					'stock'         => '',
				),
			),
		);
	}

	public function test_normalizes_a_valid_payload(): void {
		$result = Payload::normalize( $this->tshirt() );

		$this->assertCount( 2, $result['attributes'] );
		$this->assertSame( '#1D2327', $result['attributes'][0]['values'][0]['color'] );
		$this->assertNull( $result['attributes'][0]['values'][1]['color'] );
		$this->assertSame( 'dropdown', $result['attributes'][1]['display'] );
		$this->assertSame( '', $result['attributes'][1]['taxonomy'] );

		$this->assertSame( 12, $result['variations'][0]['id'] );
		$this->assertSame( 18, $result['variations'][0]['stock'] );
		$this->assertSame( 0, $result['variations'][1]['id'] );
		$this->assertNull( $result['variations'][1]['stock'] );
		$this->assertSame( '', $result['variations'][1]['sale_price'] );
		$this->assertTrue( $result['variations'][1]['enabled'] );
		$this->assertSame( '', $result['variations'][1]['weight'] );
		$this->assertSame( 0, $result['variations'][1]['shipping_class'] );
		$this->assertSame( array(), $result['attributes'][0]['values'][0]['gallery'] );
	}

	public function test_keeps_shipping_details_and_value_photos(): void {
		$data                                     = $this->tshirt();
		$data['variations'][0]                   += array(
			'enabled'        => false,
			'weight'         => '0,25',
			'length'         => '30',
			'shipping_class' => '7',
			'description'    => ' Organic cotton. ',
		);
		$data['attributes'][0]['values'][0]      += array(
			'image_id' => '41',
			'gallery'  => array( 41, '42', 41, 0, array( 'id' => 43 ) ),
		);
				$data['attributes'][1]['reordered'] = true;
		$result                            = Payload::normalize( $data );

		$this->assertFalse( $result['attributes'][0]['reorder'] );
		$this->assertTrue( $result['attributes'][1]['reorder'] );
		$this->assertFalse( $result['variations'][0]['enabled'] );
		$this->assertSame( '0.25', $result['variations'][0]['weight'] );
		$this->assertSame( '30', $result['variations'][0]['length'] );
		$this->assertSame( 7, $result['variations'][0]['shipping_class'] );
		$this->assertSame( 'Organic cotton.', $result['variations'][0]['description'] );
		$this->assertSame( 41, $result['attributes'][0]['values'][0]['image_id'] );
		$this->assertSame( array( 41, 42, 43 ), $result['attributes'][0]['values'][0]['gallery'] );
	}

	/**
	 * Broken payloads and the message each one gets.
	 */
	public static function invalid(): array {
		return array(
			'attribute without name'   => array( fn( $d ) => array_replace_recursive( $d, array( 'attributes' => array( 1 => array( 'name' => ' ' ) ) ) ), 'needs a name' ),
			'two attributes same name' => array( fn( $d ) => array_replace_recursive( $d, array( 'attributes' => array( 1 => array( 'name' => 'color' ) ) ) ), 'two attributes called' ),
			'attribute without values' => array(
				function ( $d ) {
					$d['attributes'][1]['values'] = array();
					return $d;
				},
				'at least one value',
			),
			'unknown value'            => array( fn( $d ) => array_replace_recursive( $d, array( 'variations' => array( 0 => array( 'attributes' => array( 'size' => 'XXL' ) ) ) ) ), 'no valid Size' ),
			'duplicate combination'    => array( fn( $d ) => array_replace_recursive( $d, array( 'variations' => array( 1 => array( 'attributes' => array( 'pa_color' => 'black', 'size' => 'S' ) ) ) ) ), 'same attributes' ),
			'bad price'                => array( fn( $d ) => array_replace_recursive( $d, array( 'variations' => array( 0 => array( 'regular_price' => '29,95' ) ) ) ), 'not a valid price' ),
			'sale not lower'           => array( fn( $d ) => array_replace_recursive( $d, array( 'variations' => array( 0 => array( 'sale_price' => '29.95' ) ) ) ), 'lower than the price' ),
			'bad stock'                => array( fn( $d ) => array_replace_recursive( $d, array( 'variations' => array( 0 => array( 'stock' => '2.5' ) ) ) ), 'not a valid stock' ),
			'duplicate sku'            => array( fn( $d ) => array_replace_recursive( $d, array( 'variations' => array( 1 => array( 'sku' => 'TS-BLK-S' ) ) ) ), 'same SKU' ),
			'same label twice'         => array(
				function ( $d ) {
					$d['attributes'][0]['values'][] = array( 'key' => 'BLACK', 'label' => 'black' );
					return $d;
				},
				'listed twice',
			),
			'bad weight'               => array( fn( $d ) => array_replace_recursive( $d, array( 'variations' => array( 0 => array( 'weight' => 'heavy' ) ) ) ), 'not a valid weight' ),
			'bad taxonomy'             => array( fn( $d ) => array_replace_recursive( $d, array( 'attributes' => array( 0 => array( 'taxonomy' => 'category' ) ) ) ), 'Unknown attribute taxonomy' ),
		);
	}

	/**
	 * @dataProvider invalid
	 *
	 * @param callable $break   Changes the valid payload.
	 * @param string   $message Part of the expected message.
	 */
	public function test_rejects_invalid_payloads( callable $break, string $message ): void {
		$this->expectException( InvalidArgumentException::class );
		$this->expectExceptionMessage( $message );
		Payload::normalize( $break( $this->tshirt() ) );
	}

	/**
	 * A product with as many values as $count, one variation per value.
	 *
	 * @param int $count Number of values.
	 */
	private function numbered( int $count ): array {
		$values = array();
		for ( $i = 0; $i < $count; $i++ ) {
			$values[] = array( 'key' => "v$i" );
		}
		return array(
			'attributes' => array(
				array(
					'uid'    => 'n',
					'name'   => 'Number',
					'values' => $values,
				),
			),
			'variations' => array_map( fn( $v ) => array( 'attributes' => array( 'n' => $v['key'] ) ), $values ),
		);
	}

	public function test_higher_limit_for_products_that_already_have_more(): void {
		$this->assertCount( 320, Payload::normalize( $this->numbered( 320 ), 320 )['variations'] );
		$this->expectExceptionMessage( 'at most 320' );
		Payload::normalize( $this->numbered( 321 ), 320 );
	}

	public function test_too_many_variations(): void {
		$values = array();
		for ( $i = 0; $i <= Payload::MAX_VARIATIONS; $i++ ) {
			$values[] = array( 'key' => "v$i" );
		}
		$data = array(
			'attributes' => array(
				array(
					'uid'    => 'n',
					'name'   => 'Number',
					'values' => $values,
				),
			),
			'variations' => array_map( fn( $v ) => array( 'attributes' => array( 'n' => $v['key'] ) ), $values ),
		);
		$this->expectExceptionMessage( 'at most 250' );
		Payload::normalize( $data );
	}

	public function test_helpers(): void {
		$this->assertSame( '', Payload::price( ' ' ) );
		$this->assertSame( '10', Payload::price( '10' ) );
		$this->assertSame( 0, Payload::stock( '0' ) );
		$this->assertNull( Payload::stock( '' ) );
		$this->assertSame( '#ABCDEF', Payload::color( '#abcdef' ) );
		$this->assertNull( Payload::color( 'red' ) );
	}
}
