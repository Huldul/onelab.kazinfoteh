<?php

namespace Onelab\KazInfoTeh;

use Bitrix\Main\Config\Option;
use Bitrix\Main\Error;
use Bitrix\Main\Result;
use Bitrix\Main\Web\HttpClient;
use Bitrix\Main\Web\Json;

class Api
{
    private string $apiUrl;
    private string $authToken;

    const MODULE_ID = 'onelab.kazinfoteh';

    public function __construct(string $apiUrl, string $authToken)
    {
        $this->apiUrl = rtrim($apiUrl, '/') . '/';
        $this->authToken = $authToken;
    }

    public function send(array $params): Result
    {
        $params['sent_at'] = date('Y-m-d H:i:s');
        return $this->postRequest('send', $params);
    }

    public function report(array $params): Result
    {
        return $this->getRequest('report', $params);
    }

    private function createHttpClient(): HttpClient
    {
        $httpClient = new HttpClient([
            'socketTimeout' => 10,
            'streamTimeout' => 30,
            'waitResponse' => true,
        ]);
        $httpClient->setCharset('UTF-8');
        $httpClient->setHeader('Content-Type', 'application/json');
        $httpClient->setHeader('Authorization', 'Basic ' . $this->authToken);

        return $httpClient;
    }

    private function postRequest(string $path, array $params): Result
    {
        $result = new Result();
        $httpClient = $this->createHttpClient();

        $url = $this->apiUrl . $path;
        $body = Json::encode($params);

        $this->log('POST ' . $url, $params);

        if ($httpClient->query(HttpClient::HTTP_POST, $url, $body)) {
            try {
                $response = $httpClient->getResult();
                $this->log('Response [' . $httpClient->getStatus() . ']', $response);

                $answer = Json::decode($response);
                if (isset($answer['error_code'])) {
                    $result->addError(new Error(
                        $answer['error_message'] ?? 'API error',
                        $answer['error_code']
                    ));
                } else {
                    $result->setData($answer);
                }
            } catch (\Bitrix\Main\ArgumentException $e) {
                $result->addError(new Error('Invalid JSON in API response'));
                $this->log('JSON parse error', $httpClient->getResult());
            }
        } else {
            $result->addError(new Error('HTTP request failed'));
            $this->log('HTTP error', $httpClient->getError());
        }

        return $result;
    }

    private function getRequest(string $path, array $params): Result
    {
        $result = new Result();
        $httpClient = $this->createHttpClient();

        $url = $this->apiUrl . $path . '?' . http_build_query($params);

        $this->log('GET ' . $url);

        if ($httpClient->query(HttpClient::HTTP_GET, $url)) {
            try {
                $response = $httpClient->getResult();
                $this->log('Response [' . $httpClient->getStatus() . ']', $response);

                $answer = Json::decode($response);
                if (isset($answer['error_code'])) {
                    $result->addError(new Error(
                        $answer['error_message'] ?? 'API error',
                        $answer['error_code']
                    ));
                } else {
                    $result->setData($answer);
                }
            } catch (\Bitrix\Main\ArgumentException $e) {
                $result->addError(new Error('Invalid JSON in API response'));
                $this->log('JSON parse error', $httpClient->getResult());
            }
        } else {
            $result->addError(new Error('HTTP request failed'));
            $this->log('HTTP error', $httpClient->getError());
        }

        return $result;
    }

    private function log(string $title, $data = null): void
    {
        if (Option::get(self::MODULE_ID, 'enable_log', 'N') !== 'Y') {
            return;
        }

        $logFile = $_SERVER['DOCUMENT_ROOT'] . '/bitrix/kazinfoteh_sms.log';
        $message = date('Y-m-d H:i:s') . ' | ' . $title;
        if ($data !== null) {
            $message .= ' | ' . (is_string($data) ? $data : print_r($data, true));
        }
        file_put_contents($logFile, $message . "\n", FILE_APPEND);
    }
}
