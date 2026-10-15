<?php

namespace Meliconnect\Meliconnect\Core\Services;

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

use Error;
use Meliconnect\Meliconnect\Core\Helpers\Helper;
use Meliconnect\Meliconnect\Core\Helpers\MeliconMeli;
use Meliconnect\Meliconnect\Core\Models\Template;
use Meliconnect\Meliconnect\Core\Models\UserConnection;
use Meliconnect\Meliconnect\Modules\Exporter\Models\ProductToExport;
use Meliconnect\Meliconnect\Modules\Exporter\Services\ListingDataFacade;
use Meliconnect\Meliconnect\Modules\Exporter\Services\MercadoLibreListingAdapter;
use Meliconnect\Meliconnect\Modules\Importer\Services\ProductDataFacade;
use Meliconnect\Meliconnect\Modules\Importer\Services\WooCommerceProductAdapter;
use Meliconnect\Meliconnect\Modules\Importer\Services\WooCommerceProductCreationService;

class ProductEdit
{

    public $woo_product_id               = false;
    public $template_data                = array();
    public $template_attibutes           = array();
    public $meli_category_data           = array();
    public $meli_category_attrs          = array();
    public $meli_category_variable_attrs = array();
    public $meli_category_sale_terms     = array(); // warranty, manufacturing time ,etx
    public $meli_size_guides             = array();
    public $meli_size_guide_required     = false;

    public $select_options = array();
    public $form_values    = array();

    public $listing_types_by_category_and_seller = array();
    public $official_stores_by_seller            = array();
    public $category_shipping_preferences        = array();

    public static $meliConnection = null;
    public $seller_data    = null;

    public $shipping_modes_names = array();


    public function __construct()
    {

        add_action('add_meta_boxes_product', array($this, 'add_meliconnect_meta_box_data'));
        add_action('add_meta_boxes_product', array($this, 'add_meliconnect_meta_box_actions'));
        add_filter('woocommerce_product_data_tabs', array($this, 'add_mercadolibre_product_tab'));
        add_action('woocommerce_product_data_panels', array($this, 'add_mercadolibre_product_tab_content'));
        add_action('woocommerce_product_data_panels', array($this, 'add_mercadolibre_product_size_guide_tab_content'));
        add_action('woocommerce_product_data_panels', array($this, 'add_meliconnect_logs_product_tab_content'));
        add_action('woocommerce_product_data_panels', array($this, 'add_meliconnect_product_sync_tab_content'));

        add_action('woocommerce_product_options_attributes', array($this, 'add_mercadolibre_attrs_content'));

        add_action('woocommerce_after_product_attribute_settings', array($this, 'match_mercadolibre_atts'), 10, 2);

        add_action('woocommerce_process_product_meta', array($this, 'meliconnect_save_custom_product_data'), 9999, 1);

        add_action('woocommerce_process_product_meta', array($this, 'save_meliconnect_product_sync_data'), 9999, 1);

        add_action('woocommerce_admin_process_variation_object', array($this, 'meliconnect_woocommerce_save_product_variation'), 10, 2);

        add_action('woocommerce_variation_options', array($this, 'meliconnect_custom_variation_fields'), 10, 3);

        $this->shipping_modes_names = array(
            'custom'        => esc_html__('Custom', 'meliconnect'),
            'not_specified' => esc_html__('No Shipping Configuration', 'meliconnect'),
            'me2'           => esc_html__('Mercado Envíos - Standard ', 'meliconnect') . '(' . esc_html__('ME2', 'meliconnect') . ')',
            'me1'           => esc_html__('Mercado Envíos - Express ', 'meliconnect') . '(' . esc_html__('ME1', 'meliconnect') . ')',
        );

        $this->select_options = array(
            'buying_modes'             => array('buy_it_now' => esc_html__('Buy It Now', 'meliconnect')),
            'listing_types'            => array(
                'gold_premium' => esc_html__('Gold Premium', 'meliconnect'),
                'gold'         => esc_html__('Gold', 'meliconnect'),
                'silver'       => esc_html__('Silver', 'meliconnect'),
            ),
            'conditions'               => array(
                'new'  => esc_html__('New', 'meliconnect'),
                'used' => esc_html__('Used', 'meliconnect'),
            ),
            'warranty_types'           => array(
                '2230280' => esc_html__('Seller Warranty', 'meliconnect'),
                '2230279' => esc_html__('Manufacturer Warranty', 'meliconnect'),
                '6150835' => esc_html__('No Warranty', 'meliconnect'),
            ),
            'warranty_time_units'      => array(
                'días'  => esc_html__('días', 'meliconnect'),
                'meses' => esc_html__('meses', 'meliconnect'),
                'años' => esc_html__('años', 'meliconnect'),
            ),
            'currencies'               => array(
                'USD' => esc_html__('USD', 'meliconnect'),
            ),
            'channels'                 => array('mercadolibre' => esc_html__('Mercadolibre', 'meliconnect')),
            'shipping_methods'         => array(
                'me2'           => esc_html__('Mercado Envíos - Standard ', 'meliconnect') . '(' . esc_html__('ME2', 'meliconnect') . ')',
                'me1'           => esc_html__('Mercado Envíos - Express ', 'meliconnect') . '(' . esc_html__('ME1', 'meliconnect') . ')',
                'not_specified' => esc_html__('No Shipping Configuration', 'meliconnect'),
            ),
            'manufacturing_time_units' => array(
                'días' => esc_html__('días', 'meliconnect'),
            ),
            'status'                   => array(
                'active' => esc_html__('Active', 'meliconnect'),
                'paused' => esc_html__('Paused', 'meliconnect'),
                'closed' => esc_html__('Closed', 'meliconnect'),
            ),
            'official_stores'          => array(),
        );

        // iniiatize with default values
        $this->form_values = array(
            'title_structure'         => '{title}',
            'description_structure'   => '{description}',
            'price_create_method'     => 'regular_price',
            'category_id'             => '',
            'has_sync'                => 'true',
            'warranty_time'           => 0,
            'manufacturing_time'      => 0,
            'local_pick_up'           => false,
            'free_shipping'           => false,
            'catalog_listing'         => false,
            'buying_mode'             => 'buy_it_now',
            'listing_type'            => 'gold_special',
            'condition'               => 'new',
            'warranty_type'           => '6150835', // Value for: No warranty
            'warranty_time_unit'      => 'días',
            'currency'                => 'USD',
            'channel'                 => 'mercadolibre',
            'shipping_method'         => 'me2',
            'manufacturing_time_unit' => 'días',
            'official_store_id'       => '',
            'status'                  => 'active',

            'stock_operand'           => 'sum',
            'stock_amount'            => 0,
            'stock_type'              => 'unit',

            'price_operand'            => 'sum',
            'price_amount'             => 0,
            'price_type'               => 'percent',
        );
    }





