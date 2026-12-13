<?php
/**
 * Step 3: map old fields, attributes and categories to the new store.
 * Inputs carry a data-path; mapping.js turns them into one JSON value on save.
 */
defined( 'ABSPATH' ) || exit;

use Relaunch\Admin\Admin;
use Relaunch\Mapping\Mapping;
use Relaunch\Mapping\Targets;
use Relaunch\Mapping\Transforms;
use Relaunch\Scan\Scanner;
use Relaunch\Trial\TrialRun;

$mapping    = Mapping::get();
$report     = Scanner::report();
$targets    = Targets::all();
$attributes = Targets::attributes();
$categories = Targets::categories();
$trial      = TrialRun::report();
$scan_rows  = array_column( $report['fields'], null, 'key' );

$path = function () {
	return esc_attr( wp_json_encode( func_get_args() ) );
};
$conf = function ( $c ) {
	$map = array(
		'high'   => array( 'is-ok', __( 'High', 'relaunch' ) ),
		'medium' => array( 'is-warn', __( 'Medium', 'relaunch' ) ),
		'low'    => array( '', __( 'Low', 'relaunch' ) ),
		'choose' => array( 'is-error', __( 'Choose', 'relaunch' ) ),
		'manual' => array( '', __( 'You', 'relaunch' ) ),
	);
	$m = isset( $map[ $c ] ) ? $map[ $c ] : $map['low'];
	return '<span class="relaunch-badge ' . esc_attr( $m[0] ) . '">' . esc_html( $m[1] ) . '</span>';
};
// Target dropdown, grouped like the new store.
$target_select = function ( $field_key, $selected, $data_path, $with_skip = true ) use ( $targets ) {
	$groups = array();
	foreach ( $targets as $id => $t ) {
		$groups[ $t['group'] ][ $id ] = $t['label'];
	}
	$same = 'meta:' . $field_key;
	$html = '<select class="relaunch-target" data-path="' . $data_path . '">';
	$html .= '<option value="">' . esc_html__( 'Choose a field…', 'relaunch' ) . '</option>';
	if ( $with_skip ) {
		$html .= '<option value="skip"' . selected( $selected, 'skip', false ) . '>' . esc_html__( 'Skip this field', 'relaunch' ) . '</option>';
	}
	if ( $field_key && ! isset( $targets[ $same ] ) ) {
		/* translators: %s: field name */
		$html .= '<option value="' . esc_attr( $same ) . '"' . selected( $selected, $same, false ) . '>' . esc_html( sprintf( __( 'Keep as custom field "%s"', 'relaunch' ), $field_key ) ) . '</option>';
	}
	foreach ( $groups as $group => $items ) {
		$html .= '<optgroup label="' . esc_attr( $group ) . '">';
		foreach ( $items as $id => $label ) {
			$html .= '<option value="' . esc_attr( $id ) . '"' . selected( $selected, $id, false ) . '>' . esc_html( $label ) . '</option>';
		}
		$html .= '</optgroup>';
	}
	return $html . '</select>';
};

// Choices per target, so the browser can rebuild value tables when the target changes.
$choices = array();
foreach ( $targets as $id => $t ) {
	if ( ! empty( $t['choices'] ) ) {
		$choices[ $id ] = $t['choices'];
	} elseif ( 'attribute' === $t['type'] ) {
		$choices[ $id ] = $attributes[ $t['taxonomy'] ]['terms'];
	}
}
$attr_terms = array();
foreach ( $attributes as $tax => $a ) {
	$attr_terms[ "attr:$tax" ] = $a['terms'];
}
$counts = array_count_values( wp_list_pluck( $mapping['fields'], 'confidence' ) );
$stale  = $trial && $trial['mapping_hash'] !== Mapping::hash( $mapping );
?>
<script>window.relaunchMapping = <?php echo wp_json_encode( array( 'choices' => $choices, 'attrTerms' => $attr_terms ) ); ?>;</script>

<div class="notice notice-info inline relaunch-notice">
	<p><?php esc_html_e( 'Suggestions come from fixed rules: same field names, known plugin fields and a Dutch–English word list. Nothing is sent anywhere. Check every row, then run the trial: it writes nothing.', 'relaunch' ); ?></p>
