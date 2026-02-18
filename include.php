<?php

\Bitrix\Main\Loader::registerAutoLoadClasses(
    'onelab.kazinfoteh',
    [
        'Onelab\KazInfoTeh\Api' => 'lib/Api.php',
        'Onelab\KazInfoTeh\Sender' => 'lib/Sender.php',
        'Onelab\KazInfoTeh\EventHandler' => 'lib/EventHandler.php',
    ]
);
