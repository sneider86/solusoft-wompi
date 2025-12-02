<?php

namespace Solusoft\Wompi\Observer;

use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Event\Observer;
use Solusoft\Wompi\Logger\Logger as customLog;
use Magento\Sales\Model\Order;

class OrderPlaceAfter implements ObserverInterface
{
    /**
     * @var customLog $customLog
     */
    private customLog $customLog;

    /**
     * @param customLog $customLog
     */
    public function __construct(
        customLog $customLog
    ) {
        $this->customLog = $customLog;
    }

    /**
     * Execute observer
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $this->customLog->setClassMethodDebug('OrderPlaceAfter->execute');
        $this->customLog->info("Observer changing order status");

        $order = $observer->getEvent()->getOrder();
        $order->setState(Order::STATE_PENDING_PAYMENT);
        $order->setStatus(Order::STATE_PENDING_PAYMENT);
        $order->save();

    }
}
