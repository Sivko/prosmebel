<?php
define('STOP_STATISTICS', true);
define('NO_KEEP_STATISTIC', true);
define('NO_AGENT_STATISTIC', true);
define('DisableEventsCheck', true);
define('NOT_CHECK_PERMISSIONS', true);

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

const EXTERNAL_PRICE_TOKEN = '62e2c239-371b-4498-995e-f190a4965e81';
const EXTERNAL_PRICE_TYPE_ID = 17;
const EXTERNAL_PRICE_SKU_PROPERTY = 'ARTNUMBER';
const EXTERNAL_PRICE_DEFAULT_CURRENCY = 'RUB';

function externalPriceJsonResponse($status, array $payload)
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    die();
}

function externalPriceGetAuthorizationHeader()
{
    $keys = array(
        'HTTP_AUTHORIZATION',
        'REDIRECT_HTTP_AUTHORIZATION',
        'Authorization',
    );

    foreach ($keys as $key) {
        if (!empty($_SERVER[$key])) {
            return trim($_SERVER[$key]);
        }
    }

    if (function_exists('getallheaders')) {
        foreach (getallheaders() as $name => $value) {
            if (strtolower($name) === 'authorization') {
                return trim($value);
            }
        }
    }

    return '';
}

function externalPriceCheckAuth()
{
    $header = externalPriceGetAuthorizationHeader();

    if (preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
        $token = trim($matches[1]);

        if (function_exists('hash_equals')) {
            return hash_equals(EXTERNAL_PRICE_TOKEN, $token);
        }

        return EXTERNAL_PRICE_TOKEN === $token;
    }

    return false;
}

function externalPriceGetLastBitrixError()
{
    global $APPLICATION;

    if (!is_object($APPLICATION)) {
        return '';
    }

    $exception = $APPLICATION->GetException();

    if (is_object($exception) && method_exists($exception, 'GetString')) {
        return $exception->GetString();
    }

    if (is_string($exception)) {
        return $exception;
    }

    return '';
}

function externalPriceRequireModules()
{
    if (!CModule::IncludeModule('iblock') || !CModule::IncludeModule('catalog')) {
        externalPriceJsonResponse(500, array(
            'errorMessage' => 'Не удалось подключить модули iblock/catalog',
        ));
    }
}

function externalPriceFindProductBySku($sku)
{
    $product = CIBlockElement::GetList(
        array('ID' => 'ASC'),
        array(
            'CHECK_PERMISSIONS' => 'N',
            '=PROPERTY_' . EXTERNAL_PRICE_SKU_PROPERTY => $sku,
        ),
        false,
        array('nTopCount' => 1),
        array('ID')
    )->Fetch();

    return $product ? (int)$product['ID'] : 0;
}

function externalPriceProductExists($productId)
{
    return (bool)CIBlockElement::GetList(
        array(),
        array(
            'ID' => $productId,
            'CHECK_PERMISSIONS' => 'N',
        ),
        false,
        array('nTopCount' => 1),
        array('ID')
    )->Fetch();
}

function externalPriceGetPrice($productId)
{
    return CPrice::GetList(
        array(),
        array(
            'PRODUCT_ID' => $productId,
            'CATALOG_GROUP_ID' => EXTERNAL_PRICE_TYPE_ID,
        )
    )->Fetch();
}

function externalPriceIsBlankPath()
{
    $path = isset($_SERVER['REQUEST_URI']) ? parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) : '';
    $path = rtrim((string)$path, '/');

    return $path === '/external-price/blank';
}

function externalPriceGetBasePrice($productId)
{
    return CPrice::GetBasePrice($productId);
}

function externalPriceGetPricesPayload($productId)
{
    $prices = array();
    $basePrice = externalPriceGetBasePrice($productId);
    $externalPrice = externalPriceGetPrice($productId);

    if ($basePrice && $basePrice['PRICE'] !== '' && $basePrice['PRICE'] !== null) {
        $prices['base'] = (float)$basePrice['PRICE'];
    }

    if ($externalPrice && $externalPrice['PRICE'] !== '' && $externalPrice['PRICE'] !== null) {
        $prices[(string)EXTERNAL_PRICE_TYPE_ID] = (float)$externalPrice['PRICE'];
    }

    return $prices;
}

function externalPriceHandleGet()
{
    $sku = isset($_GET['sku']) ? trim((string)$_GET['sku']) : '';

    if ($sku === '') {
        externalPriceJsonResponse(400, array(
            'errorMessage' => 'Не передан параметр sku',
        ));
    }

    $productId = externalPriceFindProductBySku($sku);

    if ($productId <= 0) {
        externalPriceJsonResponse(404, array(
            'errorMessage' => 'Продукт не найден по Артикулу ' . $sku,
        ));
    }

    externalPriceJsonResponse(200, array(
        'productId' => $productId,
        'prices' => externalPriceGetPricesPayload($productId),
    ));
}

