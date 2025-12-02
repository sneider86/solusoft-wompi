<?php

namespace Solusoft\Wompi\Helper;

use Magento\Store\Model\ScopeInterface;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\HTTP\LaminasClientFactory as HttpRequest;
use Laminas\Http\Request;
use Solusoft\Wompi\Logger\Logger;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\Pricing\Helper\Data as priceHelper; 

class Data extends AbstractHelper
{

    public const API_URL_SANDBOX = 'https://sandbox.wompi.co/v1/';

    public const TOKENIZE_CARD = 'tokens/cards';

    public const MERCHANT = 'merchants';

    public const PAYMENT_SOURCE = 'payment_sources';

    public const CREATE_TRANSACTION = 'transactions';
    

    /**
     * @var HttpRequest $httpRequest
     */
    private HttpRequest $httpRequest;

    /**
     * @var Logger $logger
     */
    private $logger;

    /**
     * @var priceHelper $priceHelper
     */
    private priceHelper $priceHelper;

    public function __construct(
        HttpRequest $httpRequest,
        Logger $logger,
        Context $context,
        priceHelper $priceHelper
    ) {
        $this->httpRequest = $httpRequest;
        $this->logger = $logger;
        $this->priceHelper = $priceHelper;
        parent::__construct($context);
    }

