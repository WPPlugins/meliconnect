<?php

namespace Meliconnect\Meliconnect\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Meliconnect\Meliconnect\Core\Helpers\Helper;
use Meliconnect\Meliconnect\Core\Helpers\HubApi;
use Meliconnect\Meliconnect\Core\Models\Process;
use Meliconnect\Meliconnect\Core\Models\ProcessItems;
use Meliconnect\Meliconnect\Core\Models\Template;
use Meliconnect\Meliconnect\Core\Models\UserConnection;
use Meliconnect\Meliconnect\Modules\Exporter\Models\ProductToExport;
use Meliconnect\Meliconnect\Modules\Exporter\Services\MercadoLibreListingAdapter;
use Meliconnect\Meliconnect\Modules\Exporter\Services\ListingDataFacade;

use Meliconnect\Meliconnect\Modules\Importer\Models\UserListingToImport;
use Meliconnect\Meliconnect\Modules\Importer\Services\ProductDataFacade;
use Meliconnect\Meliconnect\Modules\Importer\Services\WooCommerceProductAdapter;
use Meliconnect\Meliconnect\Modules\Importer\Services\WooCommerceProductCreationService;

class CronManager {


	private $last_export_import_timestamp_option = 'meliconnect_last_export_import_timestamp';
	private $last_sync_timestamp_option          = 'meliconnect_last_sync_timestamp';

	private $interval = 'every_minute';

	private $import_hook             = 'meliconnect_process_import_tasks_event';
	private $import_lock_option_name = 'meliconnect_import_lock';

	private $export_hook             = 'meliconnect_process_export_tasks_event';
	private $export_lock_option_name = 'meliconnect_export_lock';

	private $sync_hook             = 'meliconnect_process_sync_tasks_event';
	private $sync_lock_option_name = 'meliconnect_sync_lock';

	private $import_custom_hook             = 'meliconnect_process_user_custom_import';
	private $custom_import_lock_option_name = 'meliconnect_custom_import_lock';

	private $export_custom_hook             = 'meliconnect_process_user_custom_export';
	private $custom_export_lock_option_name = 'meliconnect_custom_export_lock';

	private $notifications_hook        = 'meliconnect_sync_notifications';
	private $notifications_lock_option = 'meliconnect_notifications_lock';



	private $settings;

	public function __construct() {
		add_action( 'init', array( $this, 'registerFiltersAndActions' ) );
		add_action( 'init', array( $this, 'registerCrons' ) );

		$this->settings = Helper::getMeliconnectOptions( 'all' );
	}



	public function registerFiltersAndActions() {
		add_filter(
			'cron_schedules',
			function ( $schedules ) {
				if ( ! isset( $schedules[ $this->interval ] ) ) {
					$schedules[ $this->interval ] = array(
						'interval' => 60,
						'display'  => esc_html__( 'Every Minute', 'meliconnect' ),
					);
				}
				return $schedules;
			}
		);
	}

	public function registerCrons() {
		if ( isset( $this->settings['meliconnect_import_is_disabled'] ) && $this->settings['meliconnect_import_is_disabled'] === 'true' ) {
			Helper::logData( 'Import cron not registered because it is disabled.', 'cron_generals' );
		} else {
			$this->scheduleCronEvent( $this->import_hook, 'Import cron registered.' );
		}

		if ( isset( $this->settings['meliconnect_export_is_disabled'] ) && $this->settings['meliconnect_export_is_disabled'] === 'true' ) {
			// Helper::logData('Export cron not registered because it is disabled.', 'cron_generals');
		} else {
			$this->scheduleCronEvent( $this->export_hook, 'Export cron registered.' );
		}

		// $this->scheduleCronEvent( $this->sync_hook, 'Sync cron registered.' );
		// $this->scheduleCronEvent( $this->import_custom_hook, 'User custom Import cron registered.' );
		// $this->scheduleCronEvent( $this->export_custom_hook, 'User custom Export cron registered.' );

		$this->scheduleCronEvent( $this->notifications_hook, 'Notifications sync cron registered.' );

		$this->cleanupOldCrons();
	}

