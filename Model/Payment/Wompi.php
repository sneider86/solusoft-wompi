<?php
namespace Solusoft\Wompi\Model\Payment;

use Magento\Payment\Model\Method\AbstractMethod;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\Context;
use Magento\Framework\Registry;
use Magento\Framework\Api\ExtensionAttributesFactory;
use Magento\Framework\Api\AttributeValueFactory;
use Magento\Payment\Helper\Data;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Payment\Model\Method\Logger;
use Magento\Framework\Module\ModuleListInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Directory\Model\CountryFactory;
use Magento\Payment\Model\InfoInterface;
use Solusoft\Wompi\Logger\Logger as customLog;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Directory\Helper\Data as DirectoryHelper;
use Solusoft\Wompi\Helper\Data as helperData;
use Magento\Sales\Model\Order;

class Wompi extends AbstractMethod
{
    /**
     * @var bool
     */
    protected $_isInitializeNeeded = false;

    /**
     * @var Boolean $_isGateway
     */
    protected $_isGateway = true;

    /**
     * @var Boolean $_canCapture
     */
    protected $_canCapture = true;

    /**
     * @var Boolean $_canCapturePartial
     */
    protected $_canCapturePartial = true;

    /**
     * @var Boolean $_canRefund
     */
    protected $_canRefund = true;

    /**
     * @var Boolean $_canRefundInvoicePartial
     */
    protected $_canRefundInvoicePartial = true;

    /**
     * @var Boolean $_stripeApi
     */
    protected $_stripeApi = false;

    /**
     * @var $_countryFactory
     */
    protected $_countryFactory;

    /**
     * @var $_minAmount
     */
    protected $_minAmount = null;

    /**
     * @var $_maxAmount
     */
    protected $_maxAmount = null;

    /**
     * @var array $_supportedCurrencyCodes
     */
    protected $_supportedCurrencyCodes = ['USD', 'COP'];

    /**
     * @var array $_debugReplacePrivateDataKeys
     */
    protected $_debugReplacePrivateDataKeys = ['number', 'exp_month', 'exp_year', 'cvc'];

    /**
     * @var bool
     */
    protected $_canAuthorize = true;

    /**
     * @var customLog $customLog
     */
    private customLog $customLog;

    const PAYMENT_METHOD_CODE = 'solusoft_wompi';

    /**
     * @var String $_code
     */
    protected $_code = self::PAYMENT_METHOD_CODE;

    /**
     * @var helperData $helperData
     */
    private helperData $helperData;

    public function __construct(
        Context $context,
        Registry $registry,
        ExtensionAttributesFactory $extensionFactory,
        AttributeValueFactory $customAttributeFactory,
        Data $paymentData,
        ScopeConfigInterface $scopeConfig,
        Logger $logger,
        ModuleListInterface $moduleList,
        TimezoneInterface $localeDate,
        CountryFactory $countryFactory,
        customLog $customLog,
        DirectoryHelper $directory,
        helperData $helperData,
        array $data = [],
    ) {
        parent::__construct(
            $context, 
            $registry, 
            $extensionFactory, 
            $customAttributeFactory, 
            $paymentData, 
            $scopeConfig, 
            $logger,
            null,
            null,
            $data,
            $directory
        );
        $this->helperData = $helperData;
        $this->customLog = $customLog;
        $this->_countryFactory = $countryFactory;
        $this->_minAmount = $this->getConfigData('min_order_total');
        $this->_maxAmount = $this->getConfigData('max_order_total');
    }


