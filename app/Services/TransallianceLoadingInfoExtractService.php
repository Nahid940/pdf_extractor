<?php

namespace App\Services;

use Carbon\Carbon;

class TransallianceLoadingInfoExtractService
{

    protected $globalAttributes = [
        'OT'        => null,
        'LM'        => null,
        'Parc. nb'  => null,
        'Pal. nb.'  => null,
        'Pal. nb.'  => null,
        'Weight'    => null,
        'Kgs'       => null,
        'M_nature'  => null,
        'Reference' => null,
    ];

    protected $cargos = [];

    protected $cargoData = [];

    public function extractLoadingInfo(array $lines): array
    {
        $section        = [];
        $start          = false;
        $capture        = false;
        $instructions   = '';
        $addressLines   = [];
        $cargoData      = null;

        $parsed = [
            'LM'       => null,
            'Parc. nb' => null,
            'Pal. nb'  => null,
            'Weight'   => null,
            'Kgs'      => null,
        ];

        
        
        foreach ($lines as $index => $line) {

            $line = trim(preg_replace('/\s+/', ' ', $line));

            if (stripos($line, 'Delivery') === 0) break; 
            
            if (!$start) {
                if ($line == 'Loading') {
                    $start = true;
                } else {
                    continue;
                }
            }

            if (preg_match('/LM.*Parc.*Pal.*Weight.*Kgs/i', $line)) {
                
                // get next non-empty line
                $j = $index + 1;
                while (isset($lines[$j]) && trim($lines[$j]) === '') {
                    $j++;
                }
                if (isset($lines[$j])) {
                    // split numbers by spaces
                    $values = preg_split('/\s+/', trim($lines[$j]));

                    // assign in order
                    $keys = ['LM', 'Parc. nb', 'Pal. nb', 'Weight', 'Kgs'];
                    foreach ($keys as $k => $field) {
                        $parsed[$field] = $values[$k] ?? null;
                        $this->globalAttributes[$field] = $values[$k] ?? null;
                        unset($lines[$index]);
                    }
                }
            }

            if (preg_match('/LM.*Parc.*Pal.*Weight.*Kgs/i', $line)) {
                // get next non-empty line(s) with values
                $j = $index + 1;
                while (isset($lines[$j]) && trim($lines[$j]) === '') $j++;
                if (isset($lines[$j])) {
                    $values = preg_split('/\s+/', trim($lines[$j]));
                    $keys = ['LM','Parc. nb','Pal. nb','Weight','Kgs'];
                    foreach ($keys as $k => $field) {
                        $parsed[$field] = $values[$k] ?? null;
                        $cargoData[strtolower($field)] = $values[$k] ?? 0;
                    }
                    unset($lines[$index], $lines[$j]);
                }
                continue;
            }

            if (preg_match('/LM/i', $line)) {
                $value = null;
                if (preg_match('/LM.*:\s*(.*)/i', $line, $m) && trim($m[1]) !== '') {
                    $value = trim($m[1]);
                } else {
                    $j = $index + 1;
                    while (isset($lines[$j]) && trim($lines[$j]) === '') $j++;
                    if (isset($lines[$j])) {
                        $value = trim($lines[$j]);
                        unset($lines[$j]);
                    }
                }
                $this->globalAttributes['LM'] = $value;
                unset($lines[$index]);
                continue;
            }

            if (preg_match('/^Weight\s*\.?\s*:\s*(.*)$/i', $line, $m)) {
                $this->globalAttributes['Weight'] = trim($m[1]);
                $cargoData['weight'] = floatval(trim($m[1])) ?? 0;
                unset($lines[$index]);
                continue;
            }

            if (preg_match('/(\d{1,2})h(\d{2})\s*-\s*(\d{1,2})h(\d{2})/', $line, $matches)) {
                $from = sprintf('%02d:%02d', $matches[1], $matches[2]);
                $to   = sprintf('%02d:%02d', $matches[3], $matches[4]);

                $section['time_interval']['datetime_from'] = $from ;
                $section['time_interval']['datetime_to']  = $to ;
            }

            if (preg_match('/ON\s*:\s*(\d{2}\/\d{2}\/\d{2})/', $line, $m)) {
                $section['time_interval']['date'] = $m[1];
                // unset($lines[$index]);
                continue;
            }

            

            if (preg_match('/OT\s*:\s*(\d+)/', $line, $m)) {
                $this->globalAttributes['OT'] = $m[1];
                unset($lines[$index]);
                continue;
            }

            if (preg_match('/M\. nature\s*:\s*(.+)/i', $line, $m)) {
                $this->globalAttributes['M_nature'] = trim($m[1]);
                $cargoData['title'] = trim($m[1]);
                if(!isset($cargoData['package_count'])){
                    $cargoData['package_count'] = 1;
                }else{
                    $cargoData['package_count']++;
                }
                $cargoData['package_type']  = 'EPAL';
                unset($lines[$index]);
                continue;
            }

            if (preg_match('/REFERENCE\s*:\s*(.+)/i', $line, $m)) {
                $this->globalAttributes['reference'] = trim($m[1]);
                $cargoData['number'] = trim($m[1]);
                unset($lines[$index]);
                continue;
            }

            if (!$capture) {
                
                if (preg_match('/^Instructions\b[:\-]?\s*(.*)$/i', $line, $m)) {
                    $capture = true;
                    $instructions .= $m[1];
                    continue;
                }
            } else {
                if (preg_match('/^(REFERENCE|Contact:|-{2,})\b/i', $line)) {
                    $capture = false;
                    continue;
                }

                if (preg_match('/(LM.*Parc.*Pal.*Weight.*Kgs|^\s*[\d.,\s]+$)/i', $line)) {
                    continue;
                }
            }

            if (preg_match('/Contact:\s*([^\s]+)/i', $line, $m)) {
                $contact = trim($m[1]);
                if (strcasecmp($contact, 'Tel') !== 0) {
                    $section['contact'] = $contact;
                }
            }

            if ($capture && $line !== '') {
                if (strpos($line, ':') !== false || stripos($line, 'Instructions') !== false) {
                    continue;
                }

                $line = preg_replace('/\b\d{1,3}(?:,\d{3})*(?:\.\d+)?\b/', '', $line);
                $line = preg_replace('/\b\d+\b/', '', $line);
                $line = preg_replace('/(GB-[A-Z0-9]+\s\d+[A-Z]*)\s.*$/i', '$1', $line);

                $line = trim($line);
                if ($line !== '') {
                    $addressLines[] = $line;
                }
            }

            $this->cargos[] = $cargoData;

            $addressLines[] = $line;
        }

        $addressLines = str_ireplace(['Loading', 'Contact', 'Tel', 'Pal. nb.', 'Kgs', '. . .', ':'], '', $addressLines);
        $addressLines = trim(implode(' ', $addressLines));

        $section['company_address']['address'] = $addressLines ;

        // echo "<pre>";print_r($section);die;
        $retult [] = $section;
        return $retult;
    }


    public function getgloablAttributes($invoiceInfoExtract)
    {
         $cargosInfo = $this->globalAttributes;

         return [
            "title"         => $cargosInfo['M_nature'],
            "package_count" => $cargosInfo['package_count'] ?? 1,
            "package_type"  => "EPAL",
            "number"        => $invoiceInfoExtract->gerRefNumber(),
            "type"          => "full",
            "weight"        => floatval($cargosInfo['Weight'] ?? $cargosInfo['Parc. nb']) ,
            "currency"      => "EUR"
        ];
    }


    public function getCargosInfo() : array
    {

        return collect($this->cargos)
        ->filter(fn($cr) => isset($cr['title']))
        ->unique('title')
        ->map(fn($cr) => [
            'title'         => $cr['title'],
            'number'        => $cr['number'] ?? null,
            'weight'        => $cr['weight'] ?? null,
            'package_count' => $cr['package_count'] ?? null,
            'package_type'  => $cr['package_type'] ?? null,
        ])
        ->values()
        ->all();
    }

    public function getReference()
    {
        return $this->globalAttributes['reference'];
    }

}