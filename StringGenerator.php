<?php

class StringGenerator
{
    private $database;
    private int $cacheTtl = 10;
    private string $encoding = 'UTF-8';

    public function __construct($database)
    {
        ini_set("display_errors", "on");
        error_reporting(E_ALL);
        $this->database = $database;

        if (!extension_loaded('mbstring')) {
            trigger_error('Extension mbstring is not loaded. Unicode support may be limited.', E_USER_WARNING);
        }
    }

    /**
     * تقسیم ایمن رشته به آرایه کاراکترها با پشتیبانی از یونیکد
     */
    private function mbStrSplit(string $string, int $length = 1): array
    {
        if ($length < 1) {
            return [];
        }

        // استفاده از mb_str_split اگر موجود باشد (PHP >= 7.4)
        if (function_exists('mb_str_split')) {
            return mb_str_split($string, $length, $this->encoding);
        }

        // فال‌بک برای نسخه‌های قدیمی‌تر PHP
        $result = [];
        $strlen = mb_strlen($string, $this->encoding);

        for ($i = 0; $i < $strlen; $i += $length) {
            $result[] = mb_substr($string, $i, $length, $this->encoding);
        }

        return $result;
    }

    /**
     * تولید رشته تصادفی با رعایت محدودیت تعداد تکرار کاراکترها
     */
    private function generateString(array $alphabet, int $length): string
    {
        if ($length === 0 || empty($alphabet)) {
            return '';
        }

        // شمارش فراوانی هر کاراکتر در الفبا
        $charPool = array_count_values($alphabet);
        $result = '';

        for ($i = 0; $i < $length; $i++) {
            // دریافت کاراکترهای باقی‌مانده
            $available = array_keys(array_filter($charPool, fn($count) => $count > 0));

            if (empty($available)) {
                break;
            }

            // انتخاب تصادفی از کاراکترهای موجود
            $char = $available[array_rand($available)];
            $result .= $char;
            $charPool[$char]--;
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
        $cached = apcu_fetch($key);

        if ($cached !== false) {
            return $cached;
        }

        $result = $callback();
        apcu_store($key, $result, $ttl);

        return $result;
    }

    /**
     * تولید کلید کش یکتا
     */
    private function getCacheKey(array $params): string
    {
        return 'existing_strings' . '_' . md5(serialize($params));
    }

    /**
     * بارگذاری دیکشنری کلمات فارسی (یک کلمه در هر خط) به صورت کلید آرایه
     */
    private function loadDictionary(): array
    {
        return $this->cache('fa_dictionary_words', function () {
            $file = __DIR__ . '/data/words.txt';
            if (!is_readable($file)) {
                return [];
            }
            $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            return array_flip($lines);
        }, 3600);
    }

    /**
     * متد اصلی پردازش درخواست
     */
    public function process(array $postData): string
    {
        // اعتبارسنجی و پاکسازی ورودی
        $input = preg_replace('/\s+/', '', trim($postData['string'] ?? ''));
        if ($input === '') {
            return '';
        }
        
        $alphabet = $this->mbStrSplit($input);

        $count = max(1, (int)($postData['count'] ?? 500));
        $strLength = max(1, (int)($postData['length'] ?? 3));
        $saveMode = isset($postData['save-string']) && $postData['save-string'] == 1;

        // دریافت رشته‌های موجود از کش
        $cacheKey = $this->getCacheKey(['input' => $input, 'chunk' => 1]);
        $existingMap = $this->cache($cacheKey, function () {
            $strings = $this->database->select('strings', 'string') ?? [];
            return array_flip($strings);
        }, $this->cacheTtl);

        $generated = [];
        $saved = [];
        $notSaved = [];

        // اگر ترکیب‌های ممکن کمتر از count باشد، حلقه بی‌نهایت نشود
        $attempts = 0;
        $onlyWords = isset($postData['only-words']) && $postData['only-words'] == 1;
        $dictionary = $onlyWords ? $this->loadDictionary() : [];
        // در حالت «فقط کلمات بامعنی» تعداد تلاش ثابت است (عدد ورودی = تعداد تلاش)
        $maxAttempts = $onlyWords ? $count : $count * 20;

        while (($onlyWords || count($generated) < $count) && $attempts++ < $maxAttempts) {
            $str = $this->generateString($alphabet, $strLength);

            if ($str === '' || isset($generated[$str])) {
                continue;
            }

            if ($onlyWords && !isset($dictionary[$str]) && !isset($existingMap[$str])) {
                continue;
            }

            $generated[$str] = true;
            $isSaved = isset($existingMap[$str]);
            $html = $this->renderString($str, $isSaved, $saveMode);

            if($isSaved) {
                $saved[] = $html;
            }
            else {
                $notSaved[] = $html;
            }
        }

        return $this->buildOutput($generated, $saved, $notSaved);
    }

    /**
     * رندر HTML برای هر رشته
     */
    private function renderString(string $str, bool $isSaved, bool $saveMode): string
    {
        $color = $isSaved ? 'bg-success' : '';
        $icon = '';
        $escapedStr = htmlspecialchars($str, ENT_QUOTES, $this->encoding);

        if ($saveMode) {
            $action = $isSaved ? 'del-string text-danger' : 'save-string text-info';
            $faIcon = $isSaved ? 'fa-trash-o' : 'fa-floppy-o';
            $icon = "<i class='fa {$faIcon} {$action}' data-str='{$escapedStr}' title='" . ($isSaved ? 'حذف از ذخیره‌ها' : 'ذخیره کلمه') . "'></i>";
        }

        return "<div class='chars-div'>
            <div class='chars {$color}'>{$icon}<span class='chars-text'>{$escapedStr}</span></div>
        </div>";
    }

    /**
     * ساخت نهایی خروجی HTML
     */
    private function buildOutput(array $generated, array $saved, array $notSaved): string
    {
        $result = "<div class='chars-meta' data-total='" . count($generated) . "' data-saved='" . count($saved) . "'></div>";

        foreach (array_merge($saved, $notSaved) as $html) {
            $result .= $html;
        }

        return $result;
    }

    /**
     * ذخیره رشته جدید در دیتابیس
     */
    public function saveString(string $str): bool
    {
        $result = $this->database->insert('strings', ['string' => $str]);
        $this->invalidateStringsCache();
        return $result;
    }

    /**
     * حذف رشته از دیتابیس
     */
    public function deleteString(string $str): bool
    {
        $result = $this->database->delete('strings', ['string' => $str]);
        $this->invalidateStringsCache();
        return $result;
    }

    /**
     * پاک‌سازی کش
     */
    private function invalidateStringsCache(): void
    {
        if (!function_exists('apcu_delete')) {
            return;
        }
        apcu_delete('existing_strings_*');
    }

    /**
     * تنظیم encoding (در صورت نیاز)
     */
    public function setEncoding(string $encoding): self
    {
        $this->encoding = $encoding;
        return $this;
    }

    /**
     * تنظیم TTL کش
     */
    public function setCacheTtl(int $seconds): self
    {
        $this->cacheTtl = max(0, $seconds);
        return $this;
    }
}
