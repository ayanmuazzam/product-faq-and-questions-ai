<?php

namespace EXT_PFAQ\App\AutoGenerate;

use EXT_PFAQ\App\AutoGenerate\OpenAI\OpenAIConnector;
use EXT_PFAQ\App\AutoGenerate\OpenAI\ChatAvailableModels;
use EXT_PFAQ\App\AutoGenerate\OpenAI\ConnectionValidator;
use EXT_PFAQ\App\AutoGenerate\Generators\GeneratorBase;
use EXT_PFAQ\App\AutoGenerate\Generators\FaqGenerator;
use EXT_PFAQ\App\AutoGenerate\Generators\BulkFaqGenerator;
use EXT_PFAQ\App\Cron\CronManager;
use EXT_PFAQ\App\Models\Settings;

/**
 * AutoGenerate Coordinator Class
 * 
 * This class coordinates between OpenAI services and Generator classes
 * Provides a unified interface for all auto-generation functionality
 * Acts as a bridge between the OpenAI API services and content generators
 */
class AutoGenerateCoordinator {
    
    /** @var OpenAIConnector */
    private $openAIConnector;
    
    /** @var string */
    private $apiKey;
    
    /** @var string */
    private $model;
    
    /** @var array */
    private $settings;

    /**
     * Constructor
     * 
     * @param string|null $apiKey OpenAI API Key
     * @param string|null $model Model to use
     * @param array $settings Additional settings
     */
    public function __construct( ?string $apiKey = null, ?string $model = null, array $settings = [] ) {
        $this->settings = $settings;
        $this->apiKey = $apiKey ?? $this->getApiKeyFromSettings();
        $this->model = $model ?? $this->getModelFromSettings();
        
        // Initialize OpenAI connector
        $this->openAIConnector = new OpenAIConnector( $this->apiKey );
    }

    /**
     * Get API key from settings
     * 
     * @return string
     */
    private function getApiKeyFromSettings(): string {
        if ( ! empty( $this->settings['open_ai_api_key'] ) ) {
            return $this->settings['open_ai_api_key'];
        }
        
        $settings = Settings::getAutoGenerateFaqs();
        return $settings['open_ai_api_key'] ?? '';
    }

    /**
     * Get model from settings
     * 
     * @return string
     */
    private function getModelFromSettings(): string {
        if ( ! empty( $this->settings['generation_models'] ) ) {
            return $this->settings['generation_models'];
        }
        
        $settings = Settings::getAutoGenerateFaqs();
        return $settings['generation_models'] ?? 'gpt-3.5-turbo';
    }

    /**
     * Get available OpenAI models
     * 
     * @return array
     */
    public function getAvailableModels(): array {
        $response = $this->openAIConnector->getAvailableModels();
        return ChatAvailableModels::prepareModelsResponse( $response );
    }

    /**
     * Validate OpenAI connection
     * 
     * @return array
     */
    public function validateConnection(): array {
        $validator = new ConnectionValidator( $this->openAIConnector );
        return $validator->validate();
    }

    /**
     * Generate FAQs for a single product
     * 
     * @param array $productData Product data
     * @param int $count Number of FAQs to generate
     * @return array
     */
    public function generateProductFaqs( array $productData, int $count = 5 ): array {
        $generator = new FaqGenerator( $this->openAIConnector, $this->model );
        return $generator->generateForProduct( $productData, $count );
    }

    /**
     * Generate FAQs for multiple products (bulk)
     * 
     * @param array $productsData Array of product data
     * @param int $questionsPerProduct Number of FAQs per product
     * @return array
     */
    public function generateBulkProductFaqs( array $productsData, int $questionsPerProduct = 5 ): array {
        $generator = new BulkFaqGenerator( $this->openAIConnector, $this->model );
        return $generator->generateForProducts( $productsData, $questionsPerProduct );
    }

    /**
     * Get FAQ generator instance
     * 
     * @return FaqGenerator
     */
    public function getFaqGenerator(): FaqGenerator {
        return new FaqGenerator( $this->openAIConnector, $this->model );
    }

    /**
     * Get bulk FAQ generator instance
     * 
     * @return BulkFaqGenerator
     */
    public function getBulkFaqGenerator(): BulkFaqGenerator {
        return new BulkFaqGenerator( $this->openAIConnector, $this->model );
    }

    /**
     * Get OpenAI connector instance
     * 
     * @return OpenAIConnector
     */
    public function getOpenAIConnector(): OpenAIConnector {
        return $this->openAIConnector;
    }

    /**
     * Get cron manager instance
     * 
     * @return CronManager
     */
    public function getCronManager(): CronManager {
        return CronManager::getInstance();
    }

    /**
     * Start cron-based bulk generation
     * 
     * @param array $settings Generation settings
     * @return array
     */
    public function startBulkGeneration( array $settings = [] ): array {
        $cronManager = $this->getCronManager();
        $mergedSettings = array_merge( $this->settings, $settings );
        
        // Ensure API key and model are set in settings
        if ( empty( $mergedSettings['open_ai_api_key'] ) ) {
            $mergedSettings['open_ai_api_key'] = $this->apiKey;
        }
        if ( empty( $mergedSettings['generation_models'] ) ) {
            $mergedSettings['generation_models'] = $this->model;
        }
        
        return $cronManager->startGeneration( $mergedSettings );
    }

    /**
     * Get current generation status
     * 
     * @return array|null
     */
    public function getGenerationStatus(): ?array {
        $cronManager = $this->getCronManager();
        return $cronManager->getGenerationStatus();
    }

    /**
     * Check if generation is running
     * 
     * @return bool
     */
    public function isGenerationRunning(): bool {
        $cronManager = $this->getCronManager();
        return $cronManager->isGenerationRunning();
    }

    /**
     * Cancel current generation
     * 
     * @return bool
     */
    public function cancelGeneration(): bool {
        $cronManager = $this->getCronManager();
        return $cronManager->cancelGeneration();
    }

    /**
     * Set API key
     * 
     * @param string $apiKey
     * @return void
     */
    public function setApiKey( string $apiKey ): void {
        $this->apiKey = $apiKey;
        $this->openAIConnector->setApiKey( $apiKey );
    }

    /**
     * Set model
     * 
     * @param string $model
     * @return void
     */
    public function setModel( string $model ): void {
        $this->model = $model;
    }

    /**
     * Get current API key
     * 
     * @return string
     */
    public function getApiKey(): string {
        return $this->apiKey;
    }

    /**
     * Get current model
     * 
     * @return string
     */
    public function getModel(): string {
        return $this->model;
    }

    /**
     * Factory method to create coordinator with settings
     * 
     * @param array $settings
     * @return self
     */
    public static function create( array $settings = [] ): self {
        return new self( null, null, $settings );
    }

    /**
     * Factory method to create coordinator with API key and model
     * 
     * @param string $apiKey
     * @param string $model
     * @return self
     */
    public static function createWithCredentials( string $apiKey, string $model ): self {
        return new self( $apiKey, $model );
    }
}