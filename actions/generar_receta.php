<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

verificarSesion();

$id_consulta = $_GET['id_consulta'];

$consulta = $conn->query("
    SELECT con.*, m.nombre as mascota_nombre, m.especie, m.raza, m.edad,
           c.nombre as cliente_nombre, c.telefono, c.direccion,
           vet.nombre as vet_nombre, vet.especialidad
    FROM Consulta con
    JOIN Cita cit ON con.id_cita = cit.id_cita
    JOIN Mascota m ON cit.id_mascota = m.id_mascota
    JOIN Cliente c ON m.id_cliente = c.id_cliente
    JOIN Veterinario vet ON con.id_veterinario = vet.id_veterinario
    WHERE con.id_consulta = $id_consulta
")->fetch_assoc();

$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Receta Médica</title>
    <style>
        body { font-family: "Segoe UI", Arial, sans-serif; margin: 0; padding: 30px; }
        .receta { max-width: 600px; margin: 0 auto; border: 2px solid #1E6F5C; padding: 30px; border-radius: 15px; }
        .header { text-align: center; margin-bottom: 25px; }
        .header h1 { color: #1E6F5C; margin: 0; }
        .datos { margin-bottom: 20px; padding: 10px; background: #f5f5f5; border-radius: 10px; }
        .titulo { font-weight: bold; color: #1E6F5C; margin-top: 15px; margin-bottom: 5px; }
        .contenido { margin-left: 15px; margin-bottom: 15px; }
        .firma { margin-top: 30px; text-align: center; border-top: 1px solid #ddd; padding-top: 20px; }
        .footer { text-align: center; margin-top: 20px; font-size: 10px; color: #666; }
    </style>
</head>
<body>
    <div class="receta">
        <div class="header">
            <h1> PetShop Nitas</h1>
            <h3>RECETA MÉDICA VETERINARIA</h3>
        </div>
        <div class="datos">
            <p><strong>Fecha:</strong> ' . date('d/m/Y', strtotime($consulta['fecha'])) . '</p>
            <p><strong>Mascota:</strong> ' . htmlspecialchars($consulta['mascota_nombre']) . '</p>
            <p><strong>Especie/Raza:</strong> ' . $consulta['especie'] . ' / ' . $consulta['raza'] . '</p>
            <p><strong>Edad:</strong> ' . $consulta['edad'] . ' años</p>
            <p><strong>Propietario:</strong> ' . htmlspecialchars($consulta['cliente_nombre']) . '</p>
        </div>
        <div class="titulo">DIAGNÓSTICO</div>
        <div class="contenido">' . nl2br(htmlspecialchars($consulta['diagnostico'])) . '</div>
        <div class="titulo">TRATAMIENTO / RECETARIO</div>
        <div class="contenido">' . nl2br(htmlspecialchars($consulta['tratamiento'])) . '</div>
        <div class="titulo">OBSERVACIONES</div>
        <div class="contenido">' . nl2br(htmlspecialchars($consulta['observaciones'])) . '</div>
        <div class="firma">
            <p>_________________________</p>
            <p><strong>' . htmlspecialchars($consulta['vet_nombre']) . '</strong></p>
            <p>' . $consulta['especialidad'] . '</p>
            <p>Médico Veterinario</p>
            <p>Registro Profesional: ' . str_pad($consulta['id_veterinario'], 6, '0', STR_PAD_LEFT) . '</p>
        </div>
        <div class="footer">
            <p>Este documento es una receta médica válida para su mascota.</p>
            <p>PetShop Nitas - Cuidando a quien más quieres 🐾</p>
        </div>
    </div>
</body>
</html>';

$options = new Options();
$options->set('defaultFont', 'Arial');
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("receta_consulta_$id_consulta.pdf", ["Attachment" => false]);