    public function meliconnect_woocommerce_save_product_variation($variation, $i)
    {



        if (! isset($_POST['template']['variations']) || isset($_POST['product_id'])) {
            Helper::logData('No template data found for product variation ' . $i . ' - ' . $variation->get_id());
            return;
        }

        Helper::logData('Saving template data for product variation ' . $i . ' - ' . $variation->get_id());


        $parent_id = sanitize_text_field(wp_unslash($_POST['product_id']));


        $template_variations = sanitize_text_field(wp_unslash($_POST['template']['variations']));


        $variation_id = $variation->get_id();
        $template_id  = get_post_meta($parent_id, 'meliconnect_asoc_template_id', true);

        foreach ($template_variations as $variation_key => $variation_values) {
            $current_meli_variation_id = $variation_values['variation_data']['meli_variation_id'] ?? '';

            if (isset($variation_values['variation_data']['disable_sync']) && $variation_values['variation_data']['disable_sync'] == 1) {
                update_post_meta($variation_id, 'meliconnect_meli_asoc_variation_sync_disabled', 1);
            } else {
                update_post_meta($variation_id, 'meliconnect_meli_asoc_variation_sync_disabled', 0);
            }

            foreach ($variation_values['attrs'] as $meli_attribute_name => $meli_value_data) {

                $meliDataUnescaped = stripslashes($meli_value_data['meli_data']);
                $meliDataArray     = json_decode($meliDataUnescaped, true);

                $variation_template_data = array(
                    'template_id'             => $template_id,
                    'used_by'                 => 'variation',
                    'used_asoc_id'            => $variation_id,
                    'product_parent_id'       => $parent_id,
                    'woo_attribute_id'        => '',
                    'meli_variation_id'       => $current_meli_variation_id, // Ej: 181734597045
                    'meli_attribute_id'       => $meliDataArray['id'], // Ej: COLOR
                    'meli_attribute_name'     => $meliDataArray['name'], // Ej: Color
                    'meli_value_id'           => $meli_value_data['value'], // Ej: 52049
                    'meli_value_name'         => $meli_attribute_name, // Ej: Negro
                    'meli_value_type'         => $meliDataArray['value_type'], // Ej: string
                    'allow_variations_tag'    => (isset($meliDataArray['tags']['allow_variations']) && $meliDataArray['tags']['allow_variations']) ? 1 : 0, // Ej:1
                    'variation_attribute_tag' => (isset($meliDataArray['tags']['variation_attribute_tag']) && $meliDataArray['tags']['variation_attribute']) ? 1 : 0, // Ej:0
                    'required_tag'            => (isset($meliDataArray['tags']['required_tag']) && $meliDataArray['tags']['required']) ? 1 : 0, // Ej:0
                    'grid_template_required_tag'    => (isset($meliDataArray['tags']['grid_template_required']) && $meliDataArray['tags']['grid_template_required']) ? 1 : 0, // Ej:1
                    'not_apply'               => 0,
                );
                /*
				echo PHP_EOL . '-------------------- variation_template_data --------------------' . PHP_EOL;
				echo '<pre>' . wp_json_encode($meliDataArray) . '</pre>';
				echo '<pre>' . wp_json_encode( $variation_template_data) . '</pre>';
				echo PHP_EOL . '-------------------  FINISHED  ---------------------' . PHP_EOL;
				wp_die(); */
                Template::createUpdateTemplateAttributes('variation', $variation_id, $meliDataArray['id'], $variation_template_data);
            }
        }
    }

    public function meliconnect_custom_variation_fields($loop, $variation_data, $variation)
    {
        $variation_id = $variation->ID;


        $attributes = Template::getByVariationId(
            $variation_id
        );

        Helper::load_partial(
            'includes/Core/Views/Partials/meliconnect_product_variation_meli_data.php',
            [
                'variation_id' => $variation_id,
                'attributes'   => $attributes,
                'meli_variation_id' => get_post_meta($variation_id, 'meliconnect_meli_asoc_variation_id', true),
                'meli_user_product_id' => get_post_meta($variation_id, 'meliconnect_meli_variation_user_product_id', true),
            ],
            false
        );
    }




    public function filterVariationAttributes($variation_data)
    {
        $attrs = array();

        if (empty($variation_data)) {
            return $attrs;
        }

        foreach ($variation_data as $key => $value) {

            if (strpos($key, 'attribute_pa_') !== false) {
                $formated_key           = str_replace('attribute_pa_', '', $key);
                $attrs[$formated_key] = $value;
                continue;
            }

            if (strpos($key, 'attribute_') !== false) {
                $formated_key           = str_replace('attribute_', '', $key);
                $attrs[$formated_key] = $value;
                continue;
            }
        }

        return $attrs;
    }



    public function productHasMeliCategory()
    {

        global $post;

        if (! $post) {
            return false;
        }

        $template_id = get_post_meta(
            $post->ID,
            'meliconnect_asoc_template_id',
            true
        );

        if (empty($template_id)) {
            return false;
        }

        $template_data = Template::selectCustomTemplateData(
            $template_id,
            array('category_id')
        );

        if (
            empty($template_data) ||
            empty($template_data['category_id'])
        ) {
            return false;
        }

        return true;
    }


    public function match_mercadolibre_atts($attribute, $i)
    {

        if (!$this->productHasMeliCategory()) {
            return;
        }

        $match = TemplateAttributeMatcherService::matchAttribute(
            $attribute,
            $this->meli_category_attrs
        );



        $data = [
            'i' => $i,
            'current_attr_name' => $match['woo']['name'] ?? '',
            'current_attr_options' => $match['woo']['values'] ?? [],
            'find_in_meli_attr' => $match['meli'] ?? [],
            'escaped_attr_value' => htmlspecialchars(
                wp_json_encode($match),
                ENT_QUOTES,
                'UTF-8'
            ),
            'attribute_tags_info' => $this->getAttributeTagsInfo(
                $match['meli'] ?? []
            ),
            'is_variation_attribute' => $attribute->get_variation(),
        ];



        $data['instance'] = $this;

        Helper::load_partial('includes/Core/Views/Partials/meliconnect_product_edit_match_atts.php', $data, false);
    }




    public function getAttributeTagsInfo($attribute)
    {
        $attribute = json_decode(json_encode($attribute), true);
        $messages  = array();

        if (isset($attribute['tags']) && is_array($attribute['tags'])) {
            $tags = $attribute['tags'];

            if (! empty($tags['allow_variations'])) {
                $messages[] = __('Variations are allowed for this attribute.', 'meliconnect');
            }
            if (! empty($tags['catalog_required'])) {
                $messages[] = __('It\'s required to identify the product the item represents.', 'meliconnect');
            }
            if (! empty($tags['conditional_required'])) {
                $messages[] = __('This attribute is required when certain conditions are met.', 'meliconnect');
            }
            if (! empty($tags['defines_picture'])) {
                $messages[] = __('This attribute defines the variation picture.', 'meliconnect');
            }
            if (! empty($tags['fixed'])) {
                $messages[] = __('The value is fixed for this category. This value can\'t be changed.', 'meliconnect');
            }
            if (! empty($tags['grid_filter'])) {
                $messages[] = __('This attribute can be used as a filter when searching on category existing grids.', 'meliconnect');
            }
            if (! empty($tags['grid_template_required'])) {
                $messages[] = __('This attribute is required for technical specifications in the grid defined for the category.', 'meliconnect');
            }
            if (! empty($tags['hidden'])) {
                $messages[] = __('This attribute is hidden for this category.', 'meliconnect');
            }
            if (! empty($tags['inferred'])) {
                $messages[] = __('The value is inferred for this category.', 'meliconnect');
            }
            if (! empty($tags['multivalued'])) {
                $messages[] = __('More than one value may be assigned to this attribute.', 'meliconnect');
            }
            if (! empty($tags['new_required'])) {
                $messages[] = __('This attribute is required when the item\'s condition is new.', 'meliconnect');
            }
            if (! empty($tags['others'])) {
                $messages[] = __('This attribute is fixed or restricted but not inferred for all the category\'s sisters.', 'meliconnect');
            }
            if (! empty($tags['product_pk'])) {
                $messages[] = __('This attribute is part of the primary key of the product and can identify a unique product in the catalog.', 'meliconnect');
            }
            if (! empty($tags['read_only'])) {
                $messages[] = __('This attribute is read-only and is used for internal purposes only.', 'meliconnect');
            }
            if (! empty($tags['required'])) {
                $messages[] = __('is a REQUIRED attribute for this category.', 'meliconnect');
            }
            if (! empty($tags['restricted_values'])) {
                $messages[] = __('The values are restricted for this category.', 'meliconnect');
            }
            if (! empty($tags['variation_attribute'])) {
                $messages[] = __('This attribute is an attribute of a variation.', 'meliconnect');
            }
        }

        return $messages;
    }




    private function getSellerData()
    {

        $seller_id      = get_post_meta($this->woo_product_id, 'meliconnect_meli_seller_id', true);

        if (! empty($seller_id)) {
            return UserConnection::getUser($seller_id);
        }

        return null;
    }