	public function cleanupOldCrons() {
		if ( get_option( 'meliconnect_crons_cleaned' ) ) {
			return;
		}

		// wp_clear_scheduled_hook( $this->sync_hook );
		// wp_clear_scheduled_hook( $this->import_custom_hook );
		// wp_clear_scheduled_hook( $this->export_custom_hook );

		// melicon_process_user_custom_export
		wp_clear_scheduled_hook( 'melicon_process_user_custom_export' );
		wp_clear_scheduled_hook( 'melicon_process_export_tasks_event' );
		wp_clear_scheduled_hook( 'melicon_process_import_tasks_event' );

		update_option( 'meliconnect_crons_cleaned', 1 );
	}

	private function scheduleCronEvent( $hook, $logMessage ) {
		if ( ! wp_next_scheduled( $hook ) ) {
			wp_schedule_event( time(), $this->interval, $hook );
			Helper::logData( $logMessage, 'cron_generals' );
		}
	}

	public function handleCronExecution() {
		if ( wp_doing_cron() ) {
			add_action( $this->import_hook, array( $this, 'processImportTasks' ) );
			add_action( $this->export_hook, array( $this, 'processExportTasks' ) );
			// add_action( $this->sync_hook, array( $this, 'processSyncTasks' ) );
			add_action( $this->import_custom_hook, array( $this, 'processUserCustomImport' ), 10, 1 );
			add_action( $this->export_custom_hook, array( $this, 'processUserCustomExport' ) );
			add_action( $this->notifications_hook, array( $this, 'processNotificationsSync' ) );

		}
	}

	public function processNotificationsSync() {
		global $wpdb;

		$lock = get_option( $this->notifications_lock_option );
		if ( $lock ) {
			Helper::logData( 'Notifications sync already running. Aborting.', 'notifications' );
			return;
		}

		// Set lock
		update_option( $this->notifications_lock_option, time() );

		try {
			$domain = get_site_url();

			// Get connected users
			$connected_users = UserConnection::getConnectedUsers();
			// Helper::logData( 'Connected users: ' . wp_json_encode( $connected_users ), 'notifications' );

			$table_name  = $wpdb->prefix . 'meliconnect_notifications';
			$total_count = 0;

			foreach ( $connected_users as $user ) {
				if ( empty( $user->api_token ) ) {
					Helper::logData( "User {$user->id} has no api_token. Only getting general notifiactions.", 'notifications' );
				}

				$api_url = HubApi::get(
					'/notifications',
					array(
						'domain'       => $domain,
						'access_token' => $user->api_token,
					)
				);

				Helper::logData( "Fetching notifications for user {$user->nickname} with URL: $api_url", 'notifications' );

				$response = wp_remote_get( $api_url );

				if ( is_wp_error( $response ) ) {
					Helper::logData(
						"Error fetching notifications for user {$user->nickname}: " .
						$response->get_error_message(),
						'notifications'
					);
					continue;
				}

				$body = wp_remote_retrieve_body( $response );
				$data = json_decode( $body, true );

				if ( empty( $data['notifications'] ) ) {
					Helper::logData( 'No notifications found for this domain.', 'notifications' );
					continue;
				}

				$count = 0;

				foreach ( $data['notifications'] as $notification ) {
					$exists = $wpdb->get_var(
						$wpdb->prepare(
							"SELECT id FROM {$table_name} WHERE unique_id = %s",
							$notification['unique_id']
						)
					);

					$row = array(
						'unique_id'    => $notification['unique_id'],
						'title_html'   => $notification['title_html'] ?? null,
						'text_html'    => $notification['text_html'] ?? null,
						'icon_html'    => $notification['icon_html'] ?? null,
						'bt1_text'     => $notification['bt1_text'] ?? null,
						'bt1_link'     => $notification['bt1_link'] ?? null,
						'bt2_text'     => $notification['bt2_text'] ?? null,
						'bt2_link'     => $notification['bt2_link'] ?? null,
						'from_version' => $notification['from_version'] ?? null,
						'to_version'   => $notification['to_version'] ?? null,
						'type'         => $notification['type'] ?? null,
						'priority'     => $notification['priority'] ?? 0,
						'meta'         => ! empty( $notification['meta'] ) ? maybe_serialize( $notification['meta'] ) : null,
						'date_from'    => $notification['date_from'] ?? current_time( 'mysql' ),
						'status'       => $notification['status'] ?? 'hide',
						'is_dismissed' => $notification['is_dismissed'] ?? 0,
						'is_made'      => $notification['is_made'] ?? 0,
						'created_at'   => current_time( 'mysql' ),
						'updated_at'   => current_time( 'mysql' ),
					);

					if ( $exists ) {
						// not update created_at, is_dismissed, is_made
						unset( $row['created_at'], $row['is_dismissed'], $row['is_made'] );

						$wpdb->update( $table_name, $row, array( 'id' => $exists ) );
					} else {
						$wpdb->insert( $table_name, $row );
					}

					++$count;
					++$total_count;
				}

				Helper::logData( "Synced {$count} notifications for user {$user->nickname}.", 'notifications' );
			}

			Helper::logData( "Notifications sync completed. Total synced across all users: {$total_count}.", 'notifications' );

		} catch ( \Exception $e ) {
			Helper::logData( 'Error during notifications sync: ' . $e->getMessage(), 'notifications' );
		} finally {
			// Always release the lock
			delete_option( $this->notifications_lock_option );
		}
	}

