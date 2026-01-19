<?php

namespace EXT_PFAQ\App\AutoGenerate\Generators;

use EXT_PFAQ\App\AutoGenerate\OpenAI\OpenAIConnector;

/**
 * Abstract base generator. Concrete generators should extend this class
 * and implement generateForProduct() or other domain-specific methods.
 */
abstract class GeneratorBase {
    protected OpenAIConnector $connector;
    protected ?string $model;

    public function __construct( ?OpenAIConnector $connector = null, ?string $model = null ) {
        $this->model = $model ?? '';
        $this->connector = $connector ?? null;
    }

    /**
     * Build a base system message that describes the expected output format.
     * Generators can extend or replace this content.
     */
    protected function baseSystemMessage(): string {
        return 'You are a helpful assistant that generates product content. Return output in JSON format when requested.';
    }

    /**
     * Helper: call chat completion using configured model and connector
     * @param array $messages
     * @param array $options
     * @return array connector response
     */
    protected function callModel( array $messages, array $options = [] ): array {
        $model = $this->getValidModelId();
        return $this->connector->chatCompletion( $messages, $model, $options );
    }

    /**
     * Get a valid model ID from settings with fallbacks
     */
    protected function getValidModelId(): string {
        $model = $this->model ?? null;
        
        // Debug logging if WP_DEBUG is enabled
        if ( EXT_PFAQ_DEBUG_MODE ) {
            wc_get_logger()->info( 'EXT_PFAQ: Model from settings: ' . var_export( $model, true ), array( 'source' => 'ext-pfaq' ) );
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
            wc_get_logger()->info( 'EXT_PFAQ: Using fallback model gpt-3.5-turbo', array( 'source' => 'ext-pfaq' ) );
            return 'gpt-3.5-turbo'; // Most stable fallback
        }
        
        return $model;
    }

    /**
     * Concrete generators must implement this.
     * @param array $productData minimal product data: ['id'=>, 'title'=>, 'description'=>, 'attributes'=>[]]
     * @param int $count number of items to generate
     * @return array generated items or empty array on failure
     */
    abstract public function generateForProducts( array $productData, int $count = 5 ): array;
}