    public function set_product_vars($post = null)
    {

        if (!$post instanceof \WP_Post) {
            global $post;
        }


        /*
        |--------------------------------------------------------------------------
        | Prevent reload product data in each variation
        |--------------------------------------------------------------------------
        */
        if (
            !empty($this->woo_product_id)
        ) {
            return true;
        }

        /*
        |--------------------------------------------------------------------------
        | Validate product
        |--------------------------------------------------------------------------
        */
        if (
            !$post ||
            $post->post_type !== 'product'
        ) {
            return false;
        }


        $this->woo_product_id = $post->ID;


        if (empty($this->woo_product_id)) {
            return false;
        }


        /*
        |--------------------------------------------------------------------------
        | Seller
        |--------------------------------------------------------------------------
        */
        $this->seller_data = $this->getSellerData();

        $seller_data = $this->seller_data;

        if (empty($this->seller_data)) {
            return false;
        }

        $template_id = get_post_meta($this->woo_product_id, 'meliconnect_asoc_template_id', true);

        if (! empty($template_id)) {
            $this->template_data = Template::getTemplateData($template_id);

            if (! empty($this->template_data)) {
                $this->template_attibutes = Template::getTemplateAttributes($template_id);
            }
        }

        // updates selected default values with template saved values
        $this->updateFormValuesWithTemplateValues();

        $meli_category_id = get_post_meta($this->woo_product_id, 'meliconnect_meli_category_id', true);


        //Get category data
        if (! empty($meli_category_id)) {

            //Get size guide 
            $this->meli_size_guides = CategoryService::getCategorySizeGuides(
                $meli_category_id,
                $seller_data->user_id
            );

            $category = CategoryService::getCategory(
                $meli_category_id,
                $seller_data->user_id
            );

            if ($category) {
                $this->meli_category_data = $category;
                $this->formatCategoryData($category);
            }

            $meli_category_attrs = CategoryService::getCategoryAttributes(
                $meli_category_id,
                $seller_data->user_id
            );

            if (! empty($meli_category_attrs)) {
                $this->meli_category_attrs = $meli_category_attrs;

                $this->meli_category_variable_attrs = $this->getAttributesWithTag($meli_category_attrs, array('allow_variations'));


                foreach ($this->meli_category_attrs as $attr) {

                    if (($attr->id ?? '') === 'SIZE_GRID_ROW_ID') {


                        $this->meli_size_guide_required = true;
                        break;
                    }
                }
            }

            $this->meli_category_sale_terms = CategoryService::getCategorySaleTerms(
                $meli_category_id,
                $seller_data->user_id
            );

            $this->formatSaleTerms(
                $this->meli_category_sale_terms
            );

            $shipping_preferences = CategoryService::getCategoryShippingPreferences(
                $meli_category_id,
                $seller_data->user_id
            );

            if (
                $shipping_preferences &&
                isset($shipping_preferences->logistics)
            ) {

                $this->category_shipping_preferences = $shipping_preferences;

                $this->select_options['shipping_methods'] =
                    $this->formatCategoryShippingPreferencesResponse(
                        $shipping_preferences->logistics
                    );
            }

            $this->listing_types_by_category_and_seller =
                CategoryService::getAvailableListingTypes(
                    $meli_category_id,
                    $seller_data->user_id
                );

            if (!empty($this->listing_types_by_category_and_seller)) {

                $this->formatListingTypesResponse(
                    $this->listing_types_by_category_and_seller
                );
            }
        }

        $this->formatChannels($seller_data);

        /*
		echo PHP_EOL . '-------------------- meli_category_sale_terms --------------------' . PHP_EOL;
		echo '<pre>' . wp_json_encode( $this->meli_category_sale_terms ) . '</pre>';
		echo PHP_EOL . '-------------------  FINISHED  ---------------------' . PHP_EOL;
		wp_die(); */
    }


    public function getAttributesWithTag($meli_category_attrs, $tags_filter = array('allow_variations'))
    {
        $meli_category_variable_attrs = array();

        if (is_array($meli_category_attrs) && isset($meli_category_attrs[0]) && is_object($meli_category_attrs[0])) {
            // Convertir objetos internos a arrays
            $meli_category_attrs = json_decode(json_encode($meli_category_attrs), true);
        }

        foreach ($meli_category_attrs as $value) {
            // Verifica si el atributo tiene 'tags'
            if (isset($value['tags']) && is_array($value['tags'])) {
                $current_tags = array_keys($value['tags']); // Usamos las keys de 'tags'

                // Verificamos si TODOS los tags en $tags_filter están presentes en $current_tags
                $has_all_tags = ! array_diff($tags_filter, $current_tags);

                if ($has_all_tags) {
                    $current_values = array();

                    if (!empty($value['values']) && is_array($value['values'])) {
                        foreach ($value['values'] as $possible_value) {
                            if (isset($possible_value['id'], $possible_value['name'])) {
                                $current_values[$possible_value['id']] = $possible_value['name'];
                            }
                        }
                    }

                    $current_attr_name = strtolower($value['name']);

                    $meli_category_variable_attrs[$current_attr_name] = $current_values;
                }
            }
        }

        return $meli_category_variable_attrs;
    }

    public function updateFormValuesWithTemplateValues()
    {

        if (! empty($this->template_data['title_structure'])) {
            $this->form_values['title_structure'] = $this->template_data['title_structure'];
        }

        if (! empty($this->template_data['description_structure'])) {
            $this->form_values['description_structure'] = $this->template_data['description_structure'];
        }

        if (! empty($this->template_data['price_create_method'])) {
            $this->form_values['price_create_method'] = $this->template_data['price_create_method'];
        }

        if (isset($this->template_data['has_sync'])) {
            $this->form_values['has_sync'] = $this->template_data['has_sync'];
        }

        if (! empty($this->template_data['category_id'])) {
            $this->form_values['category_id'] = $this->template_data['category_id'];
        }


        $this->form_values['category_name'] = $this->template_data['category_name'] ?? '';


        if (! empty($this->template_data['category_path'])) {
            $this->form_values['category_path'] = $this->template_data['category_path'];
        }

        if (! empty($this->template_data['warranty_time'])) {
            $this->form_values['warranty_time'] = $this->template_data['warranty_time'];
        }

        if (! empty($this->template_data['manufacturing_time'])) {
            $this->form_values['manufacturing_time'] = $this->template_data['manufacturing_time'];
        }

        if (isset($this->template_data['local_pick_up'])) {
            $this->form_values['local_pick_up'] = $this->template_data['local_pick_up'];
        }

        if (isset($this->template_data['free_shipping'])) {
            $this->form_values['free_shipping'] = $this->template_data['free_shipping'];
        }

        if (! empty($this->template_data['listing_type_id'])) {
            $this->form_values['listing_type'] = $this->template_data['listing_type_id'];
        }

        if (! empty($this->template_data['condition'])) {
            $this->form_values['condition'] = $this->template_data['condition'];
        }

        if (! empty($this->template_data['warranty_type'])) {
            $this->form_values['warranty_type'] = $this->template_data['warranty_type'];
        }

        if (! empty($this->template_data['warranty_time_unit'])) {
            $this->form_values['warranty_time_unit'] = $this->template_data['warranty_time_unit'];
        }

        if (! empty($this->template_data['channels'])) {
            $this->form_values['channel'] = $this->template_data['channels'];
        }

        if (! empty($this->template_data['shipping_method'])) {
            $this->form_values['shipping_method'] = $this->template_data['shipping_method'];
        }

        if (! empty($this->template_data['official_store_id'])) {
            $this->form_values['official_store_id'] = $this->template_data['official_store_id'];
        }

        if (isset($this->template_data['catalog_listing'])) {
            $this->form_values['catalog_listing'] = $this->template_data['catalog_listing'];
        }

        if (! empty($this->template_data['status'])) {
            $this->form_values['status'] = $this->template_data['status'];
        }

        if (! empty($this->template_data['buying_mode'])) {
            $this->form_values['buying_mode'] = $this->template_data['buying_mode'];
        }

        if (! empty($this->template_data['currency_id'])) {
            $this->form_values['currency'] = $this->template_data['currency_id'];
        }

        if (isset($this->template_data['manufacturing_time_unit'])) {
            $this->form_values['manufacturing_time_unit'] = $this->template_data['manufacturing_time_unit'];
        }

        foreach (['stock_operand', 'stock_amount', 'stock_type', 'price_operand', 'price_amount', 'price_type'] as $field) {
            if (isset($this->template_data[$field])) {
                $this->form_values[$field] = $this->template_data[$field];
            }
        }
    }

