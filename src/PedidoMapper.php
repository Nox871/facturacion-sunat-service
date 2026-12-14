<?php

class PedidoMapper
{
    public function mapear(array $data): array
    {
        return [
            "tipo_comprobante" => "01",
            "serie" => "F001",
            "numero" => $this->generarCorrelativo($data["numero_pedido"]),

            "cliente" => $this->mapearCliente($data["cliente"]),
            "items" => $this->mapearItems($data["items"]),
            "total" => $this->calcularTotal($data["items"])
        ];
    }

    private function mapearCliente(array $c): array
    {
        $doc = $c["numero_documento"] ?? "";

        return [
            "tipo_documento" => strlen($doc) === 11 ? "6" : "1",
            "numero_documento" => $doc,
            "razon_social" => $c["razon_social"] ?? $c["nombre_o_razon_social"] ?? "",
            "direccion" => $c["direccion"] ?? ""
        ];
    }

    private function mapearItems(array $items): array
    {
        $out = [];

        foreach ($items as $i) {
            $cantidad = $i["cantidad"];
            $precio = $i["precio_unitario"];

            $out[] = [
                "codigo" => $i["codigo"] ?? "",
                "descripcion" => $i["descripcion"] ?? "",
                "cantidad" => $cantidad,
                "precio_unitario" => $precio,
                "subtotal" => $cantidad * $precio
            ];
        }

        return $out;
    }

    private function calcularTotal(array $items): float
    {
        $t = 0;
        foreach ($items as $i) {
            $t += $i["cantidad"] * $i["precio_unitario"];
        }
        return $t;
    }

    private function generarCorrelativo(string $numero): string
    {
        return preg_replace('/\D/', '', $numero);
    }
}
