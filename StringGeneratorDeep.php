<?php
class StringGeneratorDeep {

    private $database;
    private $cacheEnabled = false;

    public function __construct($database = null) {
        ini_set("display_errors", "on");
        error_reporting(E_ALL);

        $this->database = $database;
        $this->cacheEnabled = function_exists('apcu_fetch');
    }

    public function generate($input) {

        $cacheKey = 'string_gen_' . md5($input['string'] . $input['count'] . $input['length'] . ($input['save-string'] ?? 0));

        if ($this->cacheEnabled) {
            $cached = apcu_fetch($cacheKey);
            if ($cached !== false) {
                return $cached;
            }
        }

        $result = $this->process($input);

        // ذخیره در کش
        if ($this->cacheEnabled) {
            apcu_store($cacheKey, $result, 60);
        }

        return $result;
    }

    private function process($post): string
    {
        $string = trim($post['string'] ?? '');
        $string = str_replace(' ', '', $string);

        if ($string === '') {
            return '<div class="alert alert-warning">لطفاً یک متن وارد کنید</div>';
        }

        if (!isset($post['count']) || !isset($post['length'])) {
            return '<div class="alert alert-danger">پارامترهای مورد نیاز ارسال نشده است</div>';
        }

        $count = (int)$post['count'];
        $length = (int)$post['length'];

        // محدودیت تعداد برای جلوگیری از فشار زیاد
        $count = min($count, 50000);
        $length = min($length, 10);

        // تقسیم رشته
        $chars = mb_str_split($string);
        $charsCount = count($chars);

        if ($charsCount === 0) {
            return '<div class="alert alert-warning">کاراکتر معتبری یافت نشد</div>';
        }

        // دریافت رشته‌های ذخیره شده
        $savedStrings = [];
        if ($this->database) {
            $dbResults = $this->database->select('strings', 'string');
            $savedStrings = array_flip($dbResults);
        }

        // تولید رشته‌ها
        $results = [];
        $attempts = 0;
        $minLC = min($length, $charsCount);

       /* while ($count > $attempts) {
            $keys = array_rand($chars, $minLC);
            if (!is_array($keys)) {
                $keys = [$keys];
            }

            $selected = [];
            foreach ($keys as $key) {
                $selected[] = $chars[$key];
            }

            $str = implode('', $selected);

            if (!in_array($str, $results, true)) {
                $results[] = $str;
            }
            $attempts++;
        }*/

        while ($count > $attempts) {
            $selected = [];

            // انتخاب تصادفی حروف با امکان تکرار
            for ($i = 0; $i < $length; $i++) {
                $randomIndex = rand(0, $charsCount - 1);
                $selected[] = $chars[$randomIndex];
            }

            $str = implode('', $selected);
            $results[$str] = true;  // استفاده از کلید برای جلوگیری از تکرار کلمه

            $attempts++;
        }

        $results = array_keys($results);
        asort($results);
        return $this->buildHTML($results, $savedStrings, $post);
    }

    private function buildHTML($results, $savedStrings, $post): string
    {
        $saveMode = isset($post['save-string']) && $post['save-string'] == 1;

        $savedItems = [];
        $unsavedItems = [];

        foreach ($results as $str) {
            $icon = '';
            $exists = isset($savedStrings[$str]);
            if ($saveMode) {
                if ($exists && $this->database) {
                    $id = (int)$this->database->get('strings', 'id', ['string' => $str]);
                    $icon = sprintf(
                        '<i class="fa fa-trash-o del-string text-danger" data-id="%d" data-str="%s"></i>',
                        $id,
                        htmlspecialchars($str, ENT_QUOTES, 'UTF-8')
                    );
                } else {
                    $icon = sprintf(
                        '<i class="fa fa-floppy-o save-string text-info" data-str="%s"></i>',
                        htmlspecialchars($str, ENT_QUOTES, 'UTF-8')
                    );
                }
            }

            $item = sprintf(
                '<div class="chars-div">
                    <div class="chars %s">%s<span class="chars-text">%s</span></div>
                </div>',
                $exists ? 'bg-success' : '',
                $icon,
                htmlspecialchars($str, ENT_QUOTES, 'UTF-8')
            );

            if ($exists) {
                $savedItems[] = $item;
            } else {
                $unsavedItems[] = $item;
            }
        }

        // کارت آمار
        $html = '<div class="chars-meta" data-total="' . count($results) . '" data-saved="' . count($savedItems) . '"></div>';

        // ترکیب نتایج
        $html .= implode('', $savedItems);
        $html .= implode('', $unsavedItems);

        return $html;
    }
}