    public function formatCategoryData($meli_category_data)
    {

        if (is_object($meli_category_data)) {
            $meli_category_data = json_decode(
                json_encode($meli_category_data),
                true
            );
        }

        if (isset($meli_category_data['settings']['buying_modes'])) {
            $this->select_options['buying_modes'] = array();

            if (in_array('auction', $meli_category_data['settings']['buying_modes'])) {
                $this->select_options['buying_modes']['auction'] = esc_html__('Auction', 'meliconnect');
            }

            if (in_array('buy_it_now', $meli_category_data['settings']['buying_modes'])) {
                $this->select_options['buying_modes']['buy_it_now'] = esc_html__('Buy It Now', 'meliconnect');
            }
        }

        if (isset($meli_category_data['settings']['currencies'])) {
            $this->select_options['currencies'] = array();

            foreach ($meli_category_data['settings']['currencies'] as $currency) {
                $this->select_options['currencies'][$currency] = $currency;
            }
        }

        /*
		if(isset($meli_category_data['settings']['item_conditions'])){
			$this->select_options['condition'] = [];

			foreach ($this->select_options['currencies'] as $currency) {
				$this->select_options['currencies'][$currency] = $currency;
			}
		} */
    }

    public function formatChannels($seller_data)
    {
        if (isset($seller_data->has_mercadoshops) && $seller_data->has_mercadoshops) {
            $this->select_options['channels'] = array(
                'mercadolibre' => esc_html__('Mercadolibre', 'meliconnect'),
                'mercadoshop'  => esc_html__('Mercadoshop', 'meliconnect'),
                'all'          => esc_html__('Mercadolibre y Mercadoshop', 'meliconnect'),
            );
        }
    }

    public function formatSaleTerms($sale_terms)
    {
        if (! empty($sale_terms) && is_iterable($sale_terms)) {
            foreach ($sale_terms as $term) {

                if ($term->id == 'WARRANTY_TYPE') {
                    $warranty_type = array();

                    foreach ($term->values as $value) {
                        $warranty_type[$value->id] = $value->name;
                    }

                    $this->select_options['warranty_types'] = $warranty_type;
                }

                if ($term->id == 'WARRANTY_TIME') {
                    $time_allowed_units = array();

                    foreach ($term->allowed_units as $unit) {
                        $time_allowed_units[$unit->id] = $unit->name;
                    }

                    $this->select_options['warranty_time_units'] = $time_allowed_units;
                }

                if ($term->id == 'MANUFACTURING_TIME') {
                    $manufacturing_allowed_units = array();

                    foreach ($term->allowed_units as $unit) {
                        $manufacturing_allowed_units[$unit->id] = $unit->name;
                    }

                    $this->select_options['manufacturing_time_units'] = $manufacturing_allowed_units;
                }
            }
        }
    }


    public function formatCategoryShippingPreferencesResponse($category_shipping_preferences)
    {

        $formatted_category_shipping_preferences = array();

        foreach ($category_shipping_preferences as $key => $category_shipping_preference) {
            $current_mode = $category_shipping_preference->mode;

            $formatted_category_shipping_preferences[$current_mode] = $this->shipping_modes_names[$current_mode] ?? $current_mode;
        }

        return $formatted_category_shipping_preferences;
    }

    public function formatOfficialStroresResponse($official_stores_by_seller)
    {
        $formatted_official_stores_by_seller = array();
        $oficial_sotres_select               = array();

        foreach ($official_stores_by_seller as $official_store) {
            $formatted_official_stores_by_seller[$official_store->official_store_id] = array(
                'official_store_id' => $official_store->official_store_id,
                'name'              => $official_store->fantasy_name,
                'permalink'         => $official_store->permalink,
            );

            $oficial_sotres_select[$official_store->official_store_id] = $official_store->fantasy_name;
        }

        $this->select_options['official_stores'] = $oficial_sotres_select;

        return $formatted_official_stores_by_seller;
    }

    public function formatListingTypesResponse($listing_types_by_category_and_seller)
    {

        $formatted_listing_types_by_category_and_seller = array();

        foreach ($listing_types_by_category_and_seller as $listing_type) {
            $formatted_listing_types_by_category_and_seller[$listing_type->id] = $listing_type->name;
        }

        $this->select_options['listing_types'] = $formatted_listing_types_by_category_and_seller;
    }

    public function meliconnect_save_custom_product_data($post_id)
    {

        $nonce = isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '';
        if (! wp_verify_nonce($nonce, 'update-post_' . $post_id)) {
            wp_die(esc_html__('Nonce verification failed', 'meliconnect'));
        }

        $woo_product_id    = isset($_POST['post_ID']) ? absint($_POST['post_ID']) : 0;
        $woo_product_title = isset($_POST['post_title']) ? sanitize_text_field(wp_unslash($_POST['post_title'])) : '';

        // Validación de datos mínimos
        $template_id = get_post_meta($post_id, 'meliconnect_asoc_template_id', true);
        if (empty($template_id) || $woo_product_id <= 0) {
            return;
        }

        $template_post_data = array();

        // Acceso directo pero siempre sanitizando
        if (isset($_POST['template']) && is_array($_POST['template'])) {

            $template_post_data['meta'] = array();
            if (isset($_POST['template']['meta']) && is_array($_POST['template']['meta'])) {
                $template_post_data['meta'] = array_map(
                    'sanitize_text_field',
                    wp_unslash($_POST['template']['meta'])
                );
            }

            $template_post_data['attrs'] = array();
            if (isset($_POST['template']['attrs']) && is_array($_POST['template']['attrs'])) {
                $template_post_data['attrs'] = array_map(
                    'wp_kses_post',
                    wp_unslash($_POST['template']['attrs'])
                );
            }



            $template_post_data['seller_meli_id']   = isset($_POST['template']['seller_meli_id']) ? sanitize_text_field(wp_unslash($_POST['template']['seller_meli_id'])) : '';
            $template_post_data['category_id']      = isset($_POST['template']['category_id']) ? sanitize_text_field(wp_unslash($_POST['template']['category_id'])) : '';
            $template_post_data['subcategory_tree'] = isset($_POST['template']['subcategory_tree']) ? sanitize_text_field(wp_unslash($_POST['template']['subcategory_tree'])) : '';
            $template_post_data['category_name']    = isset($_POST['template']['category_name']) ? sanitize_text_field(wp_unslash($_POST['template']['category_name'])) : '';
            $template_post_data['channels']         = isset($_POST['template']['channels']) ? sanitize_text_field(wp_unslash($_POST['template']['channels'])) : '';
        }

        $template_id = Template::createUpdateProductTemplateFromPost(
            $template_post_data,
            $woo_product_id,
            $woo_product_title
        );
    }

    public function save_meliconnect_product_sync_data($post_id)
    {
        if (
            !isset($_POST['_wpnonce']) ||
            !wp_verify_nonce(
                sanitize_text_field(wp_unslash($_POST['_wpnonce'])),
                'update-post_' . $post_id
            )
        ) {
            return;
        }

        if (
            !current_user_can('edit_post', $post_id)
        ) {
            return;
        }

        $raw_sync_options = isset($_POST['meliconnect_product_sync'])
            ? (array) wp_unslash($_POST['meliconnect_product_sync'])
            : array();

        $sync_options = array(
            'disabled' => !empty($raw_sync_options['disabled']) ? 1 : 0,
            'price'    => !empty($raw_sync_options['price']) ? 1 : 0,
            'stock'    => !empty($raw_sync_options['stock']) ? 1 : 0,
            'status'   => !empty($raw_sync_options['status']) ? 1 : 0,
        );

        update_post_meta(
            $post_id,
            'meliconnect_product_sync',
            $sync_options
        );
    }




    public function getPendingRequiredAttrs()
    {
        $product = wc_get_product($this->woo_product_id);

        if (! $product) {
            return [];
        }

        return TemplateAttributeMatcherService::getPendingRequiredAttributes(
            $product,
            $this->meli_category_attrs
        );
    }

    public function isRequiredAttribute($meli_attr)
    {
        if (is_object($meli_attr)) {
            $meli_attr = json_decode(json_encode($meli_attr), true);
        }

        return isset($meli_attr['tags']['required'])
            || isset($meli_attr['tags']['conditional_required'])
            || (isset($meli_attr['id']) && in_array($meli_attr['id'], array('BRAND', 'MODEL')));
    }




