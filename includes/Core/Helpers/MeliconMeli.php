<?php

namespace Meliconnect\Meliconnect\Core\Helpers;

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class MeliconMeli
{

    const VERSION      = '1.0.0';
    const API_ROOT_URL = 'https://api.mercadolibre.com';
    const OAUTH_URL    = '/oauth/token';
    const AUTH_URL     = array(
        'MLA' => 'https://auth.mercadolibre.com.ar', // Argentina
        'MLB' => 'https://auth.mercadolivre.com.br', // Brasil
        'MCO' => 'https://auth.mercadolibre.com.co', // Colombia
        'MCR' => 'https://auth.mercadolibre.com.cr', // Costa Rica
        'MEC' => 'https://auth.mercadolibre.com.ec', // Ecuador
        'MLC' => 'https://auth.mercadolibre.cl',     // Chile
        'MLM' => 'https://auth.mercadolibre.com.mx', // Mexico
        'MLU' => 'https://auth.mercadolibre.com.uy', // Uruguay
        'MLV' => 'https://auth.mercadolibre.com.ve', // Venezuela
        'MPA' => 'https://auth.mercadolibre.com.pa', // Panama
        'MPE' => 'https://auth.mercadolibre.com.pe', // Peru
        'MPT' => 'https://auth.mercadolibre.com.pt', // Portugal
        'MRD' => 'https://auth.mercadolibre.com.do',  // Dominicana
    );

    const CURL_OPTS = array(
        CURLOPT_USERAGENT      => 'MELI-PHP-SDK-2.0.0',
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_RETURNTRANSFER => 1,
        CURLOPT_TIMEOUT        => 60,
    );

    private $client_id;
    private $client_secret;
    private $redirect_uri;
    private $access_token;
    private $refresh_token;

    /**
     * Constructor method. Set all variables to connect to Meli
     *
     * @param string      $client_id
     * @param string      $client_secret
     * @param string|null $access_token
     * @param string|null $refresh_token
     */
    public function __construct($client_id, $client_secret, $access_token = null, $refresh_token = null)
    {
        $this->client_id     = $client_id;
        $this->client_secret = $client_secret;
        $this->access_token  = $access_token;
        $this->refresh_token = $refresh_token;
    }

    /**
     * Return a complete Meli login URL.
     *
     * @param string $redirect_uri
     * @param string $auth_url
     * @return string
     */
    public function getAuthUrl($redirect_uri, $auth_url)
    {
        $this->redirect_uri = $redirect_uri;
        $params             = array(
            'client_id'     => $this->client_id,
            'response_type' => 'code',
            'redirect_uri'  => $redirect_uri,
        );
        return $auth_url . '/authorization?' . http_build_query($params);
    }

    /**
     * Execute a POST Request to authorize the application and obtain an AccessToken.
     *
     * @param string $code
     * @param string $redirect_uri
     * @return mixed
     */
    public function authorize($code, $redirect_uri = null)
    {
        if ($redirect_uri) {
            $this->redirect_uri = $redirect_uri;
        }

        $body = array(
            'grant_type'    => 'authorization_code',
            'client_id'     => $this->client_id,
            'client_secret' => $this->client_secret,
            'code'          => $code,
            'redirect_uri'  => $this->redirect_uri,
        );

        $opts = array(
            CURLOPT_POST       => true,
            CURLOPT_POSTFIELDS => http_build_query($body),
        );

        return $this->execute(self::OAUTH_URL, $opts);
    }

    /**
     * Execute a POST Request to create a new AccessToken using a refresh_token
     *
     * @return mixed
     */
    public function refreshAccessToken()
    {
        if ($this->refresh_token) {
            $body = array(
                'grant_type'    => 'refresh_token',
                'client_id'     => $this->client_id,
                'client_secret' => $this->client_secret,
                'refresh_token' => $this->refresh_token,
            );

            $opts = array(
                CURLOPT_POST       => true,
                CURLOPT_POSTFIELDS => http_build_query($body),
            );

            return $this->execute(self::OAUTH_URL, $opts);
        } else {
            return array(
                'error'    => 'Offline-Access is not allowed.',
                'httpCode' => null,
            );
        }
    }

    /**
     * Execute a GET Request
     *
     * @param string     $path
     * @param array|null $params
     * @param boolean    $assoc
     * @return mixed
     */
    public function get($path, $params = null, $assoc = false)
    {
        return $this->execute($path, array(), $params, $assoc);
    }

    /**
     * Execute a POST Request
     *
     * @param string     $path
     * @param array|null $body
     * @param array      $params
     * @return mixed
     */
    public function post($path, $body = null, $params = array())
    {
        $opts = array(
            CURLOPT_HTTPHEADER => array('Content-Type: application/json'),
            CURLOPT_POST       => true,
            CURLOPT_POSTFIELDS => wp_json_encode($body),
        );

        return $this->execute($path, $opts, $params);
    }

    public function post_v2($path, $body = null, $params = array())
    {
        $headers = [
            'Authorization' => 'Bearer ' . $this->access_token,
            'Content-Type'  => 'application/json',
            'Accept'        => 'application/json',
        ];

        $args = [
            'method'  => 'POST',
            'headers' => $headers,
            'body'    => wp_json_encode($body),
            'timeout' => 15,
        ];

        $url = $this->make_path($path);



        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            return [
                'body'     => null,
                'httpCode' => 500,
                'error'    => $response->get_error_message(),
            ];
        }

        return [
            'body'     => json_decode(wp_remote_retrieve_body($response), true),
            'httpCode' => wp_remote_retrieve_response_code($response),
        ];
    }

    /**
     * Execute a PUT Request
     *
     * @param string     $path
     * @param array|null $body
     * @param array      $params
     * @return mixed
     */
    public function put($path, $body = null, $params = array())
    {
        $opts = array(
            CURLOPT_HTTPHEADER    => array('Content-Type: application/json; Accept: application/json; charset=UTF-8;'),
            CURLOPT_CUSTOMREQUEST => 'PUT',
            CURLOPT_POSTFIELDS    => wp_json_encode($body),
        );

        return $this->execute($path, $opts, $params);
    }

    public function put_v2($path, $body = null, $params = array())
    {
        $headers = [
            'Authorization' => 'Bearer ' . $this->access_token,
            'Content-Type'  => 'application/json',
            'Accept'        => 'application/json',
        ];

        $args = [
            'method'  => 'PUT',
            'headers' => $headers,
            'body'    => wp_json_encode($body),
            'timeout' => 15,
        ];

        $url = $this->make_path($path, []);

        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            return [
                'body'     => null,
                'httpCode' => 500,
                'error'    => $response->get_error_message(),
            ];
        }

        return [
            'body'     => json_decode(wp_remote_retrieve_body($response), true),
            'httpCode' => wp_remote_retrieve_response_code($response),
        ];
    }

    /**
     * Execute a DELETE Request
     *
     * @param string $path
     * @param array  $params
     * @return mixed
     */
    public function delete($path, $params)
    {
        $opts = array(
            CURLOPT_CUSTOMREQUEST => 'DELETE',
        );

        return $this->execute($path, $opts, $params);
    }

    /**
     * Execute an OPTIONS Request
     *
     * @param string     $path
     * @param array|null $params
     * @return mixed
     */
    public function options($path, $params = null)
    {
        $opts = array(
            CURLOPT_CUSTOMREQUEST => 'OPTIONS',
        );

        return $this->execute($path, $opts, $params);
    }

    /**
     * Execute all requests and return the JSON body and headers
     *
     * @param string  $path
     * @param array   $opts
     * @param array   $params
     * @param boolean $assoc
     * @return mixed
     */
    private function execute($path, $opts = array(), $params = array(), $assoc = false)
    {
        // Construye la URI completa con parámetros
        $uri = $this->make_path($path, $params);

        // Configura los argumentos para la solicitud
        $args = array(
            'method'  => $opts['method'] ?? 'GET', // Usa 'GET' por defecto si no se especifica
            'headers' => $opts['headers'] ?? array(),
            'body'    => $opts['body'] ?? null,
            'timeout' => $opts['timeout'] ?? 15, // Timeout por defecto
        );

        // Ejecuta la solicitud
        $response = wp_remote_request($uri, $args);

        // Maneja posibles errores en la solicitud
        if (is_wp_error($response)) {
            return array(
                'body'     => null,
                'httpCode' => 500,
                'error'    => $response->get_error_message(),
            );
        }

        // Procesa la respuesta
        $return = array(
            'body'     => json_decode(wp_remote_retrieve_body($response), $assoc),
            'httpCode' => wp_remote_retrieve_response_code($response),
        );

        // Lógica opcional si el token es inválido
        /*
		if (isset($return['body']->message) && $return['body']->message === 'Invalid token') {
			$meliconnect_connection = new MeliconnectConnection();
			$meliconnect_connection->syncHubUsersData();
		}
		*/

        return $return;
    }


    /**
     * Construct a URL to make a request
     *
     * @param string $path
     * @param array  $params
     * @return string
     */
    private function make_path($path, $params = array())
    {
        if (! preg_match('/^\//', $path)) {
            $path = '/' . $path;
        }

        $uri = self::API_ROOT_URL . $path;
        if (! empty($params)) {
            $uri .= '?' . http_build_query($params);
        }

        return $uri;
    }

    /**
     * Execute a GET request with a custom header
     *
     * @param string  $url
     * @param string  $access_token
     * @param boolean $assoc
     * @return mixed
     */
    public static function getWithHeader($url, $access_token, $assoc = false)
    {
        // Preparar los headers con el token de acceso
        $headers = array(
            'Authorization' => 'Bearer ' . $access_token,
        );

        // Usar wp_remote_get para hacer la solicitud GET
        $response = wp_remote_get(
            'https://api.mercadolibre.com/' . $url,
            array(
                'headers'     => $headers,
                'timeout'     => 10,  // Tiempo máximo de espera en segundos
                'redirection' => 10,  // Máximo de redirecciones
                'httpversion' => '1.1',  // Versión HTTP
                'blocking'    => true,  // Bloqueante hasta obtener respuesta
            )
        );

        // Manejo de errores
        if (is_wp_error($response)) {
            Helper::logData('Error HTTP in getWithHeader: ' . $response->get_error_message()  . '. URL: ' . $url);  // Guardar el error en el log
            return null;  // Retornar null en caso de error
        }

        // Obtener el código HTTP de la respuesta
        $httpCode = wp_remote_retrieve_response_code($response);

        // Verificar si el código HTTP no es 200
        if ($httpCode !== 200) {
            Helper::logData('Error HTTP in getWithHeader : ' . $httpCode  . ' In URL: ' . $url . '.The response body is: ' . wp_remote_retrieve_body($response));  // Guardar el error en el log
            return null;
        }

        // Decodificar el cuerpo de la respuesta
        $body               = wp_remote_retrieve_body($response);
        $return['body']     = json_decode($body, $assoc);
        $return['httpCode'] = $httpCode;

        // Verificar si hubo errores al decodificar el JSON
        if (json_last_error() !== JSON_ERROR_NONE) {
            Helper::logData('Error JSON in getWithHeader, URL: ' . $url . ': ' . json_last_error_msg());  // Guardar el error de JSON en error_log
        }

        return $return;
    }


    public static function getMercadoLibreListingData($meliListingId, $access_token)
    {

        $response = array(
            'data'        => array(),
            'description' => array(),
        );

        if (empty($meliListingId) || empty($access_token)) {
            return $response;
        }

        // Get meli item data
        $items = self::getWithHeader('items/' . $meliListingId . '?include_attributes=all', $access_token);

        if (! isset($items['body'])) {
            return array();
        }

        $response['data'] = $items['body'];

        // Get meli item description
        $description = self::getWithHeader('items/' . $meliListingId . '/description', $access_token);

        if (isset($description['body']->plain_text)) {
            $response['description'] = $description['body']->plain_text;
        }

        return $response;
    }


    public static function getMeliImageData($ml_image_id, $access_token)
    {
        $image_data = self::getWithHeader('pictures/' . $ml_image_id, $access_token);

        $image_data = json_decode(json_encode($image_data), true);


        // Verificar si se devolvió un error
        if (is_wp_error($image_data)) {
            Helper::logData('Error al obtener datos de la imagen de MercadoLibre: ' . $image_data->get_error_message());
            return null;
        }

        //Helper::logData('image_data:' . json_encode($image_data));

        if (isset($image_data['body']) && isset($image_data['body']['id']) && ! empty($image_data['body']['id'])) {
            return $image_data['body'];
        }

        return null;
    }

    public static function uploadPictureToMeli($attachment_id, $access_token)
    {
        $attachment_path = get_attached_file($attachment_id);

        if (empty($attachment_path) || !file_exists($attachment_path)) {
            Helper::logData(
                'Attachment ID: ' . $attachment_id . '. Archivo no encontrado.',
                'custom-export'
            );
            return null;
        }

        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => 'https://api.mercadolibre.com/pictures/items/upload',
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $access_token,
            ],
            CURLOPT_POSTFIELDS => [
                'file' => new \CURLFile($attachment_path),
            ],
            CURLOPT_TIMEOUT => 60,
        ]);

        $body = curl_exec($ch);

        if ($body === false) {
            Helper::logData(
                'Attachment ID: ' . $attachment_id .
                    '. cURL Error: ' . curl_error($ch),
                'custom-export'
            );

            curl_close($ch);
            return null;
        }

        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        if ($status < 200 || $status >= 300) {
            Helper::logData(
                'Attachment ID: ' . $attachment_id .
                    '. HTTP ' . $status .
                    '. Response: ' . $body,
                'custom-export'
            );

            return null;
        }

        $json = json_decode($body);

        if (isset($json->error) || empty($json->id)) {
            Helper::logData(
                'Attachment ID: ' . $attachment_id .
                    '. Error JSON: ' . $body,
                'custom-export'
            );

            return null;
        }

        return [
            'id'   => $json->id,
            'url'  => self::getMeliImageUrl($json),
            'hash' => $json->hash ?? null,
        ];
    }

    private static function getMeliImageUrl($json)
    {
        if (empty($json->variations)) {
            return null;
        }

        // Buscar primero 800x800
        foreach ($json->variations as $variation) {

            if ($variation->size === '800x800') {
                return $variation->secure_url;
            }
        }


        // Si no existe, buscar la más grande disponible
        $largest = null;
        $maxSize = 0;

        foreach ($json->variations as $variation) {

            if (preg_match('/(\d+)x(\d+)/', $variation->size, $matches)) {

                $area = (int)$matches[1] * (int)$matches[2];

                if ($area > $maxSize) {
                    $maxSize = $area;
                    $largest = $variation->secure_url;
                }
            }
        }

        return $largest;
    }


    public static function simpleGet($url, $headers = array())
    {
        // Verificamos si la URL está vacía
        if (empty($url)) {
            return new \WP_Error('missing_url', 'La URL no puede estar vacía.');
        }

        // Hacemos la solicitud GET
        $response = wp_remote_get(
            $url,
            array(
                'headers' => $headers,
            )
        );

        // Verificamos si hubo un error en la solicitud
        if (is_wp_error($response)) {
            return $response;  // Devolvemos el error para manejarlo más tarde
        }

        // Obtenemos el código de respuesta HTTP
        $status_code = wp_remote_retrieve_response_code($response);

        // Si el código no es 200, retornamos un error
        if ($status_code !== 200) {
            return new \WP_Error('http_error', 'Error en la solicitud. Código de estado: ' . $status_code . '. Cuerpo de la respuesta: ' . wp_remote_retrieve_body($response));
        }

        // Extraemos el cuerpo de la respuesta
        $body = wp_remote_retrieve_body($response);

        // Decodificamos si es JSON
        $data = json_decode($body, true);

        // Si no hay datos válidos (es decir, no es JSON), devolvemos el cuerpo sin procesar
        if (json_last_error() !== JSON_ERROR_NONE) {
            return $body;
        }

        return $data;
    }

    public static function get_meli_stock($meliListingId, $access_token)
    {
        if (empty($meliListingId) || empty($access_token)) {
            return null;
        }

        $response = self::getWithHeader(
            'items/' . $meliListingId,
            $access_token,
            true
        );

        if (! isset($response['body']) || empty($response['body'])) {
            Helper::logData(
                'Stock fetch failed: empty response for ' . $meliListingId,
                'meli_stock'
            );
            return null;
        }

        $body = $response['body'];

        // campo clave
        if (isset($body['available_quantity'])) {
            return (int) $body['available_quantity'];
        }

        Helper::logData(
            'Stock not found in response: ' . json_encode($body),
            'meli_stock'
        );

        return null;
    }
}
