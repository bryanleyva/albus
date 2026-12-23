<?php
// Configuración general del MVP
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'albus_mvp',
        'user' => 'root',
        'pass' => '',
    ],
    'empresa' => [
        'ruc' => '20107318799',
        'razon_social' => 'LAVANDERIA ALBUS S.A.C.',
        'direccion_partida' => 'Jr. Huancabamba Nro. 113 Industrial (Alt Cdra 8 de Av Pedro Miota) San Juan de Miraflores',
        'direccion_corta' => "JR. HUANCABAMBA 113\nSAN JUAN DE MIRAFLORES",
        'telefono' => '4500-852 / 466-0200',
        'email' => 'lavanderia_albus@speedy.com.pe',
        'web' => 'www.lavanderia_albus.com',
        'cuentas' => [
            ['banco' => 'Banco BCP', 'cuenta' => 'CUENTA CORRIENTE (SOLES) Nº 193-0752213-0-10', 'cci' => 'CCI: 002-193-0007522130-10-18'],
            ['banco' => 'Banco INTERBANK', 'cuenta' => 'CUENTA CORRIENTE (SOLES) Nº 041-300187602-3', 'cci' => 'CCI: 003-041-003001876023-18'],
            ['banco' => 'Banco BBVA CONTINENTAL', 'cuenta' => 'CUENTA CORRIENTE (SOLES) Nº 0011-0338-0100000332-15', 'cci' => 'CCI: 011-338-000100000332-15'],
        ],
        'cuenta_detraccion' => 'BANCO DE LA NACION Nº 00-068-263379',
    ],
    'igv' => 0.18,
    'detraccion_pct' => 12.00,      // SPOT, confirmado en facturas F001-11506 y 11517
    'detraccion_minimo' => 700.00,  // monto a partir del cual aplica (S/)
    'alerta_peso_pct' => 10,        // alerta si peso calculado difiere más que esto del peso real
    'timezone' => 'America/Lima',
    // Asistencia con reconocimiento facial
    'rostro_umbral' => 0.45,        // distancia máxima para aceptar (menor = más estricto). En prueba, dos personas distintas quedaron a 0.503: no subir de 0.45
    'rostro_muestras' => 5,         // fotos al registrar a una persona
    'tolerancia_min' => 10,         // minutos de tolerancia antes de contar tardanza
    'antirrebote_min' => 3,         // ignora una segunda marca dentro de estos minutos
    'rostro_parpadeo' => true,      // prueba de vida: pide parpadear (evita marcar con una foto impresa)
    'kiosko_geocerca_id' => 1,      // geocerca donde está instalado el kiosko (la PC no tiene GPS)
    'gps_precision_max' => 150,     // metros: si el GPS del celular es menos preciso, se rechaza la marca
];
