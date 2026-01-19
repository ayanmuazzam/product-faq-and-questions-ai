<?php

namespace EXT_PFAQ\App\AutoGenerate\Generators;

use EXT_PFAQ\App\AutoGenerate\Generators\GeneratorBase;

/**
 * Bulk FAQ generator for multiple products. Extends GeneratorBase and processes
 * multiple products in a single API call to reduce API usage and improve efficiency.
 */
class BulkFaqGenerator extends GeneratorBase {

    /**
     * Generate FAQs for multiple products in a single API call
     * 
     * @param array $productsData Array of product data arrays
     * @param int $questionsPerProduct Number of FAQs to generate per product
     * @return array Associative array with product IDs as keys and FAQ arrays as values
     */
    public function generateForProducts( array $productsData, int $questionsPerProduct = 5 ): array {
        if ( empty( $productsData ) ) {
            return array();
        }

        $system = $this->baseSystemMessage() . "\n" . 
            "You must return only valid JSON with an object containing product IDs as keys. " .
            "Each product key should contain an array called 'faqs'. " .
            "Each FAQ item must be an object with keys: question, answer. " .
            "Example: {\"product_123\": {\"faqs\": [{\"question\":\"...\",\"answer\":\"...\"}]}, \"product_456\": {\"faqs\": [...]}}";

        $userPrompt = $this->buildBulkPrompt( $productsData, $questionsPerProduct );

        $messages = [
            [ 'role' => 'system', 'content' => $system ],
            [ 'role' => 'user', 'content' => $userPrompt ],
        ];

        // Increase max tokens for bulk processing
        $options = [ 
            'max_tokens' => min( 4000, count( $productsData ) * $questionsPerProduct * 100 ), 
            'temperature' => 0.7 
        ];

        $response = $this->callModel( $messages, $options );

        if ( ! $response['success'] ) {
            return array();
        }

        // Extract content from response
        $choices = $response['body']['choices'] ?? [];
        $content = '';
        if ( is_array( $choices ) && ! empty( $choices ) ) {
            $content = $choices[0]['message']['content'] ?? $choices[0]['text'] ?? '';
        }

        return $this->parseBulkResponse( $content, $productsData, $questionsPerProduct );
    }

    /**
     * Build the prompt for bulk generation
     * 
     * @param array $productsData Array of product data
     * @param int $questionsPerProduct Questions per product
     * @return string The formatted prompt
     */
    private function buildBulkPrompt( array $productsData, int $questionsPerProduct ): string {
        $prompt = "Generate {$questionsPerProduct} short, clear Frequently Asked Questions (question + concise answer) for each of the following products.\n\n";
        
        foreach ( $productsData as $productData ) {
            $productId = $productData['id'] ?? 'unknown';
            $title = $productData['title'] ?? ($productData['name'] ?? 'Unknown Product');
            $desc = $productData['description'] ?? '';
            $attributes = $productData['attributes'] ?? [];

            $prompt .= "PRODUCT ID: product_{$productId}\n";
            $prompt .= "Title: \"{$title}\"\n";
            
            if ( ! empty( $desc ) ) {
                $prompt .= "Description: " . substr( $desc, 0, 500 ) . "\n";
            }
            
            if ( ! empty( $attributes ) && is_array( $attributes ) ) {
                $prompt .= "Attributes: " . json_encode( $attributes ) . "\n";
            }
            
            $prompt .= "\n";
        }

        $prompt .= "Return the response as JSON only with product IDs as keys (format: \"product_123\"). " .
                   "Each product should have a 'faqs' array containing {$questionsPerProduct} FAQ objects. " .
                   "Keep answers short (1-2 sentences). Focus on practical customer questions about features, usage, compatibility, and benefits.";

        return $prompt;
    }

