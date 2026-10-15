<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Meliconnect\Meliconnect\Core\Models\SharedTemplate;
use Meliconnect\Meliconnect\Core\Models\UserConnection;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Solo lectura de parámetros de URL.
$edit_id   = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0;
$is_new    = isset( $_GET['new'] );
// phpcs:enable WordPress.Security.NonceVerification.Recommended

$template  = $edit_id ? SharedTemplate::get( $edit_id ) : null;
$show_form = $is_new || $template;
$sellers   = UserConnection::getConnectedUsers();
$list_url  = admin_url( 'admin.php?page=meliconnect-templates' );

$seller_names = array();
foreach ( (array) $sellers as $seller ) {
	$seller_names[ $seller->user_id ] = $seller->nickname;
}

$headerTitle = esc_html__( 'Templates', 'meliconnect' );

require MELICONNECT_PLUGIN_ROOT . 'includes/Core/Views/Partials/header.php';
?>
<div id="meliconnect-page-templates" class="meliconnect-app">
	<div class="meliconnect-main">
		<div class="meliconnect-container">

			<div class="meliconnect-postbox meliconnect-intro meliconnect-level">
				<div class="meliconnect-level-left">
					<p><?php esc_html_e( 'Default values for the attributes that Mercado Libre requires, by category and seller. They are used when exporting and creating size guides, only for the attributes that the product does not have.', 'meliconnect' ); ?></p>
				</div>
				<div class="meliconnect-level-right">
					<?php if ( $show_form ) : ?>
						<a href="<?php echo esc_url( $list_url ); ?>" class="meliconnect-button">
							<?php esc_html_e( 'Back to templates', 'meliconnect' ); ?>
						</a>
					<?php else : ?>
						<a href="<?php echo esc_url( add_query_arg( 'new', '1', $list_url ) ); ?>" class="meliconnect-button meliconnect-is-primary">
							<?php esc_html_e( 'New template', 'meliconnect' ); ?>
						</a>
					<?php endif; ?>
				</div>
			</div>

			<div class="meliconnect-box">

				<?php if ( ! $show_form ) : ?>

					<?php
					$templates      = SharedTemplate::all();
					$products_count = SharedTemplate::productCounts();
					?>

					<?php if ( empty( $templates ) ) : ?>
						<p><?php esc_html_e( 'There are no templates yet. Create one for each category you publish in (for example "Shirts") with the values its products have in common, like Brand or Gender.', 'meliconnect' ); ?></p>
					<?php else : ?>
						<table class="meliconnect-table meliconnect-is-fullwidth meliconnect-is-striped meliconnect-is-hoverable">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Name', 'meliconnect' ); ?></th>
									<th><?php esc_html_e( 'Category', 'meliconnect' ); ?></th>
									<th><?php esc_html_e( 'Seller', 'meliconnect' ); ?></th>
									<th><?php esc_html_e( 'Default values', 'meliconnect' ); ?></th>
									<th><?php esc_html_e( 'Products', 'meliconnect' ); ?></th>
									<th></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $templates as $row ) : ?>
									<tr class="meliconnect-template-row"
										data-template-id="<?php echo esc_attr( $row['id'] ); ?>"
										data-seller-id="<?php echo esc_attr( $row['seller_meli_id'] ); ?>"
										data-label="<?php echo esc_attr( $row['name'] . ' — ' . ( $row['category_path'] ?: $row['category_id'] ) . ' (' . $row['category_id'] . ')' ); ?>">
										<td><strong><?php echo esc_html( $row['name'] ); ?></strong></td>
										<td><?php echo esc_html( $row['category_path'] ?: $row['category_id'] ); ?> <small>(<?php echo esc_html( $row['category_id'] ); ?>)</small></td>
										<td><?php echo esc_html( $seller_names[ $row['seller_meli_id'] ] ?? $row['seller_meli_id'] ); ?></td>
										<td><?php echo (int) $row['defaults_count']; ?></td>
										<td>
											<?php $row_products = (int) ( $products_count[ (int) $row['id'] ] ?? 0 ); ?>
											<?php if ( $row_products > 0 ) : ?>
												<a href="<?php echo esc_url( add_query_arg( array( 'page' => 'meliconnect-exporter', 'meli_category_filter' => $row['id'] ), admin_url( 'admin.php' ) ) ); ?>" title="<?php esc_attr_e( 'View these products in the Exporter', 'meliconnect' ); ?>">
													<?php echo esc_html( $row_products ); ?>
												</a>
											<?php else : ?>
												0
											<?php endif; ?>
										</td>
										<td class="meliconnect-has-text-right">
											<a href="<?php echo esc_url( add_query_arg( 'edit', $row['id'], $list_url ) ); ?>" class="meliconnect-button meliconnect-is-small">
												<span class="meliconnect-icon meliconnect-is-small"><i class="fas fa-edit"></i></span>
												<span><?php esc_html_e( 'Edit', 'meliconnect' ); ?></span>
											</a>
											<?php if ( ! empty( $products_count[ (int) $row['id'] ] ) ) : ?>
												<button type="button" class="meliconnect-button meliconnect-is-small meliconnect-merge-template" data-template-id="<?php echo esc_attr( $row['id'] ); ?>" title="<?php esc_attr_e( 'Merge into another template', 'meliconnect' ); ?>">
													<span class="meliconnect-icon meliconnect-is-small"><i class="fas fa-compress-alt"></i></span>
													<span><?php esc_html_e( 'Merge', 'meliconnect' ); ?></span>
												</button>
											<?php endif; ?>
											<button type="button" class="meliconnect-button meliconnect-is-small meliconnect-is-danger meliconnect-is-light meliconnect-delete-template" data-template-id="<?php echo esc_attr( $row['id'] ); ?>">
												<span class="meliconnect-icon meliconnect-is-small"><i class="fas fa-trash"></i></span>
											</button>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>

				<?php else : ?>

					<form id="meliconnect-template-form">

						<input type="hidden" name="template_id" value="<?php echo esc_attr( $template['id'] ?? 0 ); ?>">
						<input type="hidden" name="category_id" id="meliconnect-template-category-id" value="<?php echo esc_attr( $template['category_id'] ?? '' ); ?>">

						<div class="meliconnect-columns meliconnect-is-multiline">

							<div class="meliconnect-column meliconnect-is-4">
								<label class="meliconnect-label" for="meliconnect-template-seller"><?php esc_html_e( 'Seller', 'meliconnect' ); ?></label>
								<div class="meliconnect-select meliconnect-is-fullwidth">
									<select name="seller_id" id="meliconnect-template-seller">
										<?php foreach ( (array) $sellers as $seller ) : ?>
											<option value="<?php echo esc_attr( $seller->user_id ); ?>" <?php selected( (string) ( $template['seller_meli_id'] ?? '' ), (string) $seller->user_id ); ?>>
												<?php echo esc_html( $seller->nickname . ' (' . $seller->site_id . ')' ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>

							<div class="meliconnect-column meliconnect-is-8">
								<label class="meliconnect-label" for="meliconnect-template-name"><?php esc_html_e( 'Name', 'meliconnect' ); ?></label>
								<input class="meliconnect-input" type="text" name="name" id="meliconnect-template-name"
									value="<?php echo esc_attr( $template['name'] ?? '' ); ?>"
									placeholder="<?php esc_attr_e( 'Defaults to the category name', 'meliconnect' ); ?>">
							</div>

							<div class="meliconnect-column meliconnect-is-12">
								<label class="meliconnect-label"><?php esc_html_e( 'Mercado Libre category', 'meliconnect' ); ?></label>

								<p id="meliconnect-template-category-selected" class="meliconnect-mb-2">
									<?php if ( ! empty( $template['category_id'] ) ) : ?>
										<strong><?php echo esc_html( $template['category_path'] ?: $template['category_id'] ); ?></strong>
										(<?php echo esc_html( $template['category_id'] ); ?>)
									<?php else : ?>
										<?php esc_html_e( 'No category selected.', 'meliconnect' ); ?>
									<?php endif; ?>
								</p>

								<div class="meliconnect-field meliconnect-has-addons">
									<div class="meliconnect-control meliconnect-is-expanded">
										<input class="meliconnect-input" type="text" id="meliconnect-template-category-search"
											placeholder="<?php esc_attr_e( 'Search a category, e.g. "shirt"', 'meliconnect' ); ?>">
									</div>
									<div class="meliconnect-control">
										<button type="button" class="meliconnect-button meliconnect-is-info" id="meliconnect-template-category-search-button">
											<?php esc_html_e( 'Search', 'meliconnect' ); ?>
										</button>
									</div>
								</div>

								<div id="meliconnect-template-category-results"></div>
							</div>
						</div>

						<div id="meliconnect-template-attributes" class="meliconnect-mt-4">
							<?php if ( empty( $template['category_id'] ) ) : ?>
								<p><?php esc_html_e( 'Select a category to load its attributes.', 'meliconnect' ); ?></p>
							<?php endif; ?>
						</div>

						<div class="meliconnect-level meliconnect-mt-5">
							<div class="meliconnect-level-right">
								<button type="submit" class="meliconnect-button meliconnect-is-primary" id="meliconnect-template-save">
									<?php esc_html_e( 'Save template', 'meliconnect' ); ?>
								</button>
							</div>
						</div>
					</form>

				<?php endif; ?>

			</div>
		</div>
	</div>

	<?php require MELICONNECT_PLUGIN_ROOT . 'includes/Core/Views/Partials/footer.php'; ?>
</div>
