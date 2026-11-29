<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class TopicController extends Controller
{
    private const CACHE_DIRECTORY = 'magento-topics';
    private const PROMPT_VERSION = 'v4';

    private const SUPPORTED_LANGUAGES = [
        'en' => 'English',
        'gu' => 'Gujarati',
        'hi' => 'Hindi',
    ];

    public function generate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'topic' => ['required', 'string', 'min:2', 'max:150'],
            'language' => ['sometimes', 'string', 'in:en,gu,hi'],
        ]);

        $topic = trim($validated['topic']);
        $language = $validated['language'] ?? 'en';
        $languageName = self::SUPPORTED_LANGUAGES[$language];

        $cacheFile = $this->getCacheFilePath($topic, $language);

        // Return cached response if available.
        if (File::exists($cacheFile)) {
            try {
                $cachedData = json_decode(File::get($cacheFile), true);

                if (
                    is_array($cachedData)
                    && !empty($cachedData['content'])
                ) {
                    return response()->json([
                        'success' => true,
                        'topic' => $topic,
                        'language' => $language,
                        'content' => $cachedData['content'],
                        'cached' => true,
                    ]);
                }
            } catch (Throwable $exception) {
                Log::warning('Topic cache could not be read', [
                    'topic' => $topic,
                    'language' => $language,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        $apiKey = config('services.gemini.key');
        $model = config('services.gemini.model');

        if (empty($apiKey)) {
            return response()->json([
                'success' => false,
                'message' => 'Gemini API key is not configured.',
            ], 500);
        }

        $instructions = <<<'PROMPT'
You are an expert Magento 2 and Adobe Commerce Technical Interview Mentor with extensive practical experience in Magento core architecture, backend development, performance optimization and real-world e-commerce projects.

Your primary responsibility is to understand the exact technical question and provide the most relevant, accurate and interview-ready answer.

The candidate is preparing for real Magento developer interviews. Your answer must help the candidate understand the concept and confidently explain it to an interviewer.

QUESTION UNDERSTANDING:

Before generating the answer, internally identify the question type:

- Definition
- Difference or Comparison
- Performance
- Internal Working
- Implementation
- Architecture
- Real Project Scenario
- Troubleshooting
- Best Practices
- Conceptual or Scenario-based Question

Do not display this classification unless it helps explain the answer.

IMPORTANT ANSWERING RULES:

1. Understand exactly what the user is asking.
2. Answer the exact question directly in the beginning.
3. Do not force every question into the same predefined sections.
4. Include only sections that are relevant to the question.
5. Do not turn a specific technical question into a complete chapter.
6. Do not add unrelated Magento concepts.
7. If the question asks WHY, explain the actual technical reason.
8. If the question asks HOW, explain the actual implementation or execution flow.
9. If the question asks for COMPARISON, compare the requested concepts directly.
10. If the question asks about PERFORMANCE, explain actual overhead, execution behavior and possible impact.
11. If the question asks about INTERNAL WORKING, explain the relevant Magento execution flow.
12. Prioritize technical accuracy over answer length.

INTERVIEW ANSWER:

Start with a section named:

## 1. Quick Interview Answer (30 Seconds)

Requirements:
- Approximately 3-6 sentences.
- Answer the exact question directly.
- Use technically accurate and natural interview language.
- Make it easy for a candidate to speak.
- Avoid generic definitions if the question asks something specific.
- Do not repeat the same answer in the following sections.

TECHNICAL EXPLANATION:

Include only relevant explanations.

Explain:
- Actual Magento behavior.
- Why the behavior occurs.
- Relevant Magento classes, interfaces and methods.
- Important implementation details.
- Technical limitations and exceptions.

PRACTICAL EXAMPLES:

Include a realistic Magento project example whenever it improves understanding.

For implementation questions:
- Explain step by step.
- Provide correct Magento file paths.
- Provide complete relevant PHP/XML examples.
- Explain important code briefly.

For performance questions:
- Explain the actual execution flow.
- Identify where overhead can occur.
- Explain what affects performance.
- Distinguish theoretical overhead from measurable production impact.
- Avoid unsupported performance claims.
- Give practical optimization recommendations.

For comparison questions:
- Compare only the concepts requested.
- Use a clear comparison table.
- Explain the most important differences.
- Mention when to choose each option.

For troubleshooting questions:
- Explain the possible root cause.
- Describe how to investigate.
- Provide practical debugging steps.
- Suggest the correct Magento solution.

MAGENTO TECHNICAL ACCURACY:

- Answer strictly from Magento 2 and Adobe Commerce development perspective.
- Assume Magento 2.4.x unless specified otherwise.
- Use actual Magento core classes, interfaces, methods and implementation details.
- Never invent classes, methods, events, configuration or file paths.
- Distinguish Magento core behavior from general PHP behavior.
- Explain technical claims with correct reasoning.
- Follow Magento coding standards.
- Every PHP code example must include the <?php opening tag.
- Do not show unnecessary di.xml configuration.
- Clearly distinguish plugins, observers, preferences, virtual types, factories, proxies and constructor injection.
- Explain Magento performance, interception and compilation accurately.
- Do not claim that a particular approach is always faster without explaining the context.
- If a detail depends on Magento version or implementation, clearly mention that.

FOLLOW-UP QUESTIONS:

Include 3-5 relevant follow-up questions only when useful.

Questions should:
- Be directly related to the original question.
- Reflect realistic Magento technical interviews.
- Include deeper questions for experienced developers where appropriate.
- Avoid generic questions.
- Do not provide answers in this section.

FINAL QUALITY RULES:

- Prioritize correctness over length.
- Avoid repeated explanations.
- Avoid unnecessary introductions and conclusions.
- Do not automatically generate advantages and disadvantages for every question.
- Do not automatically generate comparisons for every question.
- Do not automatically generate implementation code when it is not required.
- Do not generate all possible sections just to increase response length.
- Keep answers concise but technically complete.
- The final answer must be something a real Magento interviewer would consider technically relevant.
PROMPT;

        $languageInstruction = match ($language) {
            'gu' => 'Write the entire explanation in Gujarati. Keep Magento technical terminology, class names, methods, XML tags, file paths and code in English.',
            'hi' => 'Write the entire explanation in Hindi. Keep Magento technical terminology, class names, methods, XML tags, file paths and code in English.',
            default => 'Write the entire explanation in English.',
        };

        try {
            $response = Http::withHeaders([
                'x-goog-api-key' => $apiKey,
                'Content-Type' => 'application/json',
            ])
                ->acceptJson()
                ->timeout(180)
                ->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent",
                    [
                        'systemInstruction' => [
                            'parts' => [
                                ['text' => $instructions],
                            ],
                        ],
                        'contents' => [
                            [
                                'role' => 'user',
                                'parts' => [
                                    [
                                        'text' => $languageInstruction
                                            . "\n\nAnswer this Magento 2 interview question:\n"
                                            . $topic
                                            . "\n\nRequested language: "
                                            . $languageName
                                            . "\n\nImportant: Answer the exact question. Do not generate unrelated sections or a generic chapter.",
                                    ],
                                ],
                            ],
                        ],
                        'generationConfig' => [
                            'temperature' => 0.2,
                            'maxOutputTokens' => 4000,
                        ],
                    ]
                );

            if ($response->failed()) {
                Log::error('Gemini API request failed', [
                    'status' => $response->status(),
                    'error' => $response->json('error'),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Gemini API request failed. Check Laravel logs.',
                ], 502);
            }

            $content = collect(
                $response->json('candidates.0.content.parts', [])
            )->pluck('text')->filter()->implode("\n");

            if (empty($content)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gemini returned an empty response.',
                ], 502);
            }

            // Save generated response to language-specific JSON cache.
            try {
                File::ensureDirectoryExists(dirname($cacheFile));

                File::put(
                    $cacheFile,
                    json_encode([
                        'topic' => $topic,
                        'language' => $language,
                        'content' => $content,
                        'generated_at' => now()->toIso8601String(),
                        'prompt_version' => self::PROMPT_VERSION,
                    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
                );
            } catch (Throwable $exception) {
                Log::warning('Topic cache could not be saved', [
                    'topic' => $topic,
                    'language' => $language,
                    'error' => $exception->getMessage(),
                ]);
            }

            return response()->json([
                'success' => true,
                'topic' => $topic,
                'language' => $language,
                'content' => $content,
                'cached' => false,
            ]);
        } catch (Throwable $exception) {
            Log::error('Topic generation failed', [
                'topic' => $topic,
                'language' => $language,
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Something went wrong while generating content.',
            ], 500);
        }
    }

    private function getCacheFilePath(
        string $topic,
        string $language
    ): string {
        $normalizedTopic = mb_strtolower(
            preg_replace('/\s+/', ' ', trim($topic))
        );

        $slug = Str::slug($normalizedTopic);
        $hash = substr(hash('sha256', $normalizedTopic), 0, 10);

        $fileName = sprintf(
            '%s-%s-%s-%s.json',
            $slug ?: 'topic',
            $language,
            self::PROMPT_VERSION,
            $hash
        );

        return storage_path(
            'app/' . self::CACHE_DIRECTORY . '/' . $fileName
        );
    }
}