    public function initialize($paymentAction, $stateObject)
    {
        $this->customLog->setClassMethodDebug('Wompi->initialize');
        $this->customLog->info("initialize order on pending_payment");
        $stateObject->setState(Order::STATE_PENDING_PAYMENT);
        $stateObject->setStatus('pending_payment');
        $stateObject->setIsNotified(false);
        return parent::initialize($paymentAction, $stateObject);
    }
    /**
     * Authorize payment abstract method
     *
     * @param InfoInterface $payment
     * @param float $amount
     * @return $this
     * @throws LocalizedException
     * @api
     */
    public function authorize(
        InfoInterface $payment,
        $amount
    ) {
        if (!$this->canAuthorize()) {
            throw new LocalizedException(__('The authorize action is not available.'));
        }
        $order = $payment->getOrder();
        $data = $order->getData();
        $incrementId = $order->getIncrementId();
        $order->setState(Order::STATE_PENDING_PAYMENT);
        $order->setStatus(Order::STATE_PENDING_PAYMENT);
        $order->save();

        $transactionId = 'AUTH-' . time();
        $payment->setTransactionId($transactionId);
        $payment->setIsTransactionClosed(false);

        $additionalData = $payment->getAdditionalInformation();

        return $this;
    }

    /**
     * Capture payment abstract method
     *
     * @param InfoInterface $payment
     * @param float $amount
     * @return $this
     * @throws LocalizedException
     * @api
     */
    public function capture(
        InfoInterface $payment,
        $amount
    ) {
        $this->customLog->setClassMethodDebug('Wompi->capture');
        if (!$this->canCapture()) {
            throw new LocalizedException(__('The capture action is not available.'));
        }
        if ($payment->getData('method')!=self::PAYMENT_METHOD_CODE) {
            return $this;
        }
        try {
            $order = $payment->getOrder();
            $orderId = $order->getIncrementId();
            $total = $order->getGrandTotal()*100;
            $customerEmail = $order->getCustomerEmail();

            $additionalData = $payment->getAdditionalInformation();
            
            $privateToken = $this->helperData->getPrivateToken();
            $idToken = $additionalData['tokenCardId'];
            $acceptToken = $additionalData['tokenAuth'];
            $integrityKey = $this->helperData->getIntegrityKey();
            $data = [
                'type' => $additionalData['selectType'],
                'token' => $idToken,
                'acceptance_token' => $acceptToken,
                'customer_email' => $customerEmail
            ];

            $paymentSource = $this->helperData->paymentSource($privateToken, $data);

            /////////////////////////////// payment method ///////////////////////////////
            $amountCents = $this->helperData->getFormattedPrice($total);

            $currency = 'COP';
            $expirationTime = $this->helperData->expireTime();
            $acceptTokenAuth = $additionalData['tokenAuth'];
            $signature = hash('sha256', "{$orderId}{$amountCents}{$currency}{$expirationTime}{$integrityKey}");
            $address = $order->getShippingAddress();
            $fullName = $address->getData('firstname').' '.$address->getData('lastname');
            $data = [];
            $codePost = '111111';
            if (strlen($address->getData('postcode'))>=5) {
                $codePost = $address->getData('postcode');
            }
            $data = [
                'acceptance_token' => $acceptToken,
                'accept_personal_auth' => $acceptTokenAuth,
                'amount_in_cents' => $amountCents,
                'currency' => $currency,
                'signature' => $signature,
                'customer_email' => $customerEmail,
                'payment_method' => [
                    'type' => $additionalData['selectType'],
                    'token' => $idToken,
                    'installments' => $additionalData['installments'],
                ],
                'payment_source_id' => $paymentSource['id'],
                'redirect_url' => "https://mitienda.com.co/pago/resultado",
                'reference' => $orderId,
                'expiration_time' => $expirationTime, // analizar si ese es el valor
                'customer_data' => [
                    'phone_number' => $address->getData('telephone'),
                    'full_name' => $fullName,
                    'legal_id' => $additionalData['document'],
                    'legal_id_type' => $additionalData['typeDoc']
                ],
                'shipping_address' => [
                    'address_line_1' => $address->getData('street'),
                    'address_line_2' => $address->getData('street'),
                    'country' => $address->getData('country_id'),
                    'region' => $address->getData('region'),
                    'city' => $address->getData('city'),
                    'name' => $fullName,
                    'phone_number' => $address->getData('telephone'),
                    'postal_code' => $codePost
                ]
            ];
            $this->customLog->info("before transaction");
            $this->customLog->info(json_encode($data));
            $transaction = $this->helperData->createTransaction($privateToken, $data);
            $this->customLog->info("after transaction");
            $this->customLog->info(json_encode($transaction));

            if (isset($transaction['status'])) {
                switch($transaction['status']){
                    case "PENDING":
                        $order->setStatus(Order::STATE_PAYMENT_REVIEW);
                        $order->setState(Order::STATE_PAYMENT_REVIEW);
                        break;
                    case "APPROVED":
                        $order->setStatus(Order::STATE_PROCESSING);
                        break;
                }
            }
            $order->setWompiStatus($transaction['status']);
            $order->setWompiTransactionId($transaction['id']);
            $order->save();

            $authId = $payment->getLastTransId();
            $transactionId = $transaction['id'];

            $payment->setTransactionId($transactionId);
            $payment->setIsTransactionClosed(true);
            
        } catch (\Exception $err) {
            $this->customLog->error($err->getMessage());
            throw new \Exception($err->getMessage());
        }
        return $this;
    }

