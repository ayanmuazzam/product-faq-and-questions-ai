<?php

namespace EXT_PFAQ\App\AutoGenerate\OpenAI;

use EXT_PFAQ\App\Models\Settings;

/**
 * Validates that the OpenAI connection works using the provided API key
 */
class ConnectionValidator {
    protected OpenAIConnector $connector;

    public function __construct( OpenAIConnector $connector ) {
        $this->connector = $connector;
    }

    /**
     * Perform a lightweight validation. Returns array { success:bool, status:int, message:string }
     */
    public function validate(): array {
        // Build a minimal ping message. Request a short JSON response to keep it deterministic.
        $messages = [
            [ 'role' => 'system', 'content' => 'You are a helpful assistant that only answers with the word OK if the connection to the model is functional.' ],
            [ 'role' => 'user', 'content' => 'Please reply with the single token OK.' ],
        ];

        $settings = Settings::getAutoGenerateFaqs();
        $model = $this->getValidModelId( $settings );

        $response = $this->connector->chatCompletion( $messages, $model, [ 'max_tokens' => 5 ] );

        if ( $response['success'] ) {
            // Try to inspect the returned text
            $choices = $response['body']['choices'] ?? null;
            $text = null;
            if ( is_array( $choices ) && ! empty( $choices ) ) {
                $text = $choices[0]['message']['content'] ?? $choices[0]['text'] ?? null;
            }

            if ( $text !== null ) {
                $clean = trim( strtoupper( $text ) );
                if ( strpos( $clean, 'OK' ) === 0 ) {
                    return [ 'success' => true, 'status' => $response['status'], 'message' => 'Connection validated' ];
                }
                return [ 'success' => false, 'status' => $response['status'], 'message' => 'Unexpected model response: ' . substr( $text, 0, 200 ) ];
            }

            return [ 'success' => true, 'status' => $response['status'], 'message' => 'Connection validated (no textual response to inspect)' ];
        }

        return [ 'success' => false, 'status' => $response['status'], 'message' => $response['error'] ?? 'Unknown error' ];
    }

    /**
     * Get a valid model ID from settings with fallbacks
     */
    private function getValidModelId( array $settings ): string {
        $model = $settings['generation_models'] ?? ($settings['model'] ?? null);
        
        // Debug logging if WP_DEBUG is enabled
        if (EXT_PFAQ_DEBUG_MODE) {
            wc_get_logger()->debug( 'EXT_PFAQ ConnectionValidator: Retrieved model from settings: ' . var_export( $model, true ), array( 'source' => 'ext-pfaq' ) );
        }
        
        // If model is an array (somehow), try to get the value
        if ( is_array( $model ) ) {
            $model = $model['value'] ?? $model[0] ?? null;
        }
        
        // Ensure we have a string and trim whitespace
        $model = trim( (string) $model );
        
        // List of known valid models as fallbacks
        $validModels = [
            'gpt-4o',
            'gpt-4o-mini', 
            'gpt-4-turbo',
            'gpt-4',
            'gpt-3.5-turbo',
        ];
        
        // If model is empty or not in our known list, use fallback
        if ( empty( $model ) || ! in_array( $model, $validModels ) ) {
            if ( EXT_PFAQ_DEBUG_MODE ) {
                wc_get_logger()->debug( 'EXT_PFAQ ConnectionValidator: Model "' . $model . '" is invalid or not recognized. Falling back to gpt-3.5-turbo.', array( 'source' => 'ext-pfaq' ) );
            }
            return 'gpt-3.5-turbo'; // Most stable fallback
        }
        
        return $model;
    }
}