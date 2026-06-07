<?php
// Приоритетная подмена цены типа "Цена из Excel" (CATALOG_GROUP_ID = 17).
// Если у товара есть цена этого типа — она выводится вместо стандартной (BASE / BASE_EKB).
// Если её нет (значение пустое / null) — поведение остаётся прежним.
//
// Подменяет цену в двух местах:
//   1. Событие catalog::OnGetOptimalPriceResult — закрывает весь стандартный поток bitrix:catalog
//      (каталог, карточка товара, smart-фильтр, корзина, кнопка «Купить»).
//   2. Функция-обёртка excelPriceGetBasePrice() — для прямых вызовов CPrice::GetBasePrice()
//      в кастомных компонентах (главная, рекомендации, проекты, поиск и т.п.).

if (!defined('EXTERNAL_PRICE_TYPE_ID')) {
    define('EXTERNAL_PRICE_TYPE_ID', 17);
}

class ExternalPriceOverride
{
    /** @var array<int, array|null> */
    private static $cache = array();

    /**
     * Возвращает запись цены типа 17 для товара, либо null если её нет / она пустая.
     * Кеш в пределах одного запроса.
     */
    public static function getForProduct($productId)
    {
        $productId = (int)$productId;

        if ($productId <= 0) {
            return null;
        }

        if (array_key_exists($productId, self::$cache)) {
            return self::$cache[$productId];
        }

        if (!CModule::IncludeModule('catalog')) {
            self::$cache[$productId] = null;
            return null;
        }

        $price = CPrice::GetList(
            array(),
            array(
                'PRODUCT_ID' => $productId,
                'CATALOG_GROUP_ID' => EXTERNAL_PRICE_TYPE_ID,
            ),
            false,
            false,
            array('ID', 'PRODUCT_ID', 'CATALOG_GROUP_ID', 'PRICE', 'CURRENCY', 'QUANTITY_FROM', 'QUANTITY_TO')
        )->Fetch();

        if (!$price || $price['PRICE'] === '' || $price['PRICE'] === null) {
            self::$cache[$productId] = null;
            return null;
        }

        self::$cache[$productId] = $price;
        return $price;
    }

    /**
     * Сбрасывает кеш Excel-цены (нужно, когда цена меняется в рамках того же запроса —
     * например, после POST /external-price на следующее обращение к корзине).
     */
    public static function dropCache($productId = null)
    {
        if ($productId === null) {
            self::$cache = array();
            return;
        }

        unset(self::$cache[(int)$productId]);
    }

    /**
     * Обёртка над CPrice::GetBasePrice() с приоритетом Excel-цены.
     * Сохраняет ту же форму массива, что возвращает GetBasePrice, чтобы не ломать вызывающий код.
     */
    public static function wrapBasePrice($productId, $fallback)
    {
        $excel = self::getForProduct($productId);

        if (!$excel) {
            return $fallback;
        }

        $result = is_array($fallback) ? $fallback : array();
        $result['ID'] = $excel['ID'];
        $result['CATALOG_GROUP_ID'] = (int)EXTERNAL_PRICE_TYPE_ID;
        $result['PRICE'] = $excel['PRICE'];
        $result['CURRENCY'] = !empty($excel['CURRENCY']) ? $excel['CURRENCY'] : 'RUB';
        $result['QUANTITY_FROM'] = isset($excel['QUANTITY_FROM']) ? $excel['QUANTITY_FROM'] : null;
        $result['QUANTITY_TO'] = isset($excel['QUANTITY_TO']) ? $excel['QUANTITY_TO'] : null;

        return $result;
    }

    /**
     * Хендлер события catalog::OnGetOptimalPriceResult.
     * Подменяет оптимальную цену на Excel-цену, если она задана для товара.
     */
    public static function overrideOptimal(&$arResult)
    {
        if (!is_array($arResult) || empty($arResult['PRODUCT_ID'])) {
            return;
        }

        $excel = self::getForProduct($arResult['PRODUCT_ID']);
        if (!$excel) {
            return;
        }

        $value = (float)$excel['PRICE'];
        $currency = !empty($excel['CURRENCY']) ? $excel['CURRENCY'] : 'RUB';

        if (isset($arResult['PRICE']) && is_array($arResult['PRICE'])) {
            $arResult['PRICE']['ID'] = $excel['ID'];
            $arResult['PRICE']['CATALOG_GROUP_ID'] = (int)EXTERNAL_PRICE_TYPE_ID;
            $arResult['PRICE']['PRICE'] = $value;
            $arResult['PRICE']['CURRENCY'] = $currency;
            $arResult['PRICE']['VAT_RATE'] = isset($arResult['PRICE']['VAT_RATE']) ? $arResult['PRICE']['VAT_RATE'] : 0;
        }

        $arResult['DISCOUNT_PRICE'] = $value;
        $arResult['DISCOUNT'] = array();
        $arResult['DISCOUNT_LIST'] = array();

        if (isset($arResult['RESULT_PRICE']) && is_array($arResult['RESULT_PRICE'])) {
            $arResult['RESULT_PRICE']['PRICE_TYPE_ID'] = (int)EXTERNAL_PRICE_TYPE_ID;
            $arResult['RESULT_PRICE']['BASE_PRICE'] = $value;
            $arResult['RESULT_PRICE']['DISCOUNT_PRICE'] = $value;
            $arResult['RESULT_PRICE']['CURRENCY'] = $currency;
            $arResult['RESULT_PRICE']['DISCOUNT'] = 0;
            $arResult['RESULT_PRICE']['PERCENT'] = 0;
            $arResult['RESULT_PRICE']['UNROUND_BASE_PRICE'] = $value;
            $arResult['RESULT_PRICE']['UNROUND_DISCOUNT_PRICE'] = $value;
        }
    }
}

/**
 * Возвращает Excel-цену (тип 17), если она задана для товара,
 * иначе — результат CPrice::GetBasePrice() как раньше.
 * Структура массива совместима с CPrice::GetBasePrice().
 */
function excelPriceGetBasePrice($productId)
{
    $fallback = CPrice::GetBasePrice($productId);
    return ExternalPriceOverride::wrapBasePrice($productId, $fallback);
}

AddEventHandler('catalog', 'OnGetOptimalPriceResult', array('ExternalPriceOverride', 'overrideOptimal'));
