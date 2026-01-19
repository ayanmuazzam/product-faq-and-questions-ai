<?php

namespace EXT_PFAQ\App\Cron;

use EXT_PFAQ\App\AutoGenerate\Generators\BulkFaqGenerator;
use EXT_PFAQ\App\AutoGenerate\OpenAI\OpenAIConnector;
use EXT_PFAQ\App\Helper\ProductSelectionHelper;
use EXT_PFAQ\App\Models\Settings;
use EXT_PFAQ\App\Models\FaqModel;

/**
 * Manages cron-based FAQ generation processing
 * 
 * This class handles scheduling, progress tracking, and batch processing
 * of FAQ generation tasks in the background to avoid API rate limits
 * and improve user experience.
 */
class CronManager {

    /** @var CronManager|null The single instance of this class */
    private static ?CronManager $instance = null;

    /** @var FaqModel Instance of FaqModel for database operations */
    private $faqModel;

    /** @var string Cron hook name for processing FAQ generation batches */
    const CRON_HOOK = 'ext_pfaq_process_faq_batch';
    
    /** @var string Cron hook name for cleanup completed jobs */
    const CLEANUP_HOOK = 'ext_pfaq_cleanup_faq_jobs';
    
    /** @var string Option key for storing generation status */
    const STATUS_OPTION = 'ext_pfaq_generation_status';
    
    /** @var int Timeout in minutes for stuck processes */
    const TIMEOUT_MINUTES = 5;
    
    /** @var int Default batch size for processing products */
    const DEFAULT_BATCH_SIZE = 5;
    
    /** @var int Default questions per product */
    const DEFAULT_QUESTIONS_PER_PRODUCT = 10;

    /**
     * Private constructor to prevent direct instantiation
     */
    private function __construct() {
        /**
         * Initialize the FAQ model
         */
        $this->faqModel = FaqModel::boot();

        /**
         * Initialize cron actions
         */
        add_action( self::CRON_HOOK, array( $this, 'processBatch' ) );
        add_action( self::CLEANUP_HOOK, array( $this, 'cleanupCompletedJobs' ) );
        
        // Schedule cleanup if not already scheduled
        if ( ! wp_next_scheduled( self::CLEANUP_HOOK ) ) {
            wp_schedule_event( time(), 'daily', self::CLEANUP_HOOK );
        }
    }

