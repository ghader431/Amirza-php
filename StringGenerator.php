<?php

class StringGenerator
{
    private const CACHE_KEY_DICT = 'amirza_dict_by_length_v2';
    private const CACHE_KEY_SAVED = 'amirza_saved_words_map_v2';
    private const DICT_CACHE_TTL = 3600;
    private const MAX_DICT_LENGTH = 12;

    /**
     * نگاشت ۳۲ حرف اصلی فارسی به بیت‌های ۰ تا ۳۱ برای پیش‌فیلتر سریع بیتی (Bitmask)
     * حرف «آ» روی بیت ۰ (مشترک با «ا») قرار می‌گیرد تا هیچ کلمه‌ای به اشتباه حذف نشود.
     */
    private const LETTER_BITS = [
        'ا' => 0, 'آ' => 0, 'ب' => 1, 'پ' => 2, 'ت' => 3, 'ث' => 4,
        'ج' => 5, 'چ' => 6, 'ح' => 7, 'خ' => 8, 'د' => 9, 'ذ' => 10,
        'ر' => 11, 'ز' => 12, 'ژ' => 13, 'س' => 14, 'ش' => 15, 'ص' => 16,
        'ض' => 17, 'ط' => 18, 'ظ' => 19, 'ع' => 20, 'غ' => 21, 'ف' => 22,
        'ق' => 23, 'ک' => 24, 'گ' => 25, 'ل' => 26, 'م' => 27, 'ن' => 28,
        'و' => 29, 'ه' => 30, 'ی' => 31,
    ];

    private $database;
    private int $cacheTtl = 600;
    private string $encoding = 'UTF-8';
    private ?array $dictByLength = null;

    public function __construct($database = null)
    {
        $this->database = $database;

        if (!extension_loaded('mbstring')) {
            trigger_error('Extension mbstring is not loaded. Unicode support may be limited.', E_USER_WARNING);
        }
    }

    /**
     * یکسان‌سازی نویسه‌های فارسی/عربی و حذف فاصله و نیم‌فاصله
     */
    public static function normalizePersian(string $text, bool $foldAlef = false): string
    {
        $text = preg_replace('/[\s\x{200C}\x{200B}\x{FEFF}]+/u', '', trim($text)) ?? '';
        if ($text === '') {
            return '';
        }

        $search = ['ي', 'ى', 'ك', 'ة', 'أ', 'إ', 'ٱ'];
        $replace = ['ی', 'ی', 'ک', 'ه', 'ا', 'ا', 'ا'];

        if ($foldAlef) {
            $search[] = 'آ';
            $replace[] = 'ا';
        }

        return str_replace($search, $replace, $text);
    }

    /**
     * تقسیم ایمن رشته به آرایه کاراکترها با پشتیبانی از یونیکد
     */
    private function mbStrSplit(string $string, int $length = 1): array
    {
        if ($length < 1 || $string === '') {
            return [];
        }

        if (function_exists('mb_str_split')) {
            return mb_str_split($string, $length, $this->encoding);
        }

        $result = [];
        $strlen = mb_strlen($string, $this->encoding);
        for ($i = 0; $i < $strlen; $i += $length) {
            $result[] = mb_substr($string, $i, $length, $this->encoding);
        }

        return $result;
    }

    /**
     * ساخت بیت‌ماسک حروف برای رد سریع کلمات نامرتبط
     */
    private static function computeMask(array $chars): int
    {
        $mask = 0;
        foreach ($chars as $char) {
            if (isset(self::LETTER_BITS[$char])) {
                $mask |= (1 << self::LETTER_BITS[$char]);
            }
        }
        return $mask;
    }

    /**
     * بررسی اینکه آیا همه حروف کلمه با رعایت تعداد تکرار در ورودی موجود است یا نه
     */
    private function canBuildWord(array $wordChars, array $inputCounts, int $inputMask): bool
    {
        $wordMask = self::computeMask($wordChars);
        if (($wordMask & $inputMask) !== $wordMask) {
            return false;
        }

        $needed = [];
        foreach ($wordChars as $char) {
            if (!isset($inputCounts[$char])) {
                return false;
            }
            $needed[$char] = ($needed[$char] ?? 0) + 1;
            if ($needed[$char] > $inputCounts[$char]) {
                return false;
            }
        }

        return true;
    }

    /**
     * تولید رشته تصادفی بدون سوگیری (Pool Removal) با رعایت دقیق تکرار حروف
     */
    private function generateRandomWord(array $alphabet, int $length): string
    {
        $pool = $alphabet;
        $poolSize = count($pool);
        $take = min($length, $poolSize);

        if ($take <= 0) {
            return '';
        }

        $result = '';
        for ($i = 0; $i < $take; $i++) {
            $idx = random_int(0, $poolSize - 1);
            $result .= $pool[$idx];
            $poolSize--;
            $pool[$idx] = $pool[$poolSize];
        }

        return $result;
    }

