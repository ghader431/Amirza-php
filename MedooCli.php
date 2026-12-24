<?php
/*!
 * Medoo database framework
 * http://medoo.in
 * Version 1.1.3
 *
 * Copyright 2016, Angel Lai
 * Released under the MIT license
 */

function fnum2enum($string) {
    $persian = ['٠', '۰', '۱', '١', '۲', '٢', '۳', '٣', '۴', '٤', '۵', '٥', '۶', '٦', '۷', '٧', '۸', '٨', '۹', '٩'];
    $english = ['0', '0', '1', '1', '2', '2', '3', '3', '4', '4', '5', '5', '6', '6', '7', '7', '8', '8', '9', '9'];
    return str_replace($persian, $english, $string);
}

function str_replaces($txt) {
    if (!is_null($txt)) {
        $txt = str_replace(["ي", "ك"], ["ی", "ک"], $txt);
        $txt = str_replace(["\u064a", "\u0643"], ["\u06cc", "\u06a9"], $txt);
    }
    return $txt;
}

class MedooCli
{
    // General
    private string $database_type;
    private string $charset;
    private string $database_name;
    private bool $distinct_mode = false;
    // For MySQL, MariaDB, MSSQL, Sybase, PostgreSQL, Oracle
    private string $server;
    private string $username;
    private string $password;
    // For SQLite
    private string $database_file;
    // For MySQL or MariaDB with unix_socket
    private $socket;
    // Optional
    private string $port;
    private string $prefix = '';
    private array $option = [];
    private array $logs = [];
    public string $query = "";
    private bool $debug_mode = false;
    private PDO $pdo;

    public function __construct(?array $options = null)
    {
        try {
            $commands = [];
            $dsn = '';

            if (is_array($options)) {
                foreach ($options as $option => $value) {
                    $this->$option = $value;
                }
            }
            else {
                return false;
            }

            if (
                isset($this->port) &&
                is_int($this->port * 1)
            ) {
                $port = $this->port;
            }

            $type = strtolower($this->database_type);
            $is_port = isset($port);

            if (isset($options['prefix'])) {
                $this->prefix = $options['prefix'];
            }

            switch ($type) {
                case 'mariadb':
                    $type = 'mysql';

                case 'mysql':
                    if ($this->socket) {
                        $dsn = $type . ':unix_socket=' . $this->socket . ';dbname=' . $this->database_name;
                    }
                    else {
                        $dsn = $type . ':host=' . $this->server . ($is_port ? ';port=' . $port : '') . ';dbname=' . $this->database_name;
                    }

                    // Make MySQL using standard quoted identifier
                    $commands[] = 'SET SQL_MODE=ANSI_QUOTES';
                    break;

                case 'pgsql':
                    $dsn = $type . ':host=' . $this->server . ($is_port ? ';port=' . $port : '') . ';dbname=' . $this->database_name;
                    break;

                case 'sybase':
                    $dsn = 'dblib:host=' . $this->server . ($is_port ? ':' . $port : '') . ';dbname=' . $this->database_name;
                    break;

                case 'oracle':
                    $dbname = $this->server ?
                        '//' . $this->server . ($is_port ? ':' . $port : ':1521') . '/' . $this->database_name :
                        $this->database_name;

                    $dsn = 'oci:dbname=' . $dbname . ($this->charset ? ';charset=' . $this->charset : '');
                    break;

                case 'mssql':
                    $dsn = str_contains(PHP_OS, 'WIN') ?
                        'sqlsrv:server=' . $this->server . ($is_port ? ',' . $port : '') . ';database=' . $this->database_name :
                        'dblib:host=' . $this->server . ($is_port ? ':' . $port : '') . ';dbname=' . $this->database_name;

                    // Keep MSSQL QUOTED_IDENTIFIER is ON for standard quoting
                    $commands[] = 'SET QUOTED_IDENTIFIER ON';
                    break;

                case 'sqlite':
                    $dsn = $type . ':' . $this->database_file;
                    $this->username = null;
                    $this->password = null;
                    break;
            }

            if (
                in_array($type, ['mariadb', 'mysql', 'pgsql', 'sybase', 'mssql']) &&
                $this->charset
            ) {
                $commands[] = "SET NAMES '" . $this->charset . "'";
            }

            $this->pdo = new PDO(
                $dsn,
                $this->username,
                $this->password,
                $this->option
            );

            foreach ($commands as $value) {
                $this->pdo->exec($value);
            }
        }
        catch (PDOException $e) {
            throw new Exception($e->getMessage());
        }
    }

