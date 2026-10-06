<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Meliconnect\Meliconnect\Core\Controllers\SettingController;
use Meliconnect\Meliconnect\Core\Helpers\Helper;
use Meliconnect\Meliconnect\Modules\Importer\Controllers\ImportController;
use Meliconnect\Meliconnect\Modules\Importer\UserListingsTable;

$importController = new ImportController();
$data             = $importController->getData();


$headerTitle = esc_html__( 'Importer', 'meliconnect' );

require MELICONNECT_PLUGIN_ROOT . 'includes/Core/Views/Partials/header.php';

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Solo lectura de parámetros de URL.
$search_value            = isset( $_GET['search'] ) ? sanitize_text_field( wp_unslash( $_GET['search'] ) ) : '';
$selected_vinculation    = isset( $_GET['vinculation_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['vinculation_filter'] ) ) : '';
$selected_listing_status = isset( $_GET['listing_status_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['listing_status_filter'] ) ) : '';
$selected_template       = isset( $_GET['template_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['template_filter'] ) ) : '';
$selected_listing_type   = isset( $_GET['listing_type_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['listing_type_filter'] ) ) : '';
$selected_seller         = isset( $_GET['seller_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['seller_filter'] ) ) : '';
$selected_publication_type = isset( $_GET['publication_type_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['publication_type_filter'] ) ) : '';
$selected_is_catalog = isset($_GET['is_catalog_filter']) ? sanitize_key(wp_unslash($_GET['is_catalog_filter'])) : '';

$publication_types = UserListingsTable::get_publication_types();
$filters = UserListingsTable::get_current_filters();


$total_filtered_items = UserListingsTable::record_count( $filters );



// phpcs:enable WordPress.Security.NonceVerification.Recommended
?>

<script>
const hasPreImportedListings = <?php echo $data['meli_user_listings_to_import_count'] > 0 ? 'true' : 'false'; ?>;
</script>

<!-- START MCSYNCAPP -->
<div id="meliconnect-page-importer-main" class="meliconnect-app">
	<div class="meliconnect-main">
		<div class="meliconnect-container">
			<?php if ( ! empty( $data['sellers_exceeding_limit'] ) ) : ?>
				<div class="meliconnect-notification meliconnect-is-warning meliconnect-is-light">
					<button class="meliconnect-delete"></button>	
					<p>
						<i class="fas fa-exclamation-triangle"></i>
						<?php
							printf(
								'Sellers <strong>%s</strong> have exceeded their sync limit. <a href="https://www.meliconnect.com/" target="_blank"><strong>  Upgrade your plan to enable new imports. </strong></a>',
								implode( ', ', $data['sellers_exceeding_limit'] )
							);
						?>
					</p>
				</div>
			<?php endif; ?>
			<!-- START FIND MATCH MODAL -->

			<div id="meliconnect-find-match-modal" class="meliconnect-modal">
				<div class="meliconnect-modal-background"></div>
				<div class="meliconnect-modal-card">
					<header class="meliconnect-modal-card-head">
						<p class="meliconnect-modal-card-title"><?php esc_html_e( 'Find Match', 'meliconnect' ); ?></p>
						<button class="meliconnect-modal-close meliconnect-is-large" aria-label="<?php esc_attr_e( 'close', 'meliconnect' ); ?>"></button>
					</header>
					<section class="meliconnect-modal-card-body">

						<div class="meliconnect-columns">
							<div class="meliconnect-column meliconnect-is-6">
								<p><strong><?php esc_html_e( 'Meli listing:', 'meliconnect' ); ?></strong>:</p>
							</div>
							<div class="meliconnect-column meliconnect-is-6">
								<p><strong><?php esc_html_e( 'Woo product:', 'meliconnect' ); ?></strong>:</p>
							</div>
						</div>
						<div class="meliconnect-columns">
							<div class="meliconnect-column meliconnect-is-6">
								<input type="hidden" name="meliconnect-match-modal_user-listing-id" id="meliconnect-match-modal_user-listing-id" value="">
								<p><strong id="meliconnect-meli-listing-title-to-match"></strong>:</p>
							</div>
							<div class="meliconnect-column meliconnect-is-6">
								<div id="meliconnect-match-product-select-container">
									<div class="meliconnect-field">
										<div class="meliconnect-control">
											<div class=" meliconnect-is-fullwidth">
												<select id="meliconnect-match-select-products-select" style="width: 100%;">

												</select>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
						<div class="meliconnect-columns">
							<div id="meliconnect-meli-listing-data-to-match" class="meliconnect-column meliconnect-is-6">
							</div>
							<div id="meliconnect-matched-product-details" class="meliconnect-column meliconnect-is-6">
							</div>
						</div>

					</section>
					<footer class="meliconnect-modal-card-foot">
						<button id="meliconnect-apply-match-button" class="meliconnect-button  meliconnect-is-success "><?php esc_html_e( 'Apply match', 'meliconnect' ); ?></button>
						<button class="meliconnect-button  meliconnect-is-danger"><?php esc_html_e( 'Cancel', 'meliconnect' ); ?></button>
					</footer>
				</div>
			</div>

			<!-- END FIND MATCH MODAL -->
			<div id="meliconnect-importer-container" class="meliconnect-container meliconnect-importer-container meliconnect-overflow-x">
				<?php if ( isset( $data['current_process']->status ) && $data['current_process']->status == 'processing' ) { ?>
					<div id="meliconnect-process-in-progress" class="meliconnect-box">
						<div class="meliconnect-columns meliconnect-is-align-items-center">
							<!-- Progreso del proceso -->
							<div class="meliconnect-column meliconnect-is-6">
								<input type="hidden" id="meliconnect-process-id-hidden" name="process_id" value="<?php echo esc_attr( $data['current_process']->process_id ?? 0 ); ?>">
								
                                <?php
                                $process_type = $data['current_process']->process_type ?? '';

                                $title = $process_type === 'delete-products-and-images'
                                    ? esc_html__('Deleting products and images in progress', 'meliconnect')
                                    : esc_html__('Importing is in progress', 'meliconnect');
                                ?>

                                <label class="meliconnect-label" id="meliconnect-process-text-title">
                                    <?php echo $title; ?>
                                </label>

								<progress id="meliconnect-process-progress-bar" class="progress meliconnect-is-info meliconnect-meliconnect-mb-2" value="0" max="100">0%</progress>
								<p><?php esc_html_e( 'Progress:', 'meliconnect' ); ?><span id="meliconnect-process-progress">0%</span> </p>


								<div class="meliconnect-buttons meliconnect-mt-4">

									<button id="meliconnect-importer-cancel-process" data-process-id="<?php echo esc_attr( $data['current_process']->process_id ?? 0 ); ?>" class="meliconnect-button meliconnect-is-danger">
										<span class="meliconnect-icon">
											<i class="fas fa-trash"></i>
										</span>
										<span><?php esc_html_e( 'Cancel', 'meliconnect' ); ?></span>
									</button>
								</div>
							</div>

							<div style="display: flex;" class="meliconnect-is-hidden-touch">
								<div style="flex: 1;height: 100px; background-color: #f4f5f8"></div>
								<div class="divider meliconnect-is-vertical"> >> </div>
								<div style="flex: 1;height: 100px; background-color: #f4f5f8"></div>
							</div>

							<!-- Información del proceso -->
							<div class="meliconnect-column meliconnect-is-6">
								<div class="meliconnect-columns">
									<div class="meliconnect-column meliconnect-is-6">
										<div class="content">
											<p><strong><?php esc_html_e( 'Executed:', 'meliconnect' ); ?></strong><span id="meliconnect-process-executed"><?php echo esc_html( $data['current_process']->executed ?? 0 ); ?></span> </p>
											<p><strong><?php esc_html_e( 'Total:', 'meliconnect' ); ?></strong><span id="meliconnect-process-total"><?php echo esc_html( $data['current_process']->total ?? 0 ); ?></span></p>
										</div>
									</div>
									<div class="meliconnect-column meliconnect-is-6">
										<div class="content">
											<p><strong><?php esc_html_e( 'Success:', 'meliconnect' ); ?></strong><span id="meliconnect-process-total-success"> <?php echo esc_html( $data['current_process']->total_success ?? 0 ); ?></span></p>
											<p><strong><?php esc_html_e( 'Fails:', 'meliconnect' ); ?></strong><span id="meliconnect-process-total-fails"> <?php echo esc_html( $data['current_process']->total_fails ?? 0 ); ?></span></p>
										</div>
									</div>
								</div>
								<div class="meliconnect-columns">
									<div class="meliconnect-column meliconnect-is-12">
										<p><strong><?php esc_html_e( 'Execution Time:', 'meliconnect' ); ?></strong><span id="meliconnect-process-execution-time"> <?php echo esc_html( $data['execution_time'] ); ?> </span> </p>
									</div>
								</div>
							</div>
						</div>

					</div>
				<?php } elseif ( isset( $data['current_finished']->status ) && $data['current_finished']->status == 'finished' ) { ?>
					<div id="meliconnect-process-finished" class="meliconnect-box">
						<div class="meliconnect-columns meliconnect-is-align-items-center">
							<!-- Progreso del proceso -->
							<div class="meliconnect-column meliconnect-is-6">
								<label class="meliconnect-label" id="meliconnect-process-text-title"><?php esc_html_e( 'Importing finished', 'meliconnect' ); ?></label>

								<div class="meliconnect-buttons meliconnect-mt-4">
									<button id="meliconnect-importer-view-logs" class="meliconnect-button meliconnect-is-warning">
										<span class="meliconnect-icon">
											<i class="fas fa-solid fa-eye"></i>
										</span>
										<span><?php esc_html_e( 'View log details', 'meliconnect' ); ?></span>
									</button>
									<button id="meliconnect-importer-delete-finished" data-process-id="<?php echo esc_attr( $data['current_finished']->process_id ?? 0 ); ?>" class="meliconnect-button meliconnect-is-success">
										<span class="meliconnect-icon">
											<i class="fas fa-sync"></i>
										</span>
										<span><?php esc_html_e( 'Strat new import', 'meliconnect' ); ?></span>
									</button>
								</div>
							</div>

							<div style="display: flex;" class="meliconnect-is-hidden-touch">
								<div style="flex: 1;height: 100px; background-color: #f4f5f8"></div>
								<div class="divider meliconnect-is-vertical is-hidden-touch"> >> </div>
								<div style="flex: 1;height: 100px; background-color: #f4f5f8"></div>
							</div>

							<!-- Información del proceso -->
							<div class="meliconnect-column meliconnect-is-6">

								<div class="content">
									<p><strong><?php esc_html_e( 'Success:', 'meliconnect' ); ?></strong><span id="meliconnect-process-total-success"> <?php echo esc_html( $data['current_finished']->total_success ?? 0 ); ?></span></p>
									<p><strong><?php esc_html_e( 'Fails:', 'meliconnect' ); ?></strong><span id="meliconnect-process-total-fails"> <?php echo esc_html( $data['current_finished']->total_fails ?? 0 ); ?></span></p>
								</div>

							</div>
						</div>

					</div>
				<?php } else { ?>
					<div id="" class="meliconnect-card meliconnect-p-4">
						<div class="meliconnect-columns meliconnect-is-align-items-center">
							<!-- Inline Form Column -->
							<div class="meliconnect-column meliconnect-is-4">
								<form class="is-flex meliconnect-is-flex-direction-column" id="meliconnect-get-meli-user-listings" method="POST">
									<div class="meliconnect-field mb-3">
										<label class="meliconnect-label"><?php esc_html_e( 'Seller', 'meliconnect' ); ?></label>

										<?php
										$selectName = 'user_id';
										include MELICONNECT_PLUGIN_ROOT . 'includes/Core/Views/Partials/meliconnect_sellers_select.php';
										?>
									</div>

                                    <!-- <div class="meliconnect-field mb-3">
                                        <?php SettingController::print_setting_checkbox('only_active_listings', esc_html__('Get only active listings', 'meliconnect'), '0', '1'); ?>

                                    </div> -->

									<div class="meliconnect-control">
										<div class="meliconnect-buttons">
											<div class="meliconnect-dropdown" id="meliconnect-listings-dropdown">

                                                <div class="meliconnect-dropdown-trigger">
                                                    <button
                                                        id="meliconnect-listings-dropdown-button"
                                                        class="meliconnect-button meliconnect-is-primary"
                                                        aria-haspopup="true"
                                                        aria-controls="meliconnect-listings-dropdown-menu">

                                                        <span><?php esc_html_e('Get Listings', 'meliconnect'); ?></span>

                                                        <span class="meliconnect-icon meliconnect-is-small">
                                                            <i class="fas fa-angle-down" aria-hidden="true"></i>
                                                        </span>

                                                    </button>
                                                </div>

                                                <div class="meliconnect-dropdown-menu" id="meliconnect-listings-dropdown-menu" role="menu">

                                                    <div class="meliconnect-dropdown-content">

                                                        <a href="#" class="meliconnect-dropdown-item"id="meliconnect-get-all-listings">
                                                            <?php esc_html_e('All Listings', 'meliconnect'); ?>
                                                        </a>

                                                        <a href="#" class="meliconnect-dropdown-item" id="meliconnect-get-active-listings">
                                                            <?php esc_html_e('Only Active Listings', 'meliconnect'); ?>
                                                        </a>

                                                        <a href="#"
                                                        class="meliconnect-dropdown-item btn-import-listings">
                                                            <?php esc_html_e('Listings by ID', 'meliconnect'); ?>
                                                        </a>

                                                        <?php if ($data['meli_user_listings_to_import_count'] > 0) : ?>

                                                            <hr class="meliconnect-dropdown-divider">

                                                            <a href="#"
                                                            id="meliconnect-reset-meli-user-listings-button"
                                                            class="meliconnect-dropdown-item meliconnect-has-text-danger">
                                                                <?php esc_html_e('Clear Listings', 'meliconnect'); ?>
                                                            </a>

                                                        <?php endif; ?>

                                                    </div>

                                                </div>

                                            </div>
											
										</div>
									</div>
								</form>
							</div>
							<?php
							if ( $data['meli_user_listings_to_import_count'] > 0 ) {
								?>
								<div style="display: flex;" class="meliconnect-is-hidden-touch">
									<div style="flex: 1;height: 100px; background-color: #f4f5f8"></div>
									<div class="divider meliconnect-is-vertical"> > </div>
									<div style="flex: 1;height: 100px; background-color: #f4f5f8"></div>
								</div>

								<div class="meliconnect-column meliconnect-is-4">

									<div class="meliconnect-field">
                                        <label class="meliconnect-label"><?php esc_html_e('Action', 'meliconnect'); ?></label>

                                        <div class="meliconnect-field has-addons">
                                            
                                            <div class="meliconnect-control is-expanded">
                                                <div class="meliconnect-select meliconnect-is-fullwidth">
                                                    <select id="meliconnect-bulk-action-select">
                                                        <option value="">
                                                            <?php esc_html_e('Select an action', 'meliconnect'); ?>
                                                        </option>

                                                        <option value="import-selected">
                                                            <?php esc_html_e('Create or update products', 'meliconnect'); ?>
                                                        </option>

                                                        <option value="match-items-products-by-name">
                                                            <?php esc_html_e('Match with products by name', 'meliconnect'); ?>
                                                        </option>

                                                        <option value="match-items-products-by-sku">
                                                            <?php esc_html_e('Match with products by SKU', 'meliconnect'); ?>
                                                        </option>

                                                        <option value="clear-matches">
                                                            <?php esc_html_e('Clear matches', 'meliconnect'); ?>
                                                        </option>

                                                        <option value="desvinculate-items-products">
                                                            <?php esc_html_e('Desvinculate listings with products', 'meliconnect'); ?>
                                                        </option>

                                                        <option value="delete-items-in-woocommerce">
                                                            <?php esc_html_e('Delete products in Woo', 'meliconnect'); ?>
                                                        </option>

                                                        <option value="delete-items-in-woocommerce-and-images">
                                                            <?php esc_html_e('Delete products + images in Woo', 'meliconnect'); ?>
                                                        </option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <p id="meliconnect-action-description" class="meliconnect-help-text" style="margin-top:8px; color:#6b7280;">
                                            <?php esc_html_e('Select an action to see details.', 'meliconnect'); ?>
                                        </p>
                                    </div>
                                    

								</div>

								<div style="display: flex;" class="meliconnect-is-hidden-touch">
									<div style="flex: 1;height: 100px; background-color: #f4f5f8"></div>
									<div class="divider meliconnect-is-vertical"> >> </div>
									<div style="flex: 1;height: 100px; background-color: #f4f5f8"></div>
								</div>

								<!-- Buttons Column -->
								<div class="meliconnect-column meliconnect-is-3">
									<p><strong><?php esc_html_e( 'Active filters', 'meliconnect' ); ?></strong></p>

									<?php
									$active_filters = array();

									// Search
									if ( $search_value ) {
										$active_filters['s'] = array(
											'name'  => 'search',
											'label' => __( 'Search', 'meliconnect' ),
											'value' => $search_value,
										);
									}

									// Vinculation
									if ( $selected_vinculation ) {

										if ( $selected_vinculation == 'yes_product' ) {
											$selected_vinculation_text = 'To update';
										} elseif ( $selected_vinculation == 'no_product' ) {
											$selected_vinculation_text = 'To create';
										}

										$active_filters['vinculation'] = array(
											'name'  => 'vinculation_filter',
											'label' => __( 'Action', 'meliconnect' ),
											'value' => ucfirst( str_replace( '_', ' ', $selected_vinculation_text ) ),
										);
									}

									// Status
									if ( $selected_listing_status ) {
										$active_filters['status'] = array(
											'name'  => 'listing_status_filter',
											'label' => __( 'Status', 'meliconnect' ),
											'value' => ucfirst( str_replace( '_', ' ', $selected_listing_status ) ),
										);
									}

									// Type
									if ( $selected_listing_type ) {
										$active_filters['type'] = array(
											'name'  => 'listing_type_filter',
											'label' => __( 'Type', 'meliconnect' ),
											'value' => ucfirst( $selected_listing_type ),
										);
									}

									// Seller
									if ( $selected_seller ) {
										$active_filters['seller'] = array(
											'name'  => 'seller_filter',
											'label' => __( 'Seller', 'meliconnect' ),
											'value' => $selected_seller,
										);
									}
									?>

									<?php if ( empty( $active_filters ) ) : ?>

                                        <p class="has-text-grey" id="meliconnect-no-active-filters-text">
                                            <?php esc_html_e( 'No filters or selections applied', 'meliconnect' ); ?>
                                        </p>

                                    <?php endif; ?>

                                    <div class="meliconnect-field meliconnect-is-grouped meliconnect-is-grouped-multiline meliconnect-active-filters">

                                        <?php foreach ( $active_filters as $key => $filter ) : ?>
                                            <div class="meliconnect-control">
                                                <div class="meliconnect-tags meliconnect-has-addons">
                                                    <span class="meliconnect-tag meliconnect-is-link">
                                                        <?php echo esc_html( $filter['value'] ); ?>
                                                    </span>
                                                    <a
                                                        href="#"
                                                        class="meliconnect-tag meliconnect-is-delete meliconnect-remove-filter"
                                                        data-filter="<?php echo esc_attr( $filter['name'] ); ?>">
                                                    </a>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>

                                        <!-- 🔥 NUEVO: selección -->
                                        <div class="meliconnect-control" id="selected-items-tag" style="display:none;">
                                            <div class="meliconnect-tags meliconnect-has-addons">
                                                <span class="meliconnect-tag meliconnect-is-warning">
                                                    <span id="selected-items-count">0</span> &nbsp selected
                                                </span>
                                                <a
                                                    href="#"
                                                    class="meliconnect-tag meliconnect-is-delete"
                                                    id="clear-selected-items-tag">
                                                </a>
                                            </div>
                                        </div>

                                    </div>

									<div>
										<strong id="meliconnect-total-label" class="meliconnect-is-size-5">
                                            <?php esc_html_e( 'Total to import', 'meliconnect' ); ?>
                                        </strong> :
                                        <span id="meliconnect-products-to-process-total">
                                            <?php echo esc_html( $total_filtered_items ); ?>
                                        </span>
                                    </div>
									<div class="meliconnect-control meliconnect-mt-4">
										<button id="meliconnect-process-import-button" class="meliconnect-button meliconnect-is-success  meliconnect-is-fullwidth">
											<span class="meliconnect-icon"><i class="fas fa-play"></i></span>
											<span><?php esc_html_e( 'Process Import', 'meliconnect' ); ?></span>
										</button>
									</div>
								</div>
								<?php
							}
							?>
						</div>
					</div>
				<?php } ?>


                <div id="meliconnect-import-progress" class="meliconnect-import-progress" style="display:none;">

                    <div class="meliconnect-import-progress__content">

                        <div class="meliconnect-import-progress__title">
                            Importando publicaciones
                        </div>

                        <div class="meliconnect-import-progress__status">
                            <span id="meliconnect-import-progress-processed">0</span>
                            /
                            <span id="meliconnect-import-progress-total">0</span>
                        </div>

                        <div class="meliconnect-import-progress__bar">
                            <div
                                id="meliconnect-import-progress-fill"
                                class="meliconnect-import-progress__fill"
                                style="width:0%;"
                            ></div>
                        </div>

                        <div
                            id="meliconnect-import-progress-percentage"
                            class="meliconnect-import-progress__percentage"
                        >
                            0%
                        </div>

                    </div>

                </div>


				<div id="meliconnect-importer-table" class="meliconnect-card meliconnect-p-4">
					<?php if ( isset( $data['current_process']->status ) && $data['current_process']->status == 'processing' ) { ?>
						<div id="meliconnect-import-table-overlay" class="active"></div>
					<?php } ?>
					<div class="meliconnect-columns">
						<div class="meliconnect-column-is-12">
							<h2><?php esc_html_e( 'Mercadolibre Listings', 'meliconnect' ); ?></h2>

							<div class="alignleft actions meliconnect-mt-4">
								<!-- Filtros -->
								<form method="get">
									<input type="hidden" name="page" value="meliconnect-importer">
									<div class="actions-filter">
										<div class="meliconnect-columns ">
											<div class="meliconnect-column">
												
												<div class="meliconnect-field meliconnect-has-addons">
													<div class="meliconnect-control">
														<input id="user-search-input" class="meliconnect-input" type="search" placeholder="<?php esc_html_e( 'Search By Title, SKU, Meli listing id ...', 'meliconnect' ); ?>" name="search" value="<?php echo esc_attr( $search_value ); ?>">
													</div>

													<div class="meliconnect-control meliconnect-is-expanded">
														<div class="meliconnect-select meliconnect-is-fullwidth">
															<select class="meliconnect-select" name="vinculation_filter">
																<option value=""><?php esc_html_e( 'To update or create', 'meliconnect' ); ?></option>
																<option value="yes_product" <?php selected( $selected_vinculation, 'yes_product' ); ?>><?php esc_html_e( 'Only to update', 'meliconnect' ); ?></option>
																<option value="no_product" <?php selected( $selected_vinculation, 'no_product' ); ?>><?php esc_html_e( 'Only to create', 'meliconnect' ); ?></option>
																<!-- <option value="yes_template" <?php selected( $selected_template, 'yes_template' ); ?>><?php esc_html_e( 'With Vinculated Template', 'meliconnect' ); ?></option>
																<option value="no_template" <?php selected( $selected_template, 'no_template' ); ?>><?php esc_html_e( 'Without Vinculated Template', 'meliconnect' ); ?></option> -->
															</select>
														</div>
													</div>

													<div class="meliconnect-control meliconnect-is-expanded">
														<div class="meliconnect-select meliconnect-is-fullwidth">
															<select class="meliconnect-select" name="listing_status_filter">
																<option value=""><?php esc_html_e( 'All Status', 'meliconnect' ); ?></option>
																<option value="active" <?php selected( $selected_listing_status, 'active' ); ?>><?php esc_html_e( 'Active', 'meliconnect' ); ?></option>
																<option value="not_active" <?php selected( $selected_listing_status, 'not_active' ); ?>><?php esc_html_e( 'Not Active', 'meliconnect' ); ?></option>
															</select>
														</div>
													</div>

													<div class="meliconnect-control meliconnect-is-expanded">
														<div class="meliconnect-select meliconnect-is-fullwidth">
															<select class="meliconnect-select" name="listing_type_filter">
																<option value=""><?php esc_html_e( 'All Types', 'meliconnect' ); ?></option>
																<option value="simple" <?php selected( $selected_listing_type, 'simple' ); ?>><?php esc_html_e( 'Simple Listings', 'meliconnect' ); ?></option>
																<option value="variable" <?php selected( $selected_listing_type, 'variable' ); ?>><?php esc_html_e( 'Variable Listings', 'meliconnect' ); ?></option>
															</select>
														</div>
													</div>

                                                    <div class="meliconnect-control meliconnect-is-expanded">
                                                        <div class="meliconnect-select meliconnect-is-fullwidth">
                                                            <select
                                                                class="meliconnect-select"
                                                                name="publication_type_filter"
                                                            >
                                                                <option value="">
                                                                    <?php esc_html_e( 'All Publication Types', 'meliconnect' ); ?>
                                                                </option>

                                                                <?php foreach ( $publication_types as $publication_type ) : ?>

                                                                    <option
                                                                        value="<?php echo esc_attr( $publication_type ); ?>"
                                                                        <?php selected( $selected_publication_type, $publication_type ); ?>
                                                                    >
                                                                        <?php
                                                                        echo esc_html(
                                                                            UserListingsTable::get_publication_type_label( $publication_type )
                                                                        );
                                                                        ?>
                                                                    </option>

                                                                <?php endforeach; ?>

                                                            </select>
                                                        </div>
                                                    </div>

                                                    <div class="meliconnect-control meliconnect-is-expanded">
                                                        <div class="meliconnect-select meliconnect-is-fullwidth">
                                                            <select
                                                                class="meliconnect-select"
                                                                name="is_catalog_filter"
                                                            >
                                                                <option value="">
                                                                    <?php esc_html_e('All Catalog Types', 'meliconnect'); ?>
                                                                </option>

                                                                <option
                                                                    value="yes"
                                                                    <?php selected($selected_is_catalog, 'yes'); ?>
                                                                >
                                                                    <?php esc_html_e('Catalog', 'meliconnect'); ?>
                                                                </option>

                                                                <option
                                                                    value="no"
                                                                    <?php selected($selected_is_catalog, 'no'); ?>
                                                                >
                                                                    <?php esc_html_e('Not Catalog', 'meliconnect'); ?>
                                                                </option>
                                                            </select>
                                                        </div>
                                                    </div>

													<?php

													$sellers = Helper::getSellersIdsAndNames();

													if ( !empty( $sellers ) && is_iterable( $sellers ) && count( $sellers ) > 1 ) {

														?>

													<div class="meliconnect-control meliconnect-is-expanded">
														<div class="meliconnect-select meliconnect-is-fullwidth">

															<?php
															$sellerSelectAddAll = true;

															require MELICONNECT_PLUGIN_ROOT . 'includes/Core/Views/Partials/meliconnect_sellers_select.php';
															?>
														</div>
													</div>
													
													<?php } ?>

													<div class="meliconnect-control">
														<p class="meliconnect-buttons meliconnect-has-addons">
															<!-- <?php submit_button( esc_html__( 'Filter', 'meliconnect' ), 'meliconnect-button ', 'filter_action', false ); ?> -->
															<button type="submit" class="meliconnect-button ">
																<span class="meliconnect-icon meliconnect-is-small">
																	<i class="fas fa-search"></i>
																</span>
															</button>
															<button type="button" class="meliconnect-button " onclick="window.location.href='?page=meliconnect-importer';">
																<span class="meliconnect-icon meliconnect-is-small">
																	<i class="fas fa-sync"></i>
																</span>
															</button>
														</p>
													</div>
												</div>
											</div>

										</div>

									</div>
								</form>

							</div>



							<?php

							$userListingsTable = new UserListingsTable();
							$userListingsTable->prepare_items();
							$userListingsTable->display();
							?>

						</div>
					</div>
				</div>
			</div>

		</div>
	</div>

	<?php require MELICONNECT_PLUGIN_ROOT . 'includes/Core/Views/Partials/footer.php'; ?>
</div>
<!-- END MCSYNCAPP -->
