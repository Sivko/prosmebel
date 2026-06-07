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
     * Подмена массива ITEM_PRICES компонента bitrix:catalog.element / catalog.section.
     * Меняет все ценовые поля и форматированные строки на Excel-цену.
     */
    public static function applyToItemPrices(&$itemPrices, $productId)
    {
        $excel = self::getForProduct($productId);
        if (!$excel || !is_array($itemPrices)) {
            return;
        }

        $value = (float)$excel['PRICE'];
        $currency = !empty($excel['CURRENCY']) ? $excel['CURRENCY'] : 'RUB';

        foreach ($itemPrices as &$item) {
            if (!is_array($item)) {
                continue;
            }

            $ratio = 1.0;
            if (isset($item['PRICE'], $item['RATIO_PRICE']) && (float)$item['PRICE'] > 0) {
                $ratio = (float)$item['RATIO_PRICE'] / (float)$item['PRICE'];
            }

            $ratioValue = $value * $ratio;
            $zeroFormatted = CCurrencyLang::CurrencyFormat(0, $currency);
            $valueFormatted = CCurrencyLang::CurrencyFormat($value, $currency);
            $ratioValueFormatted = CCurrencyLang::CurrencyFormat($ratioValue, $currency);

            $item['PRICE_TYPE_ID'] = (int)EXTERNAL_PRICE_TYPE_ID;
            $item['BASE_PRICE'] = $value;
            $item['UNROUND_BASE_PRICE'] = $value;
            $item['PRICE'] = $value;
            $item['UNROUND_PRICE'] = $value;
            $item['DISCOUNT_PRICE'] = $value;
            $item['UNROUND_DISCOUNT_PRICE'] = $value;
            $item['DISCOUNT_VALUE'] = 0;
            $item['DISCOUNT_DIFF'] = 0;
            $item['DISCOUNT_DIFF_PERCENT'] = 0;
            $item['PERCENT'] = 0;
            $item['CURRENCY'] = $currency;
            $item['RATIO_PRICE'] = $ratioValue;
            $item['RATIO_BASE_PRICE'] = $ratioValue;
            $item['RATIO_DISCOUNT_PRICE'] = $ratioValue;
            $item['RATIO_DISCOUNT_DIFF'] = 0;
            $item['MIN_PRICE'] = $value;
            $item['PRINT_PRICE'] = $valueFormatted;
            $item['PRINT_BASE_PRICE'] = $valueFormatted;
            $item['PRINT_DISCOUNT_PRICE'] = $valueFormatted;
            $item['PRINT_DISCOUNT'] = $zeroFormatted;
            $item['PRINT_DISCOUNT_DIFF'] = $zeroFormatted;
            $item['PRINT_RATIO_PRICE'] = $ratioValueFormatted;
            $item['PRINT_RATIO_BASE_PRICE'] = $ratioValueFormatted;
            $item['PRINT_RATIO_DISCOUNT_PRICE'] = $ratioValueFormatted;
            $item['PRINT_RATIO_DISCOUNT_DIFF'] = $zeroFormatted;
        }
        unset($item);
    }

    /**
     * Подмена цен внутри $arResult компонента bitrix:catalog.element:
     *   - $arResult['ITEM_PRICES'] + 'MIN_PRICE' для основного товара,
     *   - $arResult['OFFERS'][N]['ITEM_PRICES'] + 'MIN_PRICE' для каждого SKU.
     */
    public static function applyToCatalogElementResult(&$arResult)
    {
        if (!is_array($arResult) || empty($arResult['ID'])) {
            return;
        }

        if (isset($arResult['ITEM_PRICES']) && is_array($arResult['ITEM_PRICES'])) {
            self::applyToItemPrices($arResult['ITEM_PRICES'], $arResult['ID']);
        }
        if (isset($arResult['MIN_PRICE']) && is_array($arResult['MIN_PRICE'])) {
            $wrap = array(&$arResult['MIN_PRICE']);
            self::applyToItemPrices($wrap, $arResult['ID']);
        }

        if (!empty($arResult['OFFERS']) && is_array($arResult['OFFERS'])) {
            foreach ($arResult['OFFERS'] as &$offer) {
                if (!is_array($offer) || empty($offer['ID'])) {
                    continue;
                }
                if (isset($offer['ITEM_PRICES']) && is_array($offer['ITEM_PRICES'])) {
                    self::applyToItemPrices($offer['ITEM_PRICES'], $offer['ID']);
                }
                if (isset($offer['MIN_PRICE']) && is_array($offer['MIN_PRICE'])) {
                    $wrap = array(&$offer['MIN_PRICE']);
                    self::applyToItemPrices($wrap, $offer['ID']);
                }
            }
            unset($offer);
        }
    }

    /**
     * Подмена цен в товарах серии (структура от helpers.php::getProductsFromSection).
     * Заменяет $product['PRICE'] на Excel-цену, если она задана.
     */
    public static function applyToSeriesSections(&$seriesSections)
    {
        if (!is_array($seriesSections) || empty($seriesSections['childs'])) {
            return;
        }

        foreach ($seriesSections['childs'] as &$child) {
            if (empty($child['products']) || !is_array($child['products'])) {
                continue;
            }
            foreach ($child['products'] as &$product) {
                if (!is_array($product) || empty($product['ID'])) {
                    continue;
                }
                $excel = self::getForProduct($product['ID']);
                if (!$excel) {
                    continue;
                }
                $product['PRICE'] = array(
                    'BASE_PRICE' => (float)$excel['PRICE'],
                    'CURRENCY' => !empty($excel['CURRENCY']) ? $excel['CURRENCY'] : 'RUB',
                );
                $product['CATALOG_PRICE_1'] = (float)$excel['PRICE'];
                $product['CATALOG_CURRENCY_1'] = !empty($excel['CURRENCY']) ? $excel['CURRENCY'] : 'RUB';
            }
            unset($product);
        }
        unset($child);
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