    /************************** Custom Functions *********************
     * @param $text
     * @return string
     */
    public function persian_letters($text)
    {
        $text = self::xss_clean($text);
        $from = $to = [];
        $from[] = [
            '؆', '؇', '؈', '؉', '؊', '؍', '؎', 'ؐ', 'ؑ', 'ؒ', 'ؓ', 'ؔ', 'ؕ',
            'ؖ', 'ؘ', 'ؙ', 'ؚ', '؞', 'ٖ', 'ٗ', '٘', 'ٙ', 'ٚ', 'ٛ', 'ٜ', 'ٝ', 'ٞ', 'ٟ', '٪',
            '٬', '٭', 'ہ', 'ۂ', 'ۃ', '۔', 'ۖ', 'ۗ', 'ۘ', 'ۙ', 'ۚ', 'ۛ', 'ۜ', '۞', '۟', '۠',
            'ۡ', 'ۢ', 'ۣ', 'ۤ', 'ۥ', 'ۦ', 'ۧ', 'ۨ', '۩', '۪', '۫', '۬', 'ۭ', 'ۮ', 'ۯ', 'ﮧ',
            '﮲', '﮳', '﮴', '﮵', '﮶', '﮷', '﮸', '﮹', '﮺', '﮻', '﮼', '﮽', '﮾', '﮿', '﯀', '﯁', 'ﱞ',
            'ﱟ', 'ﱠ', 'ﱡ', 'ﱢ', 'ﱣ', 'ﹰ', 'ﹱ', 'ﹲ', 'ﹳ', 'ﹴ', 'ﹶ', 'ﹷ', 'ﹸ', 'ﹹ', 'ﹺ', 'ﹻ', 'ﹼ', 'ﹽ',
            'ﹾ', 'ﹿ',
        ];
        $to[] = '';
        $from[] = [
            'أ', 'إ', 'ٱ', 'ٲ', 'ٳ', 'ٵ', 'ݳ', 'ݴ', 'ﭐ', 'ﭑ', 'ﺃ', 'ﺄ', 'ﺇ', 'ﺈ',
            'ﺍ', 'ﺎ', '𞺀', 'ﴼ', 'ﴽ', '𞸀',
        ];
        $to[] = 'ا';
        $from[] = [
            'ٮ', 'ݕ', 'ݖ', 'ﭒ', 'ﭓ', 'ﭔ', 'ﭕ', 'ﺏ', 'ﺐ', 'ﺑ', 'ﺒ', '𞸁', '𞸜',
            '𞸡', '𞹡', '𞹼', '𞺁', '𞺡',
        ];
        $to[] = 'ب';
        $from[] = ['ڀ', 'ݐ', 'ݔ', 'ﭖ', 'ﭗ', 'ﭘ', 'ﭙ', 'ﭚ', 'ﭛ', 'ﭜ', 'ﭝ'];
        $to[] = 'پ';
        $from[] = [
            'ٹ', 'ٺ', 'ٻ', 'ټ', 'ݓ', 'ﭞ', 'ﭟ', 'ﭠ', 'ﭡ', 'ﭢ', 'ﭣ', 'ﭤ', 'ﭥ',
            'ﭦ', 'ﭧ', 'ﭨ', 'ﭩ', 'ﺕ', 'ﺖ', 'ﺗ', 'ﺘ', '𞸕', '𞸵', '𞹵', '𞺕', '𞺵',
        ];
        $to[] = 'ت';
        $from[] = ['ٽ', 'ٿ', 'ݑ', 'ﺙ', 'ﺚ', 'ﺛ', 'ﺜ', '𞸖', '𞸶', '𞹶', '𞺖', '𞺶'];
        $to[] = 'ث';
        $from[] = [
            'ڃ', 'ڄ', 'ﭲ', 'ﭳ', 'ﭴ', 'ﭵ', 'ﭶ', 'ﭷ', 'ﭸ', 'ﭹ', 'ﺝ', 'ﺞ', 'ﺟ',
            'ﺠ', '𞸂', '𞸢', '𞹂', '𞹢', '𞺂', '𞺢',
        ];
        $to[] = 'ج';
        $from[] = [
            'ڇ', 'ڿ', 'ݘ', 'ﭺ', 'ﭻ', 'ﭼ', 'ﭽ', 'ﭾ', 'ﭿ', 'ﮀ', 'ﮁ',
            '𞸃', '𞺃',
        ];
        $to[] = 'چ';
        $from[] = [
            'ځ', 'ݮ', 'ݯ', 'ݲ', 'ݼ', 'ﺡ', 'ﺢ', 'ﺣ', 'ﺤ', '𞸇', '𞸧', '𞹇', '𞹧',
            '𞺇', '𞺧',
        ];
        $to[] = 'ح';
        $from[] = ['ڂ', 'څ', 'ݗ', 'ﺥ', 'ﺦ', 'ﺧ', 'ﺨ', '𞸗', '𞸷', '𞹗', '𞹷', '𞺗', '𞺷'];
        $to[] = 'خ';
        $from[] = [
            'ڈ', 'ډ', 'ڊ', 'ڌ', 'ڍ', 'ڎ', 'ڏ', 'ڐ', 'ݙ', 'ݚ', 'ﺩ', 'ﺪ', '𞺣', 'ﮂ',
            'ﮃ', 'ﮈ', 'ﮉ',
        ];
        $to[] = 'د';
        $from[] = ['ﱛ', 'ﱝ', 'ﺫ', 'ﺬ', '𞸘', '𞺘', '𞺸', 'ﮄ', 'ﮅ', 'ﮆ', 'ﮇ'];
        $to[] = 'ذ';
        $from[] = [
            '٫', 'ڑ', 'ڒ', 'ړ', 'ڔ', 'ڕ', 'ږ', 'ݛ', 'ݬ', 'ﮌ', 'ﮍ', 'ﱜ', 'ﺭ', 'ﺮ',
            '𞸓', '𞺓', '𞺳',
        ];
        $to[] = 'ر';
        $from[] = ['ڗ', 'ڙ', 'ݫ', 'ݱ', 'ﺯ', 'ﺰ', '𞸆', '𞺆', '𞺦'];
        $to[] = 'ز';
        $from[] = ['ﮊ', 'ﮋ', 'ژ'];
        $to[] = 'ژ';
        $from[] = ['ښ', 'ݽ', 'ݾ', 'ﺱ', 'ﺲ', 'ﺳ', 'ﺴ', '𞸎', '𞸮', '𞹎', '𞹮', '𞺎', '𞺮'];
        $to[] = 'س';
        $from[] = [
            'ڛ', 'ۺ', 'ݜ', 'ݭ', 'ݰ', 'ﺵ', 'ﺶ', 'ﺷ', 'ﺸ', '𞸔', '𞸴', '𞹔', '𞹴',
            '𞺔', '𞺴',
        ];
        $to[] = 'ش';
        $from[] = ['ڝ', 'ﺹ', 'ﺺ', 'ﺻ', 'ﺼ', '𞸑', '𞹑', '𞸱', '𞹱', '𞺑', '𞺱'];
        $to[] = 'ص';
        $from[] = ['ڞ', 'ۻ', 'ﺽ', 'ﺾ', 'ﺿ', 'ﻀ', '𞸙', '𞸹', '𞹙', '𞹹', '𞺙', '𞺹'];
        $to[] = 'ض';
        $from[] = ['ﻁ', 'ﻂ', 'ﻃ', 'ﻄ', '𞸈', '𞹨', '𞺈', '𞺨'];
        $to[] = 'ط';
        $from[] = ['ڟ', 'ﻅ', 'ﻆ', 'ﻇ', 'ﻈ', '𞸚', '𞹺', '𞺚', '𞺺'];
        $to[] = 'ظ';
        $from[] = ['؏', 'ڠ', 'ﻉ', 'ﻊ', 'ﻋ', 'ﻌ', '𞸏', '𞸯', '𞹏', '𞹯', '𞺏', '𞺯'];
        $to[] = 'ع';
        $from[] = [
            'ۼ', 'ݝ', 'ݞ', 'ݟ', 'ﻍ', 'ﻎ', 'ﻏ', 'ﻐ', '𞸛', '𞸻', '𞹛', '𞹻', '𞺛',
            '𞺻',
        ];
        $to[] = 'غ';
        $from[] = [
            '؋', 'ڡ', 'ڢ', 'ڣ', 'ڤ', 'ڥ', 'ڦ', 'ݠ', 'ݡ', 'ﭪ', 'ﭫ', 'ﭬ', 'ﭭ',
            'ﭮ', 'ﭯ', 'ﭰ', 'ﭱ', 'ﻑ', 'ﻒ', 'ﻓ', 'ﻔ', '𞸐', '𞸞', '𞸰', '𞹰', '𞹾', '𞺐', '𞺰',
        ];
        $to[] = 'ف';
        $from[] = [
            'ٯ', 'ڧ', 'ڨ', 'ﻕ', 'ﻖ', 'ﻗ', 'ﻘ', '𞸒', '𞸟', '𞸲', '𞹒', '𞹟', '𞹲',
            '𞺒', '𞺲', '؈',
        ];
        $to[] = 'ق';
        $from[] = [
            'ػ', 'ؼ', 'ك', 'ڪ', 'ګ', 'ڬ', 'ڭ', 'ڮ', 'ݢ', 'ݣ', 'ݤ', 'ݿ', 'ﮎ',
            'ﮏ', 'ﮐ', 'ﮑ', 'ﯓ', 'ﯔ', 'ﯕ', 'ﯖ', 'ﻙ', 'ﻚ', 'ﻛ', 'ﻜ', '𞸊', '𞸪', '𞹪',
        ];
        $to[] = 'ک';
        $from[] = [
            'ڰ', 'ڱ', 'ڲ', 'ڳ', 'ڴ', 'ﮒ', 'ﮓ', 'ﮔ', 'ﮕ', 'ﮖ', 'ﮗ', 'ﮘ', 'ﮙ', 'ﮚ',
            'ﮛ', 'ﮜ', 'ﮝ',
        ];
        $to[] = 'گ';
        $from[] = [
            'ڵ', 'ڶ', 'ڷ', 'ڸ', 'ݪ', 'ﻝ', 'ﻞ', 'ﻟ', 'ﻠ', '𞸋', '𞸫', '𞹋', '𞺋',
            '𞺫',
        ];
        $to[] = 'ل';
        $from[] = ['۾', 'ݥ', 'ݦ', 'ﻡ', 'ﻢ', 'ﻣ', 'ﻤ', '𞸌', '𞸬', '𞹬', '𞺌', '𞺬'];
        $to[] = 'م';
        $from[] = [
            'ڹ', 'ں', 'ڻ', 'ڼ', 'ڽ', 'ݧ', 'ݨ', 'ݩ', 'ﮞ', 'ﮟ', 'ﮠ', 'ﮡ', 'ﻥ', 'ﻦ',
            'ﻧ', 'ﻨ', '𞸍', '𞸝', '𞸭', '𞹍', '𞹝', '𞹭', '𞺍', '𞺭',
        ];
        $to[] = 'ن';
        $from[] = [
            'ؤ', 'ٶ', 'ٷ', 'ۄ', 'ۅ', 'ۆ', 'ۇ', 'ۈ', 'ۉ', 'ۊ', 'ۋ', 'ۏ', 'ݸ', 'ݹ',
            'ﯗ', 'ﯘ', 'ﯙ', 'ﯚ', 'ﯛ', 'ﯜ', 'ﯝ', 'ﯞ', 'ﯟ', 'ﯠ', 'ﯡ', 'ﯢ', 'ﯣ', 'ﺅ', 'ﺆ', 'ﻭ', 'ﻮ',
            '𞸅', '𞺅', '𞺥',
        ];
        $to[] = 'و';
        $from[] = [
            'ة', 'ھ', 'ۀ', 'ە', 'ۿ', 'ﮤ', 'ﮥ', 'ﮦ', 'ﮩ', 'ﮨ', 'ﮪ', 'ﮫ', 'ﮬ', 'ﮭ',
            'ﺓ', 'ﺔ', 'ﻩ', 'ﻪ', 'ﻫ', 'ﻬ', '𞸤', '𞹤', '𞺄',
        ];
        $to[] = 'ه';
        $from[] = [
            'ؠ', 'ؽ', 'ؾ', 'ؿ', 'ى', 'ي', 'ٸ', 'ۍ', 'ێ', 'ې', 'ۑ', 'ے', 'ۓ',
            'ݵ', 'ݶ', 'ݷ', 'ݺ', 'ݻ', 'ﮢ', 'ﮣ', 'ﮮ', 'ﮯ', 'ﮰ', 'ﮱ', 'ﯤ', 'ﯥ', 'ﯦ', 'ﯧ', 'ﯨ',
            'ﯩ', 'ﯼ', 'ﯽ', 'ﯾ', 'ﯿ', 'ﻯ', 'ﻰ', 'ﻱ', 'ﻲ', 'ﻳ', 'ﻴ', '𞸉', '𞸩',
            '𞹉', '𞹩', '𞺉', '𞺩',
        ];
        $to[] = 'ی';
        $from[] = ['ٴ', '۽', 'ﺀ'];
        $to[] = 'ء';
        $from[] = ['ﻵ', 'ﻶ', 'ﻷ', 'ﻸ', 'ﻹ', 'ﻺ', 'ﻻ', 'ﻼ'];
        $to[] = 'لا';
        $from[] = [
            'ﷲ', '﷼', 'ﷳ', 'ﷴ', 'ﷵ', 'ﷶ', 'ﷷ', 'ﷸ',
            'ﷹ', 'ﷺ', 'ﷻ',
        ];
        $to[] = [
            'الله', 'ریال', 'اکبر', 'محمد', 'صلعم', 'رسول', 'علیه', 'وسلم',
            'صلی', 'صلی الله علیه وسلم', 'جل جلاله',
        ];
        for ($i = 0; $i < count($from); $i++) {
            $text = str_replace($from[$i], $to[$i], $text);
        }

        //preg_match('/([!\w\s{*}]+)/ui',$text,$matches);
        return (string)$text;
    }

