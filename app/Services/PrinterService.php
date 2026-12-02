<?php

namespace App\Services;

class PrinterService
{
    public function printLabel($productName, $prodDate, $expDate, $batchNo, $barcode)
    {
        $zpl = <<<ZPL
^XA
^FO50,50^BY2^BCN,100,Y,N,N
^FD$barcode^FS
^FO50,160^A0N,30,30^FD$barcode^FS
^FO50,200^A0N,25,25^FD$productName^FS
^FO50,230^A0N,25,25^FDProd Date: $prodDate^FS
^FO50,260^A0N,25,25^FDExp Date: $expDate^FS
^FO50,290^A0N,25,25^FDBatch: $batchNo^FS
^XZ
ZPL;

        $printerIp = '192.168.1.100'; // Replace with your printer's IP
        $printerPort = 9100;          // Default port for printers

        $socket = fsockopen($printerIp, $printerPort);
        if ($socket) {
            fwrite($socket, $zpl);
            fclose($socket);
            return "Label printed successfully.";
        } else {
            return "Failed to connect to the printer.";
        }
    }
}