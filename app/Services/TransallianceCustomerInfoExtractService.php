<?php

namespace App\Services;

class TransallianceCustomerInfoExtractService
{

    //Extract Customer info feom the data

    public function extractCustomerInfo(array $lines) : array
    {
        $customerCompanyTitle  = trim($lines[4]);
        $customerAddressInfo   = trim($lines[5]);

        $line = preg_replace('/\s+/', ' ', trim($customerAddressInfo));

        if (preg_match('/VAT NUM[:\s]+([A-Z0-9]+)/i', $line, $m)) {
            $result['vat'] = $m[1];
            $line = str_replace($m[0], '', $line);
        }

        if (preg_match('/Fax[:\s]*([0-9+\s]+)\b/i', $line, $m)) {
            $result['fax'] = preg_replace('/\s+/', '', $m[1]);
            $line = str_replace($m[0], '', $line);
        }

        if (preg_match('/Contact[:\s]+([A-Z\s]+)/i', $line, $m)) {
            $result['contact_name'] = trim($m[1]);
            $contactName = preg_replace('/\s*Tel\s*:?\s*$/i', '', $result['contact_name']);
            $result['contact_name'] = trim($contactName);
            $line = str_replace($m[0], ' ', $line);
        }

        if (preg_match('/Tel[:\s]*([0-9+\s]+)\b/i', $line, $m)) {
            $result['tel'] = preg_replace('/\s+/', '', $m[1]);
            $line = str_replace($m[0], '', $line);
        }

        if (preg_match('/E-?mail\s*:\s*([A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,})/i', $line, $m)) {
            $result['email'] = $m[1];
            $line = str_replace($m[0], '', $line);
        }

        $result['address'] = trim($line);
        $address = trim($result['address']);
        $address = preg_replace('/\s+/', ' ', trim($address));
        $address = preg_replace('/[:\s]*\+?\d[\d\s]+$/', '', $address);

        //$this->companyAddress = $address;

        $customerInfoArray = [
            'side' => 'sender',
            'details' => [
                'company'       => $customerCompanyTitle,
                'address'       => $address,
                'tel'           => $result['tel'],
                'email'         => $result['email'],
                'fax'           => $result['fax'],
                'vat_code'      => $result['vat'],
                'contact_name'  => $result['contact_name']
            ],
        ];

        return $customerInfoArray;

    }



}