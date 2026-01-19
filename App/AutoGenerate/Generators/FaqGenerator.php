<?php

namespace EXT_PFAQ\App\AutoGenerate\Generators;

use EXT_PFAQ\App\AutoGenerate\Generators\GeneratorBase;

/**
 * FAQ generator for products. Extends GeneratorBase and provides
 * a concrete implementation that asks the model to return JSON
 * containing an array of question/answer objects.
 */
class FaqGenerator extends GeneratorBase {

    /**
     * Generate FAQs for a product given its data.
     * @param array $productData Associative array with product details (title, description, attributes, etc.)
     * @param int $count Number of FAQs to generate
     * @return array List of generated FAQs as arrays with 'question' and 'answer' keys
     */
    public function generateForProduct( array $productData, int $count = 5 ): array {
        $title = $productData['title'] ?? ($productData['name'] ?? '');
        $desc  = $productData['description'] ?? '';
        $attributes = $productData['attributes'] ?? [];

        $system = $this->baseSystemMessage() . "\nYou must return only valid JSON with an array called 'faqs'. Each item must be an object with keys: question, answer. Example: {\"faqs\": [{\"question\":\"...\",\"answer\":\"...\"}] }";

        $userPrompt = "Generate {$count} short, clear Frequently Asked Questions (question + concise answer) for the product. " .
            "Product title: \"{$title}\".\nProduct description:\n{$desc}\n";

        if ( ! empty( $attributes ) && is_array( $attributes ) ) {
            $userPrompt .= "Product attributes:\n" . json_encode( $attributes ) . "\n";
        }

        $userPrompt .= "Return the response as JSON only with a top-level 'faqs' array. Keep answers short (1-2 sentences).";

        $messages = [
            [ 'role' => 'system', 'content' => $system ],
            [ 'role' => 'user', 'content' => $userPrompt ],
        ];

        $options = [ 'max_tokens' => 800, 'temperature' => 0.7 ];
        $response = $this->callModel( $messages, $options );

        if ( ! $response['success'] ) {
            return [];
        }

        // Try to extract textual content from choices
        $choices = $response['body']['choices'] ?? [];
        $content = '';
        if ( is_array( $choices ) && ! empty( $choices ) ) {
            $content = $choices[0]['message']['content'] ?? $choices[0]['text'] ?? '';
        }

        $parsed = $this->parseJsonFromText( $content );
        if ( $parsed === null ) {
            // As a fallback try to extract JSON-like substring
            $json = $this->extractJsonSubstring( $content );
            if ( $json ) {
                $parsed = json_decode( $json, true );
            }
        }

        if ( ! is_array( $parsed ) || empty( $parsed['faqs'] ) ) {
            return [];
        }

        // Normalize faqs and limit to requested count
        $faqs = array_slice( $parsed['faqs'], 0, $count );
        $result = [];
        foreach ( $faqs as $item ) {
            if ( is_array( $item ) && isset( $item['question'] ) && isset( $item['answer'] ) ) {
                $result[] = [ 'question' => trim( $item['question'] ), 'answer' => trim( $item['answer'] ) ];
            }
        }

        return $result;
    }

    /**
     * Implementation for GeneratorBase abstract method
     */
    public function generateForProducts( array $productData, int $count = 5 ): array {
        return $this->generateForProduct( $productData, $count );
    }

    /**
     * Try to parse JSON directly from model text
     */
    protected function parseJsonFromText( string $text ): ?array {
        $text = trim( $text );
        if ( empty( $text ) ) {
            return null;
        }

        $decoded = json_decode( $text, true );
        if ( json_last_error() === JSON_ERROR_NONE ) {
            return $decoded;
        }
        return null;
    }

    /**
     * Extract the first JSON object/array substring from a larger text blob.
     */
    protected function extractJsonSubstring( string $text ): ?string {
        $start = strpos( $text, '{' );
        $end = strrpos( $text, '}' );
        if ( $start === false || $end === false || $end <= $start ) {
            return null;
        }
        $candidate = substr( $text, $start, $end - $start + 1 );
        // quick validate
        $tmp = json_decode( $candidate, true );
        if ( json_last_error() === JSON_ERROR_NONE ) {
            return $candidate;
        }
        return null;
    }
}