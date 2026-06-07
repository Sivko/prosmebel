<? if ( !defined( 'B_PROLOG_INCLUDED' ) || B_PROLOG_INCLUDED !== TRUE )
	die();

use \Bitrix\Main\Application;
use \Bitrix\Main\Localization\Loc;

/**
 * @global CMain $APPLICATION
 * @var array $arParams
 * @var array $item
 * @var array $actualItem
 * @var array $minOffer
 * @var array $itemIds
 * @var array $price
 * @var array $measureRatio
 * @var bool $haveOffers
 * @var bool $showSubscribe
 * @var array $morePhoto
 * @var bool $showSlider
 * @var bool $itemHasDetailUrl
 * @var string $imgTitle
 * @var string $productTitle
 * @var string $buttonSizeClass
 * @var CatalogSectionComponent $component
 */
?>

<?
$path = '/local/templates/prosmebel/';

$arraySaleToSections = [9485];

//_debug($arResult['ITEM']['IBLOCK_SECTION_ID'], true, true);

if($arResult['ITEM']['IBLOCK_SECTION_ID'] == 9248 || $arResult['ITEM']['IBLOCK_SECTION_ID'] == 8846 || $arResult['ITEM']['IBLOCK_SECTION_ID'] == 9190 || $arResult['ITEM']['IBLOCK_SECTION_ID'] == 9817)
{
	$prefix = getCategoryPrefix($arResult['ITEM']['IBLOCK_SECTION_ID']);
}
$arSeoInfo = getSeoInfo();
if($arSeoInfo["PROPERTY_H1_VALUE"])
    $prefix = "{$arSeoInfo["PROPERTY_H1_VALUE"]} ";

?>

