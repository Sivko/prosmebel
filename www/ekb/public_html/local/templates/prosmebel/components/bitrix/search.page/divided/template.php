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

<?
$ruMonth = array(
    '01' => 'Января',
    '02' => 'Февраля',
    '03' => 'Марта',
    '04' => 'Апреля',
    '05' => 'Мая',
    '06' => 'Июня',
    '07' => 'Июля',
    '08' => 'Августа',
    '09' => 'Сентября',
    '10' => 'Октября',
    '11' => 'Ноября',
    '12' => 'Декабря'
);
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

        <?
            /*FILTER PRODUCTS AND SERIES*/
            $products = array();
            $series = array();
            foreach ($arResult["SEARCH"]["PRODS"] as $fItem) {
                $res = CIBlockElement::GetProperty(3, $fItem['ITEM_ID'], array("sort" => "asc"), Array("CODE"=>"IS_SERIES_MAIN_PRODUCT"));
                while ($ob = $res->GetNext()) {
                    if ($ob['VALUE_XML_ID'] == 'Y') {
                        $series[] = $fItem;
                    } else {
                        $products[] = $fItem;
                    }
                }
            }
        ?>

        <div class="search-result">

            <div class="category df">
                <div class="name">
                    Серии (<span><?=count($series)?></span>)
                </div>
                <?if(count($series)>3):?>
                    <div class="show-all mob">
                        <a href="/search/series/?q=<?=$arResult["REQUEST"]["QUERY"]?>">
                            <div class="btn">Показать все</div>
                        </a>
                    </div>
                <?endif;?>
            </div>
            <div class="special-cont swiper-scroller-search df sets">
                <?if(count($series)>0):?>
                    <? $counter = 0; ?>
                    <?foreach($series as $item):?>
                        <? if ($counter < 4) { ?>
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

                                //$arItem['PREVIEW_PICTURE'] = $arItem['PREVIEW_PICTURE'];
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
                            }

                            /*GET SERIE DATA*/
                            $arSectionData = CIBlockSection::GetByID($data['IBLOCK_SECTION_ID'])->Fetch();
                            $arItemProds['SERIE_NAME'] = $arSectionData['NAME'];
                            $arItemProds['SERIE_PICTURE'] = $arSectionData['PICTURE'];

                            $tmpSectionData = getSection($data['IBLOCK_SECTION_ID'] , array("UF_MORE_PHOTO") );
                            if (empty($tmpSectionData["PICTURE"]) && !empty($tmpSectionData['UF_MORE_PHOTO']) && !empty($tmpSectionData['UF_MORE_PHOTO'][0])) {
                                $arItemProds["SERIE_PICTURE"] = $tmpSectionData['UF_MORE_PHOTO'][0];
                            }

                            $arItemProds['SERIE_URL'] = getParentsTreeUrl($data['IBLOCK_SECTION_ID']);
                            ?>
                            <a href="<?=$arItemProds['SERIE_URL']?>" class="specials">
                                <picture>
                                    <img class="lazy"
                                         data-src="<?=CFile::ResizeImageGet( $arItemProds['SERIE_PICTURE'], array("width" => 560, "height" => 260), BX_RESIZE_IMAGE_EXACT)["src"]?>"
                                         alt="<?=$data['NAME']?>">
                                </picture>
                                <div class="text-cont trs">
                                    <div class="hide-text trs">
                                        <p><?echo strtok($item["TITLE_FORMATED"], '#')?></p>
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
                        <? } ?>
                        <? $counter++; ?>
                    <?endforeach;?>
                <?else:?>
                    <?ShowNote(GetMessage("SEARCH_NOTHING_TO_FOUND"));?>
                <?endif;?>
            </div>
            <div class="category mob df">
                <div class="name mob">
                    Серии (<span><?=count($series)?></span>)
                </div>
                <?if(count($series)>3):?>
                    <div class="show-all">
                        <a href="/search/series/?q=<?=$arResult["REQUEST"]["QUERY"]?>">
                            <div class="btn">Показать все</div>
                        </a>
                    </div>
                <?endif;?>
            </div>

            <div class="category df">
                <div class="name">
                    Товары (<span><?=count($products)?></span>)
                </div>
                <?if(count($products)>4):?>
                    <div class="show-all mob">
                        <a href="/search/products/?q=<?=$arResult["REQUEST"]["QUERY"]?>">
                            <div class="btn">Показать все</div>
                        </a>
                    </div>
                <?endif;?>
            </div>
            <div class="special-cont swiper-scroller-search df">
                <?if(count($products)>0):?>
                    <? $counter = 0; ?>
                    <?foreach($products as $item):?>
                        <? if ($counter < 4) { ?>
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

                                //$arItem['PREVIEW_PICTURE'] = $arItem['PREVIEW_PICTURE'];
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
                            }
                            ?>
                            <a href="<?echo $item["URL"]?>" class="specials">
                                <picture>
                                    <img class="lazy"
                                         data-src="<? echo CFile::ResizeImageGet(
                                             $data['PREVIEW_PICTURE'], array("width" => 281, "height" => 215),
                                             '')["src"] ?>"
                                         alt="<?=$data['NAME']?>">
                                </picture>
                                <div class="text-cont trs">
                                    <div class="hide-text trs">
