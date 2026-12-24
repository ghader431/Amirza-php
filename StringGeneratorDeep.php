<?php

require_once __DIR__ . '/StringGenerator.php';

class StringGeneratorDeep
{
    private const MAX_COUNT = 50000;
    private const MAX_LENGTH = 10;
    private const CACHE_TTL = 60;

    private $database;
    private bool $cacheEnabled = false;

    public function __construct($database = null)
    {
        $this->database = $database;
        $this->cacheEnabled = function_exists('apcu_fetch');
    }

    private function mbStrSplit(string $string): array
    {
        if ($string === '') {
            return [];
        }
        if (function_exists('mb_str_split')) {
            return mb_str_split($string, 1, 'UTF-8');
        }
        $chars = [];
        $len = mb_strlen($string, 'UTF-8');
        for ($i = 0; $i < $len; $i++) {
            $chars[] = mb_substr($string, $i, 1, 'UTF-8');
        }
        return $chars;
    }

    /**
     * دریافت یکباره نگاشت [string => id] برای جلوگیری از کوئری‌های N+1
     */
    private function getSavedMap(): array
    {
        if (!$this->database) {
            return [];
        }

        $generator = new StringGenerator($this->database);
        return $generator->getSavedWordsMap();
    }

    /**
     * تولید عمیق‌تر ترکیب‌ها (با امکان تکرار حروف) و خروجی JSON ساخت‌یافته
     */
    public function generateData(array $post): array
    {
        $startedAt = microtime(true);

        $input = StringGenerator::normalizePersian((string)($post['string'] ?? ''), false);
        if ($input === '') {
            return [
                'ok' => true,
                'words' => [],
                'total' => 0,
                'savedCount' => 0,
                'mode' => 'deep',
                'elapsedMs' => 0.0,
            ];
        }

        $count = min(max(1, (int)($post['count'] ?? 5000)), self::MAX_COUNT);
        $length = min(max(1, (int)($post['length'] ?? 5)), self::MAX_LENGTH);

        $cacheKey = 'amirza_deep_' . md5($input . '|' . $count . '|' . $length);
        $results = false;

        if ($this->cacheEnabled) {
            $hit = false;
            $cached = apcu_fetch($cacheKey, $hit);
            if ($hit && is_array($cached)) {
                $results = $cached;
            }
        }

        if ($results === false) {
            $chars = $this->mbStrSplit($input);
            $charsCount = count($chars);
            $unique = [];

            for ($attempt = 0; $attempt < $count; $attempt++) {
                $word = '';
                for ($i = 0; $i < $length; $i++) {
                    $word .= $chars[random_int(0, $charsCount - 1)];
                }
                $unique[$word] = true;
            }

            $results = array_keys($unique);
            sort($results, SORT_STRING);

            if ($this->cacheEnabled) {
                apcu_store($cacheKey, $results, self::CACHE_TTL);
            }
        }

        $savedMap = $this->getSavedMap();
        $savedItems = [];
        $unsavedItems = [];

        foreach ($results as $word) {
            $norm = StringGenerator::normalizePersian($word, false);
            $isSaved = isset($savedMap[$norm]);
            $item = [
                'str' => $word,
                'saved' => $isSaved,
                'id' => $isSaved ? $savedMap[$norm] : null,
            ];
            if ($isSaved) {
                $savedItems[] = $item;
            } else {
                $unsavedItems[] = $item;
            }
        }

        $words = array_merge($savedItems, $unsavedItems);

        return [
            'ok' => true,
            'words' => $words,
            'total' => count($words),
            'savedCount' => count($savedItems),
            'mode' => 'deep',
            'elapsedMs' => round((microtime(true) - $startedAt) * 1000, 1),
        ];
    }
}
