<?php
namespace Solusoft\Wompi\Model\Ui;

use Magento\Checkout\Model\ConfigProviderInterface;

class ConfigProvider implements ConfigProviderInterface
{
    const METHOD_CODE = 'solusoft_wompi';

    public function getConfig()
    {
        return [
            'payment' => [
                self::METHOD_CODE => [
                    'code' => self::METHOD_CODE,
                    'title' => 'Solusoft Wompi',
                ]
            ]
        ];
    }
}