<p><?echo strtok($item["TITLE_FORMATED"], '#')?></p>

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
                        <? } ?>
                        <? $counter++; ?>
                    <?endforeach;?>
                <?else:?>
                    <?ShowNote(GetMessage("SEARCH_NOTHING_TO_FOUND"));?>
                <?endif;?>
            </div>
            <div class="category mob df">
                <div class="name mob">
                    Товары (<span><?=count($products)?></span>)
                </div>
                <?if(count($products)>4):?>
                    <div class="show-all">
                        <a href="/search/products/?q=<?=$arResult["REQUEST"]["QUERY"]?>">
                            <div class="btn">Показать все</div>
                        </a>
                    </div>
                <?endif;?>
            </div>

            <div class="category df">
                <div class="name">
                    Новости (<span><?=count($arResult["SEARCH"]["NEWS"])?></span>)
                </div>
                <?if(count($arResult["SEARCH"]["NEWS"])>3):?>
                    <div class="show-all mob">
                        <a href="/search/news/?q=<?=$arResult["REQUEST"]["QUERY"]?>">
                            <div class="btn">Показать все</div>
                        </a>
                    </div>
                <?endif;?>
            </div>
            <div class="news appear">
                <div class="news-list">
                    <?if(count($arResult["SEARCH"]["NEWS"])>0):?>
                        <? $counter = 0; ?>
                        <?foreach($arResult["SEARCH"]["NEWS"] as $item):?>
                            <? if ($counter < 3) { ?>
                                <?
                                $data = [];
                                $rs = CIBlockElement::getList(
                                    ['CREATED_DATE' => 'DESC', 'SORT' => 'asc'],
                                    ['IBLOCK_ID' => 12, 'ID' => $item["ITEM_ID"]],
                                    false,
                                    ['nTopCount' => $this->arParams['COUNT']],
                                    array("ID", "NAME", "DETAIL_PAGE_URL", 'PREVIEW_PICTURE', 'PREVIEW_TEXT', 'CREATED_DATE')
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

                                    /*Iblock\Component\Tools::getFieldImageData(
                                        $arItem,
                                        ['PREVIEW_PICTURE', 'DETAIL_PICTURE'],
                                        Iblock\Component\Tools::IPROPERTY_ENTITY_ELEMENT,
                                        'IPROPERTY_VALUES'
                                    );*/

                                    $data = $arItem;
                                }
                                ?>
                                <a href="<?echo $item["URL"]?>" class="new">
                                    <div class="bg-cont df aic jcc">
                                        <picture>
                                            <img class="lazy"
                                                 data-src="<? echo CFile::ResizeImageGet(
                                                     $data['PREVIEW_PICTURE'], array("width" => 580, "height" => 260),
                                                     '')["src"] ?>"
                                                 alt="<?=$data['NAME']?>">
                                        </picture>
                                    </div>
                                    <?
                                    $newDate = DateTime::createFromFormat('Y.m.j', $data['CREATED_DATE']);
                                    ?>
                                    <p class="date"><?=$newDate->format('d').' '.$ruMonth[$newDate->format('m')].', '.$newDate->format('Y')?></p>
                                    <h3><?echo $item["TITLE_FORMATED"]?></h3>
                                    <p><?=$data['PREVIEW_TEXT']?>...</p>
                                </a>
                            <? } ?>
                            <? $counter++; ?>
                        <?endforeach;?>
                    <?else:?>
                        <?ShowNote(GetMessage("SEARCH_NOTHING_TO_FOUND"));?>
                    <?endif;?>
                </div>
            </div>
            <div class="category mob df">
                <div class="name mob">
                    Новости (<span><?=count($arResult["SEARCH"]["NEWS"])?></span>)
                </div>
                <?if(count($arResult["SEARCH"]["NEWS"])>3):?>
                    <div class="show-all">
                        <a href="/search/news/?q=<?=$arResult["REQUEST"]["QUERY"]?>">
                            <div class="btn">Показать все</div>
                        </a>
                    </div>
                <?endif;?>
            </div>

        </div>

    </div>
</section>
