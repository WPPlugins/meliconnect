<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * @var array $attributes [ 'required' => [...], 'optional' => [...] ] atributos de la categoría (ML).
 * @var array $defaults   [ meli_attribute_id => fila guardada ].
 */

$render_attribute = function ( array $attribute, bool $required ) use ( $defaults ) {

	$id       = $attribute['id'];
	$saved    = $defaults[ $id ] ?? null;
	$values   = $attribute['values'] ?? array();
	$is_list  = ! empty( $values ) && in_array( $attribute['value_type'] ?? '', array( 'list', 'boolean' ), true );
	$field    = 'defaults[' . $id . ']';
	$list_id  = 'meliconnect-values-' . sanitize_html_class( $id );
	?>
	<tr>
		<td>
			<strong><?php echo esc_html( $attribute['name'] ?? $id ); ?></strong>
			<br><small class="meliconnect-has-text-grey"><?php echo esc_html( $id ); ?></small>
			<input type="hidden" name="<?php echo esc_attr( $field ); ?>[name]" value="<?php echo esc_attr( $attribute['name'] ?? $id ); ?>">
			<?php if ( $required ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $field ); ?>[required]" value="1">
			<?php endif; ?>
		</td>
		<td>
			<?php if ( $is_list ) : ?>
				<div class="meliconnect-select meliconnect-is-fullwidth meliconnect-is-small">
					<select name="<?php echo esc_attr( $field ); ?>[value]">
						<option value=""><?php esc_html_e( '— No default —', 'meliconnect' ); ?></option>
						<?php foreach ( $values as $value ) : ?>
							<?php $option = ( $value['id'] ?? '' ) . '|||' . ( $value['name'] ?? '' ); ?>
							<option value="<?php echo esc_attr( $option ); ?>"
								<?php selected( (string) ( $saved['meli_value_id'] ?? '' ), (string) ( $value['id'] ?? '' ) ); ?>>
								<?php echo esc_html( $value['name'] ?? '' ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php else : ?>
				<input class="meliconnect-input meliconnect-is-small" type="text"
					name="<?php echo esc_attr( $field ); ?>[value]"
					value="<?php echo esc_attr( $saved['meli_value_name'] ?? '' ); ?>"
					<?php if ( ! empty( $values ) ) : ?>list="<?php echo esc_attr( $list_id ); ?>"<?php endif; ?>
					<?php if ( ! empty( $attribute['default_unit'] ) ) : ?>placeholder="<?php echo esc_attr( sprintf( /* translators: %s: unit, e.g. cm */ __( 'e.g. 10 %s', 'meliconnect' ), $attribute['default_unit'] ) ); ?>"<?php endif; ?>>
				<?php if ( ! empty( $values ) ) : ?>
					<datalist id="<?php echo esc_attr( $list_id ); ?>">
						<?php foreach ( $values as $value ) : ?>
							<option value="<?php echo esc_attr( $value['name'] ?? '' ); ?>"></option>
						<?php endforeach; ?>
					</datalist>
				<?php endif; ?>
			<?php endif; ?>
		</td>
	</tr>
	<?php
};
?>

<h3 class="meliconnect-title meliconnect-is-6">
	<?php esc_html_e( 'Required attributes', 'meliconnect' ); ?>
	(<?php echo (int) count( $attributes['required'] ); ?>)
</h3>
<p class="meliconnect-mb-3">
	<?php esc_html_e( 'Required by Mercado Libre to publish in this category or to create its size guide. Leave empty the ones that each product already has.', 'meliconnect' ); ?>
</p>

<div class="meliconnect-table-container">
	<table class="meliconnect-table meliconnect-is-fullwidth meliconnect-is-striped">
		<tbody>
			<?php foreach ( $attributes['required'] as $attribute ) : ?>
				<?php $render_attribute( $attribute, true ); ?>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>

<?php if ( ! empty( $attributes['optional'] ) ) : ?>
	<details class="meliconnect-mt-5" <?php echo array_diff_key( $defaults, array_flip( array_column( $attributes['required'], 'id' ) ) ) ? 'open' : ''; ?>>
		<summary class="meliconnect-title meliconnect-is-6" style="cursor:pointer">
			<?php esc_html_e( 'Other attributes', 'meliconnect' ); ?>
			(<?php echo (int) count( $attributes['optional'] ); ?>)
		</summary>
		<div class="meliconnect-table-container meliconnect-mt-3">
			<table class="meliconnect-table meliconnect-is-fullwidth meliconnect-is-striped">
				<tbody>
					<?php foreach ( $attributes['optional'] as $attribute ) : ?>
						<?php $render_attribute( $attribute, false ); ?>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</details>
<?php endif; ?>
