<?php

namespace App\Assistants;

use App\Services\TransallianceInvoiceInfoExtractService;
use App\Services\TransallianceCustomerInfoExtractService;
use App\Services\TransallianceLoadingInfoExtractService;
use App\Services\TransallianceDeliveryInfoExtractService;
use Illuminate\Support\Str;

class TransalliancePdfAssistance extends PdfClient
{
    private $loadingInfoExtrcactor;
    private $deliveryInfoExtrcactor;
    private $customerInfoExtrcactor;
    private $invoiceInfoExtract;

    public function __construct()
    {
        $this->loadingInfoExtrcactor    = new TransallianceLoadingInfoExtractService();
        $this->deliveryInfoExtrcactor   = new TransallianceDeliveryInfoExtractService();
        $this->customerInfoExtrcactor   = new TransallianceCustomerInfoExtractService();
        $this->invoiceInfoExtract       = new TransallianceInvoiceInfoExtractService();
    }


    public static function validateFormat(array $lines){
        $line2 = trim(preg_replace('/\s+/', ' ', $lines[2]));
        $line4 = trim(preg_replace('/\s+/', ' ', $lines[4]));
        return Str::startsWith($lines[0], 'Date/Time') && ($line2 == "CHARTERING CONFIRMATION") && ($line4 == "TRANSALLIANCE TS LTD");
    }


    public function processLines(array $lines, ?string $attachment_filename = null)
    {
        if (!static::validateFormat($lines)) {
            throw new \Exception('Invalid File!');
        }

        // echo "<pre>";print_r($lines);die;

        $customerInfo   = $this->customerInfoExtrcactor->extractCustomerInfo($lines);
        $loadingInfo    = $this->loadingInfoExtrcactor->extractLoadingInfo($lines);
        $deliveryInfo   = $this->deliveryInfoExtrcactor->extractDeliveryInfo($lines);
        $cargosInfo     = $this->loadingInfoExtrcactor->getCargosInfo();
        $invoiceInfo    = $this->invoiceInfoExtract->invoiceInfo($lines);

        $data['customer']                 = $customerInfo;
        $data['loading_locations']        = $loadingInfo;
        $data['destination_locations']    = $deliveryInfo;
        $data['cargos']                   = $cargosInfo;
        $data['order_reference']          = $this->loadingInfoExtrcactor->getReference();
        $data['freight_price']            = $this->invoiceInfoExtract->getShippingPrice();
        $data['freight_currency']         = $this->invoiceInfoExtract->getCurrency();
        $data['transport_numbers']        = $this->loadingInfoExtrcactor->getReference();

        // echo "<pre>";print_r($data);die;
        $this->createOrder($data);

    }


    



}