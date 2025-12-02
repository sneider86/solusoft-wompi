<?php
namespace Solusoft\Wompi\Cron;

use Magento\Framework\HTTP\LaminasClientFactory as HttpRequest;
use Laminas\Http\Request;
use Solusoft\Wompi\Helper\Data as helperData;
use Solusoft\Wompi\Logger\Logger;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory;

class VaidateTransactions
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
     * @var CollectionFactory $CollectionFactory
     */
    private CollectionFactory $collectionFactory;

    /**
     * @param HttpRequest $httpRequest
     * @param helperData $helperData
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(
        HttpRequest $httpRequest,
        helperData $helperData,
        Logger $logger,
        CollectionFactory $collectionFactory
    ) {
        $this->httpRequest = $httpRequest;
        $this->helperData = $helperData;
        $this->logger = $logger;
        $this->collectionFactory = $collectionFactory;
    }

	public function execute()
	{
        $this->logger->setClassMethodDebug('VaidateTransactions->execute');
        try{
            if ($this->helperData->getActive()) {
                $retry = $this->helperData->getRetry();
                $collection = $this->collectionFactory->create();
                $attributes = [
                    'increment_id', 'status', 'wompi_status', 'wompi_transaction_id', 'wompi_retry'
                ];
                $collection->addAttributeToSelect('*')
                    ->addFieldToFilter(
                        'status',
                        [
                            'eq' => 'processing'
                        ]
                    )
                    ->addFieldToFilter(
                        'wompi_status',
                        [
                            'eq' => 'PENDING'
                        ]
                    )
                    ->addFieldToFilter(
                        'wompi_retry',
                        [
                            'lteq' => $retry
                        ]
                    );
                foreach ($collection as $item) {
                    $retry = $item->getWompiRetry();
                    $retry = ($retry!=null)?$retry:0;
                    $retry++;
                    $item->setWompiRetry($retry);
                    $incrementId = $item->getIncrementId();
                    $transactionId = $item->getWompiTransactionId();
                    $rs = $this->helperData->validateTransaction($transactionId);
                    if (isset($rs) && isset($rs['status']) && $rs['status']=='APPROVED') {
                        $item->setWompiStatus($rs['status']);
                    }
                    $item->save();
                }
            }
        }catch(\Exception $err){
            $this->logger->error($err->getMessage());
        }
		return $this;
	}
}