    /**
     * مدیریت کش با APCu
     */
    private function cache(string $key, callable $callback, ?int $ttl = null)
    {
        if (!function_exists('apcu_fetch')) {
            return $callback();
        }

        $ttl = $ttl ?? $this->cacheTtl;
        $success = false;
        $cached = apcu_fetch($key, $success);

        if ($success) {
            return $cached;
        }

        $result = $callback();
        apcu_store($key, $result, $ttl);

        return $result;
    }

    /**
     * بارگذاری دیکشنری فارسی دسته‌بندی‌شده بر اساس طول کلمه
     * خروجی: [length => [[word, mask], ...]]
     */
    private function loadDictionaryByLength(): array
    {
        if ($this->dictByLength !== null) {
            return $this->dictByLength;
        }

        $this->dictByLength = $this->cache(self::CACHE_KEY_DICT, function () {
            $file = __DIR__ . '/data/words.txt';
            if (!is_readable($file)) {
                return [];
            }

            $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            $buckets = [];

            foreach ($lines as $rawWord) {
                $word = trim($rawWord);
                if ($word === '') {
                    continue;
                }

                $norm = self::normalizePersian($word, false);
                $chars = $this->mbStrSplit($norm);
                $len = count($chars);
                if ($len === 0) {
                    continue;
                }

                $buckets[$len][] = [$word, self::computeMask($chars)];
            }

            ksort($buckets);
            return $buckets;
        }, self::DICT_CACHE_TTL);

        return $this->dictByLength;
    }

    /**
     * دریافت نگاشت واحد [word => id] از دیتابیس با یک کلید کش مشترک
     */
    public function getSavedWordsMap(): array
    {
        if (!$this->database) {
            return [];
        }

        return $this->cache(self::CACHE_KEY_SAVED, function () {
            $rows = $this->database->select('strings', ['id', 'string']) ?? [];
            $map = [];
            foreach ($rows as $row) {
                if (!isset($row['string'])) {
                    continue;
                }
                $word = self::normalizePersian((string)$row['string'], false);
                if ($word !== '') {
                    $map[$word] = (int)$row['id'];
                }
            }
            return $map;
        }, $this->cacheTtl);
    }

    /**
     * جستجوی قطعی و کامل کلمات بامعنی با بررسی تعداد تکرار حروف
     */
    private function findDictionaryMatches(array $alphabet, int $requestedLength, bool $foldAlef, array $savedMap): array
    {
        $inputCounts = array_count_values($alphabet);
        $inputMask = self::computeMask($alphabet);
        $maxInputLen = count($alphabet);

        if ($requestedLength === 0) {
            $targetLengths = range(2, min($maxInputLen, self::MAX_DICT_LENGTH));
        } else {
            if ($requestedLength > $maxInputLen) {
                return [];
            }
            $targetLengths = [$requestedLength];
        }

        $buckets = $this->loadDictionaryByLength();
        $found = [];

        foreach ($targetLengths as $len) {
            if (!isset($buckets[$len])) {
                continue;
            }

            foreach ($buckets[$len] as $entry) {
                [$word, $wordMask] = $entry;
                if (($wordMask & $inputMask) !== $wordMask) {
                    continue;
                }

                $normWord = self::normalizePersian($word, $foldAlef);
                $wordChars = $this->mbStrSplit($normWord);
                if ($this->canBuildWord($wordChars, $inputCounts, $inputMask)) {
                    $savedKey = self::normalizePersian($word, false);
                    $found[$word] = isset($savedMap[$savedKey]) ? $savedMap[$savedKey] : null;
                }
            }
        }

        // اضافه کردن کلمات ذخیره‌شده توسط کاربر (حتی اگر در دیکشنری عمومی نباشند)
        $targetLengthSet = array_flip($targetLengths);
        foreach ($savedMap as $savedWord => $savedId) {
            if (isset($found[$savedWord])) {
                continue;
            }

            $normSaved = self::normalizePersian($savedWord, $foldAlef);
            $savedChars = $this->mbStrSplit($normSaved);
            if (!isset($targetLengthSet[count($savedChars)])) {
                continue;
            }

            if ($this->canBuildWord($savedChars, $inputCounts, $inputMask)) {
                $found[$savedWord] = $savedId;
            }
        }

        return $found;
    }

