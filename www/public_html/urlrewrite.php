<?php
$arUrlRewrite=array (
  1000 =>
  array (
    'CONDITION' => '#^/external-price(?:/blank)?/?$#',
    'RULE' => '',
    'ID' => NULL,
    'PATH' => '/external-price.php',
    'SORT' => 1,
  ),
  1 => 
  array (
    'CONDITION' => '#^/online/([\\.\\-0-9a-zA-Z]+)(/?)([^/]*)#',
    'RULE' => 'alias=$1',
    'ID' => NULL,
    'PATH' => '/desktop_app/router.php',
    'SORT' => 100,
  ),
  14 => 
  array (
    'CONDITION' => '#^/video/([\\.\\-0-9a-zA-Z]+)(/?)([^/]*)#',
    'RULE' => 'alias=$1&videoconf',
    'ID' => 'bitrix:im.router',
    'PATH' => '/desktop_app/router.php',
    'SORT' => 100,
  ),
  3 => 
  array (
    'CONDITION' => '#^\\/?\\/mobileapp/jn\\/(.*)\\/.*#',
    'RULE' => 'componentName=$1',
    'ID' => NULL,
    'PATH' => '/bitrix/services/mobileapp/jn.php',
    'SORT' => 100,
  ),
  5 => 
  array (
    'CONDITION' => '#^/bitrix/services/ymarket/#',
    'RULE' => '',
    'ID' => '',
    'PATH' => '/bitrix/services/ymarket/index.php',
    'SORT' => 100,
  ),
  21 => 
  array (
    'CONDITION' => '#^/spb/completed-projects/#',
    'RULE' => '',
    'ID' => 'lobsterlab:page.projects.item',
    'PATH' => '/spb/completed-projects/detail.php',
    'SORT' => 100,
  ),
  22 => 
  array (
    'CONDITION' => '#^/ekb/completed-projects/#',
    'RULE' => '',
    'ID' => 'lobsterlab:page.projects.item',
    'PATH' => '/ekb/completed-projects/detail.php',
    'SORT' => 100,
  ),
  7 => 
  array (
    'CONDITION' => '#^/completed-projects/#',
    'RULE' => '',
    'ID' => 'lobsterlab:page.projects.item',
    'PATH' => '/completed-projects/detail.php',
    'SORT' => 100,
  ),
  2 => 
  array (
    'CONDITION' => '#^/online/(/?)([^/]*)#',
    'RULE' => '',
    'ID' => NULL,
    'PATH' => '/desktop_app/router.php',
    'SORT' => 100,
  ),
  0 => 
  array (
    'CONDITION' => '#^/stssync/calendar/#',
    'RULE' => '',
    'ID' => 'bitrix:stssync.server',
    'PATH' => '/bitrix/services/stssync/calendar/index.php',
    'SORT' => 100,
  ),
  10 => 
  array (
    'CONDITION' => '#^/personal/order/#',
    'RULE' => '',
    'ID' => 'bitrix:sale.personal.order',
    'PATH' => '/personal/order/index.php',
    'SORT' => 100,
  ),
  26 => 
  array (
    'CONDITION' => '#^/spb/factories/#',
    'RULE' => '',
    'ID' => 'lobsterlab:page.brands.item',
    'PATH' => '/spb/factories/detail.php',
    'SORT' => 100,
  ),
  25 => 
  array (
    'CONDITION' => '#^/ekb/factories/#',
    'RULE' => '',
    'ID' => 'lobsterlab:page.brands.item',
    'PATH' => '/ekb/factories/detail.php',
    'SORT' => 100,
  ),
  35 => 
  array (
    'CONDITION' => '#^/novyy-razdel/#',
    'RULE' => '',
    'ID' => 'bitrix:catalog',
    'PATH' => '/novyy-razdel/index.php',
    'SORT' => 100,
  ),
  12 => 
  array (
    'CONDITION' => '#^/factories/#',
    'RULE' => '',
    'ID' => 'lobsterlab:page.brands.item',
    'PATH' => '/factories/detail.php',
    'SORT' => 100,
  ),
  11 => 
  array (
    'CONDITION' => '#^/personal/#',
    'RULE' => '',
    'ID' => 'bitrix:sale.personal.section',
    'PATH' => '/personal/index.php',
    'SORT' => 100,
  ),
  24 => 
  array (
    'CONDITION' => '#^/spb/news/#',
    'RULE' => '',
    'ID' => 'lobsterlab:page.news.item',
    'PATH' => '/spb/news/detail.php',
    'SORT' => 100,
  ),
  23 => 
  array (
    'CONDITION' => '#^/ekb/news/#',
    'RULE' => '',
    'ID' => 'lobsterlab:page.news.item',
    'PATH' => '/ekb/news/detail.php',
    'SORT' => 100,
  ),
  4 => 
  array (
    'CONDITION' => '#^/rest/#',
    'RULE' => '',
    'ID' => NULL,
    'PATH' => '/bitrix/services/rest/index.php',
    'SORT' => 100,
  ),
  8 => 
  array (
    'CONDITION' => '#^/news/#',
    'RULE' => '',
    'ID' => 'lobsterlab:page.news.item',
    'PATH' => '/news/detail.php',
    'SORT' => 100,
  ),
  32 => 
  array (
    'CONDITION' => '#^/ekb/#',
    'RULE' => '',
    'ID' => 'bitrix:catalog',
    'PATH' => '/ekb/catalog/index.php',
    'SORT' => 100,
  ),
  33 => 
  array (
    'CONDITION' => '#^/spb/#',
    'RULE' => '',
    'ID' => 'bitrix:catalog',
    'PATH' => '/spb/catalog/index.php',
    'SORT' => 100,
  ),
  36 => 
  array (
    'CONDITION' => '#^/#',
    'RULE' => '',
    'ID' => 'bitrix:catalog',
    'PATH' => '/catalog/index.php',
    'SORT' => 100,
  ),
);
