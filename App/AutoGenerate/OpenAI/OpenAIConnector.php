<?php

namespace EXT_PFAQ\App\AutoGenerate\OpenAI;

/**
 * Lightweight connector for OpenAI using WordPress HTTP API.
 * Keeps networking concerns in one place and returns structured responses.
 */
class OpenAIConnector {
    protected string $apiKey;
    protected string $apiBase = 'https://api.openai.com/v1';

    public function __construct( string $apiKey = '' ) {
        $this->apiKey = $apiKey;
    }

    public function setApiKey( string $key ): void {
        $this->apiKey = $key;
    }

    /**
     * Get available OpenAI models
     * Returns array with keys: success(bool), status(int), body(mixed), error(string|null)
     */
    public function getAvailableModels(): array {
        if ( empty( $this->apiKey ) ) {
            return [ 'success' => false, 'status' => 0, 'body' => null, 'error' => 'Missing API key' ];
        }

        // Use WP HTTP API to get models
        $response = wp_remote_get( $this->apiBase . '/models', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type'  => 'application/json',
            ],
            'timeout' => 15,
        ] );

        if ( is_wp_error( $response ) ) {
            return [ 'success' => false, 'status' => 0, 'body' => null, 'error' => $response->get_error_message() ];
        }

        $status = wp_remote_retrieve_response_code( $response );
        $bodyRaw = wp_remote_retrieve_body( $response );
        $body = json_decode( $bodyRaw, true );

        if ( $status >= 200 && $status < 300 ) {
            return [ 'success' => true, 'status' => $status, 'body' => $body, 'error' => null ];
        }

        $error = $body['error']['message'] ?? $bodyRaw;
        return [ 'success' => false, 'status' => $status, 'body' => $body, 'error' => $error ];
    }

    /**
     * Call the Chat Completions endpoint with messages (gpt-3.5/4 style)
     * Returns array with keys: success(bool), status(int), body(mixed), error(string|null)
     *
     * @param array $messages array of messages in OpenAI chat format
     * @param string $model model name
     * @param array $options additional options to send
     */
    public function chatCompletion( array $messages, string $model = 'gpt-3.5-turbo', array $options = [] ): array {
        if ( empty( $this->apiKey ) ) {
            return [ 'success' => false, 'status' => 0, 'body' => null, 'error' => 'Missing API key' ];
        }

        $payload = array_merge([
            'model' => $model,
            'messages' => $messages,
        ], $options);

        // Debug logging if WP_DEBUG is enabled
        if ( EXT_PFAQ_DEBUG_MODE ) {
            wc_get_logger()->info( 'EXT_PFAQ OpenAIConnector: Chat completion payload: ' . var_export( $payload, true ), array( 'source' => 'ext-pfaq' ) );
        }

        // Use WP HTTP API to keep compatibility with WordPress environments
        if ( function_exists('wp_remote_post') ) {
            $response = wp_remote_post( $this->apiBase . '/chat/completions', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type'  => 'application/json',
                ],
                'body'    => wp_json_encode( $payload ),
                'timeout' => 120, // 2 minutes
            ] );

            if ( is_wp_error( $response ) ) {
                return [ 'success' => false, 'status' => 0, 'body' => null, 'error' => $response->get_error_message() ];
            }

            $status = wp_remote_retrieve_response_code( $response );
            $bodyRaw = wp_remote_retrieve_body( $response );
            $body = json_decode( $bodyRaw, true );

            if ( $status >= 200 && $status < 300 ) {
                return [ 'success' => true, 'status' => $status, 'body' => $body, 'error' => null ];
            }

            $error = $body['error']['message'] ?? $bodyRaw;
            return [ 'success' => false, 'status' => $status, 'body' => $body, 'error' => $error ];
        }

        // Fallback: Try wp_remote_post again with different approach
        $response = wp_remote_post( $this->apiBase . '/chat/completions', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type'  => 'application/json',
            ],
            'body'    => wp_json_encode( $payload ),
            'timeout' => 20,
        ] );

        if ( is_wp_error( $response ) ) {
            return [ 'success' => false, 'status' => 0, 'body' => null, 'error' => $response->get_error_message() ];
        }

        $status = wp_remote_retrieve_response_code( $response );
        $bodyRaw = wp_remote_retrieve_body( $response );
        $body = json_decode( $bodyRaw, true );

        if ( $status >= 200 && $status < 300 ) {
            return [ 'success' => true, 'status' => $status, 'body' => $body, 'error' => null ];
        }

        $error = $body['error']['message'] ?? $bodyRaw;
        return [ 'success' => false, 'status' => $status, 'body' => $body, 'error' => $error ];
    }
}