	public function processUserCustomImport( $process_id ) {
		Helper::logData( 'Iniciando proceso de importacion manual', 'custom-import' );

		Helper::logData( 'Process ID: ' . $process_id, 'custom-import' );

		$this->setManualRunning( true );

		$this->do_import( 'custom', 10, $process_id );

		$this->setManualRunning( false );
	}




	public function processUserCustomExport() {

		global $wpdb;

		/**
		 * 1. Verificar si el export está deshabilitado en settings
		 */
		if (
			isset( $this->settings['meliconnect_export_is_disabled'] ) &&
			$this->settings['meliconnect_export_is_disabled'] === 'true'
		) {
			return;
		}

		/**
		 * 2. Configuración del lock
		 */
		$lock_name = $this->custom_export_lock_option_name;
		$lock_ttl  = 300; // 5 minutos

		/**
		 * 3. Verificar lock vencido
		 */
		$existing_lock = get_option( $lock_name );

		if ( $existing_lock && ( time() - $existing_lock ) > $lock_ttl ) {
			delete_option( $lock_name );
		}

		/**
		 * 4. Intentar adquirir lock (atómico)
		 */
		$lock_acquired = add_option( $lock_name, time(), '', 'no' );

		if ( ! $lock_acquired ) {
			Helper::logData(
				'Custom export already running. Exit.',
				'custom-export'
			);
			return;
		}

		try {

			/**
			 * 5. Obtener batch
			 */
			$items_to_process = $this->get_pending_items_to_process( 'custom-export' );

			if ( empty( $items_to_process ) ) {
				return;
			}

			Helper::logData(
				'Items to process: ' . count( $items_to_process ),
				'custom-export'
			);

			/**
			 * 6. Dependencias
			 */
			$meliListingAdapter = new MercadoLibreListingAdapter();
			$listingDataFacade  = new ListingDataFacade( $meliListingAdapter );

			/**
			 * 7. Procesar batch
			 */
			foreach ( $items_to_process as $item ) {

				/**
				 * Cancelación manual
				 */
				if ( get_option( 'meliconnect_export_cancel_requested' ) ) {

					Helper::logData(
						'Custom export canceled by user.',
						'custom-export'
					);

					throw new \Exception( 'Export canceled by user' );
				}

				Helper::logData(
					'Processing woo product id: ' . $item->woo_product_id,
					'custom-export'
				);

				try {

					/**
					 * Validaciones básicas
					 */
					if (
						empty( $item->template_id ) ||
						empty( $item->woo_product_id )
					) {
						Helper::logData(
							'Invalid item: ' . wp_json_encode( $item ),
							'custom-export'
						);
						continue;
					}

					/**
					 * Obtener user MELI
					 */
					if ( ! empty( $item->meli_user_id ) ) {

						$meli_user_id = $item->meli_user_id;

					} else {

						$custom_template_data = Template::selectCustomTemplateData(
							$item->template_id,
							array( 'seller_meli_id' )
						);

						if ( empty( $custom_template_data['seller_meli_id'] ) ) {

							Helper::logData(
								'User id not found in template: ' . $item->template_id,
								'custom-export'
							);

							continue;
						}

						$meli_user_id = $custom_template_data['seller_meli_id'];
					}

					/**
					 * Transacción
					 */
					$wpdb->query( 'START TRANSACTION' );

					/**
					 * Exportar
					 */
					$listingDataFacade->getAndExportListing(
						$meli_user_id,
						$item->woo_product_id,
						$item->template_id,
						$item->meli_listing_id
					);

					/**
					 * Marcar como procesado
					 */
					ProcessItems::updateProcessedItemStatus(
						$item->id,
						'processed',
						$item->process_id
					);

					$wpdb->query( 'COMMIT' );

				} catch ( \Throwable $itemException ) {

					$wpdb->query( 'ROLLBACK' );

					Helper::logData(
						'Error processing item ' . $item->id . ': ' . $itemException->getMessage(),
						'custom-export'
					);
				}
			}
		} catch ( \Throwable $e ) {

			Helper::logData(
				'Fatal export error: ' . $e->getMessage(),
				'custom-export'
			);

		} finally {

			/**
			 * 8. Liberar lock SIEMPRE
			 */
			if ( $lock_acquired ) {
				delete_option( $lock_name );
			}

			delete_option( 'meliconnect_export_cancel_requested' );
		}
	}