    /**********************************************************************
     * @param $str
     * @return string|string[]|null
     */
    private function strip_single_tag($str)
    {
        $DT = ["p", "i", "a", "img", "style", "div", "strong", "script", "meta", "link", "table", "tr", "td", "th", "head", "body", "html", "ul", "li", "span", "input", "select", "textarea", "label", "form", "option", "button", "h1", "h2", "h3", "h4", "h5", "h6"];
        $newValue = $str;
        foreach ($DT as $d) {
            $newValue = preg_replace('/<' . trim($d) . '[^>]*>/i', '', $newValue);
        }
        return $newValue;
    }

    /************************** Core Functions ************************/

    public function distinct()
    {
        $this->distinct_mode = true;
        return $this;
    }

    public function query($query, $type = 'normal')
    {
        if ($this->debug_mode && $type == 'normal') {
            echo str_replace(['"', ",", "  "], ["", ", ", " "], $query) . '; ';
            $this->debug_mode = false;
            return false;
        }

        $this->logs[] = $query;
        $this->query = self::persian_letters($query);

        $result = $this->pdo->query($query);
        self::error();
        return $result;
    }

    public function exec($query, $type = 'normal')
    {
        if ($this->debug_mode && $type == 'normal') {
            echo str_replace(['"', ",", "  "], ["", ", ", " "], $query) . '; ';
            $this->debug_mode = false;
            return false;
        }

        $this->logs[] = $query;
        return $this->pdo->exec($query);
    }