    public function add_mercadolibre_attrs_content()
    {

        $pending_required_attrs_names = $this->getPendingrequiredAttrs();
        $meli_attrs                   = $this->meli_category_attrs;

        $logs_view_data = array(
            'meli_attrs'                   => $meli_attrs,
            'pending_required_attrs_names' => $pending_required_attrs_names,
            'instance'                     => $this,
        );

        Helper::load_partial('includes/Core/Views/Partials/meliconnect_product_edit_atts_tab.php', $logs_view_data);
    }



    public function attr_is_matched($attr_name)
    {
        $product = wc_get_product($this->woo_product_id);

        if (! $product) {
            return false;
        }

        return TemplateAttributeMatcherService::isMatchedAttribute(
            $product,
            $this->meli_category_attrs,
            $attr_name
        );
    }

    public function get_attr_value_type($attr)
    {
        if (is_object($attr)) {
            $attr = json_decode(json_encode($attr), true);
        }

        // Validamos que 'value_type' exista en el atributo
        if (! isset($attr['value_type'])) {
            return esc_html__('Invalid attribute type', 'meliconnect');
        }

        switch ($attr['value_type']) {
            case 'list':
            case 'boolean':
                return esc_html__('Value in list', 'meliconnect');

            case 'string':
                return esc_html__('Any text', 'meliconnect');

            case 'number':
                return esc_html__('Any number', 'meliconnect');

            case 'number_unit':
                // Verificamos si 'allowed_units' está disponible y no está vacío
                if (isset($attr['allowed_units']) && is_array($attr['allowed_units']) && ! empty($attr['allowed_units'])) {
                    $allowed_units = array_map('esc_html', array_column($attr['allowed_units'], 'name'));
                    return esc_html__(implode(' | ', $allowed_units));
                } else {
                    return esc_html__('Any number', 'meliconnect');
                }

            default:
                // Si no hay coincidencia, retornar el tipo de valor
                return esc_html__('Unknown: ', 'meliconnect') . esc_html($attr['value_type']);
        }
    }




    public function display_attribute_tags_info($attribute)
    {
        if (isset($attribute['tags']) && is_array($attribute['tags'])) {
            $tags = $attribute['tags'];

            // Variations are allowed for this attribute
            if (isset($tags['allow_variations']) && $tags['allow_variations'] === true) {
                echo '<p>' . esc_html__('Variations are allowed for this attribute.', 'meliconnect') . '</p>';
            }

            // It's required to identify the product the item represents
            if (isset($tags['catalog_required']) && $tags['catalog_required'] === true) {
                echo '<p>' . esc_html__('It\'s required to identify the product the item represents.', 'meliconnect') . '</p>';
            }

            // Conditional required
            if (isset($tags['conditional_required']) && $tags['conditional_required'] === true) {
                echo '<p>' . esc_html__('This attribute is required when certain conditions are met.', 'meliconnect') . '</p>';
            }

            // Defines the variation picture
            if (isset($tags['defines_picture']) && $tags['defines_picture'] === true) {
                echo '<p>' . esc_html__('This attribute defines the variation picture.', 'meliconnect') . '</p>';
            }

            // The value is fixed for this category
            if (isset($tags['fixed']) && $tags['fixed'] === true) {
                echo '<p>' . esc_html__('The value is fixed for this category. This value can\'t be changed.', 'meliconnect') . '</p>';
            }

            // Can be used as a filter in grid searches
            if (isset($tags['grid_filter']) && $tags['grid_filter'] === true) {
                echo '<p>' . esc_html__('This attribute can be used as a filter when searching on category existing grids.', 'meliconnect') . '</p>';
            }

            // Required for technical specifications in the grid
            if (isset($tags['grid_template_required']) && $tags['grid_template_required'] === true) {
                echo '<p>' . esc_html__('This attribute is required for technical specifications in the grid defined for the category.', 'meliconnect') . '</p>';
            }

            // Hidden for this category
            if (isset($tags['hidden']) && $tags['hidden'] === true) {
                echo '<p>' . esc_html__('This attribute is hidden for this category.', 'meliconnect') . '</p>';
            }

            // Inferred for this category
            if (isset($tags['inferred']) && $tags['inferred'] === true) {
                echo '<p>' . esc_html__('The value is inferred for this category.', 'meliconnect') . '</p>';
            }

            // More than one value can be assigned to this attribute
            if (isset($tags['multivalued']) && $tags['multivalued'] === true) {
                echo '<p>' . esc_html__('More than one value may be assigned to this attribute.', 'meliconnect') . '</p>';
            }

            // Required when the condition is new
            if (isset($tags['new_required']) && $tags['new_required'] === true) {
                echo '<p>' . esc_html__('This attribute is required when the item\'s condition is new.', 'meliconnect') . '</p>';
            }

            // Fixed or restricted for all the category's sisters
            if (isset($tags['others']) && $tags['others'] === true) {
                echo '<p>' . esc_html__('This attribute is fixed or restricted but not inferred for all the category\'s sisters.', 'meliconnect') . '</p>';
            }

            // Part of the product's primary key
            if (isset($tags['product_pk']) && $tags['product_pk'] === true) {
                echo '<p>' . esc_html__('This attribute is part of the primary key of the product and can identify a unique product in the catalog.', 'meliconnect') . '</p>';
            }

            // Read-only attribute for internal purposes
            if (isset($tags['read_only']) && $tags['read_only'] === true) {
                echo '<p>' . esc_html__('This attribute is read-only and is used for internal purposes only.', 'meliconnect') . '</p>';
            }

            // Required attribute
            if (isset($tags['required']) && $tags['required'] === true) {
                echo '<p>' . esc_html__('is a REQUIRED attribute for this category.', 'meliconnect') . '</p>';
            }

            // Restricted values for this category
            if (isset($tags['restricted_values']) && $tags['restricted_values'] === true) {
                echo '<p>' . esc_html__('The values are restricted for this category.', 'meliconnect') . '</p>';
            }

            // Attribute is used for variations
            if (isset($tags['variation_attribute']) && $tags['variation_attribute'] === true) {
                echo '<p>' . esc_html__('This attribute is an attribute of a variation.', 'meliconnect') . '</p>';
            }
        }
    }






    public function add_mercadolibre_product_tab($tabs)
    {

        global $pagenow, $post;

        // Do not show on new product screen
        if ($pagenow === 'post-new.php') {
            return $tabs;
        }

        if (! $post || get_post_type($post->ID) !== 'product') {
            return $tabs;
        }

        $tabs['mercadolibre'] = array(
            'label'    => esc_html__('Mercadolibre', 'meliconnect'),
            'target'   => 'mercadolibre_product_data',
            'class'    => array('show_if_simple', 'show_if_variable'), // Mostrar para productos simples y variables
            'priority' => 60,
        );



        if (!empty($this->meli_size_guide_required)) {
            $tabs['meliconnect_size_guide'] = array(
                'label'    => esc_html__('SIZE GUIDE', 'meliconnect'),
                'target'   => 'meliconnect_product_edit_mercadolibre_size_guide_tab',
                'class'    => array('show_if_simple', 'show_if_variable', 'mercadolibre_tab'), // Mostrar para productos simples y variables
                'priority' => 60,
            );
        }

        $tabs['meliconnect_product_sync'] = array(
            'label'    => esc_html__('Sync', 'meliconnect'),
            'target'   => 'meliconnect_product_sync_data',
            'class'    => array('show_if_simple', 'show_if_variable'), // Mostrar para productos simples y variables
            'priority' => 60,
        );

        $tabs['meliconnect_logs'] = array(
            'label'    => esc_html__('Export Logs', 'meliconnect'),
            'target'   => 'meliconnect_logs_product_data',
            'class'    => array('show_if_simple', 'show_if_variable'), // Mostrar para productos simples y variables
            'priority' => 60,
        );

        return $tabs;
    }

