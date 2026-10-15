<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Meliconnect\Meliconnect\Core\Services\SizeChartAutoService;
use Meliconnect\Meliconnect\Core\Services\SizeChartSources\BodyReferenceSource;

/**
 * Medidas por defecto de la guía de talles de la categoría.
 *
 * @var array $size_guide [
 *   status   => ok|missing|error|unsaved,
 *   columns  => [ [ key, name, unit, range, required, group ], ... ],
 *   missing  => [ nombres de atributos ],
 *   message  => string,
 *   measures => SharedTemplate::getSizeMeasures(),
 *   gender   => género por defecto de la plantilla (ej: "Mujer"),
 * ]
 */

$status   = $size_guide['status'] ?? 'error';
$columns  = $size_guide['columns'] ?? array();
$gender   = (string) ( $size_guide['gender'] ?? '' );
$saved    = $size_guide['measures']['sizes'] ?? array();
$settings = admin_url( 'admin.php?page=meliconnect-settings' );

if ( empty( $saved ) ) {
	foreach ( BodyReferenceSource::SIZES as $default_size ) {
		$saved[] = array(
			'size'     => $default_size,
			'measures' => array(),
		);
	}
}

$render_row = function ( $index, array $row ) use ( $columns, $gender ) {

	$size     = (string) ( $row['size'] ?? '' );
	$measures = (array) ( $row['measures'] ?? array() );
	$token    = SizeChartAutoService::normalizeSizeToken( $size );
	$body     = ( $token !== '' && $gender !== '' )
		? BodyReferenceSource::getMeasures( $gender, SizeChartAutoService::getInternationalSize( $token ) )
		: array();
	$prefix   = 'size_measures[' . $index . ']';
	?>
	<tr class="meliconnect-size-measures-row">
		<td>
			<input class="meliconnect-input meliconnect-is-small" type="text" style="width:80px"
				name="<?php echo esc_attr( $prefix ); ?>[size]"
				value="<?php echo esc_attr( $size ); ?>">
		</td>
		<?php foreach ( $columns as $column ) : ?>
			<?php
			$key   = $column['key'];
			$value = $measures[ $key ] ?? null;
			$from  = is_array( $value ) ? ( $value['from'] ?? '' ) : ( $value ?? '' );
			$to    = is_array( $value ) ? ( $value['to'] ?? '' ) : '';
			$name  = $prefix . '[measures][' . $key . ']';
			?>
			<td>
				<div class="meliconnect-field meliconnect-has-addons" style="flex-wrap:nowrap">
					<input class="meliconnect-input meliconnect-is-small" type="number" step="0.1" min="0" style="width:70px"
						name="<?php echo esc_attr( $name ); ?>[from]"
						value="<?php echo esc_attr( $from ); ?>"
						placeholder="<?php echo esc_attr( $body[ $key ]['from'] ?? '' ); ?>">
					<?php if ( $column['range'] ) : ?>
						<input type="hidden" name="<?php echo esc_attr( $name ); ?>[range]" value="1">
						<input class="meliconnect-input meliconnect-is-small" type="number" step="0.1" min="0" style="width:70px"
							name="<?php echo esc_attr( $name ); ?>[to]"
							value="<?php echo esc_attr( $to ); ?>"
							placeholder="<?php echo esc_attr( $body[ $key ]['to'] ?? '' ); ?>">
					<?php endif; ?>
				</div>
			</td>
		<?php endforeach; ?>
		<td>
			<button type="button" class="meliconnect-button meliconnect-is-small meliconnect-is-danger meliconnect-is-light meliconnect-size-measures-remove">
				<span class="meliconnect-icon meliconnect-is-small"><i class="fas fa-trash"></i></span>
			</button>
		</td>
	</tr>
	<?php
};
?>

<div id="meliconnect-template-size-guide" class="meliconnect-mt-5">

	<h3 class="meliconnect-title meliconnect-is-6"><?php esc_html_e( 'Size guide measurements', 'meliconnect' ); ?></h3>

	<p class="meliconnect-mb-3">
		<?php esc_html_e( 'This category requires a size guide. These measurements are used to create it for the products of the category that do not have their own: measurements loaded in the store always take priority, and the empty ones are completed with the reference table of Settings.', 'meliconnect' ); ?>
		<a href="<?php echo esc_url( $settings ); ?>" target="_blank"><?php esc_html_e( 'Settings', 'meliconnect' ); ?></a>
	</p>

	<?php if ( 'unsaved' === $status ) : ?>

		<div class="meliconnect-notification meliconnect-is-info meliconnect-is-light">
			<?php esc_html_e( 'Save the template to configure the size guide measurements.', 'meliconnect' ); ?>
		</div>

	<?php elseif ( 'missing' === $status ) : ?>

		<div class="meliconnect-notification meliconnect-is-warning meliconnect-is-light">
			<?php
			printf(
				/* translators: %s: list of attribute names, e.g. "Gender" */
				esc_html__( 'To configure the measurements, set a default value for %s above and save the template.', 'meliconnect' ),
				'<strong>' . esc_html( implode( ', ', (array) ( $size_guide['missing'] ?? array() ) ) ) . '</strong>'
			);
			?>
		</div>

	<?php elseif ( 'ok' !== $status ) : ?>

		<div class="meliconnect-notification meliconnect-is-danger meliconnect-is-light">
			<?php esc_html_e( 'The size guide measurements could not be loaded:', 'meliconnect' ); ?>
			<?php echo esc_html( $size_guide['message'] ?? '' ); ?>
		</div>

	<?php else : ?>

		<input type="hidden" name="size_measures_form" value="1">

		<?php if ( $gender !== '' ) : ?>
			<p class="meliconnect-mb-3">
				<small>
					<?php
					printf(
						/* translators: %s: gender, e.g. "Mujer" */
						esc_html__( 'They apply to products with gender %s or without gender. Grey values are the ones of the reference table of Settings, used when the cell is empty.', 'meliconnect' ),
						'<strong>' . esc_html( $gender ) . '</strong>'
					);
					?>
				</small>
			</p>
		<?php endif; ?>

		<div class="meliconnect-table-container">
			<table class="meliconnect-table meliconnect-is-striped meliconnect-is-narrow" id="meliconnect-size-measures-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Size', 'meliconnect' ); ?></th>
						<?php foreach ( $columns as $column ) : ?>
							<th>
								<?php echo esc_html( $column['name'] ); ?>
								<?php if ( $column['unit'] ) : ?>
									(<?php echo esc_html( $column['unit'] ); ?>)
								<?php endif; ?>
								<?php if ( $column['required'] ) : ?>
									<span class="meliconnect-has-text-danger">*</span>
								<?php endif; ?>
								<?php if ( $column['range'] ) : ?>
									<br><small class="meliconnect-has-text-grey"><?php esc_html_e( 'from - to', 'meliconnect' ); ?></small>
								<?php endif; ?>
							</th>
						<?php endforeach; ?>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( array_values( $saved ) as $index => $row ) : ?>
						<?php $render_row( $index, $row ); ?>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<template id="meliconnect-size-measures-row-template">
			<?php $render_row( '__INDEX__', array() ); ?>
		</template>

		<button type="button" class="meliconnect-button meliconnect-is-small meliconnect-mt-2" id="meliconnect-size-measures-add">
			<span class="meliconnect-icon meliconnect-is-small"><i class="fas fa-plus"></i></span>
			<span><?php esc_html_e( 'Add size', 'meliconnect' ); ?></span>
		</button>

	<?php endif; ?>
</div>
