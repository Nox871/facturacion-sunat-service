<?php
// src/FacturaService.php

require_once __DIR__ . '/PedidoMapper.php';
require_once __DIR__ . '/SunatClient.php';

class FacturaService
{
    /**
     * Procesa el flujo completo de facturación
     * Entrada: JSON desde Flask (pedido + cliente + detalle)
     */
    public function procesarFactura(array $data): array
    {
        // 1. Validación de entrada
        $this->validarEntrada($data);

        // 2. Transformación dominio e-commerce → dominio tributario
        $mapper = new PedidoMapper();
        $comprobante = $mapper->mapear($data);

        // 3. Envío a SUNAT con Greenter (real)
        $sunatClient = new SunatClient();
        $respuestaSunat = $sunatClient->enviarFactura($comprobante);

        // 4. Construir respuesta uniforme para Flask
        if ($respuestaSunat["success"]) {
            return [
                "success" => true,
                "message" => "Comprobante procesado correctamente",
                "data" => [
                    "serie" => $comprobante["serie"],
                    "numero" => $comprobante["numero"],
                    "cliente" => $comprobante["cliente"]["numero_documento"],
                    "total" => $comprobante["total"],
                    "sunat" => $respuestaSunat // CDR real de SUNAT
                ]
            ];
        } else {
            // SUNAT rechazó o hubo error
            throw new Exception(
                "SUNAT: " . ($respuestaSunat["message"] ?? "Error desconocido")
            );
        }
    }

    private function validarEntrada(array $data): void
    {
        $required = ["cliente", "items", "numero_pedido"];
        foreach ($required as $field) {
            if (!isset($data[$field])) {
                throw new Exception("Campo requerido faltante: " . $field);
            }
        }
        if (empty($data["items"])) {
            throw new Exception("El pedido no tiene items");
        }
    }
}