    public function add_mercadolibre_product_tab_content()
    {
        global $pagenow;

        if ($pagenow === 'post-new.php') {
            return;
        }

        if (empty($this->woo_product_id)) {
            return;
        }

        // Desestructurar los datos del template
        $template             = isset($this->template_data) ? $this->template_data : array();
        $seller_ids_and_names = Helper::getSellersIdsAndNames();
        $seller_meli_id       = isset($template['seller_meli_id']) ? $template['seller_meli_id'] : '';

        $lock_seller_selection = !empty($seller_meli_id) && count($seller_ids_and_names) > 1;
        $is_single_seller = count($seller_ids_and_names) === 1;

        $mercadolibre_view_data = array(
            // base
            'select_options'        => $this->select_options,
            'woo_product_id'        => $this->woo_product_id,
            'form_values'           => $this->form_values,
            'template'              => $template,
            'seller_meli_id'        => $seller_meli_id,
            'sellers_ids_and_names' => $seller_ids_and_names,

            // UI state
            'is_single_seller'      => $is_single_seller,
            'has_seller_selected'   => !empty($seller_meli_id),

            // derived behavior flags
            'can_select_seller' =>
            count($seller_ids_and_names) > 1 && empty($seller_meli_id),

            'can_show_category_manager' =>
            !empty($seller_meli_id) || count($seller_ids_and_names) === 1,

            'lock_seller_selection' => $lock_seller_selection,

            'is_seller_locked' => $lock_seller_selection || $is_single_seller,
        );



        // Cargar la vista con los datos
        Helper::load_partial('includes/Core/Views/Partials/meliconnect_product_edit_mercadolibre_tab.php', $mercadolibre_view_data);
    }

    public function add_mercadolibre_product_size_guide_tab_content()
    {
        global $pagenow;

        if ($pagenow === 'post-new.php') {
            return;
        }

        if (empty($this->woo_product_id)) {
            return;
        }

        if (empty($this->meli_size_guide_required)) {

            echo '<div id="meliconnect_product_edit_mercadolibre_size_guide_tab" class="panel woocommerce_options_panel hidden">';
            echo '<div class="meliconnect-message meliconnect-is-info">';
            echo '<div class="meliconnect-message-body">';
            echo '<p id="meliconnect-size-guide-not-required" class="meliconnect-si-size-4">';

            if (empty(get_post_meta($this->woo_product_id, 'meliconnect_meli_category_id', true))) {
                echo esc_html__('Assign a Mercado Libre category to this product to know if it requires a size guide.', 'meliconnect');
            } else {
                echo esc_html__('Size guide is not required for category', 'meliconnect');
            }

            echo '</p>';
            echo '</div>';
            echo '</div>';
            echo '</div>';

            return;
        }

        $size_guide_id = get_post_meta(
            $this->woo_product_id,
            '_meliconnect_size_chart_id',
            true
        );



        $size_data = [
            'woo_product_id'      => $this->woo_product_id,
            'meli_attrs'          => $this->meli_category_attrs,
            'size_guides'         => $this->meli_size_guides ?? [],
            'requires_size_grid'  => $this->meli_size_guide_required,
            'size_guide_id'       => $size_guide_id,
            'edit_mode'           => false,
            'size_chart'          => null,
            'size_chart_table_html' => '',
            'auto_error'          => empty($size_guide_id)
                ? SizeChartAutoService::getLastAutoError($this->woo_product_id)
                : '',
        ];



        try {

            $requirements = SizeChartService::getSizeChartRequirements(
                $this->woo_product_id
            );

            //Helper::logData('Requirements: ' . var_export($requirements, true));

            $service = new SizeChartService(
                $this->woo_product_id,
                $requirements['meli'],
                $requirements['seller_data'],
                $requirements['domain_id'],
                $requirements['template_id']
            );

            $service
                ->fetchTechnicalSpecs(
                    $requirements['attributes']
                )
                ->parseSchema();

            /*
            * Guía existente
            */
            if (!empty($size_guide_id)) {

                $response = $requirements['meli']->get(
                    '/catalog/charts/' . $size_guide_id,
                    [
                        'access_token' =>
                        $requirements['seller_data']->access_token
                    ]
                );

                if (
                    !empty($response['body'])
                    && empty($response['body']->error)
                ) {


                    $form_data =
                        $service->normalizeChartResponseForForm(
                            $response['body']
                        );



                    $form_data = $service->mergeRowsWithLocalData($form_data, $size_guide_id);

                    $size_data['edit_mode'] = true;
                    $size_data['size_chart'] = $response['body'];

                    $size_data['chart_values'] = $service->getDefaultChartValues();


                    $size_data['size_chart_table_html'] =
                        $service->getTableHtml(
                            $this->woo_product_id,
                            $form_data
                        );
                }
            }

            /*
            * Guía nueva
            */
            if (empty($size_data['size_chart_table_html'])) {

                $size_data['chart_values'] = $service->getDefaultChartValues();


                $size_data['size_chart_table_html'] =
                    $service->getTableHtml(
                        $this->woo_product_id
                    );
            }
        } catch (\Exception $e) {

            Helper::logData(
                'Size chart render error: ' .
                    $e->getMessage()
            );
        }



        Helper::load_partial(
            'includes/Core/Views/Partials/SizeGuide/meliconnect_create_size_guide.php',
            $size_data
        );
    }

    public function add_meliconnect_product_sync_tab_content()
    {
        global $pagenow;

        if ($pagenow === 'post-new.php') {
            return;
        }
        
        if (!$this->set_product_vars()) {
            return;
        }


        if (empty($this->woo_product_id)) {
            return;
        }

        $sync_options = get_post_meta(
            $this->woo_product_id,
            'meliconnect_product_sync',
            true
        );

        if (!is_array($sync_options)) {
            $sync_options = array();
        }

        $logs_view_data = array(
            'woo_product_id' => $this->woo_product_id,
            'sync_options'   => $sync_options,
        );

        Helper::load_partial(
            'includes/Core/Views/Partials/meliconnect_product_sync_tab.php',
            $logs_view_data
        );
    }



    public function add_meliconnect_logs_product_tab_content()
    {

        global $pagenow;

        if ($pagenow === 'post-new.php') {
            return;
        }

        if (empty($this->woo_product_id)) {
            return;
        }

        $item_export_error = get_post_meta($this->woo_product_id, 'meliconnect_export_meli_errors', true);

        $item_export_error = ! empty($item_export_error) ? maybe_unserialize($item_export_error) : array();

        $last_export_time = get_post_meta($this->woo_product_id, 'meliconnect_last_export_time', true);
        $error_time       = get_post_meta($this->woo_product_id, 'meliconnect_export_meli_error_time', true);

        if (! empty($last_export_time)) {
            $last_export_time = wp_date('d-m-Y H:i:s', $last_export_time);
        }

        if (! empty($error_time)) {
            $error_time = wp_date('d-m-Y H:i:s', $error_time);
        }

        $error = get_post_meta(
            $this->woo_product_id,
            'meliconnect_export_meli_errors',
            true
        );

        $error = ! empty($error)
            ? maybe_unserialize($error)
            : [];




        $logs_view_data = array(
            'error' => $error,
            'woo_product_id' => $this->woo_product_id,
            'item_export_error'        => (isset($item_export_error['item']) && ! empty($item_export_error['item'])) ? $item_export_error['item'] : '',
            'description_export_error' => (isset($item_export_error['description']) && ! empty($item_export_error['description'])) ? $item_export_error['description'] : '',
            'export_error_time'        => $error_time,
            'last_export_time'         => $last_export_time,
            'last_json_sent'           => get_post_meta($this->woo_product_id, 'meliconnect_last_export_json_sent', true),
            'last_json_sent_to_meli'   => get_post_meta($this->woo_product_id, 'meliconnect_last_export_data_sent_to_meli', true),
        );

        // Cargar la vista con los datos
        Helper::load_partial('includes/Core/Views/Partials/meliconnect_product_edit_logs_tab.php', $logs_view_data);
    }




    // Función para agregar el metabox en la página de edición de productos

    public function add_meliconnect_meta_box_data($post = null)
    {
        if (!$post instanceof \WP_Post) {
            return;
        }

        $this->set_product_vars($post);

        add_meta_box(
            'meliconnect_meta_box_data', // ID del metabox
            esc_html__('Meliconnect Data', 'meliconnect'), // Título del metabox
            array($this, 'display_meliconnect_meta_box_data'), // Función para mostrar el contenido
            'product',
            'side', // Contexto, puedes usar 'normal', 'side' o 'advanced'
            'high' // Prioridad
        );
    }

