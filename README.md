# Servicio de facturación SUNAT

Microservicio en PHP que recibe un pedido de [Mentora Bookshop](https://github.com/Nox871/mentora-backend) y arma la factura electrónica con [Greenter](https://github.com/thegreenter/greenter).

> **El envío a SUNAT está simulado.** Con `SIMULAR_SUNAT = true` (en `src/SunatClient.php`) el servicio construye la factura y responde como si hubiera sido aceptada, sin enviarla. El envío real necesita un certificado digital válido y credenciales SOL.

## Cómo está armado

```
API en Flask  →  POST /api/factura  →  FacturaService  →  SunatClient (Greenter)
```

- `public/index.php`: entrada HTTP y validación del JSON.
- `src/FacturaService.php`: flujo de la factura.
- `src/SunatClient.php`: construcción del comprobante y envío.

## Ejecutar

```bash
# PHP 8 con las extensiones soap, openssl y dom
composer install
cp .env.example .env      # y coloca tu certificado en cert/certificado.pem
php -S localhost:8000 -t public
curl http://localhost:8000/index.php/health
```

También incluye un `Dockerfile` con PHP 8.2 y Apache.
