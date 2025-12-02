<?php
namespace Solusoft\Wompi\Model\System\Config;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Returning the values for the api mode
 */
class Mode implements OptionSourceInterface
{
    /**
     * Return array of options as value-label pairs
     *
     * @return array
     */
    public function toOptionArray(): array
    {
        return[
            [
                'value' => '1',
                'label' => __('Sandbox')
            ],
            [
                'value' => '0',
                'label' => __('Producción')
            ]
        ];
    }
}