	public function processImportTasks() {
		$this->processTasks( 'import', $this->last_export_import_timestamp_option, 'cron_import' );
	}

	public function processExportTasks() {
		$this->processTasks( 'export', $this->last_export_import_timestamp_option, 'cron_export' );
	}

	public function processSyncTasks() {
		$this->processTasks( 'sync', $this->last_sync_timestamp_option, 'cron_sync' );
	}

	private function processTasks( $taskType, $timestampOption, $logPrefix ) {

		// Verificar el estado de habilitación de la sincronización general o específica
		$isActive = true;

		switch ( $taskType ) {
			case 'import':
			case 'export':
				$isActive = $this->settings['meliconnect_general_sync_type'] == $taskType && $this->settings[ 'meliconnect_' . $taskType . '_is_disabled' ] != 'true' && $this->settings['meliconnect_general_sync_method'] === 'WordPress';
				break;
			case 'sync':
				$isActive = $this->settings['meliconnect_sync_cron_status'] === 'active' && $this->settings['meliconnect_sync_cron_method'] === 'WordPress';
				break;
		}

		if ( $isActive ) {
			$last_export_timestamp   = get_option( $timestampOption, 0 );
			$current_time            = current_time( 'timestamp' );
			$time_difference_minutes = ( $current_time - $last_export_timestamp ) / 60;

			if ( $time_difference_minutes >= $this->settings['meliconnect_general_sync_frecuency_minutes'] || $last_export_timestamp == 0 ) {
				// Helper::logData( 'Last export timestamp: ' . $last_export_timestamp, $logPrefix );
				// Helper::logData( 'Current time: ' . $current_time, $logPrefix );
				// Helper::logData( 'Difference: ' . $time_difference_minutes, $logPrefix );
				// Helper::logData( 'Se ejecutó la función de ' . $taskType, $logPrefix );

				switch ( $taskType ) {
					case 'import':
						$this->do_import(
							'automatic',
							$this->settings['meliconnect_general_sync_items_batch']
						);
						break;
					case 'export':
						$this->do_export();
						break;
					case 'sync':
						$this->do_sync();
						break;
				}

				update_option( $timestampOption, $current_time );
			} else {
				/*
				Helper::logData( 'xx Por diff time. NO se ejecutó la función de ' . $taskType, $logPrefix );

				Helper::logData( 'Last export timestamp: ' . $last_export_timestamp, $logPrefix );
				Helper::logData( 'Current time: ' . $current_time, $logPrefix );
				Helper::logData( 'Difference: ' . $time_difference_minutes, $logPrefix ); */
			}
		} else {
			// Helper::logData('La sincronización ' . $taskType . ' NO se encuentra activa.', $logPrefix);

			/*
			Helper::logData('Export/import options ', $logPrefix);
			Helper::logData('meliconnect_' . $taskType . '_is_disabled: ' . $this->settings['meliconnect_' . $taskType . '_is_disabled'], $logPrefix);
			Helper::logData('meliconnect_general_sync_type: ' . $this->settings['meliconnect_general_sync_type'], $logPrefix);
			Helper::logData('meliconnect_general_sync_method: ' . $this->settings['meliconnect_general_sync_method'], $logPrefix);

			Helper::logData('Sync options ', $logPrefix);
			Helper::logData('meliconnect_sync_cron_status: ' . $this->settings['meliconnect_sync_cron_status'], $logPrefix);
			Helper::logData('meliconnect_sync_cron_method: ' . $this->settings['meliconnect_sync_cron_method'], $logPrefix); */
		}
	}