    function xss_clean($data)
    {
        // Fix &entity\n;
        $data = str_replace(['&amp;', '&lt;', '&gt;'], ['&amp;amp;', '&amp;lt;', '&amp;gt;'], $data);
        $data = preg_replace('/(&#*\w+)[\x00-\x20]+;/u', '$1;', $data);
        $data = preg_replace('/(&#x*[0-9A-F]+);*/iu', '$1;', $data);
        $data = html_entity_decode($data, ENT_COMPAT, 'UTF-8');

        // Remove any attribute starting with "on" or xmlns
        $data = preg_replace('#(<[^>]+?[\x00-\x20"\'])(?:on|xmlns)[^>]*+>#iu', '$1>', $data);

        // Remove javascript: and vbscript: protocols
        $data = preg_replace('#([a-z]*)[\x00-\x20]*=[\x00-\x20]*([`\'"]*)[\x00-\x20]*j[\x00-\x20]*a[\x00-\x20]*v[\x00-\x20]*a[\x00-\x20]*s[\x00-\x20]*c[\x00-\x20]*r[\x00-\x20]*i[\x00-\x20]*p[\x00-\x20]*t[\x00-\x20]*:#iu', '$1=$2nojavascript...', $data);
        $data = preg_replace('#([a-z]*)[\x00-\x20]*=([\'"]*)[\x00-\x20]*v[\x00-\x20]*b[\x00-\x20]*s[\x00-\x20]*c[\x00-\x20]*r[\x00-\x20]*i[\x00-\x20]*p[\x00-\x20]*t[\x00-\x20]*:#iu', '$1=$2novbscript...', $data);
        $data = preg_replace('#([a-z]*)[\x00-\x20]*=([\'"]*)[\x00-\x20]*-moz-binding[\x00-\x20]*:#u', '$1=$2nomozbinding...', $data);

        // Only works in IE: <span style="width: expression(alert('Ping!'));"></span>
        $data = preg_replace('#(<[^>]+?)style[\x00-\x20]*=[\x00-\x20]*[`\'"]*.*?expression[\x00-\x20]*\([^>]*+>#i', '$1>', $data);
        $data = preg_replace('#(<[^>]+?)style[\x00-\x20]*=[\x00-\x20]*[`\'"]*.*?behaviour[\x00-\x20]*\([^>]*+>#i', '$1>', $data);
        $data = preg_replace('#(<[^>]+?)style[\x00-\x20]*=[\x00-\x20]*[`\'"]*.*?s[\x00-\x20]*c[\x00-\x20]*r[\x00-\x20]*i[\x00-\x20]*p[\x00-\x20]*t[\x00-\x20]*:*[^>]*+>#iu', '$1>', $data);

        // Remove namespaced elements (we do not need them)
        $data = preg_replace('#</*\w+:\w[^>]*+>#i', '', $data);

        do {
            // Remove really unwanted tags
            $old_data = $data;
            $data = preg_replace('#</*(?:applet|b(?:ase|gsound|link)|embed|frame(?:set)?|i(?:frame|layer)|l(?:ayer|ink)|meta|object|s(?:cript|tyle)|title|xml)[^>]*+>#i', '', $data);
        } while ($old_data !== $data);

        // we are done...
        return $data;
    }

    public function quote($string)
    {
        return $this->persian_letters($this->pdo->quote($string));
    }

    protected function table_quote($table)
    {
        return '"' . $this->prefix . $table . '"';
    }

    protected function column_quote($string)
    {
        preg_match('/(\(JSON\)\s*|^#)?([a-zA-Z0-9_]*)\.([a-zA-Z0-9_]*)/', $string, $column_match);

        if (isset($column_match[2], $column_match[3])) {
            return '"' . $this->prefix . $column_match[2] . '"."' . $column_match[3] . '"';
        }
        return '"' . $string . '"';
    }

    protected function column_push(&$columns)
    {
        if ($columns == '*') {
            return $columns;
        }

        if (is_string($columns)) {
            $columns = [$columns];
        }
        $stack = [];

        foreach ($columns as $key => $value) {
            if (is_array($value)) {
                $stack[] = $this->column_push($value);
            }
            else {
                preg_match('/([a-zA-Z0-9_\-\.]*)\s*\(([a-zA-Z0-9_\-]*)\)/i', $value, $match);

                if (isset($match[1], $match[2])) {
                    $stack[] = $this->column_quote($match[1]) . ' AS ' . $this->column_quote($match[2]);
                    $columns[$key] = $match[2];
                }
                else {
                    $stack[] = $this->column_quote($value);
                }
            }
        }
        return implode(',', $stack);
    }

    protected function array_quote($array)
    {
        $temp = [];
        foreach ($array as $value) {
            $temp[] = is_int($value) ? $value : $this->pdo->quote($value);
        }
        return implode(',', $temp);
    }