<div class="prod-card appear">
	<? if ( $itemHasDetailUrl ) { ?>

	<?php
//	$newUrl = CIBlockElement::GetByID( $item["ID"] )->GetNext();
//	$item["DETAIL_PAGE_URL"] = $newUrl["DETAIL_PAGE_URL"];

	$parentsUrl = getParentsTreeUrl($item["~IBLOCK_SECTION_ID"]);

	$series = FALSE;
	if ( isSeries( array("ID" => $item["IBLOCK_SECTION_ID"]) ) ) {
		$series = getSection( $item["~IBLOCK_SECTION_ID"] , array("UF_MORE_PHOTO") );
		if (empty($series["PICTURE"]) && !empty($series['UF_MORE_PHOTO']) && !empty($series['UF_MORE_PHOTO'][0])) {
			$series["PICTURE"] = $series['UF_MORE_PHOTO'][0];
		}

		$url = $parentsUrl;
		//$seriePrice = 0;

		/*Calc Serie Price by items*/
//        $rsProdsSItems = CIBlockElement::getList(
//            ['SORT' => 'asc'],
//            ['IBLOCK_ID' => 3, /*'CATALOG_TYPE' => 'D',*/ 'PROPERTY_SERIES_PRODUCT' => '1', 'SECTION_ID' => $item["~IBLOCK_SECTION_ID"]],
//            false,
//            ['nTopCount' => 50]
//        );
//        while ($obProdsSItems = $rsProdsSItems->GetNextElement()) {
//            $arItemProdsSItems = $obProdsSItems->GetFields();
//
//            $arItemProdsSItems['PRICES']['BASE'] = CPrice::GetBasePrice($arItemProdsSItems['ID']);
//            $arItemProdsSItems['PRICES']['DISCOUNT'] = CPrice::GetByID(array(), $arItemProdsSItems['ID']);
//
//            /*JUST GET PRICE IN ONE LINE OF CODE*/
//            $arDiscountsSItems = CCatalogDiscount::GetDiscountByProduct(
//                $arItemProdsSItems['ID'],
//                $USER->GetUserGroupArray(),
//                "N",
//                1
//            );
//            if ($arDiscountsSItems !== false) {
//                $priceSItems = CCatalogProduct::CountPriceWithDiscount(
//                    $arItemProdsSItems['PRICES']['BASE']["PRICE"],
//                    $arItemProdsSItems['PRICES']['BASE']["CURRENCY"],
//                    $arDiscountsSItems
//                );
//            }
//            $arItemProdsSItems['PRICES']['DISCOUNT'] = $priceSItems;
//
//            $seriePrice += floor($priceSItems);
//        }
	} else {
		$url = $parentsUrl . $item['CODE'];
	}

	// RIV
	if (SITE_ID != 's1') {
		$sitedir = preg_replace("#/$#", "", SITE_DIR);
		$url = $sitedir.$url;

		}
	?>

	<?
	$catImgCutOver = false;
	if ($item["IBLOCK_SECTION_ID"] == '9485') {
		$catImgCutOver = true;
	}
	//var_dump($catImgCutOver);
	?>
	<a class="specials" href="<?=rtrim( $url, '/' )?>/" onclick="" title="<? if ( $series ) { echo $series["NAME"]; } else { echo $imgTitle; } ?>" data-entity="image-wrapper">
	<? }?>

	<?
	$arFilters = [
		[
			"name"     => "watermark",
			"position" => "center",
			"size"     => "real",
			"fill"     => "resize",
			"file"     => $_SERVER['DOCUMENT_ROOT'] . "/images/watermark_small.png"
		]
	];

	$imgId = (($series && $series["PICTURE"]) ? $series["PICTURE"] : $item['PREVIEW_PICTURE']["ID"]);
	$mainImage = CFile::ResizeImageGet(
		$imgId,
		[
			"width"  => ($series && !$catImgCutOver ? 561 : 281),
			"height" => ($series && !$catImgCutOver ? 421 : 215)
		],
		($series && $series["PICTURE"] && !$catImgCutOver ? BX_RESIZE_IMAGE_EXACT : ''),
		true,
		$arFilters
	);

	?>

		<picture>

            <?if($arResult["ITEM"]["PROPERTIES"]["DISCOUNT"]["VALUE"]):?>
                <div class="sticker">
                    <?=$arResult["ITEM"]["PROPERTIES"]["DISCOUNT"]["VALUE"]?>
                </div>
            <?endif?>
			<img class="lazy"
				 data-src="<? echo $mainImage["src"] ?>"
				 alt="<? if ( $series ) { echo $series["NAME"]; } else { echo $imgTitle; } ?>">
		</picture>

		<?php if ( $series && !$catImgCutOver ) { ?>
			<div class="title-cont">
				<div class="name"><?php echo $prefix.$series["NAME"] ?></div>
				<div class="df">
					<? if ($item['PROPERTIES']['CHAR_COLOR']['VALUE']) {
						$colorData = getColorsDataForProduct($item['PROPERTIES']['CHAR_COLOR']['USER_TYPE_SETTINGS']['TABLE_NAME']); ?>
						<div class="colores df aic">
							<? $counter = 0; ?>
							<? foreach ($item['PROPERTIES']['CHAR_COLOR']['VALUE'] as $color) { ?>
								<? if ($counter < 3) { ?>
									<span class="color">
								<img src="<?=$colorData[$color]['UF_FILE'];?>" alt="<?=$colorData[$color]['UF_NAME'];?>">
							</span>
								<? } ?>
								<? $counter++; ?>
							<? } ?>
							<? if (count($item['PROPERTIES']['CHAR_COLOR']['VALUE']) > 3) { ?>
								<span>+<?=count($item['PROPERTIES']['CHAR_COLOR']['VALUE'])-3?></span>
							<? } ?>
						</div>
					<? } ?>
					<p class="cost text-left">
						<span>
							<?php
							$ar_res = excelPriceGetBasePrice($item['ID']);
							$price = CCurrencyRates::ConvertCurrency($ar_res["PRICE"], $ar_res["CURRENCY"], 'RUB');

							$text = 'Цена за рабочее место от:';
							if (in_array($item['IBLOCK_SECTION_ID'], $arraySaleToSections)) {
								$text = 'Цена от:';
							}

						    $currentPrice = CurrencyFormat(floor($price), 'RUB');
					        if(substr_count($APPLICATION->GetCurPage(), "/kabinet_prezidenta/")):
					            $text = "Цена по запросу";
					            $currentPrice = "";
					        endif;

							echo '<strong>' . $text . '</strong> ' . $currentPrice . '<br>';

							if ($item['CAN_BUY']) {
								echo '<strong class="green">В наличии</strong><br>';
							} else {
								echo '<strong>Под заказ</strong><br>';
							}
							?>
						</span>
					</p>
				</div>
			</div>
		<?php } else { ?>
			<div class="text-cont trs">
				<div class="hide-text trs">
					<p><?php echo $prefix.$productTitle ?></p>
				</div>

				<div class="more-cont df aic jcc">
					<? if ( $item['DISPLAY_PROPERTIES']['SPECIALOFFER']['VALUE'] == 'да' ) { ?>
						<span class="new df aic jcc"><? echo $item['DISPLAY_PROPERTIES']['SPECIALOFFER']['NAME']; ?></span>
					<? } ?>
						<? if ( $item['DISPLAY_PROPERTIES']['NEWPRODUCT']['VALUE'] == 'да' ) { ?>
						<span class="new df aic jcc"><? echo $item['DISPLAY_PROPERTIES']['NEWPRODUCT']['NAME']; ?></span>
					<? } ?>
						<? /* if ($item['DISPLAY_PROPERTIES']['SALELEADER']['VALUE'] == 'да') { */ ?><!--
						<span class="new df aic jcc"><? /* echo $item['DISPLAY_PROPERTIES']['SALELEADER']['NAME']; */ ?></span>
					--><? /* } */ ?>
					<? if ($item['PROPERTIES']['CHAR_COLOR']['VALUE']) {
						$colorData = getColorsDataForProduct($item['PROPERTIES']['CHAR_COLOR']['USER_TYPE_SETTINGS']['TABLE_NAME']); ?>
						<div class="colores df aic">
							<? $counter = 0; ?>
							<? foreach ($item['PROPERTIES']['CHAR_COLOR']['VALUE'] as $color) { ?>
								<? if ($counter < 3) { ?>
								<span class="color">
									<img src="<?=$colorData[$color]['UF_FILE'];?>" alt="<?=$colorData[$color]['UF_NAME'];?>">
								</span>
								<? } ?>
								<? $counter++; ?>
							<? } ?>
							<? if (count($item['PROPERTIES']['CHAR_COLOR']['VALUE']) > 3) { ?>
								<span>+<?=count($item['PROPERTIES']['CHAR_COLOR']['VALUE'])-3?></span>
							<? } ?>
						</div>
					<? } ?>
				</div>

					<p class="cost <? if ( $arParams['SHOW_OLD_PRICE'] === 'Y' && $price['RATIO_BASE_PRICE'] != $price['RATIO_PRICE'] ) {
						echo 'sale';
					} ?>">
						<? if ( $arParams['SHOW_OLD_PRICE'] === 'Y' && $price['RATIO_BASE_PRICE'] != $price['RATIO_PRICE'] ) { ?>
						<span><?= CCurrencyLang::CurrencyFormat( $price['RATIO_BASE_PRICE'], $price['CURRENCY'] ) ?></span>
					<? } ?>
					<span>
					<?php
						$ar_res = excelPriceGetBasePrice($item['ID']);
						$price = CCurrencyRates::ConvertCurrency($ar_res["PRICE"], $ar_res["CURRENCY"], 'RUB');
						if (!$series || in_array($item['IBLOCK_SECTION_ID'], $arraySaleToSections)) {
							echo '<strong>Цена от:</strong> ' . CurrencyFormat(floor($price), 'RUB') . '<br>';
						} else {
							echo '<strong>Цена за рабочее место от:</strong> ' . CurrencyFormat(floor($price), 'RUB') . '<br>';
						}
					?>
					</span>


					<?
					if ($item['CAN_BUY']) {
						echo '<strong class="green">В наличии</strong><br>';
					} else {
						echo '<strong>Под заказ</strong><br>';
					}
					?>

				</p>
			</div>
		<?php } ?>


	<? if ( $itemHasDetailUrl ) { ?>
	</a>
	<? } ?>