    /**
     * Get the singleton instance
     * 
     * @return CronManager
     */
    public static function getInstance(): CronManager {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Start FAQ generation process for products
     * 
     * @param array $settings FAQ generation settings
     * @return array Result with status
     */
    public function startGeneration( array $settings = array() ): array {
        // Validate settings
        $apiKey = $settings['open_ai_api_key'] ?? '';
        $model = $settings['generation_models'] ?? '';

        if ( empty( $apiKey ) ) {
            return array(
                'success' => false,
                'message' => 'OpenAI API key is not configured'
            );
        }

        if ( empty( $model ) ) {
            return array(
                'success' => false,
                'message' => 'Generation model is not selected'
            );
        }

        // Check if generation is already running
        if ( $this->isGenerationRunning() ) {
            return array(
                'success' => false,
                'message' => 'FAQ generation is already in progress. Please wait for it to complete.'
            );
        }

        // Get product selection helper
        $helper = ProductSelectionHelper::getInstance();
        $totalProducts = $helper->getTotalEntityCount( $settings );

        if ( $totalProducts === 0 ) {
            return array(
                'success' => false,
                'message' => 'No products found for FAQ generation'
            );
        }

        // Initialize new generation status
        $this->initializeGeneration( $settings, $totalProducts );

        // Schedule initial batch processing
        wp_schedule_single_event( time() + 5, self::CRON_HOOK );

        return array(
            'success' => true,
            'total_products' => $totalProducts,
            'message' => sprintf( 
                'FAQ generation started for %d products.', 
                $totalProducts
            )
        );
    }

    /**
     * Process a batch of products for FAQ generation
     */
    public function processBatch() {
        $status = $this->getGenerationStatus();

        if ( empty( $status ) || $status['status'] !== 'processing' ) {
            if( EXT_PFAQ_DEBUG_MODE ){
                wc_get_logger()->info( 'EXT_PFAQ CronManager: No active generation process found or not in processing state.', array( 'source' => 'ext-pfaq' ) );
            }
            return;
        }

        // Calculate batch parameters  
        $batchSize = self::DEFAULT_BATCH_SIZE;
        $offset = $status['processed'];

        // Check if generation is already completed
        if ( $offset >= $status['total_products'] ) {
            $status['status'] = 'completed';
            $status['completed_at'] = current_time( 'mysql' );
            update_option( self::STATUS_OPTION, $status );
            return;
        }

        try {
            // Get product batch
            $helper = ProductSelectionHelper::getInstance();
            $productIds = $helper->getEntityBatch( $batchSize, $offset, $status['settings'] );

            if ( empty( $productIds ) ) {
                // No more products to process
                $status['status'] = 'completed';
                $status['completed_at'] = current_time( 'mysql' );
                update_option( self::STATUS_OPTION, $status );
                return;
            }

            // Get product data
            $productsData = $this->getProductsData( $productIds );
            
            if ( empty( $productsData ) ) {
                $status['errors'][] = "No valid products found in batch starting at offset {$offset}";
                $status['processed'] += count( $productIds );
                $status['updated_at'] = current_time( 'mysql' );
                update_option( self::STATUS_OPTION, $status );
                
                // Schedule next batch
                $this->scheduleNextBatch();
                return;
            }

            // Generate FAQs
            $apiKey = $status['settings']['open_ai_api_key'];
            $model = $status['settings']['generation_models'];
            $questionsPerProduct = intval( $status['settings']['per_questions_against_product'] ?? self::DEFAULT_QUESTIONS_PER_PRODUCT );

            $connector = new OpenAIConnector( $apiKey );
            $generator = new BulkFaqGenerator( $connector, $model );

            $result = $generator->generateProductFAQs( $productsData, $questionsPerProduct);

            if ( $result['success'] && ! empty( $result['results'] ) ) {
                // Persist FAQs
                $savedCount = $this->persistBulkFaqs( $result['results'] );
                $status['generated_faqs'] += $savedCount;
            } else {
                $status['errors'][] = "Failed to generate FAQs for batch starting at offset {$offset}";
            }

            // Update progress
            $status['processed'] += count( $productIds );
            $status['updated_at'] = current_time( 'mysql' );
            
            // Add batch details
            if ( ! isset( $status['batch_details'] ) ) {
                $status['batch_details'] = array();
            }
            
            $status['batch_details'][] = array(
                'offset' => $offset,
                'count' => count( $productIds ),
                'generated' => $result['successful_products'] ?? 0,
                'timestamp' => current_time( 'mysql' )
            );

            update_option( self::STATUS_OPTION, $status );

            // Schedule next batch if not completed
            if ( $status['processed'] < $status['total_products'] ) {
                $this->scheduleNextBatch();
            } else {
                $status['status'] = 'completed';
                $status['completed_at'] = current_time( 'mysql' );
                update_option( self::STATUS_OPTION, $status );
            }

        } catch ( Exception $e ) {
            $status['errors'][] = "Exception in batch processing: " . $e->getMessage();
            $status['status'] = 'error';
            $status['updated_at'] = current_time( 'mysql' );
            update_option( self::STATUS_OPTION, $status );

            wc_get_logger()->error( "EXT_PFAQ: Error processing batch: " . $e->getMessage(), array( 'source' => 'ext-pfaq' ) );
        }
    }

    /**
     * Schedule the next batch for processing
     */
    private function scheduleNextBatch() {
        // Static delay between batches to respect API rate limits
        $delay = 15; // 30 seconds between batches
        wp_schedule_single_event( time() + $delay, self::CRON_HOOK );
    }

    /**
     * Get product data for the given product IDs
     * 
     * @param array $productIds Array of product IDs
     * @return array Array of product data
     */
    private function getProductsData( array $productIds ): array {
        $productsData = array();

        foreach ( $productIds as $productId ) {
            $product = wc_get_product( $productId );
            
            if ( ! $product || ! $product->exists() ) {
                continue;
            }

            $attributes = array();
            $productAttributes = $product->get_attributes();
            
            foreach ( $productAttributes as $key => $attribute ) {
                if ( is_a( $attribute, 'WC_Product_Attribute' ) ) {
                    $attributes[$key] = $attribute->get_options();
                } else {
                    $attributes[$key] = $attribute;
                }
            }

            $productsData[] = array(
                'id' => $product->get_id(),
                'title' => $product->get_name(),
                'description' => strip_tags( $product->get_description() ),
                'short_description' => strip_tags( $product->get_short_description() ),
                'attributes' => $attributes,
                'categories' => wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'names' ) ),
                'tags' => wp_get_post_terms( $product->get_id(), 'product_tag', array( 'fields' => 'names' ) ),
            );
        }

