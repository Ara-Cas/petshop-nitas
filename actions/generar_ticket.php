<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

verificarSesion();

$id_venta = intval($_GET['id_venta']);

// Usar LEFT JOIN para ventas sin cliente
$venta = $conn->query("
    SELECT v.*, c.nombre as cliente_nombre, c.telefono, c.direccion
    FROM Venta v
    LEFT JOIN Cliente c ON v.id_cliente = c.id_cliente
    WHERE v.id_venta = $id_venta
")->fetch_assoc();

if (! $venta) {
    die("Venta no encontrada");
}

$detalles = $conn->query("
    SELECT dv.*, p.nombre as producto_nombre
    FROM DetalleVenta dv
    JOIN Producto p ON dv.id_producto = p.id_producto
    WHERE dv.id_venta = $id_venta
");

// Datos del cliente (o anónimo)
$cliente_nombre    = $venta['cliente_nombre'] ?? 'Público General';
$cliente_telefono  = $venta['telefono'] ?? '—';
$cliente_direccion = $venta['direccion'] ?? '—';

$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Ticket de Venta #' . $id_venta . '</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: "Segoe UI", Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
        .ticket {
            max-width: 350px;
            margin: 0 auto;
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            border-bottom: 2px dashed #00BCD4;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .header h2 {
            margin: 0;
            color: #00BCD4;
            font-size: 1.5rem;
        }
        .header p {
            color: #666;
            font-size: 11px;
            margin-top: 5px;
        }
        .info {
            margin-bottom: 20px;
            font-size: 12px;
            background: #f8f9fa;
            padding: 12px;
            border-radius: 12px;
        }
        .info p { margin: 5px 0; }
        .info strong { color: #2D3436; }
        .cliente-anonimo {
            color: #E76F51;
            font-style: italic;
        }
        table {
            width: 100%;
            font-size: 12px;
            border-collapse: collapse;
            margin: 15px 0;
        }
        th, td {
            padding: 8px 5px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        th {
            background: #00BCD4;
            color: white;
            font-weight: 600;
        }
        .total {
            margin-top: 15px;
            text-align: right;
            font-size: 16px;
            font-weight: bold;
            padding-top: 10px;
            border-top: 2px dashed #ddd;
        }
        .total p {
            background: #f0f7f5;
            padding: 10px;
            border-radius: 10px;
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px dashed #ddd;
            font-size: 10px;
            color: #888;
        }
        .thank-you {
            text-align: center;
            margin-top: 15px;
            font-size: 11px;
            color: #00BCD4;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="ticket">
        <div class="header">
            <h2>PetShop Nitas</h2>
            <p>Sistema de Gestión Veterinaria</p>
        </div>

        <div class="info">
            <p><strong>Ticket #:</strong> ' . str_pad($id_venta, 8, '0', STR_PAD_LEFT) . '</p>
            <p><strong>Fecha:</strong> ' . date('d/m/Y H:i', strtotime($venta['fecha'])) . '</p>
            <p><strong>Cliente:</strong> ' . ($venta['cliente_nombre'] ? '<strong>' . htmlspecialchars($venta['cliente_nombre']) . '</strong>' : '<span class="cliente-anonimo">
            Público General</span>') . '</p>
            ' . ($venta['telefono'] ? '<p><strong>Teléfono:</strong> ' . htmlspecialchars($venta['telefono']) . '</p>' : '') . '
        </div>

        <table>
            <thead>
                <tr><th>Producto</th><th>Cant</th><th>Precio</th><th>Subtotal</th></tr>
            </thead>
            <tbody>';

while ($d = $detalles->fetch_assoc()) {
    $html .= '<tr>
        <td>' . htmlspecialchars($d['producto_nombre']) . '</td>
        <td style="text-align:center">' . $d['cantidad'] . '</td>
        <td>$' . number_format($d['precio_unitario'], 2) . '</td>
        <td>$' . number_format($d['subtotal'], 2) . '</td>
    </tr>';
}

$html .= '
            </tbody>
        </table>

        <div class="total">
            <p><strong>TOTAL:</strong> $' . number_format($venta['total'], 2) . '</p>
        </div>

        <div class="thank-you">
            ¡Gracias por su compra!
        </div>

        <div class="footer">
            <p>PetShop Nitas - Cuidando a quien más quieres</p>
            <p>¡Vuelva pronto!</p>
        </div>
    </div>
</body>
</html>';

$options = new Options();
$options->set('defaultFont', 'Arial');
$options->set('isHtml5ParserEnabled', true);
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("ticket_venta_$id_venta.pdf", ["Attachment" => false]);
