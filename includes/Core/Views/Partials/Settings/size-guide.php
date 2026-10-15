<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Meliconnect\Meliconnect\Core\Services\SizeChartSources\BodyReferenceSource;

$body_table   = BodyReferenceSource::getTable();
$body_enabled = BodyReferenceSource::isEnabled() ? 'true' : 'false';

$gender_labels = array(
	'women' => esc_html__( 'Women', 'meliconnect' ),
	'men'   => esc_html__( 'Men (also used for unisex)', 'meliconnect' ),
);

$measure_labels = array(
	'CHEST_CIRCUMFERENCE' => esc_html__( 'Chest', 'meliconnect' ),
	'WAIST_CIRCUMFERENCE' => esc_html__( 'Waist', 'meliconnect' ),
	'HIP_CIRCUMFERENCE'   => esc_html__( 'Hip', 'meliconnect' ),
);
?>
<form id="meliconnect-size-guide-settings-form">

	<input type="hidden" name="checkbox_fields" id="checkbox_fields" value="meliconnect_size_chart_use_body_reference">

	<section class="meliconnect-section">
		<div class="meliconnect-container">

			<h2 class="meliconnect-title meliconnect-is-5">
				<?php esc_html_e( 'Body measurements reference', 'meliconnect' ); ?>
			</h2>

			<p class="meliconnect-mb-4">
				<?php esc_html_e( 'Mercado Libre requires body measurements (for example chest circumference) in the size guide of many clothing categories. When a product does not have them, these values are used to complete the size guide automatically. Measurements of the garment loaded in the store always take priority.', 'meliconnect' ); ?>
			</p>

			<p class="meliconnect-mb-4">
				<?php esc_html_e( 'You can also load the measurements of each category in its template, with the measurements that Mercado Libre asks for that category (for example foot length for shoes). The ones of the template take priority and this table only completes what is missing.', 'meliconnect' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=meliconnect-templates' ) ); ?>"><?php esc_html_e( 'Go to Templates', 'meliconnect' ); ?></a>
			</p>

			<?php
			self::print_setting_checkbox(
				BodyReferenceSource::OPTION_ENABLED,
				esc_html__( 'Use this table to complete size guides', 'meliconnect' ),
				$body_enabled,
				'true',
				esc_html__( 'Values are in centimeters (from - to). Only letter sizes (XS to XXXL and their equivalents, like CH or G) are completed.', 'meliconnect' )
			);
			?>

			<?php foreach ( $gender_labels as $gender => $gender_label ) : ?>

				<h3 class="meliconnect-title meliconnect-is-6 meliconnect-mt-5">
					<?php echo esc_html( $gender_label ); ?>
				</h3>

				<div class="meliconnect-table-container">
					<table class="meliconnect-table meliconnect-is-striped meliconnect-is-narrow">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Size', 'meliconnect' ); ?></th>
								<?php foreach ( $measure_labels as $measure_label ) : ?>
									<th><?php echo esc_html( $measure_label ); ?> (cm)</th>
								<?php endforeach; ?>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( BodyReferenceSource::SIZES as $size ) : ?>
								<tr>
									<td><strong><?php echo esc_html( $size ); ?></strong></td>
									<?php foreach ( array_keys( $measure_labels ) as $measure ) : ?>
										<?php
										$range = $body_table[ $gender ][ $size ][ $measure ] ?? array( '', '' );
										$name  = BodyReferenceSource::OPTION_TABLE . '[' . $gender . '][' . $size . '][' . $measure . ']';
										?>
										<td>
											<div class="meliconnect-field meliconnect-has-addons">
												<input class="meliconnect-input meliconnect-is-small" type="number" step="0.5" min="0" style="width:70px"
													name="<?php echo esc_attr( $name ); ?>[0]"
													value="<?php echo esc_attr( $range[0] ); ?>">
												<input class="meliconnect-input meliconnect-is-small" type="number" step="0.5" min="0" style="width:70px"
													name="<?php echo esc_attr( $name ); ?>[1]"
													value="<?php echo esc_attr( $range[1] ); ?>">
											</div>
										</td>
									<?php endforeach; ?>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>

			<?php endforeach; ?>

			<div class="meliconnect-level meliconnect-mt-5">
				<div class="meliconnect-level-left">
					<button type="button" id="reset-size-guide-button" class="meliconnect-button meliconnect-is-light">
						<?php esc_html_e( 'Restore default values', 'meliconnect' ); ?>
					</button>
				</div>
				<div class="meliconnect-level-right">
					<button type="submit" id="save-size-guide-button" class="meliconnect-button meliconnect-is-primary">
						<?php esc_html_e( 'Save Size Guide Settings', 'meliconnect' ); ?>
					</button>
				</div>
			</div>

		</div>
	</section>
</form>
