<?php

namespace App\Services;

class ZieglerCustomerInfoService
{


    public function getCustomerInfo($lines)
    {

        $lines = array_map('trim', $lines);
        if (preg_match('/^(.*)\s+LOGISTICS PARK$/i', $lines[2], $m)) {
            $name = $m[1];
            $address =  ' LOGISTICS PARK '.$lines[3];
        } else {
            $name = $lines[2];
            $address = $lines[3];
        }

        if (preg_match('/Telephone:\s*(.*)/i', $lines[4], $m)) {
            $telephone = trim($m[1]);
        }

        $customerInfoArray = [
            'side' => 'sender',
            'details' => [
                'company'       => $name,
                'address'       => $address,
                'tel'           => $telephone,
                'email'         => 'N/A',
                'fax'           => 'N/A',
                'vat_code'      => 'N/A',
                'contact_name'  => $name
            ],
        ];
        return $customerInfoArray;

    }
}