    protected function inner_conjunct($data, $conjunctor, $outer_conjunctor)
    {
        $haystack = [];
        foreach ($data as $value) {
            $haystack[] = '(' . $this->data_implode($value, $conjunctor) . ')';
        }
        return implode($outer_conjunctor . ' ', $haystack);
    }

    protected function fn_quote($column, $string)
    {
        return (strpos($column, '#') === 0 && preg_match('/^[A-Z0-9\_]*\([^)]*\)$/', $string)) ? $string : $this->quote($string);
    }

    protected function data_implode($data, $conjunctor, $outer_conjunctor = null)
    {
        $wheres = [];

        foreach ($data as $key => $value) {
            $type = gettype($value);

            if (
                preg_match("/^(AND|OR)(\s+#.*)?$/i", $key, $relation_match) &&
                $type == 'array'
            ) {
                $wheres[] = 0 !== count(array_diff_key($value, array_keys(array_keys($value)))) ?
                    '(' . $this->data_implode($value, ' ' . $relation_match[1]) . ')' :
                    '(' . $this->inner_conjunct($value, ' ' . $relation_match[1], $conjunctor) . ')';
            }
            else {
                preg_match('/(#?)([\w\.\-]+)(\[(\>|\>\=|\<|\<\=|\!|\<\>|\>\<|\!?~)\])?/i', $key, $match);
                $column = $this->column_quote(@$match[2]);

                if (isset($match[4])) {
                    $operator = $match[4];

                    if ($operator == '!') {
                        switch ($type) {
                            case 'NULL':
                                $wheres[] = $column . ' IS NOT NULL';
                                break;

                            case 'array':
                                $wheres[] = $column . ' NOT IN (' . $this->array_quote($value) . ')';
                                break;

                            case 'integer':
                            case 'double':
                                $wheres[] = $column . ' != ' . $value;
                                break;

                            case 'boolean':
                                $wheres[] = $column . ' != ' . ($value ? '1' : '0');
                                break;

                            case 'string':
                                $wheres[] = $column . ' != ' . $this->fn_quote($key, $value);
                                break;
                        }
                    }

                    if ($operator == '<>' || $operator == '><') {
                        if ($type == 'array') {
                            if ($operator == '><') {
                                $column .= ' NOT';
                            }

                            if (is_numeric($value[0]) && is_numeric($value[1])) {
                                $wheres[] = '(' . $column . ' BETWEEN ' . $value[0] . ' AND ' . $value[1] . ')';
                            }
                            else {
                                $wheres[] = '(' . $column . ' BETWEEN ' . $this->quote($value[0]) . ' AND ' . $this->quote($value[1]) . ')';
                            }
                        }
                    }

                    if ($operator == '~' || $operator == '!~') {
                        if ($type != 'array') {
                            $value = [$value];
                        }

                        $like_clauses = [];
                        foreach ($value as $item) {
                            $item = strval($item);
                            $item = str_replace("_", "\_", $item);
                            if (preg_match('/^(?!(%|\[|_])).+(?<!(%|\]|_))$/', $item)) {
                                $item = '%' . $item . '%';
                            }

                            $like_clauses[] = str_replace('\\_', '_', $column . ($operator === '!~' ? ' NOT' : '') . ' LIKE ' . $this->fn_quote($key, $item));
                        }
                        $piece = implode(' OR ', $like_clauses);
                        $wheres[] = $piece;
                    }

                    if (in_array($operator, ['>', '>=', '<', '<='])) {
                        $condition = $column . ' ' . $operator . ' ';

                        if (is_numeric($value)) {
                            $condition .= $value;
                        }
                        elseif (strpos($key, '#') === 0) {
                            $condition .= $this->fn_quote($key, $value);
                        }
                        else {
                            $condition .= $this->quote($value);
                        }

                        $wheres[] = $condition;
                    }
                }
                else {
                    switch ($type) {
                        case 'NULL':
                            $wheres[] = $column . ' IS NULL';
                            break;

                        case 'array':
                            $wheres[] = $column . ' IN (' . $this->array_quote($value) . ')';
                            break;

                        case 'integer':
                        case 'double':
                            $wheres[] = $column . ' = ' . $value;
                            break;

                        case 'boolean':
                            $wheres[] = $column . ' = ' . ($value ? '1' : '0');
                            break;

                        case 'string':
                            $wheres[] = $column . ' = ' . $this->fn_quote($key, $value);
                            break;
                    }
                }
            }
        }

        return implode($conjunctor . ' ', $wheres);
    }

    protected function where_clause($where)
    {
        $where_clause = '';

        if (is_array($where)) {
            $where_keys = array_keys($where);
            //for($i=0;$i<count($where_keys);$i++){$where_keys[$i] = strtoupper($where_keys[$i]);}
            $where_AND = preg_grep("/^AND\s*#?$/i", $where_keys);
            $where_OR = preg_grep("/^OR\s*#?$/i", $where_keys);

            $single_condition = array_diff_key(
                $where, array_flip(
                ['AND', 'OR', 'GROUP', 'ORDER', 'HAVING', 'LIMIT', 'LIKE', 'MATCH']
            )
            );

            if ($single_condition != []) {
                $condition = $this->data_implode($single_condition, '');

                if ($condition != '') {
                    $where_clause = ' WHERE ' . $condition;
                }
            }

            if (!empty($where_AND)) {
                $value = array_values($where_AND);
                $where_clause = ' WHERE ' . $this->data_implode($where[$value[0]], ' AND');
            }

            if (!empty($where_OR)) {
                $value = array_values($where_OR);
                $where_clause = ' WHERE ' . $this->data_implode($where[$value[0]], ' OR');
            }

            if (isset($where['MATCH'])) {
                $MATCH = $where['MATCH'];

                if (is_array($MATCH) && isset($MATCH['columns'], $MATCH['keyword'])) {
                    $where_clause .= ($where_clause != '' ? ' AND ' : ' WHERE ') . ' MATCH ("' . str_replace('.', '"."', implode('", "', $MATCH['columns'])) . '") AGAINST (' . $this->quote($MATCH['keyword']) . ')';
                }
            }

            if (isset($where['GROUP'])) {
                $where_clause .= ' GROUP BY ' . $this->column_quote($where['GROUP']);

                if (isset($where['HAVING'])) {
                    $where_clause .= ' HAVING ' . $this->data_implode($where['HAVING'], ' AND');
                }
            }

            if (isset($where['ORDER'])) {
                $ORDER = $where['ORDER'];

                if (is_array($ORDER)) {
                    $stack = [];

                    foreach ($ORDER as $column => $value) {
                        if (is_array($value)) {
                            $stack[] = 'FIELD(' . $this->column_quote($column) . ', ' . $this->array_quote($value) . ')';
                        }
                        elseif ($value === 'ASC' || $value === 'DESC') {
                            $stack[] = $this->column_quote($column) . ' ' . $value;
                        }
                        elseif (is_int($column)) {
                            $stack[] = $this->column_quote($value);
                        }
                    }

                    $where_clause .= ' ORDER BY ' . implode(',', $stack);
                }
                else {
                    $where_clause .= ' ORDER BY ' . $this->column_quote($ORDER);
                }
            }

            if (isset($where['LIMIT'])) {
                $LIMIT = $where['LIMIT'];

                if (is_numeric($LIMIT)) {
                    $where_clause .= ' LIMIT ' . $LIMIT;
                }

                if (
                    is_array($LIMIT) &&
                    is_numeric($LIMIT[0]) &&
                    is_numeric($LIMIT[1])
                ) {
                    if ($this->database_type === 'pgsql') {
                        $where_clause .= ' OFFSET ' . $LIMIT[0] . ' LIMIT ' . $LIMIT[1];
                    }
                    else {
                        $where_clause .= ' LIMIT ' . $LIMIT[0] . ',' . $LIMIT[1];
                    }
                }
            }
        }
        else {
            if ($where != null) {
                $where_clause .= ' ' . $where;
            }
        }

        return $where_clause;
    }