	public function do_import( $type = 'automatic', $batch_size = 10, $process_id = null ) {
		global $wpdb;

		$lock_name   = "meliconnect_{$type}_import_lock";
		$log_channel = $type . '-import';
		$lock_ttl    = 100;

		$processed_listing_ids = array();
		$lock_acquired         = false;
        

		try {

			/**
			 * PROGRAMAR SIGUIENTE BATCH (self-healing)
			 */
			if ( $type === 'custom' && $process_id ) {

				$timestamp = wp_next_scheduled(
					'meliconnect_process_user_custom_import',
					array( $process_id )
				);

				// Si no hay cron o el único es el que está ejecutándose ahora
				if ( ! $timestamp || $timestamp <= time() ) {

					wp_schedule_single_event(
						time() + 30,
						'meliconnect_process_user_custom_import',
						array( $process_id )
					);

					Helper::logData(
						'Next cron scheduled at start.',
						$log_channel
					);
				} else {

					Helper::logData(
						"Next cron already scheduled at {$timestamp}. Not scheduling again.",
						$log_channel
					);
				}
			}

			/**
			 * LOCK CON TTL
			 */
			$existing_lock = get_option( $lock_name );

			if ( $existing_lock && ( time() - $existing_lock ) > $lock_ttl ) {
				delete_option( $lock_name );
			}

			$lock_acquired = add_option( $lock_name, time(), '', 'no' );

			if ( ! $lock_acquired ) {
                
                Helper::logData('Lock exists: ' . json_encode(get_option($lock_name)), $log_channel);

				Helper::logData(
					ucfirst( $type ) . ' import already running. Exit.',
					$log_channel
				);
				return;
			}

			/**
			 * OBTENER BATCH
			 */
			$items = ProcessItems::getPendingBatch( $type . '-import', $batch_size );

            Helper::logData('Batch size: ' . count($items), $log_channel);

			if ( empty( $items ) ) {
				Helper::logData(
					ucfirst( $type ) . ' import no items to process. Exit.',
					$log_channel
				);
				return;
			}

			/**
			 * MARCAR COMO PROCESSING
			 */
			$item_ids = wp_list_pluck( $items, 'id' );
			ProcessItems::markAsProcessing( $item_ids );

			$wooAdapter = new WooCommerceProductAdapter();
			$creator    = new WooCommerceProductCreationService();
			$facade     = new ProductDataFacade( $wooAdapter, $creator );

			/**
			 * PROCESAR BATCH
			 */
			foreach ( $items as $item ) {

                $final_status_set = false; 

                if ( get_option( 'meliconnect_import_cancel_requested' ) ) {
                    Helper::logData('Import canceled by user.', $log_channel);
                    break;
                }

                Helper::logData('Processing listing ' . $item->meli_listing_id, $log_channel);

                try {

                    $wpdb->query( 'START TRANSACTION' );

                    Helper::logData('START item ' . $item->id, $log_channel);

                    $importResult = $facade->importAndCreateProduct(
                        $item->meli_listing_id,
                        $item->meli_user_id,
                        $item->template_id,
                        $item->woo_product_id
                    );

                    Helper::logData('END item ' . $item->id . ' . Result: ' . $importResult , $log_channel);

                    if ( $importResult === false ) {
                        throw new \Exception('Import failed (returned false)');
                    }

                    ProcessItems::markAsProcessed(
                        $item->id,
                        $item->process_id
                    );

                    $final_status_set = true; 

                    if ( $type === 'custom' ) {
                        UserListingToImport::update_user_listing_item_import_status(
                            array( $item->meli_listing_id ),
                            'finished'
                        );

                        $processed_listing_ids[] = $item->meli_listing_id;
                    }

                    $wpdb->query( 'COMMIT' );

                } catch ( \Throwable $e ) {

                    $wpdb->query( 'ROLLBACK' );

                    ProcessItems::markAsFailed(
                        $item->id,
                        $item->process_id,
                        $e->getMessage()
                    );

                    $final_status_set = true; 

                    if ( $type === 'custom' ) {
                        UserListingToImport::update_user_listing_item_import_status(
                            array( $item->meli_listing_id ),
                            'failed'
                        );
                    }

                    Helper::logData(
                        'Error listing ' . $item->meli_listing_id . ': ' . $e->getMessage(),
                        $log_channel
                    );
                }

                // 💣 FAILSAFE FINAL 
                if ( ! $final_status_set ) {
                    ProcessItems::markAsFailed(
                        $item->id,
                        $item->process_id,
                        'Unknown crash or interrupted process'
                    );

                    Helper::logData(
                        'Failsafe triggered for item ' . $item->id,
                        $log_channel
                    );
                }
            }
		} catch ( \Throwable $e ) {

			Helper::logData(
				'Fatal import error: ' . $e->getMessage(),
				$log_channel
			);

		} finally {
            

			if ( $lock_acquired ) {
				delete_option( $lock_name );
			}

			delete_option( 'meliconnect_import_cancel_requested' );

			if ( $type === 'custom' && ! empty( $processed_listing_ids ) ) {

				UserListingToImport::update_vinculated_product_ids(
					$processed_listing_ids
				);
			}

			/**
			 * VERIFICAR SI QUEDAN ITEMS
			 */
			if ( $type === 'custom' && $process_id ) {

				$remaining = ProcessItems::countPending( $process_id );

				if ( $remaining === 0 ) {

					$timestamp = wp_next_scheduled( 'meliconnect_process_user_custom_import', array( $process_id ) );

					if ( ! $timestamp || $timestamp <= time() ) {

						wp_unschedule_event(
							$timestamp,
							'meliconnect_process_user_custom_import',
							array( $process_id )
						);

						Helper::logData(
							'No more items. Cron unscheduled.',
							$log_channel
						);
					}

					Helper::logData(
						'Import process finished.',
						$log_channel
					);
				}
			} else {

					Helper::logData(
						'Import process finished. No more pending items.',
						$log_channel
					);
			}
		}
	}

