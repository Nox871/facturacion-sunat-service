<?php
// src/SunatClient.php

use Greenter\See;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Address;
use Greenter\Model\Company\Company;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\Legend;

class SunatClient
{
    // Cambiar a false para probar con SUNAT real
    private const SIMULAR_SUNAT = true;

    private See $see;

    public function __construct()
    {
        $this->see = $this->configurarGreenter();
    }

    private function configurarGreenter(): See
    {
        $see = new See();

        // CERTIFICADO CORRECTO (PEM)
        $see->setCertificate(
            file_get_contents(__DIR__ . '/' . $_ENV['SUNAT_CERT'])
        );


        // CREDENCIALES SOL (OBLIGATORIO PARA SUNAT REAL)
        $see->setCredentials(
            $_ENV['SUNAT_RUC'],
            $_ENV['SUNAT_USER'],
            $_ENV['SUNAT_PASS']
        );

        // ENDPOINT BETA
        $see->setService($_ENV['SUNAT_URL']);

        return $see;
    }

    public function enviarFactura(array $data): array
    {
        $invoice = $this->construirFactura($data);

        // SIMULACIÓN: devuelve un éxito sin enviar a SUNAT
        if (self::SIMULAR_SUNAT) {
            return $this->simularRespuestaExitosa($invoice);
        }

        // MODO REAL: envía a SUNAT
        $result = $this->see->send($invoice);
        return $this->procesarRespuesta($result);
    }

    private function construirFactura(array $data): Invoice
    {
        // Emisor (datos de prueba)
        $company = (new Company())
            ->setRuc($_ENV['SUNAT_RUC'])
            ->setRazonSocial($_ENV['SUNAT_RAZON_SOCIAL'])
            ->setAddress(
                (new Address())
                    ->setDireccion('Av. Test 123')
            );

        // Receptor
        $clientData = $data["cliente"];
        $client = (new Client())
            ->setTipoDoc($clientData["tipo_documento"] ?? '6')
            ->setNumDoc($clientData["numero_documento"])
            ->setRznSocial($clientData["razon_social"])
            ->setAddress(
                (new Address())
                    ->setDireccion($clientData["direccion"] ?? '')
            );

        // Ítems
        $items = [];
        foreach ($data["items"] as $item) {
            $items[] = (new SaleDetail())
                ->setCodProducto($item["codigo"])
                ->setDescripcion($item["descripcion"])
                ->setCantidad($item["cantidad"])
                ->setMtoValorUnitario($item["precio_unitario"])
                ->setMtoValorVenta($item["subtotal"]);
        }

        return (new Invoice())
            ->setUblVersion('2.1')
            ->setTipoOperacion('0101')
            ->setTipoDoc($data["tipo_comprobante"] ?? '01')
            ->setSerie($data["serie"] ?? 'F001')
            ->setCorrelativo($data["numero"])
            ->setFechaEmision(new \DateTime())
            ->setTipoMoneda('PEN')
            ->setCompany($company)
            ->setClient($client)
            ->setMtoOperGravadas($data["total"] ?? 0)
            ->setMtoIGV(0)
            ->setTotalImpuestos(0)
            ->setValorVenta($data["total"] ?? 0)
            ->setMtoImpVenta($data["total"] ?? 0)
            ->setLegends([
                (new Legend())
                    ->setCode('1000')
                    ->setValue('SON ' . ($data["total"] ?? 0) . ' SOLES')
            ])
            ->setDetails($items);
    }

    private function simularRespuestaExitosa(Invoice $invoice): array
    {
        return [
            "success" => true,
            "sunat_code" => "0",
            "sunat_description" => "La Factura ha sido aceptada.",
            "cdr_hash" => hash("sha256", json_encode($invoice)),
            "accepted" => true
        ];
    }

    private function procesarRespuesta($result): array
    {
        if (!$result->isSuccess()) {
            return [
                "success" => false,
                "sunat_code" => $result->getError()->getCode(),
                "message" => $result->getError()->getMessage()
            ];
        }

        $cdr = $result->getCdrResponse();

        return [
            "success" => true,
            "sunat_code" => $cdr->getCode(),
            "sunat_description" => $cdr->getDescription(),
            "cdr_hash" => $cdr->getDigest(),
            "accepted" => $cdr->isAccepted()
        ];
    }
}
