<?php

use Bitrix\Main\Application;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Text\HtmlFilter;

global $APPLICATION;

$module_id = 'onelab.kazinfoteh';
defined('ADMIN_MODULE_NAME') or define('ADMIN_MODULE_NAME', $module_id);

if (!$USER->isAdmin()) {
    $APPLICATION->authForm('Nope');
}

$app = Application::getInstance();
$context = $app->getContext();
$request = $context->getRequest();

Loader::includeModule(ADMIN_MODULE_NAME);

Loc::loadMessages($context->getServer()->getDocumentRoot() . '/bitrix/modules/main/options.php');
Loc::loadMessages(__FILE__);

$tabControl = new CAdminTabControl('tabControl', [
    [
        'DIV' => 'edit1',
        'TAB' => Loc::getMessage('ONELAB_KAZINFOTEH_TAB_SETTINGS'),
        'TITLE' => Loc::getMessage('ONELAB_KAZINFOTEH_TAB_SETTINGS_TITLE'),
    ],
    [
        'DIV' => 'edit2',
        'TAB' => Loc::getMessage('ONELAB_KAZINFOTEH_TAB_TEST'),
        'TITLE' => Loc::getMessage('ONELAB_KAZINFOTEH_TAB_TEST_TITLE'),
    ],
]);

$errors = [];
$testResult = null;

if ($request->isPost() && check_bitrix_sessid()) {
    if (!empty($request->getPost('restore'))) {
        Option::delete(ADMIN_MODULE_NAME);
        CAdminMessage::showMessage([
            'MESSAGE' => Loc::getMessage('ONELAB_KAZINFOTEH_OPTIONS_RESTORED'),
            'TYPE' => 'OK',
        ]);
    } elseif (!empty($request->getPost('save'))) {
        $authToken = trim($request->getPost('auth_token'));
        $fromName = trim($request->getPost('from_name'));
        $apiUrl = trim($request->getPost('api_url'));
        $enableLog = $request->getPost('enable_log') === 'Y' ? 'Y' : 'N';

        if ($authToken === '') {
            $errors[] = Loc::getMessage('ONELAB_KAZINFOTEH_ERROR_EMPTY_TOKEN');
        } else {
            Option::set(ADMIN_MODULE_NAME, 'auth_token', $authToken);
            Option::set(ADMIN_MODULE_NAME, 'from_name', $fromName);
            Option::set(ADMIN_MODULE_NAME, 'api_url', $apiUrl ?: 'http://so.kazinfoteh.org/api/sms/');
            Option::set(ADMIN_MODULE_NAME, 'enable_log', $enableLog);

            CAdminMessage::showMessage([
                'MESSAGE' => Loc::getMessage('ONELAB_KAZINFOTEH_OPTIONS_SAVED'),
                'TYPE' => 'OK',
            ]);
        }
    } elseif (!empty($request->getPost('test_send'))) {
        $testPhone = trim($request->getPost('test_phone'));
        $testText = trim($request->getPost('test_text'));

        if ($testPhone === '' || $testText === '') {
            $errors[] = Loc::getMessage('ONELAB_KAZINFOTEH_ERROR_TEST_EMPTY');
        } else {
            $apiUrl = Option::get(ADMIN_MODULE_NAME, 'api_url', 'http://so.kazinfoteh.org/api/sms/');
            $authToken = Option::get(ADMIN_MODULE_NAME, 'auth_token', '');
            $fromName = Option::get(ADMIN_MODULE_NAME, 'from_name', '');

            if ($authToken === '') {
                $errors[] = Loc::getMessage('ONELAB_KAZINFOTEH_ERROR_NOT_CONFIGURED');
            } else {
                $api = new \Onelab\KazInfoTeh\Api($apiUrl, $authToken);
                $result = $api->send([
                    'from' => $fromName,
                    'to' => str_replace('+', '', $testPhone),
                    'text' => $testText,
                ]);

                if ($result->isSuccess()) {
                    $data = $result->getData();
                    $testResult = Loc::getMessage('ONELAB_KAZINFOTEH_TEST_SUCCESS')
                        . ' message_id: ' . ($data['message_id'] ?? '—');
                } else {
                    foreach ($result->getErrorMessages() as $msg) {
                        $errors[] = $msg;
                    }
                }
            }
        }
    }
}

