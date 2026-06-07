<?
require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/iblock/lib/template/functions/fabric.php');

use Bitrix\Main;

function getSeoInfo(){
    global $APPLICATION;
    $arItem = CIBlockElement::GetList([], [
        "IBLOCK_ID" => 28,
        "ACTIVE" => "Y",
        "NAME" => $APPLICATION->GetCurPage()
    ], false, [
        "nTopCount" => 1
    ], [
        "ID",
        "IBLOCK_ID",
        "PROPERTY_H1",
        "PROPERTY_DESCRIPTION",
        "PROPERTY_LINKS",
        "PROPERTY_TITLE",
        "PROPERTY_ITEMS_COUNT",
        "PREVIEW_TEXT"
    ])->Fetch();
    return $arItem ?: false;
}

function dump($data, $file = false, $filename = "debug.log", $rewrite = false) {
    $backtrace = debug_backtrace();
    $cp = "{$backtrace[0]["file"]}, {$backtrace[0]["line"]}";

    if($file && $fp = fopen("{$_SERVER["DOCUMENT_ROOT"]}/local/logs/{$filename}", $rewrite ? "w" : "a")):
        fwrite($fp, "<pre>" . print_r(array(
            "date"=>date("d.m.Y H:i:s"),
            "file"=>$cp,
            "data"=>$data
        ), true) . "</pre>\n");
        fclose($fp);
    else:
        global $USER;
        if(!$_REQUEST["debug"] && !$USER->isAdmin())
            return;

        $jsonString = json_encode(
            unserialize(
                str_replace(
                    array('NAN;','INF;'), '0;', serialize($data)
                )
            ), JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_UNESCAPED_UNICODE
        );
        if(!$jsonString)
            $jsonString = json_encode(json_last_error_msg());

        echo "<script>\n
            \tconsole.log(\"{$cp}\");\n
            \tconsole.log({$jsonString});\n
        </script>\n";
    endif;
}
function _debug($var, $die = true, $all = false){
    global $USER;

    if (isset($_COOKIE['debug']) || $all) {
        ?><font style="text-align: left; font-size: 10px"><pre><?print_r($var)?></pre></font><br><?

        if($die){
            die;
        }
    }
}


function getSityByHost()
{
    $siteId = getSiteId();

    $arCity = array(
        's1' => 'Москве',
        's3' => 'Санкт-Петербурге',
        's2' => 'Екатеринбурге',
    );

    if (isset($siteId) && in_array($siteId, array_keys($arCity))) {
        return $arCity[$siteId];
    }

    return $arCity['mos'];
}


AddEventHandler("main", "OnEndBufferContent", "delete_type");
function delete_type(&$content) {
    $content = str_replace(" type=\"text/javascript\"", false, $content);

    if (strpos($_SERVER['SCRIPT_URL'], '/bitrix/') === false) {
        $content = str_replace('Мебель1с ', 'Каталог ', $content);

        if (strpos($content, '#SITY#') !== false) {
            $sity = getSityByHost();
            $content = str_replace('#SITY#', $sity, $content);
        }

        if (strpos($content, '#PAGE#') !== false) {
            if (!empty($_GET['PAGEN_1']) && $_GET['PAGEN_1'] > 1) {
                $pages = (int) $_GET['PAGEN_1'];
                $content = str_replace('#PAGE#', " | Страница " . $pages . " ", $content);
            } else {
                $content = str_replace('#PAGE#', "", $content);
            }
        }
    }
}


if (isset($_REQUEST['q'])) {
    $_REQUEST['q'] = str_replace(['артикул:', 'артикул'], '', mb_strtolower($_REQUEST['q'], 'UTF-8'));
    $_REQUEST['q'] = trim($_REQUEST['q']);
}

AddEventHandler("search", "BeforeIndex", Array("SearchExclude", "BeforeIndexHandler"));
class SearchExclude
{
    private function transliterate($input){
        $gost = array(
            "a"=>"а","b"=>"б","v"=>"в","w"=>"в","g"=>"г","d"=>"д","e"=>"е","yo"=>"ё",
            "j"=>"ж","z"=>"з","i"=>"и","i"=>"й","k"=>"к",
            "l"=>"л","m"=>"м","n"=>"н","o"=>"о","p"=>"п","r"=>"р","s"=>"с","t"=>"т",
            "y"=>"у","f"=>"ф","h"=>"х","c"=>"ц",
            "ch"=>"ч","sh"=>"ш","sh"=>"щ","i"=>"ы","e"=>"е","u"=>"у","ya"=>"я","A"=>"А","B"=>"Б",
            "V"=>"В","W"=>"В","G"=>"Г","D"=>"Д", "E"=>"Е","Yo"=>"Ё","J"=>"Ж","Z"=>"З","I"=>"И","I"=>"Й","K"=>"К","L"=>"Л","M"=>"М",
            "N"=>"Н","O"=>"О","P"=>"П",
            "R"=>"Р","S"=>"С","T"=>"Т","Y"=>"Ю","F"=>"Ф","H"=>"Х","C"=>"Ц","Ch"=>"Ч","Sh"=>"Ш",
            "Sh"=>"Щ","I"=>"Ы","E"=>"Е", "U"=>"У","Ya"=>"Я","'"=>"ь","'"=>"Ь","''"=>"ъ","''"=>"Ъ","j"=>"ї","i"=>"и","g"=>"ґ",
            "ye"=>"є","J"=>"Ї","I"=>"І",
            "G"=>"Ґ","YE"=>"Є"
        );
        return strtr($input, $gost);
    }

    function BeforeIndexHandler($arFields)
    {
        define("LOG_FILENAME", $_SERVER["DOCUMENT_ROOT"]."/log1.txt");

        $IBLOCK_ID = 3;
        if ($arFields["MODULE_ID"] == "iblock" && $arFields["PARAM2"] == $IBLOCK_ID)
        {

            //AddMessage2Log($_POST, "my_module_id");
            $arFields["TITLE"] .= ' #';

            //translit
            preg_match_all('/[A-Za-z\s]{2,}/',$arFields["TITLE"], $matches);
            if (count($matches) > 0) {
                foreach ($matches[0] as $k=>$m) {
                    $ruen = SearchExclude::transliterate($m);
                    $arFields["TITLE"] .= ' ' .$ruen;
                }
            }


            $arParams = array("change_case"=>false, "replace_space"=>" ","replace_other"=>" ");
            $trans = Cutil::translit($arFields["TITLE"],"ru",$arParams);
            $arFields["BODY"] .= ' ' .$trans;

            /*
            $db_props = CIBlockElement::GetProperty(                        // Запросим свойства индексируемого элемента
                $arFields["PARAM2"],         // BLOCK_ID индексируемого свойства
                $arFields["ITEM_ID"],          // ID индексируемого свойства
                array("sort" => "asc"),       // Сортировка (можно упустить)
                Array("CODE"=>"ARTNUMBER")); // CODE свойства (в данном случае артикул)
            if($ar_props = $db_props->Fetch()) {
                $arFields["TITLE"] .= " " . $ar_props["VALUE"];
            }
            */

            $COLOR_VALUES = array();
            $db_props = CIBlockElement::GetProperty(
                $arFields["PARAM2"],         // IBLOCK_ID индексируемого свойства
                $arFields["ITEM_ID"],          // ID индексируемого свойства
                array("sort" => "asc"),
                array());
            // Array("CODE" => "CHAR_COLOR"));
            while ($ob = $db_props->GetNext())
            {
                if($ob['CODE'] == 'ARTNUMBER') {
                    $arFields["TITLE"] .= " Артикул: " . $ob["VALUE"];
                    //echo '<pre>', htmlspecialchars(print_r($ob, 1)), '</pre>';
                }
                elseif ($ob['CODE'] == 'CHAR_COLOR' ) {
                    $el_display = CIBlockFormatProperties::GetDisplayValue($arFields["ITEM_ID"], $ob);
                    //$COLOR_VALUES[] = $el_display['DISPLAY_VALUE'];
                    $arFields["TITLE"] .= " " . $el_display['DISPLAY_VALUE'];
                }

            }

        }
        return $arFields;
    }
}


#---------------------------------------------------------------
#ОБЩИЕ ФАЙЛЫ, КОТОРЫЕ МОГУТ ХОДИТЬ У ВАС ОТ ПРОЕКТА К ПРОЕКТУ

#Подключаем автоподключение классов bitrix
//require_once(__DIR__ . '/lobsterlab/autoloadBxClass.php');

#свои мини функции в глобальном неймспейсе
require_once(__DIR__ . '/lobsterlab/functions.php');

#---------------------------------------------------------------
#ДАЛЕЕ ПОДКЛЮЧАЕМ ВСЕ, ЧТО ОТНОСИТСЯ К КОНКРЕТНО ЭТОМУ ПРОЕКТУ

#констаны
require_once(__DIR__ . '/lobsterlab/constant.php');

#хелперы
require_once(__DIR__ . '/lobsterlab/helpers.php');

#cityLogic
require_once(__DIR__ . '/lobsterlab/helpers_city.php');
#product name prefix
require_once(__DIR__ . '/lobsterlab/helpers_prefix.php');
#приоритет цены из Excel (тип 17) над BASE / BASE_EKB
require_once(__DIR__ . '/lobsterlab/helpers_external_price.php');


require_once(__DIR__ . '/includes/currency.php');


require_once('exchange.php');