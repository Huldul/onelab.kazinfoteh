<?php

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;

Loc::loadMessages(__FILE__);

class onelab_kazinfoteh extends CModule
{
    var $MODULE_ID = 'onelab.kazinfoteh';

    public function __construct()
    {
        $arModuleVersion = [];
        include __DIR__ . '/version.php';

        if (is_array($arModuleVersion) && array_key_exists('VERSION', $arModuleVersion)) {
            $this->MODULE_VERSION = $arModuleVersion['VERSION'];
            $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        }

        $this->MODULE_NAME = Loc::getMessage('ONELAB_KAZINFOTEH_MODULE_NAME');
        $this->MODULE_DESCRIPTION = Loc::getMessage('ONELAB_KAZINFOTEH_MODULE_DESCRIPTION');
        $this->PARTNER_NAME = 'Onelab';
        $this->PARTNER_URI = 'https://onelab.kz';
        $this->MODULE_GROUP_RIGHTS = 'N';
    }

    public function doInstall()
    {
        ModuleManager::registerModule($this->MODULE_ID);
        $this->installEvents();
    }

    public function doUninstall()
    {
        $this->uninstallEvents();
        ModuleManager::unRegisterModule($this->MODULE_ID);
    }

    public function installEvents()
    {
        $eventManager = \Bitrix\Main\EventManager::getInstance();
        $eventManager->registerEventHandlerCompatible(
            'messageservice',
            'onGetSmsSenders',
            $this->MODULE_ID,
            '\Onelab\KazInfoTeh\EventHandler',
            'onGetSmsSenders'
        );
        return true;
    }

    public function uninstallEvents()
    {
        $eventManager = \Bitrix\Main\EventManager::getInstance();
        $eventManager->unRegisterEventHandler(
            'messageservice',
            'onGetSmsSenders',
            $this->MODULE_ID,
            '\Onelab\KazInfoTeh\EventHandler',
            'onGetSmsSenders'
        );
        return true;
    }
}
