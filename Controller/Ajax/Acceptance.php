<?php
namespace Solusoft\Wompi\Controller\Ajax;

use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\App\Action\Action;
use Solusoft\Wompi\Helper\Data as helperData;

class Acceptance extends Action
{
    /**
     * @var JsonFactory $jsonFactory
     */
    protected $jsonFactory;

     /**
     * @var helperData $helperData
     */
    private helperData $helperData;
    
    /**
     * @param Context $context
     * @param JsonFactory $jsonFactory
     * @param helperData $helperData
     */
    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        helperData $helperData
    ) {
        $this->jsonFactory = $jsonFactory;
        $this->helperData = $helperData;
        parent::__construct($context);
    }

    /**
     * Method to execute upload photo
     */
    public function execute()
    {
        $result = $this->jsonFactory->create();
        $token = $this->helperData->getToken();
        $commerData = $this->helperData->getDataCommerce($token);
        $data['data'] = $commerData;
        return $result->setData($data);
    }
}
