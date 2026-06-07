<? if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Loader,
	Bitrix\Iblock;

class LobsterLabMainPageSpecialProdsComponent extends CBitrixComponent
{
	function onPrepareComponentParams($params)
	{
		if ($params['CACHE_TYPE'] == 'Y' || $params['CACHE_TYPE'] == 'A') {
			$params['CACHE_TIME'] = intval($params['CACHE_TIME']);
		} else {
			$params['CACHE_TIME'] = 0;
		}

		#проверка входных параметров
		$params['IBLOCK_ID'] = isset($params['IBLOCK_ID']) && intval($params['IBLOCK_ID']) > 0 ? intval($params['IBLOCK_ID']) : 0;

		return $params;
	}

	public function executeComponent()
	{
		try {
			if ($this->startResultCache(false)) {
				$this->checkModules();

				$this->prepareData();
				$this->doAction();

				$this->includeComponentTemplate();
			}
		} catch (Exception $e) {
			$this->AbortResultCache();
			$this->arResult['ERROR'] = $e->getMessage();
		}
	}

	protected function checkModules()
	{
		#подключаем нужные модули
		if (!Loader::includeModule('iblock'))
			throw new Exception('Модуль "Инфоблоки" не установлен');
	}

	protected function prepareData()
	{
		#проверки на существования
		$this->arResult['IBLOCK'] = [];
		if ($this->arParams['IBLOCK_ID']) {
			$this->arResult['IBLOCK'] = CIBlock::GetByID($this->arParams['IBLOCK_ID'])->Fetch();
		}
		if (!$this->arResult['IBLOCK']) {
			throw new Exception('Инфоблок не найден');
		}
	}

	protected function doAction()
	{
		$this->actionView();
	}

	protected function actionView()
	{
        global $USER;

		$this->arResult['ITEMS'] = [];

		$rs = CIBlockElement::getList(
			['SORT' => 'asc'],
			['IBLOCK_ID' => $this->arResult['IBLOCK']['ID'], /*'CATALOG_TYPE' => 'D',*/ 'PROPERTY_SPECIALOFFER_VALUE' => 'да', 'ACTIVE' => 'Y'],
			false,
			['nTopCount' => $this->arParams['COUNT']],
            ['ID','NAME','DETAIL_PAGE_URL','PREVIEW_PICTURE', 'PREVIEW_TEXT', 'DETAIL_TEXT']
		);
		while ($ob = $rs->GetNextElement()) {
			$arItem = $ob->GetFields();
			$arItem['PROPERTIES'] = $ob->GetProperties();

			$arItem['DISPLAY_PROPERTIES'] = [];
			foreach ($arItem['PROPERTIES'] as $code => $arProp) {
				$prop = $arItem['PROPERTIES'][$code];
				if (
					(is_array($prop['VALUE']) && count($prop['VALUE']))
					|| (!is_array($prop['VALUE']) && strlen($prop['VALUE']))
				) {
					$arItem['DISPLAY_PROPERTIES'][$code] = CIBlockFormatProperties::GetDisplayValue($arItem, $prop, 'app_banner');
				}
			}

            //$arItem['PREVIEW_PICTURE'] = CFile::GetPath($arItem['PREVIEW_PICTURE']);
            $arItem['PRICES']['BASE'] = excelPriceGetBasePrice($arItem['ID']);
            $arItem['PRICES']['DISCOUNT'] = CPrice::GetByID(array(), $arItem['ID']);
            $arItem['PRICES']['BASE']["PRICE"] = floor($arItem['PRICES']['BASE']["PRICE"]);

            /*JUST GET PRICE IN ONE LINE OF CODE*/
            $arDiscounts = CCatalogDiscount::GetDiscountByProduct(
                $arItem['ID'],
                $USER->GetUserGroupArray(),
                "N",
                1
            );
            if($arDiscounts !== false) {
                $price = CCatalogProduct::CountPriceWithDiscount(
                    $arItem['PRICES']['BASE']["PRICE"],
                    $arItem['PRICES']['BASE']["CURRENCY"],
                    $arDiscounts
                );
            }
            $arItem['PRICES']['DISCOUNT'] = $price;

			/*Iblock\Component\Tools::getFieldImageData(
				$arItem,
				['PREVIEW_PICTURE', 'DETAIL_PICTURE'],
				Iblock\Component\Tools::IPROPERTY_ENTITY_ELEMENT,
				'IPROPERTY_VALUES'
			);*/

            // {@ formation of buttons and links for editing from the front of the element
            $arButtons = CIBlock::GetPanelButtons(
                $arItem["IBLOCK_ID"],
                $arItem["ID"],
                0,
                array("SECTION_BUTTONS"=>false, "SESSID"=>false)
            );
            $arItem["EDIT_LINK"] = $arButtons["edit"]["edit_element"]["ACTION_URL"];
            $arItem["DELETE_LINK"] = $arButtons["edit"]["delete_element"]["ACTION_URL"];
            // @}

			$this->arResult['ITEMS'][] = $arItem;
		}

		if (!$this->arResult['ITEMS']) {
			$this->AbortResultCache();
		}
	}
}
