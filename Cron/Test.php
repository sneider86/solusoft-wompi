<?php
namespace Solusoft\Wompi\Cron;

use Magento\Framework\HTTP\LaminasClientFactory as HttpRequest;
use Laminas\Http\Request;
use Solusoft\Wompi\Helper\Data as helperData;
use Solusoft\Wompi\Logger\Logger;

class Test
{
    /**
     * @var HttpRequest $httpRequest
     */
    private HttpRequest $httpRequest;

    /**
     * @var helperData $helperData
     */
    private helperData $helperData;

    /**
     * @var Logger $logger
     */
    private $logger;

    /**
     * @param HttpRequest $httpRequest
     * @param helperData $helperData
     */
    public function __construct(
        HttpRequest $httpRequest,
        helperData $helperData,
        Logger $logger
    ) {
        $this->httpRequest = $httpRequest;
        $this->helperData = $helperData;
        $this->logger = $logger;
    }

	public function execute()
	{
        $this->logger->setClassMethodDebug('Test->execute');
        try{
            $this->logger->debug("execute");
            $token = $this->helperData->getToken();
            $privateToken = $this->helperData->getPrivateToken();

            $data = [
                'number' => '4242424242424242',
                'cvc' => '123',
                'exp_month' => "12",
                'exp_year' => "29",
                'card_holder' => 'Prueba'
            ];
            $idToken = $this->helperData->tokenizeCard($token, $data);
            $commerData = $this->helperData->getDataCommerce($token);
            $acceptToken = $commerData['presigned_acceptance']['acceptance_token'];
            $acceptTokenAuth = $commerData['presigned_personal_data_auth']['acceptance_token'];
            $data = [
                'type' => 'CARD',
                'token' => $idToken,
                'acceptance_token' => $acceptToken,
                'customer_email' => 'sneider86@gmail.com'
            ];
            $integrityKey = $this->helperData->getIntegrityKey();
            $paymentSource = $this->helperData->paymentSource($privateToken, $data);

            /////////////////////////////// payment method ///////////////////////////////
            $amountCents = 2000500;
            $price = "20005.0000";
            $currency = 'COP';
            $orderId = 'M00000042';
            $expirationTime = $this->helperData->expireTime();


            $t = $this->helperData->getFormattedPrice($price);


            $signature = hash('sha256', "{$orderId}{$amountCents}{$currency}{$expirationTime}{$integrityKey}");
            $data = [];
            $data = [
                'acceptance_token' => $acceptToken,
                'accept_personal_auth' => $acceptTokenAuth,
                'amount_in_cents' => $amountCents,
                'currency' => $currency,
                'signature' => $signature,
                'customer_email' => 'sneider86@gmail.com',
                'payment_method' => [
                    'type' => 'CARD',
                    'token' => $idToken,
                    'installments' => 1
                ],
                'payment_source_id' => $paymentSource['id'],
                'redirect_url' => "https://mitienda.com.co/pago/resultado",
                'reference' => $orderId,
                'expiration_time' => $expirationTime, // analizar si ese es el valor
                'customer_data' => [
                    'phone_number' => '573307654321',
                    'full_name' => "Juan Alfonso Pérez Rodríguez",
                    'legal_id' => '1111111111',
                    'legal_id_type' => 'CC'
                ],
                'shipping_address' => [
                    'address_line_1' => "Calle 34 # 56 - 78",
                    'address_line_2' => "Apartamento 502, Torre I",
                    'country' => 'CO',
                    'region' => 'Cundinamarca',
                    'city' => 'Bogotá',
                    'name' => 'Pepe Perez',
                    'phone_number' => '573109999999',
                    'postal_code' => '111111'
                ]
            ];
            $transaction = $this->helperData->createTransaction($privateToken, $data);
            
        }catch(\Exception $err){
            $this->logger->error($err->getMessage());
        }

		return $this;

	}
}