        return $productsData;
    }

    /**
     * Persist bulk FAQs to the database
     * 
     * @param array $bulkResults Results from bulk generation
     * @return int Number of FAQs saved
     */
    private function persistBulkFaqs( array $bulkResults ): int {
        $saved = 0;

        foreach ( $bulkResults as $productId => $faqs ) {
            if ( empty( $faqs ) ) {
                continue;
            }

            foreach ( $faqs as $faq ) {
                if ( ! isset( $faq['question'] ) || ! isset( $faq['answer'] ) ) {
                    continue;
                }
                
                $postId = $this->faqModel->saveAutoGeneratedFaq( $productId, $faq );
                if ( $postId ) {
                    $saved++;
                }
            }
        }

        return $saved;
    }

    /**
     * Initialize generation status
     * 
     * @param array $settings Generation settings
     * @param int $totalProducts Total number of products
     */
    private function initializeGeneration( array $settings, int $totalProducts ) {
        $status = array(
            'status' => 'processing',
            'settings' => $settings,
            'total_products' => $totalProducts,
            'processed' => 0,
            'generated_faqs' => 0,
            'errors' => array(),
            'batch_details' => array(),
            'started_at' => current_time( 'mysql' ),
            'updated_at' => current_time( 'mysql' ),
            'created_by' => get_current_user_id(),
        );

        update_option( self::STATUS_OPTION, $status );
    }

    /**
     * Get current generation status
     * 
     * @return array|null Status data or null if not found
     */
    public function getGenerationStatus(): ?array {
        $status = get_option( self::STATUS_OPTION, null );
        return $status;
    }

    /**
     * Check if generation is currently running
     * 
     * @param array|null $status Current status (optional)
     * @return bool True if generation is running
     */
    public function isGenerationRunning(): bool {
        $status = $this->getGenerationStatus();

        if ( empty( $status ) || $status['status'] !== 'processing' ) {
            return false;
        }

        // Check if process is stuck (not updated for more than timeout minutes)
        $updatedAt = $status['updated_at'] ?? '';
        if ( empty( $updatedAt ) ) {
            return false;
        }

        $updatedTime = strtotime( $updatedAt );
        $timeoutTime = time() - ( self::TIMEOUT_MINUTES * 60 );

        if ( $updatedTime < $timeoutTime ) {
            // Process is stuck, mark as error and allow restart
            $status['status'] = 'error';
            $status['errors'][] = 'Process timeout - stuck for more than ' . self::TIMEOUT_MINUTES . ' minutes';
            $status['updated_at'] = current_time( 'mysql' );
            update_option( self::STATUS_OPTION, $status );
            return false;
        }

        return true;
    }

    /**
     * Cancel current generation
     * 
     * @return bool Success status
     */
    public function cancelGeneration(): bool {
        $status = $this->getGenerationStatus();

        if ( $status ) {
            $status['status'] = 'cancelled';
            $status['cancelled_at'] = current_time( 'mysql' );
            $status['updated_at'] = current_time( 'mysql' );
            update_option( self::STATUS_OPTION, $status );
        }

        // Clear any scheduled cron jobs
        wp_clear_scheduled_hook( self::CRON_HOOK );

        return true;
    }

    /**
     * Cleanup old completed status (older than 1 days)
     */
    public function cleanupCompletedJobs() {
        $status = $this->getGenerationStatus();
        
        if ( $status && 
             in_array( $status['status'] ?? '', array( 'completed', 'cancelled', 'error' ) ) &&
             isset( $status['updated_at'] ) ) {
            
            $cutoffTime = strtotime( '-1 days' );
            $updatedTime = strtotime( $status['updated_at'] );
            
            // Remove old completed status
            if ( $updatedTime < $cutoffTime ) {
                delete_option( self::STATUS_OPTION );
            }
        }
    }
}