	public function do_export() {}

	public function do_sync() {}

	public function isManualRunning() {
		return get_transient( 'meliconnect_manual_import_running' );
	}

	public function setManualRunning( $status ) {
		if ( $status ) {
			set_transient( 'meliconnect_manual_import_running', true, 10 * MINUTE_IN_SECONDS );
		} else {
			delete_transient( 'meliconnect_manual_import_running' );
		}
	}

	private function get_pending_items_to_process( $taskType ) {
		// Get total items per batch. used in automatic export, import and sync
		$total_items_per_batch = ( $taskType == 'sync' ) ? $this->settings['meliconnect_sync_cron_items_batch'] : $this->settings['meliconnect_general_sync_items_batch'];

		$current_items_to_process = array();

		$current_process = Process::getCurrentProcessData( $taskType, array( 'processing', 'pending' ) );

		if ( ! $current_process ) {
			if ( $taskType == 'import' || $taskType == 'export' || $taskType == 'sync' ) {

				// TODO if is import export o sync get total items to process
				$current_process_id = Process::createProcess( $taskType, array() );
			} else {
				// If is custom import or custom export and there is no current process, return empty array
				return array();
			}
		} else {
			$current_process_id    = $current_process->process_id;
			$total_items_per_batch = 100;
		}

		$current_items_to_process = ProcessItems::getProcessItems( $current_process_id, $total_items_per_batch, 'pending' );

		return $current_items_to_process;
	}



	public static function deactivate() {
		$self = new self();
		wp_clear_scheduled_hook( $self->import_hook );
		wp_clear_scheduled_hook( $self->export_hook );
		wp_clear_scheduled_hook( $self->sync_hook );
		wp_clear_scheduled_hook( $self->import_custom_hook );
		wp_clear_scheduled_hook( $self->export_custom_hook );
	}
}
