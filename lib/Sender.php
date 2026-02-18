<?php

namespace Onelab\KazInfoTeh;

use Bitrix\Main\Config\Option;
use Bitrix\Main\Error;
use Bitrix\Main\Result;
use Bitrix\Main\Localization\Loc;
use Bitrix\MessageService\Sender\BaseConfigurable;
use Bitrix\MessageService\Sender\Result\SendMessage;
use Bitrix\MessageService\Sender\Result\MessageStatus;
use Bitrix\MessageService;

Loc::loadMessages(__FILE__);

class Sender extends BaseConfigurable
{
    public const ID = 'kazinfoteh';
    const MODULE_ID = 'onelab.kazinfoteh';

    public static function isSupported()
    {
        return true;
    }

    public function getId()
    {
        return static::ID;
    }

    public function getName()
    {
        return Loc::getMessage('ONELAB_KAZINFOTEH_SENDER_NAME') ?: 'KazInfoTeh SMS';
    }

    public function getShortName()
    {
        return 'KazInfoTeh';
    }

    public function isRegistered()
    {
        return (Option::get(self::MODULE_ID, 'auth_token', '') !== '');
    }

    public function getFromList()
    {
        $from = Option::get(self::MODULE_ID, 'from_name', '');
        return [
            ['id' => $from, 'name' => $from ?: 'KazInfoTeh'],
        ];
    }

    public function register(array $fields)
    {
        $result = new Result();

        $token = trim((string)($fields['auth_token'] ?? ''));
        $from = trim((string)($fields['from_name'] ?? ''));
        $apiUrl = trim((string)($fields['api_url'] ?? 'http://so.kazinfoteh.org/api/sms/'));

        if ($token === '') {
            $result->addError(new Error(
                Loc::getMessage('ONELAB_KAZINFOTEH_ERROR_EMPTY_TOKEN') ?: 'Auth token is required'
            ));
            return $result;
        }

        Option::set(self::MODULE_ID, 'auth_token', $token);
        Option::set(self::MODULE_ID, 'from_name', $from);
        Option::set(self::MODULE_ID, 'api_url', $apiUrl);

        return $result;
    }

    public function getOwnerInfo()
    {
        return [
            'from' => Option::get(self::MODULE_ID, 'from_name', ''),
        ];
    }

    public function getExternalManageUrl()
    {
        return 'http://so.kazinfoteh.org';
    }

    public function sendMessage(array $messageFields)
    {
        if (!$this->canUse()) {
            $result = new SendMessage();
            $result->addError(new Error(
                Loc::getMessage('ONELAB_KAZINFOTEH_ERROR_UNAVAILABLE') ?: 'Service is unavailable'
            ));
            return $result;
        }

        $api = $this->createApi();

        $from = $messageFields['MESSAGE_FROM']
            ?: Option::get(self::MODULE_ID, 'from_name', '');

        $apiResult = $api->send([
            'from' => $from,
            'to' => str_replace('+', '', $messageFields['MESSAGE_TO']),
            'text' => $this->prepareMessageBodyForSend($messageFields['MESSAGE_BODY']),
        ]);

        $result = new SendMessage();

        if (!$apiResult->isSuccess()) {
            $result->addErrors($apiResult->getErrors());
        } else {
            $data = $apiResult->getData();
            if (!empty($data['message_id'])) {
                $result->setExternalId($data['message_id']);
                $result->setAccepted();
            } else {
                $result->addError(new Error('No message_id in API response'));
            }
        }

        return $result;
    }

    public function getMessageStatus(array $messageFields)
    {
        $result = new MessageStatus();
        $result->setId($messageFields['ID']);
        $result->setExternalId($messageFields['EXTERNAL_ID']);

        if (!$this->canUse()) {
            $result->addError(new Error(
                Loc::getMessage('ONELAB_KAZINFOTEH_ERROR_UNAVAILABLE') ?: 'Service is unavailable'
            ));
            return $result;
        }

        $api = $this->createApi();

        $apiResult = $api->report(['message_id' => $result->getExternalId()]);

        if (!$apiResult->isSuccess()) {
            $result->addErrors($apiResult->getErrors());
        } else {
            $data = $apiResult->getData();
            if (!empty($data['status'])) {
                $result->setStatusText($data['status']);
                $result->setStatusCode(static::resolveStatus($data['status']));
            }
        }

        return $result;
    }

    public static function resolveStatus($serviceStatus)
    {
        switch ((string)$serviceStatus) {
            case 'send':
                return MessageService\MessageStatus::QUEUED;
            case 'sending':
                return MessageService\MessageStatus::SENDING;
            case 'sent':
                return MessageService\MessageStatus::SENT;
            case 'delivered':
                return MessageService\MessageStatus::DELIVERED;
            case 'undelivered':
                return MessageService\MessageStatus::UNDELIVERED;
            case 'failed':
                return MessageService\MessageStatus::FAILED;
        }

        return parent::resolveStatus($serviceStatus);
    }

    private function createApi(): Api
    {
        return new Api(
            Option::get(self::MODULE_ID, 'api_url', 'http://so.kazinfoteh.org/api/sms/'),
            Option::get(self::MODULE_ID, 'auth_token', '')
        );
    }
}
