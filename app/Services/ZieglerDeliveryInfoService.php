<?php

namespace App\Services;

class ZieglerDeliveryInfoService
{


    public function getDeliveryInfo($lines)
    {

        $deliveries = [];
        $current = null;

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') continue;

            // Stop processing entirely if line starts with Payment
            if (preg_match('/Payment/i', $line)) {
                break;
            }

            // Start of a new delivery
            if (preg_match('/^Delivery/i', $line)) {
                // Save previous delivery if exists
                if ($current) {
                    $current['company_address']['address'] = implode(' ', $current['address_parts']);
                    unset($current['address_parts']);
                    $deliveries[] = $current;
                }

                $current = [
                    'delivery_date' => null,
                    'address_parts' => [],
                ];

                // Try to extract date from the same line (e.g., Delivery 16/06/2025)
                if (preg_match('/(\d{2}\/\d{2}\/\d{4})/', $line, $m)) {
                    $current['delivery_date'] = $m[1];
                }

                continue;
            }

            if (!$current) {
                // Skip any lines before first Delivery
                continue;
            }

            // Capture delivery date if it's on a separate line
            if (!$current['delivery_date'] && preg_match('/(\d{2}\/\d{2}\/\d{4})/', $line, $m)) {
                $current['delivery_date'] = $m[1];
                continue;
            }

            // REF line
            if (preg_match('/^REF\s*(.*)$/i', $line, $m)) {
                // $current['ref'] = trim($m[1]);
                continue;
            }

            // Any other line is considered part of the address/details
            $current['address_parts'][] = $line;
        }

        // Add the last delivery if exists
        if ($current) {
            $current['company_address']['address'] = implode(' ', $current['address_parts']);
            unset($current['address_parts']);
            $deliveries[] = $current;
        }

        
        // echo "<pre>";print_r($deliveries);die;
        return $deliveries;

    }


}