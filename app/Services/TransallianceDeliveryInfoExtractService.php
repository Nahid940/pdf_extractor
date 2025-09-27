<?php

namespace App\Services;

class TransallianceDeliveryInfoExtractService
{

    public function extractDeliveryInfo(array $lines): array
    {

        $currentSection = null;
        
        $start =  false;
        $currentSection = 'delivery';
        $instructions = [];
        $addressLines =[];
        $addressCollect = false;
        $collect = false;
        $date = null;

        foreach ($lines as $index => $line) {

            $line = trim(preg_replace('/\s+/', ' ', $line));

            if (preg_match('/^Observations\s*:/i', $line)) {
                break;
            }
            
            if (!$start) {
                if ($line == 'Delivery') {
                    $start = true;
                } else {
                    continue;
                }
            }

            
            if (preg_match('/ON\s*:\s*(\d{2}\/\d{2}\/\d{2})/', $line, $m)) {
                $date = $m[1];
                $section['time_interval']['date'] = $date;
                unset($lines[$index]);
                continue;
            }


            $line = preg_replace('/^\s*\[\s*\d+\s*\]\s*=>\s*/', '', $line);
            $line = trim($line);
            if ($line === '') continue;

            // Here I will Skip known patterns:
            // 1) LM ... : Parc. nb : Pal. nb : Weight ... : Kgs ...
            if (preg_match('/\bLM\b.*\b(Parc|Pal|Weight|Kgs)\b/iu', $line)) continue;

            // 2) Numeric-only lines (e.g. "13,600 25000,000")
            if (preg_match('/^[\d\.,\s]+$/', $line)) continue;

            // 3) "M. nature: PACKAGING" (allow small variations)
            if (preg_match('/^M\.?\s*nature\s*:/iu', $line)) continue;

            // 4. Remove OT
            if (stripos($line, 'OT :') !== false) continue;


           if (stripos($line, 'Instructions') !== false) {
                $collect = true;
                continue;
            }

            if ($collect && $line !== '') {
                $instructions[] = $line;
            }

            if ($addressCollect) {
                $pos = stripos($line, 'Contact:');
                if ($pos > 0) {
                    trim($line); 
                    $line= trim(substr($line, 0, $pos));
                }else
                {
                    $line = str_ireplace('Contact: Tel :', ' ', $line);
                    // Normalize whitespace
                    $line = preg_replace('/\s+/', ' ', $line);
                }

                $pos = stripos($line, 'Instructions');
                if ($pos > 0) {
                    trim($line); 
                    $line= trim(substr($line, 0, $pos));
                }else
                {
                    $line = str_ireplace('Instructions', ' ', $line);
                    $line = preg_replace('/\s+/', ' ', $line);
                }

                if ($line !== '') {
                    $addressLines[] = $line;
                }
            }

            if (stripos($line, 'REFERENCE') !== false) {
                $addressCollect = true;
            }

        }
        
        $instructions = trim(implode(' ', $instructions));
        $address = trim(implode(' ', $addressLines));

        $pos = stripos($address, $instructions);
        if ($pos > 0) {
            $instructions = trim(substr($address, $pos));
            $address = trim(substr($address, 0, $pos));
        } else {
            $instructions = $instructions;
        }

        // $section['instructions'] = $instructions;

        if (preg_match('/(\d{1,2})h(\d{2})\s*-\s*(\d{1,2})h(\d{2})/',  $address, $matches)) {
            $from = sprintf('%02d:%02d', $matches[1], $matches[2]);
            $to   = sprintf('%02d:%02d', $matches[3], $matches[4]);

            $section['time_interval']['datetime_from'] = $from ;
            $section['time_interval']['datetime_to']  = $to ;

            $address = preg_replace('/\d{1,2}h\d{2}\s*-\s*\d{1,2}h\d{2}/', '', $address);
        }

        $section['company_address']['address'] = $address;
        $finalResult[] = $section;
        return $finalResult;
    }


}