<?
$app = Application::getInstance();
$context = $app->getContext();
$request = $context->getCurrent()->getRequest();
if (!$request->isAjaxRequest()) {
?>
<!--микроразметка "карточка продукта в категориях" http://schema.org-->
<script type="application/ld+json">
	{
		"@context": "http://schema.org/",
		"@type": "Product",
		"name": "<? if ( $series ) {
						echo $series["NAME"];
					} else {
						echo $productTitle;
					}
				 ?>",
		"image": "<?=baseUrl().CFile::ResizeImageGet( $series && $series["PICTURE"] ? $series["PICTURE"] : $item['PREVIEW_PICTURE']["ID"], array("width" => $series ? 400 : 281, "height" => $series ? 260 : 215),
		$series && $series["PICTURE"] ? BX_RESIZE_IMAGE_EXACT : '' )["src"];?>",
		"description": "<?=strip_tags( $item['DETAIL_TEXT'] );?>",
		"brand": {
			"@type": "Thing",
			"name": "<?=$item['DISPLAY_PROPERTIES']['BRAND_REF']['DISPLAY_VALUE']?>"
		},
		"mpn": false,
		"sku": false,
		"offers": {
			"@type": "Offer",
			"priceCurrency": "<?=$price['CURRENCY']?>",
			"price": "<? if ( $series ) {
							echo $price['RATIO_PRICE'];
						} else {
							if ( $arParams['SHOW_OLD_PRICE'] === 'Y' && $price['RATIO_BASE_PRICE'] != $price['RATIO_PRICE'] ) {
								echo $price['RATIO_BASE_PRICE'];
							}
							echo $price['RATIO_PRICE'];
						}
					  ?>",
			"availability": "<?
								if ( $item['PROPERTIES']['CHAR_STOCK']['VALUE'] == 'Вналичии' ) {
									echo 'InStock';
								} else {
									echo 'OutOfStock';
								}
							 ?>",
			"url": "<?=baseUrl($url);?>"
		}
	}