    protected function select_context($table, $join, &$columns = null, $where = null, $column_fn = null)
    {
        preg_match('/([a-zA-Z0-9_\-]*)\s*\(([a-zA-Z0-9_\-]*)\)/i', $table, $table_match);

        if (isset($table_match[1], $table_match[2])) {
            $table = $this->table_quote($table_match[1]);
            $table_query = $this->table_quote($table_match[1]) . ' AS ' . $this->table_quote($table_match[2]);
        }
        else {
            $table = $this->table_quote($table);
            $table_query = $table;
        }

        $join_key = is_array($join) ? array_keys($join) : null;

        if (
            isset($join_key[0]) &&
            strpos($join_key[0], '[') === 0
        ) {
            $table_join = [];

            $join_array = [
                '>'  => 'LEFT',
                '<'  => 'RIGHT',
                '<>' => 'FULL',
                '><' => 'INNER',
            ];

            foreach ($join as $sub_table => $relation) {
                preg_match('/(\[(\<|\>|\>\<|\<\>)\])?([a-zA-Z0-9_\-]*)\s?(\(([a-zA-Z0-9_\-]*)\))?/', $sub_table, $match);

                if ($match[2] != '' && $match[3] != '') {
                    if (is_string($relation)) {
                        $relation = 'USING ("' . $relation . '")';
                    }

                    if (is_array($relation)) {
                        // For ['column1', 'column2']
                        if (isset($relation[0])) {
                            $relation = 'USING ("' . implode('", "', $relation) . '")';
                        }
                        else {
                            $joins = [];

                            foreach ($relation as $key => $value) {
                                $joins[] = (
                                    strpos($key, '.') > 0 ?
                                        // For ['tableB.column' => 'column']
                                        $this->column_quote($key) :

                                        // For ['column1' => 'column2']
                                        $table . '."' . $key . '"'
                                    ) .
                                    ' = ' .
                                    $this->table_quote(isset($match[5]) ? $match[5] : $match[3]) . '."' . $value . '"';
                            }

                            $relation = 'ON ' . implode(' AND ', $joins);
                        }
                    }

                    $table_name = $this->table_quote($match[3]) . ' ';

                    if (isset($match[5])) {
                        $table_name .= 'AS ' . $this->table_quote($match[5]) . ' ';
                    }

                    $table_join[] = $join_array[$match[2]] . ' JOIN ' . $table_name . $relation;
                }
            }

            $table_query .= ' ' . implode(' ', $table_join);
        }
        else {
            if (is_null($columns)) {
                if (is_null($where)) {
                    if (is_array($join) && isset($column_fn)) {
                        $where = $join;
                        $columns = null;
                    }
                    else {
                        $where = null;
                        $columns = $join;
                    }
                }
                else {
                    $where = $join;
                    $columns = null;
                }
            }
            else {
                $where = $columns;
                $columns = $join;
            }
        }

        if (isset($column_fn)) {
            if ($column_fn == 1) {
                $column = '1';

                if (is_null($where)) {
                    $where = $columns;
                }
            }
            else {
                if (empty($columns)) {
                    $columns = '*';
                    $where = $join;
                }
                if ($this->distinct_mode) {
                    $this->distinct_mode = false;
                    $column = $column_fn . '(DISTINCT ' . $this->column_push($columns) . ')';
                }
                else {
                    $column = $column_fn . '(' . $this->column_push($columns) . ')';
                }
            }
        }
        else {
            $column = $this->column_push($columns);
        }
        if ($this->distinct_mode) {
            $distinct = 'DISTINCT ';
            $this->distinct_mode = false;
        }
        else {
            $distinct = '';
        }

        //return 'SELECT ' . $column . ' FROM ' . $table_query . $this->where_clause($where);
        return 'SELECT ' . $distinct . $column . ' FROM ' . $table_query . $this->where_clause($where);
    }

    protected function data_map($index, $key, $value, $data, &$stack)
    {
        if (is_array($value)) {
            $sub_stack = [];

            foreach ($value as $sub_key => $sub_value) {
                if (is_array($sub_value)) {
                    $current_stack = $stack[$index][$key];
                    $this->data_map(false, $sub_key, $sub_value, $data, $current_stack);
                    $stack[$index][$key][$sub_key] = $current_stack[0][$sub_key];
                }
                else {
                    $this->data_map(false, preg_replace('/^[\w]*\./i', "", $sub_value), $sub_key, $data, $sub_stack);
                    $stack[$index][$key] = $sub_stack;
                }
            }
        }
        else {
            if ($index !== false) {
                $stack[$index][$value] = $data[$value];
            }
            else {
                if (preg_match('/[a-zA-Z0-9_\-\.]*\s*\(([a-zA-Z0-9_\-]*)\)/i', $key, $key_match)) {
                    $key = $key_match[1];
                }

                $stack[$key] = $data[$key];
            }
        }
    }