    /**
     * Refund specified amount for payment
     *
     * @param InfoInterface $payment
     * @param float $amount
     * @return $this
     * @throws LocalizedException
     * @api
     */
    public function refund(
        InfoInterface $payment,
        $amount
    ) {
        if (!$this->canRefund()) {
            throw new LocalizedException(__('The refund action is not available.'));
        }
        return $this;
    }

    public function assignData(\Magento\Framework\DataObject $data)
    {
        parent::assignData($data);
        $this->customLog->setClassMethodDebug('Wompi->assignData');
        $additionalData = $data->getData('additional_data') ?? [];
        $info = $this->getInfoInstance();
        if (!isset($additionalData['card_number'])) {
            $this->customLog->debug("card_number is empty");
            return $this;
        }
        if (!isset($additionalData['cvc'])) {
            $this->customLog->debug("cvc is empty");
            return $this;
        }
        if (!isset($additionalData['month'])) {
            $this->customLog->debug("month is empty");
            return $this;
        }
        if (!isset($additionalData['year'])) {
            $this->customLog->debug("year is empty");
            return $this;
        }
        if (!isset($additionalData['cardHolder'])) {
            $this->customLog->debug("card holder is empty");
            return $this;
        }
        if (!isset($additionalData['token'])) {
            $this->customLog->debug("token is empty");
            return $this;
        }
        if (!isset($additionalData['tokenAuth'])) {
            $this->customLog->debug("tokenAuth is empty");
            return $this;
        }
        if (!isset($additionalData['selectType'])) {
            $this->customLog->debug("document type is empty");
            return $this;
        }
        if (!isset($additionalData['typeDoc'])) {
            $this->customLog->debug("typeDoc type is empty");
            return $this;
        }
        if (!isset($additionalData['document'])) {
            $this->customLog->debug("document type is empty");
            return $this;
        }
        if (!isset($additionalData['installments'])) {
            $this->customLog->debug("installments type is empty");
            return $this;
        }

        try {
            $token = $this->helperData->getToken();
            $privateToken = $this->helperData->getPrivateToken();
            $data = [
                'number' => $additionalData['card_number'],
                'cvc' => $additionalData['cvc'],
                'exp_month' => $additionalData['month'],
                'exp_year' => $additionalData['year'],
                'card_holder' => $additionalData['cardHolder']
            ];
            $idToken = $this->helperData->tokenizeCard($token, $data);
            if (isset($idToken)) {
                $info->setAdditionalInformation('tokenCardId', $idToken);
                $info->setAdditionalInformation('token', $additionalData['token']);
                $info->setAdditionalInformation('tokenAuth', $additionalData['tokenAuth']);
                $info->setAdditionalInformation('selectType', $additionalData['selectType']);
                $info->setAdditionalInformation('typeDoc', $additionalData['typeDoc']);
                $info->setAdditionalInformation('document', $additionalData['document']);
                $info->setAdditionalInformation('installments', $additionalData['installments']);
            }
        } catch (\Exception $err) {
            $this->customLog->error($err->getMessage());
        }
        return $this;
    }
}

