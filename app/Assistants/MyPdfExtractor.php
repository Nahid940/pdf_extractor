<?php

namespace App\Assistants;

class MyPdfExtractor extends PdfClient
{



    public static function validateFormat(array $lines){

    }



    public function processLines(array $lines, ?string $attachment_filename = null)
    {
        
        $dateTime = explode(' : ', $lines[0]);
        echo "<pre>";print_r($dateTime[1]);
        //$order = $this->createOrder([]);
        //return $order;

    }


}