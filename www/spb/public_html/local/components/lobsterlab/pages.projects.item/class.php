<? if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Loader,
	Bitrix\Iblock;

class LobsterLabPagesProjectsItemComponent extends CBitrixComponent
{
    function goto404 () {
        Bitrix\Iblock\Component\Tools::process404(
            'Не найден', //Сообщение
            true, // Нужно ли определять 404-ю константу
            true, // Устанавливать ли статус
            true, // Показывать ли 404-ю страницу
            false // Ссылка на отличную от стандартной 404-ю
        );
    }

	function onPrepareComponentParams($params)
	{
		if ($params['CACHE_TYPE'] == 'Y' || $params['CACHE_TYPE'] == 'A') {
			$params['CACHE_TIME'] = intval($params['CACHE_TIME']);
		} else {
			$params['CACHE_TIME'] = 0;
		}

        /*SEF*/
        $arVariables = [];

        $arSefFolder = SITE_DIR.'completed-projects/';
        $arUrlTemplates = array(
            "element2" => "#ELEMENT_CODE#/"
        );

        CComponentEngine::ParseComponentPath(
            $arSefFolder,
            $arUrlTemplates,
            $arVariables
        );
        $params['ELEMENT_CODE'] = $arVariables['ELEMENT_CODE'];

        if (is_null($params['ELEMENT_CODE'])){
            $this->goto404();
        }
        /*SEF*/

		#проверка входных параметров
		$params['IBLOCK_ID'] = isset($params['IBLOCK_ID']) && intval($params['IBLOCK_ID']) > 0 ? intval($params['IBLOCK_ID']) : 0;

        /*if(array_key_exists("ID", $_REQUEST) && intval($_REQUEST['ID']) > 0)
        {
            $params['ITEM_ID'] = $_REQUEST['ID'];
        }*/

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
        /*if ($this->arParams['SECTION_ID']) {
            $arSectionData = CIBlockSection::GetByID($this->arParams['SECTION_ID'])->Fetch();
            $this->arResult['SECTION_DATA'][$arSectionData['ID']]['ID'] = $arSectionData['ID'];
            $this->arResult['SECTION_DATA'][$arSectionData['ID']]['NAME'] =  $arSectionData['NAME'];
            $this->arResult['SECTION_DATA'][$arSectionData['ID']]['DESCRIPTION'] =  $arSectionData['DESCRIPTION'];

            $this->arResult['SECTION_IDS'] = $this->arParams['SECTION_ID'];
        } else {
            $sections = CIBlockSection::GetList(
                [],
                ['IBLOCK_ID' => $this->arParams['IBLOCK_ID']]
            );
            while ($arSectionData = $sections->Fetch()) {
                $this->arResult['SECTION_DATA'][$arSectionData['ID']]['ID'] = $arSectionData['ID'];
                $this->arResult['SECTION_DATA'][$arSectionData['ID']]['NAME'] =  $arSectionData['NAME'];
                $this->arResult['SECTION_DATA'][$arSectionData['ID']]['DESCRIPTION'] =  $arSectionData['DESCRIPTION'];

                $arSectionsIDS[] = $arSectionData['ID'];
            }
            $this->arResult['SECTION_IDS'] = $arSectionsIDS;
        }*/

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

		$this->arResult['ITEM'] = [];
        $this->arResult['PRODS'] = [];

		$rs = CIBlockElement::getList(
			['SORT' => 'asc'],
            ['IBLOCK_ID' => $this->arResult['IBLOCK']['ID'], 'CODE' => $this->arParams['ELEMENT_CODE'], 'ACTIVE' => 'Y'],
			false,
			['nTopCount' => false]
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
				if ($code == 'PRODS') {
                    $rsProds = CIBlockElement::getList(
                        ['SORT' => 'asc'],
                        ['IBLOCK_ID' => 3, /*'CATALOG_TYPE' => 'D',*/ 'ID' => $arItem['PROPERTIES'][$code]['VALUE'], 'ACTIVE' => 'Y'],
                        false,
                        ['nTopCount' => count($arItem['PROPERTIES'][$code]['VALUE'])],
                        ['ID','NAME','DETAIL_PAGE_URL','PREVIEW_PICTURE']
                    );
                    while ($obProds = $rsProds->GetNextElement()) {
                        $arItemProds = $obProds->GetFields();
                        $arItemProds['PROPERTIES'] = $obProds->GetProperties();

                        $arItemProds['DISPLAY_PROPERTIES'] = [];
                        foreach ($arItemProds['PROPERTIES'] as $codeProds => $arPropProds) {
                            $propProds = $arItemProds['PROPERTIES'][$codeProds];
                            if (
                                (is_array($propProds['VALUE']) && count($propProds['VALUE']))
                                || (!is_array($propProds['VALUE']) && strlen($propProds['VALUE']))
                            ) {
                                $arItem['DISPLAY_PROPERTIES'][$codeProds] = CIBlockFormatProperties::GetDisplayValue($arItemProds, $propProds, 'app_banner');
                            }
                        }

                        $arItemProds['PRICES']['BASE'] = excelPriceGetBasePrice($arItemProds['ID']);
                        $arItemProds['PRICES']['DISCOUNT'] = CPrice::GetByID(array(), $arItemProds['ID']);
                        $arItemProds['PRICES']['BASE']["PRICE"] = floor($arItemProds['PRICES']['BASE']["PRICE"]);

                        /*JUST GET PRICE IN ONE LINE OF CODE*/
                        $arDiscounts = CCatalogDiscount::GetDiscountByProduct(
                            $arItemProds['ID'],
                            $USER->GetUserGroupArray(),
                            "N",
                            1
                        );
                        if($arDiscounts !== false) {
                            $price = CCatalogProduct::CountPriceWithDiscount(
                                $arItemProds['PRICES']['BASE']["PRICE"],
                                $arItemProds['PRICES']['BASE']["CURRENCY"],
                                $arDiscounts
                            );
                        }
                        $arItemProds['PRICES']['DISCOUNT'] = $price;

                        /*SERIES OR SIMPLE PRODUCT*/
                        if ($arItemProds['PROPERTIES']['IS_SERIES_MAIN_PRODUCT']['VALUE'] == 'да') {
                            $arSectionData = CIBlockSection::GetByID($arItemProds['IBLOCK_SECTION_ID'])->Fetch();
                            $arItemProds['SERIE_NAME'] = $arSectionData['NAME'];
                            $arItemProds['SERIE_PICTURE'] = $arSectionData['PICTURE'];

                            $tmpSectionData = getSection($arItemProds['IBLOCK_SECTION_ID'] , array("UF_MORE_PHOTO") );
                            if (empty($tmpSectionData["PICTURE"]) && !empty($tmpSectionData['UF_MORE_PHOTO']) && !empty($tmpSectionData['UF_MORE_PHOTO'][0])) {
                                $arItemProds["SERIE_PICTURE"] = $tmpSectionData['UF_MORE_PHOTO'][0];
                            }

                            $arItemProds['SERIE_URL'] = getParentsTreeUrl($arItemProds['IBLOCK_SECTION_ID']);
                            //$arItemProds['SERIE_PRICE'] = 0;

//                            $rsProdsSItems = CIBlockElement::getList(
//                                ['SORT' => 'asc'],
//                                ['IBLOCK_ID' => 3, /*'CATALOG_TYPE' => 'D',*/ 'PROPERTY_SERIES_PRODUCT' => '1', 'SECTION_ID' => $arItemProds['IBLOCK_SECTION_ID'], 'ACTIVE' => 'Y'],
//                                false,
//                                ['nTopCount' => 50]
//                            );
//                            while ($obProdsSItems = $rsProdsSItems->GetNextElement()) {
//                                $arItemProdsSItems = $obProdsSItems->GetFields();
//
//                                $arItemProdsSItems['PRICES']['BASE'] = CPrice::GetBasePrice($arItemProdsSItems['ID']);
//                                $arItemProdsSItems['PRICES']['DISCOUNT'] = CPrice::GetByID(array(), $arItemProdsSItems['ID']);
//
//                                /*JUST GET PRICE IN ONE LINE OF CODE*/
//                                $arDiscountsSItems = CCatalogDiscount::GetDiscountByProduct(
//                                    $arItemProdsSItems['ID'],
//                                    $USER->GetUserGroupArray(),
//                                    "N",
//                                    1
//                                );
//                                if ($arDiscountsSItems !== false) {
//                                    $priceSItems = CCatalogProduct::CountPriceWithDiscount(
//                                        $arItemProdsSItems['PRICES']['BASE']["PRICE"],
//                                        $arItemProdsSItems['PRICES']['BASE']["CURRENCY"],
//                                        $arDiscountsSItems
//                                    );
//                                }
//                                $arItemProdsSItems['PRICES']['DISCOUNT'] = $priceSItems;
//
//                                $arItemProds['SERIE_PRICE'] += floor($priceSItems);
//                            }

                            // {@ formation of buttons and links for editing from the front of the element
                            $arButtons = CIBlock::GetPanelButtons(
                                $arItemProds["IBLOCK_ID"],
                                $arItemProds["ID"],
                                0,
                                array("SECTION_BUTTONS" => false, "SESSID" => false)
                            );
                            $arItemProds["EDIT_LINK"] = $arButtons["edit"]["edit_element"]["ACTION_URL"];
                            $arItemProds["DELETE_LINK"] = $arButtons["edit"]["delete_element"]["ACTION_URL"];
                            // @}

                            $this->arResult['SERIES'][] = $arItemProds;
                        } else {
                            $this->arResult['PRODS'][] = $arItemProds;
                        }
                        /*SERIES OR SIMPLE PRODUCT*/
                    }
                }
			}

			Iblock\Component\Tools::getFieldImageData(
				$arItem,
				['PREVIEW_PICTURE', 'DETAIL_PICTURE'],
				Iblock\Component\Tools::IPROPERTY_ENTITY_ELEMENT,
				'IPROPERTY_VALUES'
			);

            // {@ formation of buttons and links for editing from the front of the element
            $arButtons = CIBlock::GetPanelButtons(
                $arItem["IBLOCK_ID"],
                $arItem["ID"],
                0,
                array("SECTION_BUTTONS" => false, "SESSID" => false)
            );
            $arItem["EDIT_LINK"] = $arButtons["edit"]["edit_element"]["ACTION_URL"];
            $arItem["DELETE_LINK"] = $arButtons["edit"]["delete_element"]["ACTION_URL"];
            // @}

            /*SEO TITLE START*/
            $ipropValues = new \Bitrix\Iblock\InheritedProperty\ElementValues($arItem['IBLOCK_ID'],$arItem['ID']);
            $IPROPERTY = $ipropValues->getValues();
            $arItem['META_TITLE'] = $IPROPERTY['ELEMENT_META_TITLE'];
            /*SEO TITLE END*/

			$this->arResult['ITEM'] = $arItem;
		}

		if (!$this->arResult['ITEM']) {
			$this->AbortResultCache();
            $this->goto404();
		}
	}
}