</div>

<form id="relaunch-mapping" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="relaunch_mapping_save">
	<input type="hidden" name="mapping_json" value="">
	<?php wp_nonce_field( 'relaunch_mapping' ); ?>

<div class="relaunch-columns">
	<div class="relaunch-main">

		<div class="relaunch-card">
			<h2><?php esc_html_e( 'Field mapping', 'relaunch' ); ?></h2>
			<p class="relaunch-muted">
				<?php
				/* translators: 1: fields, 2: suggested with high or medium confidence, 3: to choose */
				printf( esc_html__( '%1$d fields · %2$d suggested by rules · %3$d to choose', 'relaunch' ), count( $mapping['fields'] ), ( $counts['high'] ?? 0 ) + ( $counts['medium'] ?? 0 ), $counts['choose'] ?? 0 );
				?>
			</p>
			<table class="widefat relaunch-table relaunch-map">
				<thead><tr>
					<th class="col-old"><?php esc_html_e( 'Old field', 'relaunch' ); ?></th>
					<th><?php esc_html_e( 'New field', 'relaunch' ); ?></th>
					<th class="col-transform"><?php esc_html_e( 'Transform', 'relaunch' ); ?></th>
					<th class="col-conf"><?php esc_html_e( 'Confidence', 'relaunch' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $mapping['fields'] as $key => $row ) :
					$scan    = $scan_rows[ $key ] ?? array( 'samples' => array(), 'fill_rate' => 0, 'type_label' => '' );
					$params  = $row['params'];
					$values  = isset( $params['values'] ) ? $params['values'] : array();
					foreach ( $trial['unmatched'][ $key ] ?? array() as $v => $n ) {
						if ( ! array_key_exists( $v, $values ) ) {
							$values[ $v ] = '';
						}
					}
					if ( ! $values && 'list' === ( $scan['type'] ?? '' ) ) {
						foreach ( \Relaunch\Mapping\Rules::sample_items( $scan['samples'], ',' ) as $v ) {
							$values[ $v ] = '';
						}
					}
					?>
					<tr class="relaunch-map-row" data-key="<?php echo esc_attr( $key ); ?>">
						<td class="col-old">
							<code><?php echo esc_html( $key ); ?></code>
							<span class="relaunch-sample" title="<?php echo esc_attr( implode( "\n", $scan['samples'] ) ); ?>">"<?php echo esc_html( mb_strimwidth( (string) ( $scan['samples'][0] ?? '' ), 0, 40, '…' ) ); ?>" · <?php echo (int) $scan['fill_rate']; ?>%</span>
						</td>
						<td><?php echo $target_select( $key, $row['target'], $path( 'fields', $key, 'target' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?></td>
						<td class="col-transform">
							<select class="relaunch-transform" data-path="<?php echo $path( 'fields', $key, 'transform' ); // phpcs:ignore ?>">
								<?php foreach ( Transforms::NAMES as $t => $label ) : ?>
									<option value="<?php echo esc_attr( $t ); ?>" <?php selected( $row['transform'], $t ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
						<td class="col-conf" title="<?php echo esc_attr( $row['why'] ); ?>"><?php echo $conf( 'skip' === $row['target'] && 'manual' !== $row['confidence'] ? 'low' : $row['confidence'] ); // phpcs:ignore ?></td>
					</tr>
					<tr class="relaunch-params" data-key="<?php echo esc_attr( $key ); ?>">
						<td></td>
						<td colspan="3">
							<div class="relaunch-param" data-for="split">
								<?php foreach ( array( 'n1' => __( '1st number', 'relaunch' ), 'n2' => __( '2nd number', 'relaunch' ), 'n3' => __( '3rd number', 'relaunch' ), 'unit' => __( 'Unit', 'relaunch' ) ) as $slot => $slot_label ) : ?>
									<label><?php echo esc_html( $slot_label ); ?> <?php echo $target_select( '', $params['parts'][ $slot ] ?? '', $path( 'fields', $key, 'params', 'parts', $slot ), false ); // phpcs:ignore ?></label>
								<?php endforeach; ?>
							</div>
							<div class="relaunch-param" data-for="value_table">
								<label><?php esc_html_e( 'Values separated by', 'relaunch' ); ?>
									<select data-path="<?php echo $path( 'fields', $key, 'params', 'separator' ); // phpcs:ignore ?>">
										<option value="" <?php selected( $params['separator'] ?? '', '' ); ?>><?php esc_html_e( 'one value', 'relaunch' ); ?></option>
										<?php foreach ( array( ',', ';', '|', '/' ) as $sep ) : ?>
											<option value="<?php echo esc_attr( $sep ); ?>" <?php selected( $params['separator'] ?? '', $sep ); ?>><?php echo esc_html( $sep ); ?></option>
										<?php endforeach; ?>
									</select>
								</label>
								<table class="relaunch-values" data-target="<?php echo esc_attr( $row['target'] ); ?>">
									<?php foreach ( $values as $old => $new ) : ?>
										<tr>
											<td>"<?php echo esc_html( $old ); ?>"<?php echo isset( $trial['unmatched'][ $key ][ $old ] ) ? ' <span class="relaunch-badge is-warn">' . esc_html__( 'from trial', 'relaunch' ) . '</span>' : ''; ?></td>
											<td>→</td>
											<td><select class="relaunch-value" data-path="<?php echo $path( 'fields', $key, 'params', 'values', (string) $old ); // phpcs:ignore ?>" data-selected="<?php echo esc_attr( $new ); ?>"></select></td>
										</tr>
									<?php endforeach; ?>
								</table>
							</div>
							<div class="relaunch-param" data-for="replace">
								<label><?php esc_html_e( 'Find', 'relaunch' ); ?> <input type="text" data-path="<?php echo $path( 'fields', $key, 'params', 'find' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $params['find'] ?? '' ); ?>"></label>
								<label><?php esc_html_e( 'Replace with', 'relaunch' ); ?> <input type="text" data-path="<?php echo $path( 'fields', $key, 'params', 'replace' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $params['replace'] ?? '' ); ?>"></label>
							</div>
							<div class="relaunch-param" data-for="pick">
								<label><?php esc_html_e( 'Key', 'relaunch' ); ?> <input type="text" placeholder="brand" data-path="<?php echo $path( 'fields', $key, 'params', 'key' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $params['key'] ?? '' ); ?>"></label>
								<?php
								$keys = \Relaunch\Mapping\Rules::sample_keys( $scan['samples'] );
								if ( $keys ) :
									?>
									<span class="relaunch-muted"><?php esc_html_e( 'Keys in the samples:', 'relaunch' ); ?> <?php echo implode( ' ', array_map( function ( $k ) { return '<code>' . esc_html( $k ) . '</code>'; }, $keys ) ); // phpcs:ignore ?></span>
								<?php endif; ?>
							</div>
							<div class="relaunch-param" data-for="fixed">
								<label><?php esc_html_e( 'Value', 'relaunch' ); ?> <input type="text" data-path="<?php echo $path( 'fields', $key, 'params', 'value' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $params['value'] ?? '' ); ?>"></label>
							</div>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<div class="relaunch-card">
			<h2><?php esc_html_e( 'Attributes', 'relaunch' ); ?></h2>
			<p class="relaunch-muted"><?php esc_html_e( 'Map each old attribute to a global attribute of the new store, and each value to a term. Spellings like "Rood", "rood" and "ROOD" can all point to one term.', 'relaunch' ); ?></p>
			<?php foreach ( $mapping['attributes'] as $id => $a ) :
				$values = $a['values'];
				foreach ( $trial['attr_unmatched'][ $id ] ?? array() as $v => $n ) {
					if ( ! array_key_exists( $v, $values ) ) {
						$values[ $v ] = '';
					}
				}
				?>
				<div class="relaunch-attr" data-id="<?php echo esc_attr( $id ); ?>">
					<div class="relaunch-attr-head">
						<strong><?php echo esc_html( $a['name'] ); ?></strong>
						<span class="relaunch-muted"><?php echo 0 === strpos( $id, 'global:' ) ? esc_html__( 'global', 'relaunch' ) : esc_html__( 'per product', 'relaunch' ); ?></span>
						<span>→</span>
						<select class="relaunch-attr-target" data-path="<?php echo $path( 'attributes', $id, 'target' ); // phpcs:ignore ?>">
							<?php foreach ( $attributes as $tax => $na ) : ?>
								<option value="attr:<?php echo esc_attr( $tax ); ?>" <?php selected( $a['target'], "attr:$tax" ); ?>><?php echo esc_html( $na['label'] ); ?></option>
							<?php endforeach; ?>
							<option value="create" <?php selected( $a['target'], 'create' ); ?>><?php printf( esc_html__( 'Create global attribute "%s"', 'relaunch' ), esc_html( $a['name'] ) ); ?></option>
							<option value="local" <?php selected( $a['target'], 'local' ); ?>><?php esc_html_e( 'Keep per product, as now', 'relaunch' ); ?></option>
							<option value="skip" <?php selected( $a['target'], 'skip' ); ?>><?php esc_html_e( 'Skip', 'relaunch' ); ?></option>
						</select>
						<?php echo $conf( $a['confidence'] ); // phpcs:ignore ?>
					</div>
					<table class="relaunch-values relaunch-attr-values">
						<thead><tr><th><?php esc_html_e( 'Old value', 'relaunch' ); ?></th><th><?php esc_html_e( 'Products', 'relaunch' ); ?></th><th></th><th><?php esc_html_e( 'New term', 'relaunch' ); ?></th></tr></thead>
						<?php foreach ( $values as $old => $new ) : ?>
							<tr>
								<td>"<?php echo esc_html( $old ); ?>"</td>
								<td><?php echo (int) ( $a['counts'][ $old ] ?? ( $trial['attr_unmatched'][ $id ][ $old ] ?? 0 ) ); ?></td>
								<td>→</td>
								<td><select class="relaunch-attr-value" data-old="<?php echo esc_attr( $old ); ?>" data-path="<?php echo $path( 'attributes', $id, 'values', (string) $old ); // phpcs:ignore ?>" data-selected="<?php echo esc_attr( $new ); ?>"></select></td>
							</tr>
						<?php endforeach; ?>
					</table>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="relaunch-card">
			<h2><?php esc_html_e( 'Categories', 'relaunch' ); ?></h2>
			<?php
			$old_by_id = array_column( $report['category_list'] ?? array(), null, 'id' );
			$old_path  = function ( $c ) use ( $old_by_id ) {
				$p = array( $c['name'] );
				$n = 0;
				while ( $c['parent'] && isset( $old_by_id[ $c['parent'] ] ) && $n++ < 6 ) {
					$c = $old_by_id[ $c['parent'] ];
					array_unshift( $p, $c['name'] );
				}
				return implode( ' › ', $p );
			};
			?>
			<table class="widefat relaunch-table">
				<thead><tr><th><?php esc_html_e( 'Old category', 'relaunch' ); ?></th><th class="num"><?php esc_html_e( 'Products', 'relaunch' ); ?></th><th><?php esc_html_e( 'New category', 'relaunch' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $mapping['categories'] as $cid => $target ) :
					if ( ! isset( $old_by_id[ $cid ] ) ) {
						continue;
					}
					?>
					<tr>
						<td><?php echo esc_html( $old_path( $old_by_id[ $cid ] ) ); ?></td>
						<td class="num"><?php echo (int) $old_by_id[ $cid ]['count']; ?></td>
						<td>
							<select data-path="<?php echo $path( 'categories', (string) $cid ); // phpcs:ignore ?>">
								<option value="create" <?php selected( $target, 'create' ); ?>><?php esc_html_e( 'Create it on the new store', 'relaunch' ); ?></option>
								<option value="skip" <?php selected( $target, 'skip' ); ?>><?php esc_html_e( 'Skip', 'relaunch' ); ?></option>
								<?php foreach ( $categories as $tid => $label ) : ?>
									<option value="<?php echo (int) $tid; ?>" <?php selected( (string) $target, (string) $tid ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<div class="relaunch-card">
			<h2><?php esc_html_e( 'Settings', 'relaunch' ); ?></h2>
			<fieldset class="relaunch-setting">
				<legend><?php esc_html_e( 'When two old products have the same SKU', 'relaunch' ); ?></legend>
				<label><input type="radio" name="dup" value="block" data-path="<?php echo $path( 'settings', 'duplicate_sku' ); // phpcs:ignore ?>" <?php checked( $mapping['settings']['duplicate_sku'], 'block' ); ?>> <?php esc_html_e( 'Stop and show me', 'relaunch' ); ?></label>
				<label><input type="radio" name="dup" value="suffix" data-path="<?php echo $path( 'settings', 'duplicate_sku' ); // phpcs:ignore ?>" <?php checked( $mapping['settings']['duplicate_sku'], 'suffix' ); ?>> <?php esc_html_e( 'Give the second one -2 at the end', 'relaunch' ); ?></label>
			</fieldset>
			<fieldset class="relaunch-setting">
				<legend><?php esc_html_e( 'Products that already exist on the new store (same SKU)', 'relaunch' ); ?></legend>
				<label><input type="radio" name="existing" value="create" data-path="<?php echo $path( 'settings', 'existing' ); // phpcs:ignore ?>" <?php checked( $mapping['settings']['existing'], 'create' ); ?>> <?php esc_html_e( 'Leave them alone and flag the clash', 'relaunch' ); ?></label>
				<label><input type="radio" name="existing" value="update" data-path="<?php echo $path( 'settings', 'existing' ); // phpcs:ignore ?>" <?php checked( $mapping['settings']['existing'], 'update' ); ?>> <?php esc_html_e( 'Update them with the old data', 'relaunch' ); ?></label>
			</fieldset>
		</div>
	</div>

	<div class="relaunch-side">
		<div class="relaunch-card relaunch-sticky">
			<h2 id="relaunch-preview-title"><?php esc_html_e( 'Preview', 'relaunch' ); ?></h2>
			<p class="relaunch-muted"><?php esc_html_e( 'Real products from the old store. Updates as you change the mapping.', 'relaunch' ); ?></p>
			<div id="relaunch-preview" data-index="0"><p class="relaunch-muted"><?php esc_html_e( 'Loading…', 'relaunch' ); ?></p></div>
			<p class="relaunch-preview-nav">
				<button type="button" class="button-link" data-preview="-1">← <?php esc_html_e( 'Previous', 'relaunch' ); ?></button>
				<span id="relaunch-preview-count"></span>
				<button type="button" class="button-link" data-preview="1"><?php esc_html_e( 'Next product', 'relaunch' ); ?> →</button>
			</p>
		</div>
	</div>
</div>

<p class="relaunch-actions">
	<a class="relaunch-link-danger" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=relaunch_mapping_reset' ), 'relaunch_mapping_reset' ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Throw away your changes and go back to the suggestions?', 'relaunch' ) ); ?>');"><?php esc_html_e( 'Reset to suggestions', 'relaunch' ); ?></a>
	<?php if ( $stale ) : ?>
		<span class="relaunch-badge is-warn"><?php esc_html_e( 'Changed since the last trial', 'relaunch' ); ?></span>
	<?php endif; ?>
	<button class="button" type="submit" name="intent" value="save"><?php esc_html_e( 'Save mapping', 'relaunch' ); ?></button>
	<button class="button button-primary" type="submit" name="intent" value="trial"><?php esc_html_e( 'Save and run trial', 'relaunch' ); ?></button>
</p>
</form>

<div class="relaunch-card relaunch-template">
	<h2><?php esc_html_e( 'Template', 'relaunch' ); ?></h2>
	<p class="relaunch-muted"><?php esc_html_e( 'Save this mapping as a file to reuse on a similar store, or to keep with the project.', 'relaunch' ); ?></p>
	<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="relaunch-inline">
		<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=relaunch_mapping_download' ), 'relaunch_mapping_download' ) ); ?>"><?php esc_html_e( 'Download mapping (JSON)', 'relaunch' ); ?></a>
		<input type="hidden" name="action" value="relaunch_mapping_upload">
		<?php wp_nonce_field( 'relaunch_mapping_upload' ); ?>
		<input type="file" name="template" accept=".json,application/json" required>
		<button class="button" type="submit"><?php esc_html_e( 'Load template', 'relaunch' ); ?></button>
	</form>
</div>
