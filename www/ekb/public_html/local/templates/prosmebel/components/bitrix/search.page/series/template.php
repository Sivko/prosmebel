<?if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die();
/** @var array $arParams */
/** @var array $arResult */
/** @global CMain $APPLICATION */
/** @global CUser $USER */
/** @global CDatabase $DB */
/** @var CBitrixComponentTemplate $this */
/** @var string $templateName */
/** @var string $templateFile */
/** @var string $templateFolder */
/** @var string $componentPath */
/** @var CBitrixComponent $component */
?>

<style>
    #search .specials picture img {
        max-height: 100%;
    }
    #search .specials .cost.sale span:first-child {
        text-decoration: line-through;
        margin-right: 2px;
    }
    #search .specials .cost.sale span:last-child {
        color: #FC7703;
        margin-left: 2px;
    }
</style>

<section id="search">
    <div class="search-cont">
        <div class="search-panel">
            <form class="df aic" action="" method="get">
                <input class="field" type="text" placeholder="Что будем искать?" name="q" value="<?=$arResult["REQUEST"]["QUERY"]?>" size="40" />
                <input class="submit" type="submit" value="" />
            </form>
        </div>
        <?if(isset($arResult["REQUEST"]["ORIGINAL_QUERY"])):?>
            <div class="search-language-guess">
                <?echo GetMessage("CT_BSP_KEYBOARD_WARNING", array("#query#"=>'<a href="'.$arResult["ORIGINAL_QUERY_URL"].'">'.$arResult["REQUEST"]["ORIGINAL_QUERY"].'</a>'))?>
            </div><br />
        <?endif;?>
        <div class="search-result">

            <?
            /*FILTER PRODUCTS AND SERIES*/
            $products = array();
            $series = array();
            foreach ($arResult["SEARCH"]["PRODS"] as $fItem) {
                $res = CIBlockElement::GetProperty(3, $fItem['ITEM_ID'], array("sort" => "asc"), Array("CODE"=>"IS_SERIES_MAIN_PRODUCT"));
                while ($ob = $res->GetNext()) {
                    if ($ob['VALUE_XML_ID'] == 'Y') {
                        $series[] = $fItem;
                    }
                }
            }
            ?>

            <div class="category df">
                <div class="name">
                    Серии (<span><?=count($series)?></span>)
                </div>
            </div>
            <div class="special-cont swiper-scroller-search df sets">
                <?if(count($series)>0):?>
                    <?foreach($series as $item):?>
                        <?
                        $data = [];
                        $rs = CIBlockElement::getList(
                            ['SORT' => 'asc'],
                            ['IBLOCK_ID' => 3, /*'CATALOG_TYPE' => 'D',*/ 'ID' => $item["ITEM_ID"]],
                            false,
                            false,
                            ['ID','NAME','DETAIL_PAGE_URL','PREVIEW_PICTURE']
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

                            $data = $arItem;

                            /*GET SERIE DATA*/
                            $arSectionData = CIBlockSection::GetByID($data['IBLOCK_SECTION_ID'])->Fetch();
                            $arItemProds['SERIE_NAME'] = $arSectionData['NAME'];
                            $arItemProds['SERIE_PICTURE'] = $arSectionData['PICTURE'];

                            $tmpSectionData = getSection($data['IBLOCK_SECTION_ID'] , array("UF_MORE_PHOTO") );
                            if (empty($tmpSectionData["PICTURE"]) && !empty($tmpSectionData['UF_MORE_PHOTO']) && !empty($tmpSectionData['UF_MORE_PHOTO'][0])) {
                                $arItemProds["SERIE_PICTURE"] = $tmpSectionData['UF_MORE_PHOTO'][0];
                            }

                            $arItemProds['SERIE_URL'] = getParentsTreeUrl($data['IBLOCK_SECTION_ID']);
                        }
                        ?>
                        <a href="<?=$arItemProds['SERIE_URL']?>" class="specials">
                            <picture>
                                <img class="lazy"
                                     data-src="<?=CFile::ResizeImageGet( $arItemProds['SERIE_PICTURE'], array("width" => 560, "height" => 260), BX_RESIZE_IMAGE_EXACT)["src"]?>"
                                     alt="<?=$data['NAME']?>">
                            </picture>
                            <div class="text-cont trs">
                                <div class="hide-text trs">
                                    <p><?echo $item["TITLE_FORMATED"]?></p>
                                </div>
                                <div class="more-cont df aic jcc">
                                    <? if ($data['PROPERTIES']['NEWPRODUCT']['VALUE'] == 'да') { ?>
                                        <span class="new df aic jcc"><?=$data['PROPERTIES']['NEWPRODUCT']['NAME']?></span>
                                    <? } ?>
                                    <? if ($data['PROPERTIES']['SALELEADER']['VALUE'] == 'да') { ?>
                                        <span class="new df aic jcc"><?=$data['PROPERTIES']['SALELEADER']['NAME']?></span>
                                    <? } ?>
                                    <? if ($data['PROPERTIES']['CHAR_COLOR']['VALUE']) {
                                        $colorData = getColorsDataForProduct($data['PROPERTIES']['CHAR_COLOR']['USER_TYPE_SETTINGS']['TABLE_NAME']); ?>
                                        <div class="colores df aic">
                                            <? $counter = 0; ?>
                                            <? foreach ($data['PROPERTIES']['CHAR_COLOR']['VALUE'] as $color) { ?>
                                                <? if ($counter < 3) { ?>
                                                    <span class="color">
                                                            <img src="<?=$colorData[$color]['UF_FILE'];?>" alt="<?=$colorData[$color]['UF_NAME'];?>">
                                                        </span>
                                                <? } ?>
                                                <? $counter++; ?>
                                            <? } ?>
                                            <? if (count($data['PROPERTIES']['CHAR_COLOR']['VALUE']) > 3) { ?>
                                                <span>+<?=count($data['PROPERTIES']['CHAR_COLOR']['VALUE'])-3?></span>
                                            <? } ?>
                                        </div>
                                    <? } ?>
                                </div>
                                <p class="cost <? if ($data['PRICES']['DISCOUNT'] != $data['PRICES']['BASE']['PRICE']) { echo 'sale'; } ?>">
                                    <? if ($data['PRICES']['DISCOUNT'] != $data['PRICES']['BASE']['PRICE']) { ?>
                                        <span><?=CCurrencyLang::CurrencyFormat( $data['PRICES']['DISCOUNT'], $data['PRICES']['BASE']['CURRENCY'] ) ?></span>
                                    <? } ?>
                                    <span><?=CCurrencyLang::CurrencyFormat( $data['PRICES']['BASE']['PRICE'], $data['PRICES']['BASE']['CURRENCY'] ) ?></span>
                                </p>
                            </div>
                        </a>
                    <?endforeach;?>
                <?else:?>
                    <?ShowNote(GetMessage("SEARCH_NOTHING_TO_FOUND"));?>
                <?endif;?>
            </div>
            <div class="category mob df">
                <div class="name mob">
                    Серии (<span><?=count($series)?></span>)
                </div>
            </div>

        </div>
    </div>
</section>