    /**
     * تولید تصادفی ترکیب‌ها (وقتی فیلتر «فقط کلمات بامعنی» خاموش است)
     */
    private function findRandomMatches(array $alphabet, int $requestedLength, int $count, array $savedMap): array
    {
        $maxInputLen = count($alphabet);
        $length = $requestedLength === 0 ? $maxInputLen : min($requestedLength, $maxInputLen);
        $count = min(max(1, $count), 5000);
        $maxAttempts = $count * 20;

        $found = [];
        $attempts = 0;

        while (count($found) < $count && $attempts++ < $maxAttempts) {
            $str = $this->generateRandomWord($alphabet, $length);
            if ($str === '' || isset($found[$str])) {
                continue;
            }

            $savedKey = self::normalizePersian($str, false);
            $found[$str] = isset($savedMap[$savedKey]) ? $savedMap[$savedKey] : null;
        }

        return $found;
    }

    /**
     * متد اصلی پردازش درخواست و برگرداندن ساختار JSON
     */
    public function findWords(array $postData): array
    {
        $startedAt = microtime(true);

        $foldAlef = isset($postData['fold-alef']) && (string)$postData['fold-alef'] === '1';
        $onlyWords = isset($postData['only-words']) && (string)$postData['only-words'] === '1';
        $input = self::normalizePersian((string)($postData['string'] ?? ''), $foldAlef);

        if ($input === '') {
            return [
                'ok' => true,
                'words' => [],
                'total' => 0,
                'savedCount' => 0,
                'mode' => $onlyWords ? 'dictionary' : 'random',
                'elapsedMs' => 0.0,
            ];
        }

        $alphabet = $this->mbStrSplit($input);
        $rawLength = isset($postData['length']) ? (int)$postData['length'] : 5;
        $requestedLength = $rawLength <= 0 ? 0 : min($rawLength, 20);
        $count = max(1, (int)($postData['count'] ?? 500));

        $savedMap = $this->getSavedWordsMap();

        if ($onlyWords) {
            $found = $this->findDictionaryMatches($alphabet, $requestedLength, $foldAlef, $savedMap);
        } else {
            $found = $this->findRandomMatches($alphabet, $requestedLength, $count, $savedMap);
        }

        $savedItems = [];
        $unsavedItems = [];

        foreach ($found as $word => $id) {
            $isSaved = $id !== null;
            $item = [
                'str' => (string)$word,
                'saved' => $isSaved,
                'id' => $id,
            ];
            if ($isSaved) {
                $savedItems[] = $item;
            } else {
                $unsavedItems[] = $item;
            }
        }

        $words = array_merge($savedItems, $unsavedItems);
        $elapsedMs = round((microtime(true) - $startedAt) * 1000, 1);

        return [
            'ok' => true,
            'words' => $words,
            'total' => count($words),
            'savedCount' => count($savedItems),
            'mode' => $onlyWords ? 'dictionary' : 'random',
            'elapsedMs' => $elapsedMs,
        ];
    }

    /**
     * ذخیره کلمه جدید در دیتابیس با محاسبه صحیح طول یونیکد و ابطال کش
     */
    public function saveString(string $str): int
    {
        $clean = self::normalizePersian($str, false);
        if ($clean === '' || !$this->database) {
            return 0;
        }

        $existingId = (int)$this->database->get('strings', 'id', ['string' => $clean]);
        if ($existingId > 0) {
            return $existingId;
        }

        $length = mb_strlen($clean, $this->encoding);
        $insertedId = (int)$this->database->insert('strings', [
            'string' => $clean,
            'str_length' => $length,
        ]);

        $this->invalidateSavedCache();
        return $insertedId;
    }

    /**
     * حذف کلمه از دیتابیس و ابطال کش
     */
    public function deleteString(int $id = 0, string $str = ''): bool
    {
        if (!$this->database) {
            return false;
        }

        if ($id > 0) {
            $this->database->delete('strings', ['id' => $id]);
        } else {
            $clean = self::normalizePersian($str, false);
            if ($clean === '') {
                return false;
            }
            $this->database->delete('strings', ['string' => $clean]);
        }

        $this->invalidateSavedCache();
        return true;
    }

    /**
     * ابطال دقیق کش کلمات ذخیره‌شده در APCu
     */
    public function invalidateSavedCache(): void
    {
        if (function_exists('apcu_delete')) {
            apcu_delete(self::CACHE_KEY_SAVED);
        }
    }

    public function setEncoding(string $encoding): self
    {
        $this->encoding = $encoding;
        return $this;
    }

    public function setCacheTtl(int $seconds): self
    {
        $this->cacheTtl = max(0, $seconds);
        return $this;
    }
}
