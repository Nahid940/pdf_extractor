<?php

namespace App\Services;

class TransallianceInvoiceInfoExtractService
{


    private $shippingPrice;
    private $freightCurrency;
    private $refNumber;
    public function invoiceInfo($lines)
    {
        $info = [];

        // Invoicing address
        $invoiceLines = [];
        $startCollect = false;

        foreach ($lines as $line) {
            if (preg_match('/REF\.:\s*(\d+)/i', $line, $matches)) {
                $info['ref'] = $matches[1];
                $this->refNumber = $matches[1];
            }
        
            if (preg_match('/SHIPPING PRICE\s*([\d,.]+)\s*EUR/i', $line, $matches)) {
                $info['shipping_price'] = str_replace(',', '.', $matches[1]);
                $this->shippingPrice = $matches[1];
            }

            if (preg_match('/SHIPPING PRICE\s*([\d,.]+)\s*(EUR|USD|GBP|PLN|ZAR)/i', $line, $matches)) {
                $this->freightCurrency  = strtoupper($matches[2]);
                $this->shippingPrice = $matches[1];
            }
                    
            if (preg_match('/OTHER COSTS\s*([\d,.]*)/i', $line, $matches)) {
                $info['other_costs'] = isset($matches[1]) ? str_replace(',', '.', $matches[1]) : null;
                
            }
        
            $info['diesel_tax_included'] = false;
        
            if (stripos($line, 'Diesel tax included') !== false) {
                $info['diesel_tax_included'] = true;
                
            }
        
        
            if (preg_match('/Payment terms\s*:\s*(.*)/i', $line, $matches)) {
                $info['payment_terms'] = trim($matches[1]);
               
            }

            if (stripos($line, 'Invoicing adress') !== false) {
                $startCollect = true;
                continue; // skip the line itself
            }

            if ($startCollect) {
                $lineTrimmed = trim($line);

                if ($lineTrimmed === '' || preg_match('/SHIPPING PRICE|OTHER COSTS|Page:/i', $lineTrimmed)) {
                    $startCollect = false;
                    continue;
                }

                $invoiceLines[] = $lineTrimmed;
            }
            if (preg_match('/Tract\.registr\.:.*Trail\.registr\.:/i', $line, $matches)) {
                $info['registration'] = trim($matches[0]);
            }
        }

        $address = implode(' ', $invoiceLines);
        if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $address, $matches)) {
            $info['email'] = $matches[0];
            $address = trim(str_ireplace($matches[0], '', $address));
        } else {
            $email = null;
        }


        $info['invoicing_address'] = $address;

        return $info;

    }

    public function getShippingPrice()
    {
        return floatval($this->shippingPrice);
    }
    public function getCurrency()
    {
        return $this->freightCurrency;
    }

    public function gerRefNumber()
    {
        return $this->refNumber;
    }



}