<?php
namespace EXT_PFAQ\App\AutoGenerate\OpenAI;

use EXT_PFAQ\App\Models\Settings;

/**
 * Helper class to get available OpenAI models
 */
class ChatAvailableModels {

    /**
     * Get available chat-capable models from OpenAI using the provided connector
     * @param string $api_key
     * @return array List of valid model objects with id, name, and created fields
     */
    public static function prepareModelsResponse( $response ): array {
        // Check for errors
        if ( ! $response['success'] ) {
            wp_send_json_error( array( 'message' => $response['error'] ?? 'Failed to fetch models' ) );
            return array();
        }
        $models = $response['body']['data'] ?? array();
        $availableModels = self::filterValidModels( $models );
        wc_get_logger()->info( 'Available chat models: ' . print_r( $availableModels, true ), array( 'source' => 'ext-pfaq' ) );
        // If models are found, return them
        if ( ! empty( $availableModels ) ) {
            return $availableModels;
        }

        // Default models that are commonly available
        $defaultModels = array(
            array(
                'id' => 'gpt-3.5-turbo',
                'name' => 'GPT-3.5 Turbo',
                'created' => 0,
            ),
            array(
                'id' => 'gpt-4',
                'name' => 'GPT-4',
                'created' => 0,
            ),
            array(
                'id' => 'gpt-4-turbo',
                'name' => 'GPT-4 Turbo',
                'created' => 0,
            ),
            array(
                'id' => 'gpt-4o-mini',
                'name' => 'GPT-4o Mini',
                'created' => 0,
            ),
            array(
                'id' => 'gpt-4o',
                'name' => 'GPT-4o (Latest)',
                'created' => 0,
            ),
        );
        
        return $defaultModels;
    }    /**
     * Filter and return a list of valid chat-capable models from OpenAI
     * @param array $allModels Raw models list from OpenAI
     * @return array Filtered list of model objects with id, name, and created fields
     */
    public static function filterValidModels( array $allModels ): array {
        $chatModels = array();

        foreach ( $allModels as $model ) {
            $modelId = $model['id'] ?? '';

            // Ensure model ID is a non-empty string
            if ( empty( $modelId ) || ! is_string( $modelId ) ) {
                continue;
            }

            // Include only chat models suitable for FAQ generation
            if ( 
                strpos( $modelId, 'gpt-3.5' ) !== false ||
                strpos( $modelId, 'gpt-4' ) !== false ||
                strpos( $modelId, 'gpt-4o' ) !== false ||
                strpos( $modelId, 'chatgpt-4o' ) !== false
            ) {
                // Additional validation - exclude instruct, embedding, audio, realtime, and other non-text-chat models
                if ( 
                    strpos( $modelId, 'instruct' ) === false &&
                    strpos( $modelId, 'embedding' ) === false &&
                    strpos( $modelId, 'davinci' ) === false &&
                    strpos( $modelId, 'curie' ) === false &&
                    strpos( $modelId, 'babbage' ) === false &&
                    strpos( $modelId, 'ada' ) === false &&
                    strpos( $modelId, 'audio' ) === false &&
                    strpos( $modelId, 'realtime' ) === false &&
                    strpos( $modelId, 'transcribe' ) === false &&
                    strpos( $modelId, 'tts' ) === false &&
                    strpos( $modelId, 'search' ) === false
                ) {
                    $chatModels[] = array(
                        'id' => $modelId,
                        'name' => self::formatModelName( $modelId ),
                        'created' => $model['created'] ?? 0,
                    );
                }
            }
        }

        return $chatModels;
    }

    /**
     * Format model name for display
     */
    public static function formatModelName( $modelId ) {
        $modelNames = array(
            'gpt-4o' => 'GPT-4o',
            'gpt-4o-mini' => 'GPT-4o Mini',
            'gpt-4-turbo' => 'GPT-4 Turbo',
            'gpt-4' => 'GPT-4',
            'gpt-4.1' => 'GPT-4.1',
            'gpt-4.1-mini' => 'GPT-4.1 Mini',
            'gpt-4.1-nano' => 'GPT-4.1 Nano',
            'gpt-3.5-turbo' => 'GPT-3.5 Turbo',
            'gpt-3.5-turbo-16k' => 'GPT-3.5 Turbo 16K',
            'chatgpt-4o-latest' => 'ChatGPT-4o Latest',
        );

        // Check for exact matches first
        if ( isset( $modelNames[ $modelId ] ) ) {
            return $modelNames[ $modelId ];
        }

        // Handle versioned models (e.g., gpt-4-0613, gpt-4o-2024-05-13)
        foreach ( $modelNames as $baseModel => $displayName ) {
            if ( strpos( $modelId, $baseModel ) === 0 ) {
                $version = str_replace( $baseModel . '-', '', $modelId );
                
                // Format date versions differently (e.g., 2024-05-13)
                if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $version ) ) {
                    return $displayName . ' (' . $version . ')';
                }
                
                // Format other versions in uppercase
                return $displayName . ' (' . strtoupper( $version ) . ')';
            }
        }

        // Special handling for chatgpt models
        if ( strpos( $modelId, 'chatgpt-' ) === 0 ) {
            $cleanName = str_replace( 'chatgpt-', '', $modelId );
            return 'ChatGPT ' . ucwords( str_replace( '-', ' ', $cleanName ) );
        }

        // Fallback: convert dashes to spaces and capitalize
        return ucwords( str_replace( '-', ' ', $modelId ) );
    }
}