    /**
     * Parse the bulk response from the AI model
     * 
     * @param string $content The response content
     * @param array $productsData Original products data for fallback
     * @param int $questionsPerProduct Expected questions per product
     * @return array Parsed results by product ID
     */
    private function parseBulkResponse( string $content, array $productsData, int $questionsPerProduct ): array {
        $parsed = $this->parseJsonFromText( $content );
        
        if ( $parsed === null ) {
            // Fallback: try to extract JSON substring
            $json = $this->extractJsonSubstring( $content );
            if ( $json ) {
                $parsed = json_decode( $json, true );
            }
        }

        if ( ! is_array( $parsed ) ) {
            return array();
        }

        $results = array();
        
        // Process each product in the response
        foreach ( $productsData as $productData ) {
            $productId = $productData['id'];
            $productKey = "product_{$productId}";
            
            if ( isset( $parsed[$productKey] ) && is_array( $parsed[$productKey] ) ) {
                $productFaqs = $parsed[$productKey]['faqs'] ?? $parsed[$productKey] ?? [];
                
                if ( is_array( $productFaqs ) ) {
                    $results[$productId] = $this->normalizeFaqs( $productFaqs, $questionsPerProduct );
                }
            } else {
                if( EXT_PFAQ_DEBUG_MODE ){
                    wc_get_logger()->info( "EXT_PFAQ BulkFaqGenerator: No FAQs found in response for product ID {$productId}.", array( 'source' => 'ext-pfaq' ) );
                }
                $results[$productId] = array();
            }
        }

        return $results;
    }

    /**
     * Normalize and validate FAQ data
     * 
     * @param array $faqs Raw FAQ data
     * @param int $maxCount Maximum number of FAQs
     * @return array Normalized FAQ array
     */
    private function normalizeFaqs( array $faqs, int $maxCount ): array {
        $normalized = array();
        $count = 0;

        foreach ( $faqs as $faq ) {
            if ( $count >= $maxCount ) {
                break;
            }

            if ( is_array( $faq ) && isset( $faq['question'] ) && isset( $faq['answer'] ) ) {
                $question = trim( $faq['question'] );
                $answer = trim( $faq['answer'] );

                if ( ! empty( $question ) && ! empty( $answer ) ) {
                    $normalized[] = array(
                        'question' => $question,
                        'answer' => $answer
                    );
                    $count++;
                }
            }
        }

        return $normalized;
    }

    /**
     * Try to parse JSON directly from model text
     * 
     * @param string $text The text to parse
     * @return array|null Parsed array or null on failure
     */
    private function parseJsonFromText( string $text ): ?array {
        $text = trim( $text );
        if ( empty( $text ) ) {
            return null;
        }

        // Remove potential markdown code block markers
        $text = preg_replace( '/^```json\s*/', '', $text );
        $text = preg_replace( '/\s*```$/', '', $text );
        $text = trim( $text );

        $decoded = json_decode( $text, true );
        if ( json_last_error() === JSON_ERROR_NONE ) {
            return $decoded;
        }
        
        return null;
    }

    /**
     * Extract the first JSON object from a larger text blob
     * 
     * @param string $text The text to search
     * @return string|null JSON string or null
     */
    private function extractJsonSubstring( string $text ): ?string {
        $start = strpos( $text, '{' );
        $end = strrpos( $text, '}' );
        
        if ( $start === false || $end === false || $end <= $start ) {
            return null;
        }
        
        $candidate = substr( $text, $start, $end - $start + 1 );
        
        // Quick validation
        $tmp = json_decode( $candidate, true );
        if ( json_last_error() === JSON_ERROR_NONE ) {
            return $candidate;
        }
        
        return null;
    }

    /**
     * Generate FAQs for products with retry logic for failed batches
     * 
     * @param array $productsData Array of product data arrays
     * @param int $questionsPerProduct Number of FAQs to generate per product
     * @return array Results with success status and data
     */
    public function generateProductFAQs( array $productsData, int $questionsPerProduct): array {
        $results = array();
        // Removed retry logic for simplicity
        $results = $this->generateForProducts( $productsData, $questionsPerProduct );

        return array(
            'success' => ! empty( $results ),
            'results' => $results,
            'total_products' => count( $productsData ),
            'successful_products' => count( array_filter( $results, function( $faqs ) {
                return ! empty( $faqs );
            } ) )
        );
    }
}