    public function add_meliconnect_meta_box_actions($post = null)
    {
        if (!$post instanceof \WP_Post) {
            return;
        }
        /* echo PHP_EOL . '-------------------- post --------------------' . PHP_EOL;
        echo '<pre>' . var_export( $post, true) . '</pre>';
        echo PHP_EOL . '-------------------  FINISHED  ---------------------' . PHP_EOL; */

        if (!$this->set_product_vars($post)) {
            return;
        }


        $meli_listing_id = get_post_meta($post->ID, 'meliconnect_meli_listing_id', true);

        if (empty($meli_listing_id)) {
            return;
        }

        add_meta_box(
            'meliconnect_meta_box', // ID del metabox
            esc_html__('Meliconnect Actions', 'meliconnect'), // Título del metabox
            array($this, 'display_meliconnect_meta_box_actions'), // Función para mostrar el contenido
            'product',
            'side', // Contexto, puedes usar 'normal', 'side' o 'advanced'
            'high' // Prioridad
        );
    }

    // Function to display the content of the metabox
    public function display_meliconnect_meta_box_data($post)
    {
        // Get postmeta values
        $meli_listing_id = get_post_meta($post->ID, 'meliconnect_meli_listing_id', true);
        $meli_permalink  = get_post_meta($post->ID, 'meliconnect_meli_permalink', true);
        $template_id     = get_post_meta($post->ID, 'meliconnect_asoc_template_id', true);
        $seller_id       = get_post_meta($post->ID, 'meliconnect_meli_seller_id', true);
        $meli_status     = get_post_meta($post->ID, 'meliconnect_meli_status', true);

        // Pass variables to the template
        $box_view_data = array(
            'meli_listing_id' => $meli_listing_id,
            'meli_permalink'  => $meli_permalink,
            'template_id'     => $template_id,
            'seller_id'       => $seller_id,
            'meli_status'     => $meli_status,
            'woo_product_id'  => get_the_ID(),
        );

        Helper::load_partial('includes/Core/Views/Partials/meliconnect_meta_box_data.php', $box_view_data);
    }

    public function display_meliconnect_meta_box_actions($post)
    {
        // Get postmeta values
        $meli_listing_id = get_post_meta($post->ID, 'meliconnect_meli_listing_id', true);

        $meli_permalink = get_post_meta($post->ID, 'meliconnect_meli_permalink', true);
        $template_id    = get_post_meta($post->ID, 'meliconnect_asoc_template_id', true);
        $seller_id      = get_post_meta($post->ID, 'meliconnect_meli_seller_id', true);
        $meli_status    = get_post_meta($post->ID, 'meliconnect_meli_status', true);

        // Pass variables to the template
        $box_view_data = array(
            'meli_listing_id' => $meli_listing_id,
            'meli_permalink'  => $meli_permalink,
            'template_id'     => $template_id,
            'seller_id'       => $seller_id,
            'meli_status'     => $meli_status,
            'woo_product_id'  => get_the_ID(),
        );

        Helper::load_partial('includes/Core/Views/Partials/meliconnect_meta_box_actions.php', $box_view_data);
    }

    public static function handleGetSizeGuideRequirements()
    {
        if (!current_user_can('meliconnect_manage_plugin')) {

            wp_send_json_error(
                esc_html__(
                    'You do not have permission to perform this action',
                    'meliconnect'
                )
            );
        }

        $product_id = absint(
            $_POST['product_id'] ?? 0
        );

        try {

            $requirements = SizeChartService::getSizeChartRequirements(
                $product_id
            );

            $service = (new SizeChartService(
                $product_id,
                $requirements['meli'],
                $requirements['seller_data'],
                $requirements['domain_id'],
                $requirements['template_id']
            ))
                ->fetchTechnicalSpecs(
                    $requirements['attributes']
                )
                ->deleteDraft()
                ->storeSchema()
                ->parseSchema();

            wp_send_json_success([
                'html' => $service->getTableHtml($product_id)
            ]);
        } catch (\Exception $e) {

            wp_send_json_error([
                'message' => $e->getMessage()
            ]);
        }
    }


