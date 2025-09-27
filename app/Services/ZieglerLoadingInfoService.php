<?php

namespace App\Services;

use Carbon\Carbon;

class ZieglerLoadingInfoService
{

    protected $cargoInfo;

    public function getLoadinInfo($lines){

        $collections = [];
        $current = null;
        $addressParts = [];
        $cargos = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') continue;

            if (preg_match('/^Clearance/i', $line)) {
                break;
            }
            if (preg_match('/^Delivery/i', $line)) {
                break;
            }

            // Start of a new collection
            if (preg_match('/^Collection/i', $line)) {
                // save previous block if any
                if ($current) {
                    $current['company_address']['address'] = implode(' ', $addressParts);
                    $collections[] = $current;
                }
                $addressParts = [];
                
                // Try to extract time and date
                if (preg_match('/^Collection\s+([^\s]+)\s+(\d{2}\/\d{2}\/\d{4})/i', $line, $m)) {
                    $current['time_interval']['datetime_from'] = $m[1];
                    $current['time_interval']['date'] = $m[2];
                    
                } elseif (preg_match('/^Collection\s+([^\s]+)\s+(\d{2}\/\d{2}\/\d{4})/i', $line, $m)) {
                    $current['time_interval']['datetime_from'] = $m[1];
                }

                continue;
            }

            if (preg_match('/^REF\s*(.*)$/i', $line, $m)) {
                if ($current && !empty($addressParts)) {
                    $current['company_address']['address'] = implode(' ', $addressParts);
                    $collections[] = $current;
                }
                $addressParts = [];
            }

            if (preg_match('/^REF(?:\s+REF)?\s+(.*)$/i', $line, $m)) {
                $itemPart = $m[1];

                $itemPart = preg_replace('/\s+REF\s+\S+$/i', '', $itemPart);
                $itemPart = trim($itemPart);

                if ($itemPart === '') continue;
                if (preg_match('/^\d+$/', $itemPart)) continue;
                if (preg_match('/\b\d{1,2}:\d{2}\b/', $itemPart)) continue;
                if (preg_match('/delivery|slot|booked|time to/i', $itemPart)) continue;

                $cargos[]['title']= $itemPart;
            }

            // REF line ends the collection
            
            $addressParts[] = $line;
        }

        if ($current) {
            $current['company_address']['address'] = implode(' ', $addressParts);
        }

        $this->cargoInfo = $cargos;

        return $collections;

    }

    public function getGlobalAttributes($lines)
    {
        $info = [];
        foreach ($lines as $index => $line) {
            $line = trim(preg_replace('/\s+/', ' ', $line));

            if (preg_match('/^(\d+)\s+([\d,.]+)/', $line, $m)) {
                $info['Ref'] = $m[1];
                $info['Rate'] = floatval(str_replace(',', '', $m[2]));
            }

            if (preg_match('/\d{2}\/\d{2}\/\d{4}/', $line, $m)) {
                $info['Date'] = $m[0];
            }
        }

        return $info;
    }

    public function getCargoInfo()
    {
        return $this->cargoInfo;
    }


}