    /**
     * Method get Config
     *
     * @param string $option
     */
    public function getConfig($option)
    {
        return $this->scopeConfig->getValue(
            'solusoft_wompi/solusoft_wompi_group/'.$option,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Method get Active
     *
     * @return String
     */
    public function getActive()
    {
        $value = (int)$this->getConfig('enable');
        if (isset($value) && $value==1) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Method getUrlApi
     *
     * @return String
     */
    public function getApiUrl()
    {
        return self::API_URL_SANDBOX;
    }

    /**
     * Method get Active
     *
     * @return String
     */
    public function getToken()
    {
        $value = $this->getConfig('sandbox_token');
        if (isset($value)) {
            return $value;
        }
    }

    /**
     * Method get Active
     *
     * @return String
     */
    public function getPrivateToken()
    {
        $value = $this->getConfig('sandbox_private_token');
        if (isset($value)) {
            return $value;
        }
    }

    /**
     * Method getRetry
     *
     * @return int
     */
    public function getRetry()
    {
        $value = $this->getConfig('retry');
        if (isset($value) && $value!=null) {
            $value = (int)$value;
        }
        return $value;
    }

    /**
     * Method getUrlResourceTokenizeCard
     *
     * @return String
     */
    public function getUrlResourceTokenizeCard()
    {
        return self::TOKENIZE_CARD;
    }

    /**
     * Method get Active
     *
     * @return String
     */
    public function getIntegrityKey()
    {
        $value = $this->getConfig('sandbox_integrity_key');
        if (isset($value)) {
            return $value;
        }
    }

    /**
     * Method getUrlResourceDataCommerce
     *
     * @return String
     */
    public function getUrlResourceDataCommerce()
    {
        return self::MERCHANT;
    }

    /**
     * Method getUrlResourceDataCommerce
     *
     * @return String
     */
    public function getUrlResourcePaymentSource()
    {
        return self::PAYMENT_SOURCE;
    }

     /**
     * Method getUrlResourceDataCommerce
     *
     * @return String
     */
    public function getUrlResourceTransaction()
    {
        return self::CREATE_TRANSACTION;
    }

    /**
     * Method tokenizeCard
     *
     * @param String $tokenTest
     * @return String
     */
    public function tokenizeCard($token, $data)
    {
        $this->logger->setClassMethodDebug('Data->tokenizeCard');
        try {
            $this->logger->debug("init tokenize");
            $base = $this->getApiUrl();
            $headers = [
                'Authorization' => 'Bearer '.$token
            ];
            $resource = $this->getUrlResourceTokenizeCard();
            $uri = $base.$resource;
            $client = $this->httpRequest->create();
            $client->setUri($uri);
            $client->setHeaders($headers);
            $client->setMethod(Request::METHOD_POST);
            $client->setRawBody(json_encode($data));
            $response = $client->send();
            $body = $response->getBody();
            $rs = json_decode($body, true);
            if (!isset($rs['status']) || trim($rs['status']) != "CREATED") {
                $this->logger->debug(json_encode($rs));
                throw new \Exception(json_encode($rs));    
            }
            $this->logger->debug("finish tokenize");
            return $rs['data']['id'];
        } catch(\Exception $err){
            $this->logger->error($err->getMessage());
            throw new \Exception($err->getMessage());
        }
    }

    /**
     * Method getDataCommerce
     *
     * @param String $tokenTest
     * @return String
     */
    public function getDataCommerce($token)
    {
        $this->logger->setClassMethodDebug('Data->getDataCommerce');
        try {
            $this->logger->debug("init merchants");
            $base = $this->getApiUrl();
            $resource = $this->getUrlResourceDataCommerce();
            $uri = $base.$resource.'/'.$token;
            $client = $this->httpRequest->create();
            $client->setUri($uri);
            $client->setMethod(Request::METHOD_GET);
            $response = $client->send();
            $body = $response->getBody();
            $rs = json_decode($body, true);
            if (!isset($rs['data']) || !isset($rs['data']['id'])) {
                $this->logger->debug(json_encode($rs));
                throw new \Exception(json_encode($rs));    
            }
            $this->logger->debug("finish merchants");
            return $rs['data'];
        } catch(\Exception $err){
            $this->logger->error($err->getMessage());
            throw new \Exception($err->getMessage());
        }
    }

    /**
     * Method paymentSource
     *
     * @param String $tokenTest
     * @return String
     */
    public function paymentSource($tokenPrivate, $data)
    {
        $this->logger->setClassMethodDebug('Data->paymentSource');
        try {
            $this->logger->debug("init paymentSource");
            $base = $this->getApiUrl();
            $resource = $this->getUrlResourcePaymentSource();
            $uri = $base.$resource;
            $headers = [
                'Authorization' => 'Bearer '.$tokenPrivate
            ];
            $client = $this->httpRequest->create();
            $client->setHeaders($headers);
            $client->setUri($uri);
            $client->setMethod(Request::METHOD_POST);
            $client->setRawBody(json_encode($data));
            $response = $client->send();
            $body = $response->getBody();
            $rs = json_decode($body, true);
            if (!isset($rs['data']) || !isset($rs['data']['id'])) {
                $this->logger->debug(json_encode($rs));
                throw new \Exception(json_encode($rs));    
            }
            $this->logger->debug("finish paymentSource");
            return $rs['data'];
        } catch(\Exception $err){
            $this->logger->error($err->getMessage());
            throw new \Exception($err->getMessage());
        }
    }

    /**
     * Method createTransaction
     *
     * @param String $tokenTest
     * @return String
     */
    public function createTransaction($tokenPrivate, $data)
    {
        $this->logger->setClassMethodDebug('Data->createTransaction');
        try {
            $this->logger->debug("init createTransaction");
            $base = $this->getApiUrl();
            $resource = $this->getUrlResourceTransaction();
            $uri = $base.$resource;
            $headers = [
                'Authorization' => 'Bearer '.$tokenPrivate
            ];
            $client = $this->httpRequest->create();
            $client->setHeaders($headers);
            $client->setUri($uri);
            $client->setMethod(Request::METHOD_POST);
            $client->setRawBody(json_encode($data));
            $response = $client->send();
            $body = $response->getBody();
            $rs = json_decode($body, true);
            if (!isset($rs['data']) || !isset($rs['data']['id'])) {
                $this->logger->debug(json_encode($rs));
                throw new \Exception(json_encode($rs));    
            }
            $this->logger->info('Reference:'.$data['reference'].' --- Id Transaction: '.$rs['data']['id']);
            $this->logger->debug("finish createTransaction");
            return $rs['data'];
        } catch(\Exception $err){
            $this->logger->error($err->getMessage());
            throw new \Exception($err->getMessage());
        }
    }

    /**
     * Method validateTransaction
     *
     * @param String $tokenTest
     * @return String
     */
    public function validateTransaction($transaction)
    {
        $this->logger->setClassMethodDebug('Data->validateTransaction');
        try {
            $this->logger->debug("init validate");
            $base = $this->getApiUrl();
            $resource = $this->getUrlResourceTransaction();
            $uri = $base.$resource.'/'.$transaction;
            $client = $this->httpRequest->create();
            $client->setUri($uri);
            $client->setMethod(Request::METHOD_GET);
            $response = $client->send();
            $body = $response->getBody();
            $rs = json_decode($body, true);
            if (!isset($rs['data']) || !isset($rs['data']['id'])) {
                $this->logger->debug(json_encode($rs));
                throw new \Exception(json_encode($rs));    
            }
            $this->logger->debug("finish validate");
            return $rs['data'];
        } catch(\Exception $err){
            $this->logger->error($err->getMessage());
            throw new \Exception($err->getMessage());
        }
    }

    /**
     * Method expireTime
     *
     * @return String
     */
    public function expireTime()
    {
        $date = new \DateTime('now', new \DateTimeZone('UTC'));
        $date->modify('+1 day');
        $formatted = $date->format('Y-m-d\TH:i:s.000\Z');
        return $formatted;
    }

    /**
     * Method getFormattedPrice
     * @param string $price
     *
     * @return 
     */
    public function getFormattedPrice($price) {     
        return $this->priceHelper->currency($price, false, false);
    }
}
