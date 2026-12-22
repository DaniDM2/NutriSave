<?php

declare(strict_types=1);

use NeuronAI\Providers\HuggingFace\InferenceProvider;

return [
    /*
    |--------------------------------------------------------------------------
    | AI Provider
    |--------------------------------------------------------------------------
    |
    | https://docs.neuron-ai.dev/the-basics/ai-provider
    |
    | Configure the default provider to use for AI generation.
    |
    */

    'provider' => [
        'default' => env('NEURON_AI_PROVIDER', 'gemini'),

        'anthropic' => [
            'key' => env('ANTHROPIC_KEY'),
            'model' => env('ANTHROPIC_MODEL', 'claude-3-7-sonnet-latest'),
            'parameters' => [],
        ],

        'openai' => [
            'key' => env('OPENAI_KEY'),
            'model' => env('OPENAI_MODEL', 'gpt-5-mini'),
            'parameters' => [],
        ],

        'openai-responses' => [
            'key' => env('OPENAI_KEY'),
            'model' => env('OPENAI_MODEL', 'gpt-5-mini'),
            'parameters' => [],
        ],

        'gemini' => [
            'key' => env('GEMINI_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
            'parameters' => [],
        ],

        'ollama' => [
            'url' => env('OLLAMA_URL', 'http://localhost:11434/api'),
            'model' => env('OLLAMA_MODEL', 'ministral-3:latest'),
            'parameters' => [],
        ],

        'mistral' => [
            'key' => env('MISTRAL_KEY'),
            'model' => env('MISTRAL_MODEL', 'mistral-7b-instruct-v0.2'),
            'parameters' => [],
        ],

        'deepseek' => [
            'key' => env('DEEPSEEK_KEY'),
            'model' => env('DEEPSEEK_MODEL', 'DeepSeek-V3'),
            'parameters' => [],
        ],

        'huggingface' => [
            'key' => env('HUGGINGFACE_KEY'),
            'model' => env('HUGGINGFACE_MODEL', 'meta-llama/Llama-2-7b-hf'),
            'inferenceProvider' => InferenceProvider::HF_INFERENCE,
            'parameters' => [],
        ],

        'cohere' => [
            'key' => env('COHERE_KEY'),
            'model' => env('COHERE_MODEL', 'command-a-reasoning-08-2025'),
            'parameters' => [],
        ],

        /*
         * Audio providers
         */
        'openai-tts' => [
            'key' => env('OPENAI_KEY'),
            'model' => env('OPENAI_TTS_MODEL', 'gpt-5-mini'),
            'voice' => env('OPENAI_VOICE', 'alloy'),
            'parameters' => [],
        ],

        'openai-stt' => [
            'key' => env('OPENAI_KEY'),
            'model' => env('OPENAI_STT_MODEL', 'gpt-4o-transcribe'),
            'language' => 'en',
            'parameters' => [],
        ],

        'elevenlabs-tts' => [
            'key' => env('ELEVENLABS_KEY'),
            'model' => env('ELEVENLABS_TTS_MODEL', 'elevenlabs/tts-v1'),
            'voiceId' => env('ELEVENLABS_VOICE_ID'),
            'parameters' => [],
        ],

        'elevenlabs-stt' => [
            'key' => env('ELEVENLABS_KEY'),
            'model' => env('ELEVENLABS_STT_MODEL', 'elevenlabs/stt-v1'),
            'parameters' => [],
        ],
    ],
];
