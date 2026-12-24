<?php
ini_set("display_errors", "on");
error_reporting(E_ALL);
include_once "MedooCli.php";
include_once "StringGenerator.php";
include_once "StringGeneratorDeep.php";

function getString($Alphabet, $length)
{
    $STR = '';
    $Array = [];
    $i = 0;
    $Alphabet = array_map('trim', $Alphabet);
    while ($i < $length) {
        $RAND = rand(0, count($Alphabet) -1);
        if (!in_array($RAND, $Array)) {
            $Array[] = $RAND;
            $i++;
            $STR .= $Alphabet[$RAND];
        }
    }
    return $STR;
}

$database = $database = new MedooCli([
    'database_type' => 'mysql',
    'server'        => '127.0.0.1',
    'username'      => 'root',
    'option'        => [PDO::ATTR_CASE => PDO::CASE_NATURAL],
    'charset'       => 'utf8',
    'database_name' => 'amirza',
    'password'      => ''
]);

switch ($_POST['action']) {
    case 'get-string' : {
        $generator = new StringGenerator($database);
        $generator->setCacheTtl(600);
        echo $generator->process($_POST);
        break;
    }
    case 'get-string-deep' : {
        $generator = new StringGeneratorDeep($database);
        echo $generator->generate($_POST);
        break;
    }
    case 'get-string-org' : {
        $result = '';

        $string = trim($_POST['string']);
        $string = str_replace(' ', '', $string);
        if (trim($string) != '') {
            $Len = (preg_match('/^[^\x{600}-\x{6FF}]+$/u', str_replace("\\\\", "", $string))) ? 1 : 2;

            $str = explode(' ', substr(chunk_split($_POST['string'], $Len, ' '), 0, -1));
            $a = 1;
            $b = 0;
            $Array = $Saved = $NotSaved = [];
            while ($a <= $_POST['count']) {
                $STR = getString($str, $_POST['length']);
                if (!in_array($STR, $Array)) {
                    $Array[] = $STR;
                    $b++;
                }
                $a++;
            }
            $allString = $database->select('strings', 'string');
            asort($Array);
            foreach ($Array as $Str) {
                $icon = '';
                //$id = (int)$database->get('strings', 'id', ['string' => $Str]);
                $id = (int)in_array($Str, $allString);
                $Color = ($id > 0) ? 'bg-success' : '';
                if (isset($_POST['save-string']) && $_POST['save-string'] == 1) {
                    $icon = ($id > 0) ? '<i class="fa fa-trash-o del-string text-danger" data-id="' . $id . '" data-str="' . $Str . '"></i>' : '<i class="fa fa-floppy-o save-string text-info" data-str="' . $Str . '"></i>';
                }
                $res = '
                    <div class="col-xs-6 col-sm-3 col-md-2 col-lg-2 p-2 chars-div">
                        <div class="chars '.$Color.'">' .$icon. '<span style="margin-right: 10px;">'.$Str . '</span></div>
                    </div>
                ';

                if ($id > 0) {
                    $Saved[] = $res;
                }
                else {
                    $NotSaved[] = $res;
                }
            }
            $result .= '<div class="col-xs-6 col-sm-3 col-md-2 col-lg-2 p-2"><div class="chars bg-info">تعداد نتایج : '.$b . '</div></div>';
            foreach ($Saved as $S_Str) { $result .= $S_Str; }
            foreach ($NotSaved as $NS_Str) { $result .= $NS_Str; }
        }
        echo $result;
        break;
    }
    case 'save-string' : {
        $str = trim($_POST['str']);
        $id = (int)$database->get('strings','id', ["AND" => ['string' => $str, "str_length" => (strlen($str)/2)]]);
        if ($id == 0) { $id = $database->insert('strings',['string' => $str, "str_length" => (strlen($str)/2)]); }
        echo (int)$id;
        break;
    }
    case 'del-string' : {
        if (!empty($_POST['id'])) {
            $database->delete('strings', ['id' => (int)$_POST['id']]);
        } elseif (!empty($_POST['str'])) {
            $database->delete('strings', ['string' => trim($_POST['str'])]);
        }
        echo 'ok';
        break;
    }
}
