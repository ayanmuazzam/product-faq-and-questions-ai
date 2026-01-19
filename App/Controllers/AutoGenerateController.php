<?php

namespace EXT_PFAQ\App\Controllers;

use EXT_PFAQ\App\AutoGenerate\AutoGenerateCoordinator;
use EXT_PFAQ\App\Helper\ProductSelectionHelper;
use EXT_PFAQ\App\Models\Settings;
use EXT_PFAQ\App\Models\FaqModel;

/**
 * Controller for handling auto-generation of FAQs and connection validation
 */
class AutoGenerateController {

    /**
     * Validate OpenAI connection using the configured API key
     * AJAX endpoint: ext_validate_openai_connection
     */
    public function validateConnection( $request ) {
        // Security check
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Insufficient permissions' ) );
            return;
        }

        // Optional nonce check (uncomment if you have nonce)
        // check_ajax_referer( 'ext-pfaq-nonce', 'nonce' );

        $settings = Settings::getAutoGenerateFaqs();
        $apiKey = $settings['open_ai_api_key'] ?? '';

        if ( empty( $apiKey ) ) {
            wp_send_json_error( array( 'message' => 'OpenAI API key is not configured' ) );
            return;
        }

        // Use coordinator for validation
        $coordinator = AutoGenerateCoordinator::create( $settings );
        $result = $coordinator->validateConnection();

        if ( $result['success'] ) {
            wp_send_json_success( array( 'message' => $result['message'] ) );
        } else {
            wp_send_json_error( array( 'message' => $result['message'] ) );
        }
    }

    /**
     * Generate FAQs for all products or selected products
     * AJAX endpoint: ext_generate_faqs
     */
    public function generateFaqs( $request ) {
        // Security check
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Insufficient permissions' ) );
            return;
        }

        // Optional nonce check (uncomment if you have nonce)
        // check_ajax_referer( 'ext-pfaq-nonce', 'nonce' );

        $settings = Settings::getAutoGenerateFaqs();
        
        // Use coordinator for bulk generation
        $coordinator = AutoGenerateCoordinator::create( $settings );
        $result = $coordinator->startBulkGeneration( $settings );
        
        if ( $result['success'] ) {
            wp_send_json_success( array(
                'message' => $result['message'],
                'total_products' => $result['total_products'],
                'background_processing' => true
            ) );
        } else {
            wp_send_json_error( array( 'message' => $result['message'] ) );
        }
    }

    /**
     * Get available OpenAI chat models
     * AJAX endpoint: ext_get_available_models
     */
    public function getAvailableModels( $request ) {
        // Check permissions
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Insufficient permissions' ) );
            return;
        }

        // Get API key
        $settings = Settings::getAutoGenerateFaqs();
        $apiKey = $settings['open_ai_api_key'] ?? '';

        if ( empty( $apiKey ) ) {
            wp_send_json_error( array( 'message' => 'OpenAI API key is not configured' ) );
            return;
        }

        // Use coordinator to fetch models
        $coordinator = AutoGenerateCoordinator::create( $settings );
        $chatModels = $coordinator->getAvailableModels();

        // Cache models for faster retrieval
        update_option( 'ext_pfaq_available_models', $chatModels );

        // Return JSON response
        wp_send_json_success( array(
            'models' => $chatModels,
            'total' => count( $chatModels ),
            'message' => sprintf( 'Found %d suitable chat models', count( $chatModels ) )
        ) );
    }

    /**
     * Get generation progress/status
     * AJAX endpoint: ext_get_generation_status
     */
    public function getGenerationStatus( $request ) {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Insufficient permissions' ) );
            return;
        }

        // Use coordinator to get generation status
        $coordinator = AutoGenerateCoordinator::create();
        $status = $coordinator->getGenerationStatus();
        
        if ( empty( $status ) ) {
            wp_send_json_success( array( 
                'status' => 'idle', 
                'message' => 'No generation in progress'
            ) );
            return;
        }

        // Format status data for frontend display
        $processed = $status['processed'] ?? 0;
        $total = $status['total_products'] ?? 0;
        $progress = $total > 0 ? round( ( $processed / $total ) * 100, 2 ) : 0;
        
        $formattedStatus = array(
            'status' => $status['status'],
            'progress' => $progress,
            'processed' => $processed,
            'total' => $total,
            'generated_faqs' => $status['generated_faqs'] ?? 0,
            'errors' => count( $status['errors'] ?? array() ),
            'error_messages' => $status['errors'] ?? array(),
            'started_at' => $status['started_at'] ?? '',
            'updated_at' => $status['updated_at'] ?? '',
            'completed_at' => $status['completed_at'] ?? null,
            'cancelled_at' => $status['cancelled_at'] ?? null
        );

        wp_send_json_success( $formattedStatus );
    }

    /**
     * Cancel current generation
     * AJAX endpoint: ext_cancel_generation_job
     */
    public function cancelGenerationJob( $request ) {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Insufficient permissions' ) );
            return;
        }

        // Use coordinator to cancel generation
        $coordinator = AutoGenerateCoordinator::create();
        $success = $coordinator->cancelGeneration();
        
        if ( $success ) {
            wp_send_json_success( array( 'message' => 'FAQ generation has been cancelled' ) );
        } else {
            wp_send_json_error( array( 'message' => 'Failed to cancel generation' ) );
        }
    }
}