    public function select($table, $join, $columns = null, $where = null, $subQuery = null)
    {
        $column = $where == null ? $join : $columns;
        $is_single_column = (is_string($column) && $column !== '*');
        $sql = $this->select_context($table, $join, $columns, $where);
        if (!is_null($subQuery)) {
            $sql = str_replace('WHERE', "WHERE $subQuery AND", $sql);
        }
        $query = $this->query($sql);
        $stack = [];
        $index = 0;

        if (!$query) {
            return false;
        }

        if ($columns === '*') {
            return $query->fetchAll(PDO::FETCH_ASSOC);
        }

        if ($is_single_column) {
            return $query->fetchAll(PDO::FETCH_COLUMN);
        }

        while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
            foreach ($columns as $key => $value) {
                if (is_array($value)) {
                    $this->data_map($index, $key, $value, $row, $stack);
                }
                else {
                    $this->data_map($index, $key, preg_replace('/^[\w]*\./i', "", $value), $row, $stack);
                }
            }
            $index++;
        }
        return $stack;
    }

    public function insert($table, $allData, $type = 'normal')
    {
        $lastId = [];
        // Check indexed or associative array
        if (!isset($allData[0])) {
            $allData = [$allData];
        }

        foreach ($allData as $data) {
            $values = $columns = [];

            foreach ($data as $key => $value) {
                $columns[] = $this->column_quote(preg_replace("/^(\(JSON\)\s*|#)/i", "", $key));
                $value = fnum2enum(str_replaces($value));
                switch (gettype($value)) {
                    case 'NULL':
                        $values[] = 'NULL';
                        break;
                    case 'array':
                        preg_match("/\(JSON\)\s*([\w]+)/i", $key, $column_match);

                        $values[] = isset($column_match[0]) ?
                            $this->quote(json_encode($value)) :
                            $this->quote(serialize($value));
                        break;
                    case 'boolean':
                        $values[] = ($value ? '1' : '0');
                        break;
                    case 'integer':
                    case 'double':
                    case 'string':
                        $values[] = $this->fn_quote($key, $value);
                        break;
                }
            }
            $this->exec('INSERT INTO ' . $this->table_quote($table) . ' (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $values) . ')', $type);
            $lastId[] = $this->pdo->lastInsertId();
        }

        return count($lastId) > 1 ? $lastId : $lastId[0];
    }

    /*****************************************
     * @param $key
     * @param $value
     * @param $table
     * @return false|string|string[]|null
     */
    public function clean_strip_tag($key, $value, $table)
    {
        $chValue = json_decode($value, true);
        $isJSON = (is_array($chValue));
        $new_value = [];

        if ($isJSON == 1) {
            foreach ($chValue as $a => $b) {
                $AJHF = [];
                $AJHF = explode(',', $AJHF);
                for ($i = 0; $i < count($AJHF); $i++) {
                    $AHF[$i] = trim($AJHF[$i]);
                }
                $new_value[$a] = (!in_array($table . '.' . $key . '.' . $a, $AJHF)) ? self::strip_single_tag($b) : $b;
            }
            return json_encode($new_value);
        }
        else {
            return self::strip_single_tag($value);
        }
    }

    public function update($table, $data, $where = null, $type = "normal")
    {
        $fields = [];
        foreach ($data as $key => $value) {
            $value = fnum2enum(str_replaces($value));
            preg_match('/([\w]+)(\[(\+|\-|\*|\/)\])?/i', $key, $match);
            if (isset($match[3])) {
                if (is_numeric($value)) {
                    $fields[] = $this->column_quote($match[1]) . ' = ' . $this->column_quote($match[1]) . ' ' . $match[3] . ' ' . $value;
                }
            }
            else {
                $column = $this->column_quote(preg_replace("/^(\(JSON\)\s*|#)/i", "", $key));
                switch (gettype($value)) {
                    case 'NULL':
                        $fields[] = $column . ' = NULL';
                        break;
                    case 'array':
                        preg_match("/\(JSON\)\s*([\w]+)/i", $key, $column_match);

                        $fields[] = $column . ' = ' . $this->quote(
                                isset($column_match[0]) ? json_encode($value) : serialize($value)
                            );
                        break;
                    case 'boolean':
                        $fields[] = $column . ' = ' . ($value ? '1' : '0');
                        break;
                    case 'integer':
                    case 'double':
                    case 'string':
                        $fields[] = $column . ' = ' . $this->fn_quote($key, $value);
                        break;
                }
            }
        }
        return $this->exec('UPDATE ' . $this->table_quote($table) . ' SET ' . implode(', ', $fields) . $this->where_clause($where), $type);
    }

    public function delete($table, $where, $type = "normal")
    {
        return $this->exec('DELETE FROM ' . $this->table_quote($table) . $this->where_clause($where), $type);
    }

    public function replace($table, $columns, $search = null, $replace = null, $where = null)
    {
        if (is_array($columns)) {
            $replace_query = [];
            foreach ($columns as $column => $replacements) {
                foreach ($replacements as $replace_search => $replace_replacement) {
                    $replace_query[] = $column . ' = REPLACE(' . $this->column_quote($column) . ', ' . $this->quote($replace_search) . ', ' . $this->quote($replace_replacement) . ')';
                }
            }

            $replace_query = implode(', ', $replace_query);
            $where = $search;
        }
        else {
            if (is_array($search)) {
                $replace_query = [];
                foreach ($search as $replace_search => $replace_replacement) {
                    $replace_query[] = $columns . ' = REPLACE(' . $this->column_quote($columns) . ', ' . $this->quote($replace_search) . ', ' . $this->quote($replace_replacement) . ')';
                }

                $replace_query = implode(', ', $replace_query);
                $where = $replace;
            }
            else {
                $replace_query = $columns . ' = REPLACE(' . $this->column_quote($columns) . ', ' . $this->quote($search) . ', ' . $this->quote($replace) . ')';
            }
        }
        $query = 'DELETE FROM ' . $this->table_quote($table) . $this->where_clause($where);
        return $this->exec($query);
    }

    public function get($table, $join = null, $columns = null, $where = null, $type = "normal")
    {
        $column = $where == null ? $join : $columns;

        $is_single_column = (is_string($column) && $column !== '*');
        $query = $this->query($this->select_context($table, $join, $columns, $where) . ' LIMIT 1', $type);
        if ($query) {
            $data = $query->fetchAll(PDO::FETCH_ASSOC);

            if (isset($data[0])) {
                if ($is_single_column) {
                    return $data[0][preg_replace('/^[\w]*\./i', "", $column)];
                }

                if ($column === '*') {
                    return $data[0];
                }

                $stack = [];

                foreach ($columns as $key => $value) {
                    if (is_array($value)) {
                        $this->data_map(0, $key, $value, $data[0], $stack);
                    }
                    else {
                        $this->data_map(0, $key, preg_replace('/^[\w]*\./i', "", $value), $data[0], $stack);
                    }
                }

                return $stack[0];
            }
            else {
                return false;
            }
        }
        else {
            return false;
        }
    }

    public function has($table, $join, $where = null)
    {
        $column = null;

        $query = $this->query('SELECT EXISTS(' . $this->select_context($table, $join, $column, $where, 1) . ')');

        if ($query) {
            return $query->fetchColumn() === '1';
        }
        else {
            return false;
        }
    }

    public function count($table, $join = null, $column = null, $where = null, $subQuery = null)
    {
        $sql = $this->select_context($table, $join, $column, $where, 'COUNT');
        if (!is_null($subQuery)) {
            $sql = str_replace('WHERE', "WHERE $subQuery AND", $sql);
        }
        $query = $this->query($sql);
        return $query ? 0 + $query->fetchColumn() : false;
    }

    public function max($table, $join, $column = null, $where = null)
    {
        $query = $this->query($this->select_context($table, $join, $column, $where, 'MAX'));
        if ($query) {
            $max = $query->fetchColumn();
            return is_numeric($max) ? $max + 0 : $max;
        }
        else {
            return false;
        }
    }

    public function min($table, $join, $column = null, $where = null)
    {
        $query = $this->query($this->select_context($table, $join, $column, $where, 'MIN'));
        if ($query) {
            $min = $query->fetchColumn();
            return is_numeric($min) ? $min + 0 : $min;
        }
        else {
            return false;
        }
    }

    public function avg($table, $join, $column = null, $where = null)
    {
        $query = $this->query($this->select_context($table, $join, $column, $where, 'AVG'));
        return $query ? 0 + $query->fetchColumn() : false;
    }

    public function sum($table, $join, $column = null, $where = null)
    {
        $query = $this->query($this->select_context($table, $join, $column, $where, 'SUM'));
        return $query ? 0 + $query->fetchColumn() : false;
    }

    public function action($actions)
    {
        if (is_callable($actions)) {
            $this->pdo->beginTransaction();
            $result = $actions($this);

            if ($result === false) {
                $this->pdo->rollBack();
            }
            else {
                $this->pdo->commit();
            }
        }
        else {
            return false;
        }
    }

    public function debug()
    {
        $this->debug_mode = true;
        return $this;
    }

    public function error()
    {
        return $this->pdo->errorInfo();
    }

    public function last_query()
    {
        return end($this->logs);
    }

    public function log()
    {
        return $this->logs;
    }

    public function info()
    {
        $output = [
            'server'     => 'SERVER_INFO',
            'driver'     => 'DRIVER_NAME',
            'client'     => 'CLIENT_VERSION',
            'version'    => 'SERVER_VERSION',
            'connection' => 'CONNECTION_STATUS',
        ];

        foreach ($output as $key => $value) {
            $output[$key] = $this->pdo->getAttribute(constant('PDO::ATTR_' . $value));
        }

        return $output;
    }

    /***
     * @param string $query select * from #table where id=:id
     * @param array $parameters ['id'=>[1,PDO::PARAM_INT]] or ['id'=>1]
     * @param array $table ['table' => $table_name]
     * @param false $first if true =>  limit to 1 / else not limit
     * @param int $fetch type fetch : PDO::FETCH_ASSOC /   PDO::FETCH_OBJ
     * @param false $bind_param bindParam/bindValue
     * for use like % in query please use parameter method ['cod_tarh' => '%'.$_POST['cod_tarh'].'%'];
     * use into where query ... where cod_tarh like :cod_tarh
     * @return array|mixed
     */
    function doSelect(string $query, array $parameters = [], array $table = [], $first = false, $fetch = PDO::FETCH_ASSOC, $bind_param = false)
    {
        if (count($table) > 0) {
            foreach ($table as $key => $val) {
                $val = htmlentities($val);
                if (!$this->validate_table_name($val)) {
                    return "table name is not valid";
                }
                $query = str_replace("#$key", $val, $query);
            }
        }
        $statement = $this->pdo->prepare($query);
        if (count($parameters) > 0) {
            foreach ($parameters as $name => $parameter) {
                $type = PDO::PARAM_STR;
                $value = $parameter;
                if (is_array($parameter) and isset($parameter[1])) {
                    $type = $parameter[1];
                    $value = $parameter[0];
                }

                $bind = $bind_param ? 'bindParam' : 'bindValue';
                $statement->$bind(":$name", $value, $type);
            }
        }
        $statement->execute();
        return $first ? $statement->fetch($fetch) : $statement->fetchAll($fetch);
    }

    /*
     * @param string $query select * from user_login where id = :id
     * @param array $parameters ['id' => [1, PDO::PARAM_INT]] or ['id' => 1]
     * @param false $bind_param bindParam/bindValue
     */
    public function doQuery(string $query, array $parameters = [], $bind_param = false)
    {
        $statement = $this->pdo->prepare($query);
        foreach ($parameters as $name => $parameter) {
            $type = PDO::PARAM_STR;
            $value = $parameter;
            if (is_array($parameter) and isset($parameter[1])) {
                $type = $parameter[1];
                $value = $parameter[0];
            }
            $bind = $bind_param ? 'bindParam' : 'bindValue';
            $statement->$bind(":$name", $value, $type);
        }
        $statement->execute();
        return $statement->rowCount() > 0 ? 1 : 0;
    }

    /**
     * @param $table
     * @return false|int
     */
    function validate_table_name($table)
    {
        return (preg_match('/^[a-z_\s]+$/', $table)) ? true : false;
    }
}
