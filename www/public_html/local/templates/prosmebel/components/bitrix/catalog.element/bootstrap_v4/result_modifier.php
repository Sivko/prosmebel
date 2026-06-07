<? if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

/**
 * @var CBitrixComponentTemplate $this
 * @var CatalogElementComponent $component
 */

$component = $this->getComponent();
$arParams = $component->applyTemplateModifications();

if (class_exists('ExternalPriceOverride')) {
    ExternalPriceOverride::applyToCatalogElementResult($arResult);
}

$arResult['PARAMS'] = [];
$arResult['SERIES'] = [];

$arResult['IS_SERIES'] = isset($arResult['PROPERTIES']['IS_SERIES_MAIN_PRODUCT']) && $arResult['PROPERTIES']['IS_SERIES_MAIN_PRODUCT']['VALUE'] === 'да';
$arResult['SERIES_SECTIONS'] = [];


$arResult['mainSeriesSections'] = array();
$arResult['serieItemsXMLIDS'] = array();
$arResult['mainSeriesSectionsTotal'] = 0;


if ($arResult['IS_SERIES']) {
	$arResult['SERIES_SECTIONS'] = getProductSections( $arResult["ID"], $USER );
	if (class_exists('ExternalPriceOverride')) {
		ExternalPriceOverride::applyToSeriesSections($arResult['SERIES_SECTIONS']);
	}
	$APPLICATION->arAdditionalChain["series"] = array("TITLE" => $arResult['SERIES_SECTIONS']["main"]["NAME"], "LINK" => "");

	/*NEW SERIES LOGIC START*/
	$serieItems = json_decode($arResult["PROPERTIES"]["SERIES_PRODUCT_ITEMS"]["~VALUE"], true);
	$arResult['serieItemsXMLIDS'] = array();
	foreach($serieItems as $serieItem) {
		$arResult['serieItemsXMLIDS'][$serieItem['id']]['val'] = $serieItem['id'];
		$arResult['serieItemsXMLIDS'][$serieItem['id']]['qty'] = $serieItem['qty'];
	}
	/*NEW SERIES LOGIC END*/


	foreach ($arResult['SERIES_SECTIONS']["childs"] as $key => $child) {
		foreach ($child["products"] as $k => $seriesProduct) {
			if ($arResult['serieItemsXMLIDS'][$seriesProduct["XML_ID"]]) { //NEW SERIES LOGIC
				$arResult['mainSeriesSections'][$seriesProduct['ID']] = $seriesProduct;
			}
		}
	}

	foreach ($arResult['mainSeriesSections'] as $seriesProduct) {
	    if($seriesProduct["PRICE"]["CURRENCY"] == "EUR"):
	        $arResult['mainSeriesSectionsTotal'] += intVal(CCurrencyRates::ConvertCurrency($seriesProduct["PRICE"]['BASE_PRICE'], "EUR", "RUB"));
	    else:
	        $arResult['mainSeriesSectionsTotal'] += $seriesProduct["PRICE"]['BASE_PRICE'];
	    endif;
	}
}

if (!empty($arResult['PROPERTIES']['TSVET'])) {
	if (CModule::IncludeModule('highloadblock')) {
		$hldata = Bitrix\Highloadblock\HighloadBlockTable::getById(24)->fetch();
		$hlentity = Bitrix\Highloadblock\HighloadBlockTable::compileEntity($hldata);


		$result = Color2Table::getList([
			"select" => array("ID", "UF_NAME", "UF_FILE", "UF_FILE", "UF_FULL_DESCRIPTION", "UF_DESCRIPTION", "UF_LINK", "UF_XML_ID"),
            "order"  => array("UF_SORT" => "ASC"),
            "filter" => ['UF_XML_ID' => $arResult['PROPERTIES']['TSVET']['VALUE']]
        	]
		);

		if ($res = $result->fetch()) {
			$res['SRC'] = CFile::GetPath($res["UF_FILE"]);

			$arResult['PARAMS']['COLOR'] = $res;
		}
	}
}


$this->__component->SetResultCacheKeys(["PARAMS", "IS_SERIES"]);

function findPropertyItem($offerList, $propertyId, $colorId)
{
	//$arResult['JS_OFFERS']
	foreach ($offerList as $currentItem) {
		if ($offerList['TREE']['PROP_' . $propertyId] == $colorId) {
			return $currentItem;
		}
	}

	return null;
}