function externalPriceReadJsonBody()
{
    $rawBody = file_get_contents('php://input');
    $body = json_decode($rawBody, true);

    if (!is_array($body)) {
        externalPriceJsonResponse(400, array(
            'errorMessage' => 'Некорректный JSON в теле запроса',
        ));
    }

    return $body;
}

function externalPriceEnsureCatalogProduct($productId)
{
    if (CCatalogProduct::GetByID($productId)) {
        return true;
    }

    return (bool)CCatalogProduct::Add(array('ID' => $productId));
}

function externalPriceHandleDeleteBlank()
{
    $deletedCount = 0;
    $failedIds = array();
    $prices = CPrice::GetList(
        array('ID' => 'ASC'),
        array('CATALOG_GROUP_ID' => EXTERNAL_PRICE_TYPE_ID),
        false,
        false,
        array('ID')
    );

    while ($price = $prices->Fetch()) {
        $priceId = (int)$price['ID'];

        if ($priceId <= 0) {
            continue;
        }

        if (CPrice::Delete($priceId)) {
            $deletedCount++;
        } else {
            $failedIds[] = $priceId;
        }
    }

    if (!empty($failedIds)) {
        externalPriceJsonResponse(500, array(
            'errorMessage' => 'Не удалось удалить часть цен',
            'deletedCount' => $deletedCount,
            'failedIds' => $failedIds,
        ));
    }

    externalPriceJsonResponse(200, array(
        'deletedCount' => $deletedCount,
    ));
}

function externalPriceHandlePost()
{
    $body = externalPriceReadJsonBody();
    $productId = isset($body['productId']) ? (int)$body['productId'] : 0;
    $priceValue = isset($body['price']) ? str_replace(',', '.', (string)$body['price']) : null;

    if ($productId <= 0) {
        externalPriceJsonResponse(400, array(
            'errorMessage' => 'Некорректный productId',
        ));
    }

    if ($priceValue === null || $priceValue === '' || !is_numeric($priceValue)) {
        externalPriceJsonResponse(400, array(
            'errorMessage' => 'Некорректная price',
        ));
    }

    if (!externalPriceProductExists($productId)) {
        externalPriceJsonResponse(404, array(
            'errorMessage' => 'Продукт не найден по ID ' . $productId,
        ));
    }

    if (!externalPriceEnsureCatalogProduct($productId)) {
        $error = externalPriceGetLastBitrixError();
        externalPriceJsonResponse(500, array(
            'errorMessage' => 'Не удалось создать запись товара каталога' . ($error !== '' ? ': ' . $error : ''),
        ));
    }

    $currentPrice = externalPriceGetPrice($productId);
    $fields = array(
        'PRODUCT_ID' => $productId,
        'CATALOG_GROUP_ID' => EXTERNAL_PRICE_TYPE_ID,
        'PRICE' => (float)$priceValue,
        'CURRENCY' => !empty($currentPrice['CURRENCY']) ? $currentPrice['CURRENCY'] : EXTERNAL_PRICE_DEFAULT_CURRENCY,
    );

    if ($currentPrice && (int)$currentPrice['ID'] > 0) {
        $result = CPrice::Update((int)$currentPrice['ID'], $fields);
    } else {
        $result = CPrice::Add($fields);
    }

    if (!$result) {
        $error = externalPriceGetLastBitrixError();
        externalPriceJsonResponse(500, array(
            'errorMessage' => 'Не удалось записать цену' . ($error !== '' ? ': ' . $error : ''),
        ));
    }

    externalPriceJsonResponse(200, array(
        'productId' => $productId,
        'prices' => externalPriceGetPricesPayload($productId),
    ));
}

if (!externalPriceCheckAuth()) {
    externalPriceJsonResponse(401, array(
        'errorMessage' => 'Неверный bearer token',
    ));
}

externalPriceRequireModules();

$method = strtoupper($_SERVER['REQUEST_METHOD']);

if ($method === 'GET') {
    externalPriceHandleGet();
}

if ($method === 'POST') {
    externalPriceHandlePost();
}

if ($method === 'DELETE' && externalPriceIsBlankPath()) {
    externalPriceHandleDeleteBlank();
}

externalPriceJsonResponse(405, array(
    'errorMessage' => 'Метод не поддерживается',
));