</script>
<? } ?>

	<?
		$disableSomeFunc = FALSE;
		if ( !empty( $arParams['PRODUCT_BLOCKS_ORDER'] ) && $disableSomeFunc ) {
			foreach ( $arParams['PRODUCT_BLOCKS_ORDER'] as $blockName ) {
				switch ( $blockName ) {
				case 'price': ?>
					<div class="product-item-info-container product-item-price-container" data-entity="price-block">
						<?
								if ( $arParams['SHOW_OLD_PRICE'] === 'Y' ) {
							?>
									<span class="product-item-price-old" id="<?= $itemIds['PRICE_OLD'] ?>"
								<?= ( $price['RATIO_PRICE'] >= $price['RATIO_BASE_PRICE'] ? 'style="display: none;"' : '' ) ?>>
								<?= $price['PRINT_RATIO_BASE_PRICE'] ?>
							</span>&nbsp;
							<?
						}
						?>
							<span class="product-item-price-current" id="<?= $itemIds['PRICE'] ?>">
							<?
								if ( !empty( $price ) ) {
									if ( $arParams['PRODUCT_DISPLAY_MODE'] === 'N' && $haveOffers ) {
										echo Loc::getMessage( 'CT_BCI_TPL_MESS_PRICE_SIMPLE_MODE', array(
											'#PRICE#' => $price['PRINT_RATIO_PRICE'],
											'#VALUE#' => $measureRatio,
														'#UNIT#'  => $minOffer['ITEM_MEASURE']['TITLE']
												) );
									} else {
									echo $price['PRINT_RATIO_PRICE'];
								}
							}
							?>
						</span>
					</div>
					<?
					break;

				case 'quantityLimit':
						if ( $arParams['SHOW_MAX_QUANTITY'] !== 'N' ) {
							if ( $haveOffers ) {
								if ( $arParams['PRODUCT_DISPLAY_MODE'] === 'Y' ) {
								?>
								<div class="product-item-info-container product-item-hidden"
										 id="<?= $itemIds['QUANTITY_LIMIT'] ?>"
									 style="display: none;"
									 data-entity="quantity-limit-block">
									<div class="product-item-info-container-title text-muted">
											<?= $arParams['MESS_SHOW_MAX_QUANTITY'] ?>:
										<span class="product-item-quantity text-dark" data-entity="quantity-limit-value"></span>
									</div>
								</div>
								<?
							}
							} else {
								if ( $measureRatio && (float)$actualItem['CATALOG_QUANTITY'] > 0 && $actualItem['CATALOG_QUANTITY_TRACE'] === 'Y' && $actualItem['CATALOG_CAN_BUY_ZERO'] === 'N' ) {
								?>
									<div class="product-item-info-container product-item-hidden" id="<?= $itemIds['QUANTITY_LIMIT'] ?>">
									<div class="product-item-info-container-title text-muted">
											<?= $arParams['MESS_SHOW_MAX_QUANTITY'] ?>:
										<span class="product-item-quantity text-dark" data-entity="quantity-limit-value">
												<?
													if ( $arParams['SHOW_MAX_QUANTITY'] === 'M' ) {
														if ( (float)$actualItem['CATALOG_QUANTITY'] / $measureRatio >= $arParams['RELATIVE_QUANTITY_FACTOR'] ) {
														echo $arParams['MESS_RELATIVE_QUANTITY_MANY'];
														} else {
														echo $arParams['MESS_RELATIVE_QUANTITY_FEW'];
													}
													} else {
														echo $actualItem['CATALOG_QUANTITY'] . ' ' . $actualItem['ITEM_MEASURE']['TITLE'];
												}
												?>
											</span>
									</div>
								</div>
								<?
							}
						}
					}

					break;

				case 'quantity':
						if ( !$haveOffers ) {
							if ( $actualItem['CAN_BUY'] && $arParams['USE_PRODUCT_QUANTITY'] ) {
							?>
							<div class="product-item-info-container product-item-hidden" data-entity="quantity-block">
								<div class="product-item-amount">
									<div class="product-item-amount-field-container">
											<span class="product-item-amount-field-btn-minus no-select" id="<?= $itemIds['QUANTITY_DOWN'] ?>"></span>
											<input class="product-item-amount-field" id="<?= $itemIds['QUANTITY'] ?>" type="number"
												   name="<?= $arParams['PRODUCT_QUANTITY_VARIABLE'] ?>"
												   value="<?= $measureRatio ?>">
											<span class="product-item-amount-field-btn-plus no-select" id="<?= $itemIds['QUANTITY_UP'] ?>"></span>
										<span class="product-item-amount-description-container">
											<span id="<?= $itemIds['QUANTITY_MEASURE'] ?>">
												<?= $actualItem['ITEM_MEASURE']['TITLE'] ?>
											</span>
											<span id="<?= $itemIds['PRICE_TOTAL'] ?>"></span>
										</span>
									</div>
								</div>
							</div>
							<?
						}
						} elseif ( $arParams['PRODUCT_DISPLAY_MODE'] === 'Y' ) {
							if ( $arParams['USE_PRODUCT_QUANTITY'] ) {
							?>
							<div class="product-item-info-container product-item-hidden" data-entity="quantity-block">
								<div class="product-item-amount">
									<div class="product-item-amount-field-container">
											<span class="product-item-amount-field-btn-minus no-select" id="<?= $itemIds['QUANTITY_DOWN'] ?>"></span>
											<input class="product-item-amount-field" id="<?= $itemIds['QUANTITY'] ?>" type="number"
												   name="<?= $arParams['PRODUCT_QUANTITY_VARIABLE'] ?>"
												   value="<?= $measureRatio ?>">
											<span class="product-item-amount-field-btn-plus no-select" id="<?= $itemIds['QUANTITY_UP'] ?>"></span>
										<span class="product-item-amount-description-container">
											<span id="<?= $itemIds['QUANTITY_MEASURE'] ?>"><?= $actualItem['ITEM_MEASURE']['TITLE'] ?></span>
											<span id="<?= $itemIds['PRICE_TOTAL'] ?>"></span>
										</span>
									</div>
								</div>
							</div>
							<?
						}
					}

					break;

				case 'buttons':
					?>
					<div class="product-item-info-container product-item-hidden" data-entity="buttons-block">
						<?
								if ( !$haveOffers ) {
									if ( $actualItem['CAN_BUY'] ) {
								?>
										<div class="product-item-button-container" id="<?= $itemIds['BASKET_ACTIONS'] ?>">
											<button class="btn btn-primary <?= $buttonSizeClass ?>" id="<?= $itemIds['BUY_LINK'] ?>"
										href="javascript:void(0)" rel="nofollow">
												<?= ( $arParams['ADD_TO_BASKET_ACTION'] === 'BUY' ? $arParams['MESS_BTN_BUY'] : $arParams['MESS_BTN_ADD_TO_BASKET'] ) ?>
									</button>
								</div>
								<?
									} else {
								?>
								<div class="product-item-button-container">
									<?
												if ( $showSubscribe ) {
													$APPLICATION->IncludeComponent( 'bitrix:catalog.product.subscribe', '', array(
																	'PRODUCT_ID'         => $actualItem['ID'],
																	'BUTTON_ID'          => $itemIds['SUBSCRIBE_LINK'],
																	'BUTTON_CLASS'       => 'btn btn-primary ' . $buttonSizeClass,
																	'DEFAULT_DISPLAY'    => TRUE,
												'MESS_BTN_SUBSCRIBE' => $arParams['~MESS_BTN_SUBSCRIBE'],
															), $component, array('HIDE_ICONS' => 'Y') );
									}
									?>
											<button class="btn btn-link <?= $buttonSizeClass ?>"
													id="<?= $itemIds['NOT_AVAILABLE_MESS'] ?>" href="javascript:void(0)" rel="nofollow">
												<?= $arParams['MESS_NOT_AVAILABLE'] ?>
									</button>
								</div>
								<?
							}
								} else {
									if ( $arParams['PRODUCT_DISPLAY_MODE'] === 'Y' ) {
								?>
								<div class="product-item-button-container">
									<?
												if ( $showSubscribe ) {
													$APPLICATION->IncludeComponent( 'bitrix:catalog.product.subscribe', '', array(
																	'PRODUCT_ID'         => $item['ID'],
																	'BUTTON_ID'          => $itemIds['SUBSCRIBE_LINK'],
																	'BUTTON_CLASS'       => 'btn btn-primary ' . $buttonSizeClass,
																	'DEFAULT_DISPLAY'    => !$actualItem['CAN_BUY'],
												'MESS_BTN_SUBSCRIBE' => $arParams['~MESS_BTN_SUBSCRIBE'],
															), $component, array('HIDE_ICONS' => 'Y') );
									}
									?>
											<button class="btn btn-link <?= $buttonSizeClass ?>"
													id="<?= $itemIds['NOT_AVAILABLE_MESS'] ?>" href="javascript:void(0)" rel="nofollow"
													<?= ( $actualItem['CAN_BUY'] ? 'style="display: none;"' : '' ) ?>>
												<?= $arParams['MESS_NOT_AVAILABLE'] ?>
									</button>
											<div id="<?= $itemIds['BASKET_ACTIONS'] ?>" <?= ( $actualItem['CAN_BUY'] ? '' : 'style="display: none;"' ) ?>>
												<button class="btn btn-primary <?= $buttonSizeClass ?>" id="<?= $itemIds['BUY_LINK'] ?>"
											href="javascript:void(0)" rel="nofollow">
													<?= ( $arParams['ADD_TO_BASKET_ACTION'] === 'BUY' ? $arParams['MESS_BTN_BUY'] : $arParams['MESS_BTN_ADD_TO_BASKET'] ) ?>
										</button>
									</div>
								</div>
								<?
									} else {
								?>
								<div class="product-item-button-container">
											<button class="btn btn-primary <?= $buttonSizeClass ?>" href="<?= $url ?>">
												<?= $arParams['MESS_BTN_DETAIL'] ?>
									</button>
								</div>
								<?
							}
						}
						?>
					</div>
					<?
					break;

				case 'props':
						if ( !$haveOffers ) {
							if ( !empty( $item['DISPLAY_PROPERTIES'] ) ) {
							?>
							<div class="product-item-info-container product-item-hidden" data-entity="props-block">
								<dl class="product-item-properties">
									<?
											foreach ( $item['DISPLAY_PROPERTIES'] as $code => $displayProperty ) {
										?>
												<dt class="text-muted<?= ( !isset( $item['PROPERTY_CODE_MOBILE'][ $code ] ) ? ' d-none d-sm-block' : '' ) ?>">
													<?= $displayProperty['NAME'] ?>
										</dt>
												<dd class="text-dark<?= ( !isset( $item['PROPERTY_CODE_MOBILE'][ $code ] ) ? ' d-none d-sm-block' : '' ) ?>">
													<?= ( is_array( $displayProperty['DISPLAY_VALUE'] ) ? implode( ' / ', $displayProperty['DISPLAY_VALUE'] ) : $displayProperty['DISPLAY_VALUE'] ) ?>
										</dd>
										<?
									}
									?>
								</dl>
							</div>
							<?
						}

							if ( $arParams['ADD_PROPERTIES_TO_BASKET'] === 'Y' && !empty( $item['PRODUCT_PROPERTIES'] ) ) {
							?>
								<div id="<?= $itemIds['BASKET_PROP_DIV'] ?>" style="display: none;">
								<?
										if ( !empty( $item['PRODUCT_PROPERTIES_FILL'] ) ) {
											foreach ( $item['PRODUCT_PROPERTIES_FILL'] as $propID => $propInfo ) {
										?>
												<input type="hidden" name="<?= $arParams['PRODUCT_PROPS_VARIABLE'] ?>[<?= $propID ?>]"
													   value="<?= htmlspecialcharsbx( $propInfo['ID'] ) ?>">
										<?
												unset( $item['PRODUCT_PROPERTIES'][ $propID ] );
									}
								}

										if ( !empty( $item['PRODUCT_PROPERTIES'] ) ) {
									?>
									<table>
										<?
													foreach ( $item['PRODUCT_PROPERTIES'] as $propID => $propInfo ) {
											?>
											<tr>
															<td><?= $item['PROPERTIES'][ $propID ]['NAME'] ?></td>
												<td>
													<?
																	if ( $item['PROPERTIES'][ $propID ]['PROPERTY_TYPE'] === 'L' && $item['PROPERTIES'][ $propID ]['LIST_TYPE'] === 'C' ) {
																		foreach ( $propInfo['VALUES'] as $valueID => $value ) {
															?>
															<label>
																<? $checked = $valueID === $propInfo['SELECTED'] ? 'checked' : ''; ?>
																				<input type="radio" name="<?= $arParams['PRODUCT_PROPS_VARIABLE'] ?>[<?= $propID ?>]"
																					   value="<?= $valueID ?>" <?= $checked ?>>
																				<?= $value ?>
															</label>
																			<br/>
															<?
														}
																	} else {
														?>
																		<select name="<?= $arParams['PRODUCT_PROPS_VARIABLE'] ?>[<?= $propID ?>]">
															<?
																				foreach ( $propInfo['VALUES'] as $valueID => $value ) {
																$selected = $valueID === $propInfo['SELECTED'] ? 'selected' : '';
																?>
																					<option value="<?= $valueID ?>" <?= $selected ?>>
																						<?= $value ?>
																</option>
																<?
															}
															?>
														</select>
														<?
													}
													?>
												</td>
											</tr>
											<?
										}
										?>
									</table>
									<?
								}
								?>
							</div>
							<?
						}
						} else {
							$showProductProps = !empty( $item['DISPLAY_PROPERTIES'] );
						$showOfferProps = $arParams['PRODUCT_DISPLAY_MODE'] === 'Y' && $item['OFFERS_PROPS_DISPLAY'];

							if ( $showProductProps || $showOfferProps ) {
							?>
							<div class="product-item-info-container product-item-hidden" data-entity="props-block">
								<dl class="product-item-properties">
									<?
											if ( $showProductProps ) {
												foreach ( $item['DISPLAY_PROPERTIES'] as $code => $displayProperty ) {
											?>
													<dt class="text-muted<?= ( !isset( $item['PROPERTY_CODE_MOBILE'][ $code ] ) ? ' d-none d-sm-block' : '' ) ?>">
														<?= $displayProperty['NAME'] ?>
											</dt>
													<dd class="text-dark<?= ( !isset( $item['PROPERTY_CODE_MOBILE'][ $code ] ) ? ' d-none d-sm-block' : '' ) ?>">
														<?= ( is_array( $displayProperty['DISPLAY_VALUE'] ) ? implode( ' / ', $displayProperty['DISPLAY_VALUE'] ) : $displayProperty['DISPLAY_VALUE'] ) ?>
											</dd>
											<?
										}
									}

											if ( $showOfferProps ) {
										?>
												<span id="<?= $itemIds['DISPLAY_PROP_DIV'] ?>" style="display: none;"></span>
										<?
									}
									?>
								</dl>
							</div>
							<?
						}
					}

					break;

				case 'sku':
						if ( $arParams['PRODUCT_DISPLAY_MODE'] === 'Y' && $haveOffers && !empty( $item['OFFERS_PROP'] ) ) {
						?>
							<div class="product-item-info-container product-item-hidden" id="<?= $itemIds['PROP_DIV'] ?>">
							<?
									foreach ( $arParams['SKU_PROPS'] as $skuProperty ) {
								$propertyId = $skuProperty['ID'];
										$skuProperty['NAME'] = htmlspecialcharsbx( $skuProperty['NAME'] );
										if ( !isset( $item['SKU_TREE_VALUES'][ $propertyId ] ) )
									continue;
								?>
								<div data-entity="sku-block">
									<div class="product-item-scu-container" data-entity="sku-line-block">
												<div class="product-item-scu-block-title text-muted"><?= $skuProperty['NAME'] ?></div>
										<div class="product-item-scu-block">
											<div class="product-item-scu-list">
												<ul class="product-item-scu-item-list">
													<?
																foreach ( $skuProperty['VALUES'] as $value ) {
																	if ( !isset( $item['SKU_TREE_VALUES'][ $propertyId ][ $value['ID'] ] ) )
															continue;

																	$value['NAME'] = htmlspecialcharsbx( $value['NAME'] );

																	if ( $skuProperty['SHOW_MODE'] === 'PICT' ) {
															?>
																		<li class="product-item-scu-item-color-container" title="<?= $value['NAME'] ?>" data-treevalue="<?= $propertyId ?>_<?= $value['ID'] ?>" data-onevalue="<?= $value['ID'] ?>">
																<div class="product-item-scu-item-color-block">
																				<div class="product-item-scu-item-color" title="<?= $value['NAME'] ?>" style="background-image: url('<?= $value['PICT']['SRC'] ?>');"></div>
																</div>
															</li>
															<?
																	} else {
															?>
																		<li class="product-item-scu-item-text-container" title="<?= $value['NAME'] ?>"
																			data-treevalue="<?= $propertyId ?>_<?= $value['ID'] ?>" data-onevalue="<?= $value['ID'] ?>">
																<div class="product-item-scu-item-text-block">
																				<div class="product-item-scu-item-text"><?= $value['NAME'] ?></div>
																</div>
															</li>
															<?
														}
													}
													?>
												</ul>
											</div>
										</div>
									</div>
								</div>
								<?
							}
							?>
						</div>
						<?
							foreach ( $arParams['SKU_PROPS'] as $skuProperty ) {
								if ( !isset( $item['OFFERS_PROP'][ $skuProperty['CODE'] ] ) )
								continue;

							$skuProps[] = array(
										'ID'           => $skuProperty['ID'],
										'SHOW_MODE'    => $skuProperty['SHOW_MODE'],
										'VALUES'       => $skuProperty['VALUES'],
								'VALUES_COUNT' => $skuProperty['VALUES_COUNT']
							);
						}

							unset( $skuProperty, $value );

							if ( $item['OFFERS_PROPS_DISPLAY'] ) {
								foreach ( $item['JS_OFFERS'] as $keyOffer => $jsOffer ) {
								$strProps = '';

									if ( !empty( $jsOffer['DISPLAY_PROPERTIES'] ) ) {
										foreach ( $jsOffer['DISPLAY_PROPERTIES'] as $displayProperty ) {
											$strProps .= '<dt>' . $displayProperty['NAME'] . '</dt><dd>' . ( is_array( $displayProperty['VALUE'] ) ? implode( ' / ', $displayProperty['VALUE'] ) : $displayProperty['VALUE'] ) . '</dd>';
									}
								}

									$item['JS_OFFERS'][ $keyOffer ]['DISPLAY_PROPERTIES'] = $strProps;
							}
								unset( $jsOffer, $strProps );
						}
					}

					break;
			}
		}
	}

		if ( $arParams['DISPLAY_COMPARE'] && ( !$haveOffers || $arParams['PRODUCT_DISPLAY_MODE'] === 'Y' ) ) {
		?>
		<div class="product-item-compare-container" style="display: none">
			<div class="product-item-compare">
				<div class="checkbox">
						<label id="<?= $itemIds['COMPARE_LINK'] ?>">
						<input type="checkbox" data-entity="compare-checkbox">
							<span data-entity="compare-title"><?= $arParams['MESS_BTN_COMPARE'] ?></span>
					</label>
				</div>
			</div>
		</div>
		<?
	}
	?>
</div>
