<?php

namespace App\Assistants;

use App\Services\ZieglerCustomerInfoService;
use App\Services\ZieglerDeliveryInfoService;
use App\Services\ZieglerLoadingInfoService;
use Illuminate\Support\Str;

class ZieglerPdfAssistance extends PdfClient
{
    protected $gloablLoadingdate;

    protected $loadingService;
    protected $deliveryService;
    protected $customerInfoService;

    public function __construct()
    {
        $this->loadingService       = new ZieglerLoadingInfoService();
        $this->deliveryService      = new ZieglerDeliveryInfoService;
        $this->customerInfoService  = new ZieglerCustomerInfoService();
    }

    public static function validateFormat(array $lines){
         $title = trim(preg_replace('/\s+/', ' ', $lines[6]));
         return Str::startsWith($title, 'Ziegler') ? true : false;
    }

    public function processLines(array $lines, ?string $attachment_filename = null)
    {
        if (!static::validateFormat($lines)) {
            throw new \Exception('Invalid File!');
        }

        $globalAttributes       = $this->loadingService->getGlobalAttributes($lines);
        $loadinInfo             = $this->loadingService->getLoadinInfo($lines);
        $deliveryInfo           = $this->deliveryService->getDeliveryInfo($lines);
        $customerInfo           = $this->customerInfoService->getCustomerInfo($lines);

        $data['customer']                 = $customerInfo;
        $data['loading_locations']        = $loadinInfo;
        $data['destination_locations']    = $deliveryInfo;
        $data['cargos']                   = $this->loadingService->getCargoInfo();
        $data['order_reference']          = $globalAttributes['Ref'];
        $data['freight_price']            = $globalAttributes['Rate'];
        $data['freight_currency']         = 'EUR';
        $data['transport_numbers']        = 'N/A';

        $this->createOrder($data);
    }


}