    public static function handleCleanExportErrors()
    {
        if (! isset($_POST['nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'meliconnect_clean_export_errors_nonce')) {
            wp_send_json_error([
                'message' => esc_html__('Invalid nonce', 'meliconnect')
            ]);
        }

        if (! current_user_can('meliconnect_manage_plugin')) {
            wp_send_json_error([
                'message' => esc_html__('You do not have permission to perform this action', 'meliconnect')
            ]);
        }

        $woo_product_id  = isset($_POST['woo_product_id']) ? sanitize_text_field(wp_unslash($_POST['woo_product_id'])) : null;

        if (empty($woo_product_id)) {
            wp_send_json_error(array('message' => esc_html__('Invalid data', 'meliconnect')));
            return;
        }

        delete_post_meta($woo_product_id, 'meliconnect_export_meli_errors');
        delete_post_meta($woo_product_id, 'meliconnect_export_meli_error_time');
        delete_post_meta($woo_product_id, 'meliconnect_last_export_json_sent');
        delete_post_meta($woo_product_id, 'meliconnect_last_export_json_received');
        delete_post_meta($woo_product_id, 'meliconnect_last_export_data_sent_to_meli');



        wp_send_json_success([
            'message' => esc_html__('Export errors cleaned successfully', 'meliconnect')
        ]);
    }




    public static function handleImportSingleListing()
    {
        if (! isset($_POST['nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'meliconnect_import_single_listing_nonce')) {
            wp_send_json_error(esc_html__('Invalid nonce', 'meliconnect'));
            return;
        }

        if (! current_user_can('meliconnect_manage_plugin')) {
            wp_send_json_error(esc_html__('You do not have permission to perform this action', 'meliconnect'));
            return;
        }

        $meli_listing_id = isset($_POST['meli_listing_id']) ? sanitize_text_field(wp_unslash($_POST['meli_listing_id'])) : null;
        $seller_id       = isset($_POST['seller_id']) ? sanitize_text_field(wp_unslash($_POST['seller_id'])) : null;
        $template_id     = isset($_POST['template_id']) ? sanitize_text_field(wp_unslash($_POST['template_id'])) : null;
        $woo_product_id  = isset($_POST['woo_product_id']) ? sanitize_text_field(wp_unslash($_POST['woo_product_id'])) : null;
        $sync_options    = isset($_POST['sync_options'])
            ? array_map('sanitize_text_field', (array) wp_unslash($_POST['sync_options']))
            : null;

        if (empty($seller_id) || empty($meli_listing_id)) {
            wp_send_json_error(array('message' => 'Invalid data'));
            wp_die();
        }

        $wooCommerceAdapter     = new WooCommerceProductAdapter();
        $productCreationService = new WooCommerceProductCreationService();
        $productDataFacade      = new ProductDataFacade($wooCommerceAdapter, $productCreationService);

        // 2- Format items data to send, Send data to API server and Get response and process response creating or updating items in WooCommerce
        $productDataFacade->importAndCreateProduct($meli_listing_id, $seller_id, $template_id, $woo_product_id, $sync_options);

        wp_send_json_success(esc_html__('Product imported successfully', 'meliconnect'));

        wp_die();
    }

    public static function handleExportSingleListing()
    {
        if (! isset($_POST['nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'meliconnect_export_single_listing_nonce')) {
            wp_send_json_error(esc_html__('Invalid nonce', 'meliconnect'));
            return;
        }

        if (! current_user_can('meliconnect_manage_plugin')) {
            wp_send_json_error(esc_html__('You do not have permission to perform this action', 'meliconnect'));
            return;
        }

        $meli_listing_id = isset($_POST['meli_listing_id']) ? sanitize_text_field(wp_unslash($_POST['meli_listing_id'])) : null;
        $seller_id       = isset($_POST['seller_id']) ? sanitize_text_field(wp_unslash($_POST['seller_id'])) : null;
        $template_id     = isset($_POST['template_id']) ? sanitize_text_field(wp_unslash($_POST['template_id'])) : null;
        $woo_product_id  = isset($_POST['woo_product_id']) ? sanitize_text_field(wp_unslash($_POST['woo_product_id'])) : null;
        $sync_options    = isset($_POST['sync_options'])
            ? array_map('sanitize_text_field', (array) wp_unslash($_POST['sync_options']))
            : null;

        if (empty($seller_id) || empty($woo_product_id) || empty($template_id)) {
            wp_send_json_error(array('message' => 'Invalid data'));
            wp_die();
        }

        $meliListingAdapter = new MercadoLibreListingAdapter();
        $listingDataFacade  = new ListingDataFacade($meliListingAdapter);

        $exportedResponse = $listingDataFacade->getAndExportListing($seller_id, $woo_product_id, $template_id, $meli_listing_id, $sync_options);



        // Variables to handle the success or failure of item and description
        $item_success        = false;
        $description_success = false;
        $item_message        = '';
        $description_message = '';

        if (isset($exportedResponse['status']) && $exportedResponse['status'] == 200 && isset($exportedResponse['data'][0])) {
            $listing_response = $exportedResponse['data'][0];

            // Item validation
            if (isset($listing_response['item']['success']) && $listing_response['item']['success'] == true) {
                $item_success = true;
                $item_message = esc_html__('Item published successfully.', 'meliconnect');
            } else {
                $item_message = $listing_response['item']['body'] ?? esc_html__('Item publication failed.', 'meliconnect');
            }

            // Description validation
            if (isset($listing_response['description']['success']) && $listing_response['description']['success'] == true) {
                $description_success = true;
                $description_message = esc_html__('Description published successfully.', 'meliconnect');
            } else {
                $description_message = $listing_response['description']['body'] ?? esc_html__('Description publication failed.', 'meliconnect');
            }

            // Handle different success or failure cases
            if ($item_success && $description_success) {
                // Both successful
                wp_send_json_success(
                    array(
                        'message'             => esc_html__('Export successful', 'meliconnect'),
                        'item_message'        => $item_message,
                        'description_message' => $description_message,
                    )
                );
            } elseif ($item_success && ! $description_success) {
                // Item successful, description failed
                wp_send_json_error(
                    array(
                        'message'             => esc_html__('Item exported successfully, but there was an issue with the description.', 'meliconnect'),
                        'item_message'        => $item_message,
                        'description_message' => $description_message,
                    )
                );
            } elseif (! $item_success && $description_success) {
                // Description successful, item failed
                wp_send_json_error(
                    array(
                        'message'             => esc_html__('Description exported successfully, but there was an issue with the item.', 'meliconnect'),
                        'item_message'        => $item_message,
                        'description_message' => $description_message,
                    )
                );
            } else {
                // Both failed
                wp_send_json_error(
                    array(
                        'message'             => esc_html__('Error exporting item and description.', 'meliconnect'),
                        'item_message'        => $item_message,
                        'description_message' => $description_message,
                    )
                );
            }
        } else {
            // General error case
            wp_send_json_error(
                array(
                    'message'  => esc_html__('Error during export.', 'meliconnect'),
                    'response' => $exportedResponse,
                )
            );
        }

        wp_die();
    }

    public static function handleUnlinkSingleListing()
    {
        if (! isset($_POST['nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'meliconnect_unlink_single_listing_nonce')) {
            wp_send_json_error(esc_html__('Invalid nonce', 'meliconnect'));
            wp_die();
        }

        // Verifica permisos
        if (! current_user_can('meliconnect_manage_plugin')) {
            wp_send_json_error(esc_html__('You do not have permission to perform this action', 'meliconnect'));
            wp_die();
        }

        // Sanitiza y valida los datos
        $woo_product_id = isset($_POST['woo_product_id']) ? sanitize_text_field(wp_unslash($_POST['woo_product_id'])) : null;
        $unlink_type    = isset($_POST['unlink_type']) ? sanitize_text_field(wp_unslash($_POST['unlink_type'])) : null;

        if (empty($woo_product_id) || empty($unlink_type)) {
            wp_send_json_error(array('message' => esc_html__('Invalid data', 'meliconnect')));
            wp_die();
        }

        // Determina el nuevo estado según el tipo de desvinculación
        switch ($unlink_type) {
            case 'desvinculate_pause':
                $new_status = 'paused';
                break;
            case 'desvinculate_delete':
                $new_status = 'closed';
                break;
            default:
                $new_status = '';
                break;
        }

        $update_status = false;

        // Cambia el estado si es necesario
        if (! empty($new_status)) {
            $update_status = Helper::change_meli_listing_status($woo_product_id, $new_status);
        }

        // Desvincula el producto si no se requiere cambio de estado o si el cambio fue exitoso
        if (empty($new_status) || $update_status) {
            Helper::unlinkProduct($woo_product_id);
            ProductToExport::unlink_woo_product($woo_product_id);
            wp_send_json_success(array('message' => esc_html__('Product desvinculated successfully', 'meliconnect')));
        } else {
            wp_send_json_error(array('message' => esc_html__('Failed to update product status', 'meliconnect')));
        }

        wp_die();
    }

    public static function handleSaveTemplateData()
    {



        // Validar nonce
        $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
        if (! wp_verify_nonce($nonce, 'meliconnect_save_template_data_nonce')) {
            wp_send_json_error(esc_html__('Invalid nonce', 'meliconnect'));
            wp_die();
        }

        // Validar permisos
        if (! current_user_can('meliconnect_manage_plugin')) {
            wp_send_json_error(esc_html__('You do not have permission to perform this action', 'meliconnect'));
            wp_die();
        }


        // Recibir datos del POST (sanitizados)
        $templateDataJSON  = isset($_POST['templateData']) ? wp_unslash($_POST['templateData']) : '';
        $woo_product_id    = isset($_POST['woo_product_id']) ? absint(wp_unslash($_POST['woo_product_id'])) : 0;
        $woo_product_title = isset($_POST['woo_product_title']) ? sanitize_text_field(wp_unslash($_POST['woo_product_title'])) : '';

        if (empty($templateDataJSON) || $woo_product_id <= 0 || empty($woo_product_title)) {
            wp_send_json_error(array('message' => esc_html__('Invalid data', 'meliconnect')));
            wp_die();
        }

        // Decodificar JSON
        $template_data = json_decode($templateDataJSON, true);

        /* Helper::logData(
            'template_data=' . var_export($template_data, true),
            'meliconnect-edit-page'
        ); */

        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($template_data)) {
            $message = sprintf(
                /* translators: %s is the error message returned by json_last_error_msg() */
                esc_html__('Failed to decode Template Data: %s', 'meliconnect'),
                json_last_error_msg()
            );
            wp_send_json_error(array('message' => $message));
            wp_die();
        }



        $template_post_data = array();

        if (isset($template_data['template']) && is_array($template_data['template'])) {
            $raw_template = $template_data['template'];

            // Sanitizar campos
            /* Helper::logData('raw_template'.var_export($raw_template,true), 'meliconnect-edit-page'); */

            $template_post_data['meta'] = array();
            if (isset($raw_template['meta']) && is_array($raw_template['meta'])) {
                $template_post_data['meta'] = array_map('sanitize_text_field', $raw_template['meta']);
            }

            $template_post_data['attrs'] = $raw_template['attrs'];

            $template_post_data['seller_meli_id']   = isset($raw_template['seller_meli_id']) ? sanitize_text_field($raw_template['seller_meli_id']) : '';
            $template_post_data['category_id']      = isset($raw_template['category_id']) ? sanitize_text_field($raw_template['category_id']) : '';
            $template_post_data['subcategory_tree'] = isset($raw_template['subcategory_tree']) ? sanitize_text_field($raw_template['subcategory_tree']) : '';
            $template_post_data['category_name']    = isset($raw_template['category_name']) ? sanitize_text_field($raw_template['category_name']) : '';
            $template_post_data['channels']         = isset($raw_template['channels']) ? sanitize_text_field($raw_template['channels']) : '';
        }

        /* Helper::logData('template_post_data'.var_export($template_post_data,true), 'meliconnect-edit-page'); */

        // Guardar template
        $template_id = Template::createUpdateProductTemplateFromPost(
            $template_post_data,
            $woo_product_id,
            $woo_product_title
        );

        if (empty($template_id)) {
            wp_send_json_error(array('message' => esc_html__('Failed to save template', 'meliconnect')));
            wp_die();
        }

        wp_send_json_success(array('message' => esc_html__('Template saved successfully', 'meliconnect')));
        wp_die();
    }
}