$authTokenVal = Option::get(ADMIN_MODULE_NAME, 'auth_token', '');
$fromNameVal = Option::get(ADMIN_MODULE_NAME, 'from_name', '');
$apiUrlVal = Option::get(ADMIN_MODULE_NAME, 'api_url', 'http://so.kazinfoteh.org/api/sms/');
$enableLogVal = Option::get(ADMIN_MODULE_NAME, 'enable_log', 'N');

$tabControl->begin();
?>

<form method="post"
      action="<?= sprintf('%s?mid=%s&lang=%s', $request->getRequestedPage(), urlencode($mid), LANGUAGE_ID) ?>">
    <?= bitrix_sessid_post() ?>

    <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $err): ?>
            <div class="adm-info-message adm-info-message-red">
                <?= HtmlFilter::encode($err) ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if ($testResult): ?>
        <div class="adm-info-message adm-info-message-green">
            <?= HtmlFilter::encode($testResult) ?>
        </div>
    <?php endif; ?>

    <?php $tabControl->beginNextTab(); ?>

    <tr>
        <td width="40%">
            <label for="api_url"><?= Loc::getMessage('ONELAB_KAZINFOTEH_OPT_API_URL') ?>:</label>
        </td>
        <td width="60%">
            <input type="text" size="60" id="api_url" name="api_url"
                   value="<?= HtmlFilter::encode($apiUrlVal) ?>" />
        </td>
    </tr>

    <tr>
        <td width="40%">
            <label for="auth_token"><?= Loc::getMessage('ONELAB_KAZINFOTEH_OPT_AUTH_TOKEN') ?>:</label>
        </td>
        <td width="60%">
            <input type="text" size="60" id="auth_token" name="auth_token"
                   value="<?= HtmlFilter::encode($authTokenVal) ?>" />
            <br><small><?= Loc::getMessage('ONELAB_KAZINFOTEH_OPT_AUTH_TOKEN_HINT') ?></small>
        </td>
    </tr>

    <tr>
        <td width="40%">
            <label for="from_name"><?= Loc::getMessage('ONELAB_KAZINFOTEH_OPT_FROM_NAME') ?>:</label>
        </td>
        <td width="60%">
            <input type="text" size="40" id="from_name" name="from_name"
                   value="<?= HtmlFilter::encode($fromNameVal) ?>" />
        </td>
    </tr>

    <tr>
        <td width="40%">
            <label for="enable_log"><?= Loc::getMessage('ONELAB_KAZINFOTEH_OPT_ENABLE_LOG') ?>:</label>
        </td>
        <td width="60%">
            <input type="checkbox" id="enable_log" name="enable_log" value="Y"
                   <?= $enableLogVal === 'Y' ? 'checked' : '' ?> />
            <br><small><?= Loc::getMessage('ONELAB_KAZINFOTEH_OPT_LOG_HINT') ?></small>
        </td>
    </tr>

    <?php $tabControl->beginNextTab(); ?>

    <tr>
        <td width="40%">
            <label for="test_phone"><?= Loc::getMessage('ONELAB_KAZINFOTEH_OPT_TEST_PHONE') ?>:</label>
        </td>
        <td width="60%">
            <input type="text" size="30" id="test_phone" name="test_phone"
                   placeholder="77011234567" value="" />
        </td>
    </tr>

    <tr>
        <td width="40%">
            <label for="test_text"><?= Loc::getMessage('ONELAB_KAZINFOTEH_OPT_TEST_TEXT') ?>:</label>
        </td>
        <td width="60%">
            <input type="text" size="60" id="test_text" name="test_text"
                   placeholder="Test message" value="" />
        </td>
    </tr>

    <tr>
        <td>&nbsp;</td>
        <td>
            <input type="submit" name="test_send"
                   value="<?= Loc::getMessage('ONELAB_KAZINFOTEH_BTN_TEST_SEND') ?>"
                   class="adm-btn" />
        </td>
    </tr>

    <?php $tabControl->buttons(); ?>

    <input type="submit" name="save"
           value="<?= Loc::getMessage('MAIN_SAVE') ?>"
           title="<?= Loc::getMessage('MAIN_OPT_SAVE_TITLE') ?>"
           class="adm-btn-save" />
    <input type="submit" name="restore"
           title="<?= Loc::getMessage('MAIN_HINT_RESTORE_DEFAULTS') ?>"
           onclick="return confirm('<?= AddSlashes(GetMessage('MAIN_HINT_RESTORE_DEFAULTS_WARNING')) ?>')"
           value="<?= Loc::getMessage('MAIN_RESTORE_DEFAULTS') ?>" />

    <?php $tabControl->end(); ?>
</form>
