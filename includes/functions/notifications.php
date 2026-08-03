<?php
/*
 * ----------------------------------------------------------------------
 *  AYUDANTES DE NOTIFICACIONES
 *
 *  Funciones reutilizables para crear y consultar notificaciones en la
 *  base de datos. Centralizan las consultas que antes se repetían en
 *  el header privado y en los scripts de administración.
 * ----------------------------------------------------------------------
 */

/**
 * Crea una notificación para un usuario.
 * @param mysqli    $conn       Conexión activa a la base de datos.
 * @param int       $id_usuario ID del usuario que recibe la notificación.
 * @param string    $mensaje    Texto de la notificación.
 * @param string    $tipo       Tipo de notificación (ej. 'comision_pagada').
 * @param string    $enlace     URL a la que dirige la notificación.
 * @return bool True si se insertó correctamente.
 */
function crear_notificacion($conn, $id_usuario, $mensaje, $tipo, $enlace = null) {
    $stmt = $conn->prepare("INSERT INTO notificaciones (id_usuario, mensaje, tipo, enlace) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $id_usuario, $mensaje, $tipo, $enlace);
    $resultado = $stmt->execute();
    $stmt->close();
    return $resultado;
}

/**
 * Cuenta las notificaciones no leídas de un usuario.
 * @param mysqli $conn       Conexión activa.
 * @param int    $id_usuario ID del usuario.
 * @return int Total de notificaciones sin leer.
 */
function contar_notificaciones_no_leidas($conn, $id_usuario) {
    $stmt = $conn->prepare("SELECT COUNT(id) as total FROM notificaciones WHERE id_usuario = ? AND leida = 0");
    $stmt->bind_param("i", $id_usuario);
    $stmt->execute();
    $total = $stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();
    return (int)$total;
}

/**
 * Obtiene las notificaciones más recientes de un usuario.
 * @param mysqli $conn       Conexión activa.
 * @param int    $id_usuario ID del usuario.
 * @param int    $limite     Cantidad máxima de notificaciones a traer.
 * @return array Lista de notificaciones.
 */
function obtener_notificaciones_recientes($conn, $id_usuario, $limite = 5) {
    $stmt = $conn->prepare("SELECT id, mensaje, enlace, fecha_creacion, leida FROM notificaciones WHERE id_usuario = ? ORDER BY fecha_creacion DESC LIMIT ?");
    $stmt->bind_param("ii", $id_usuario, $limite);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $notificaciones = [];
    while ($fila = $resultado->fetch_assoc()) {
        $notificaciones[] = $fila;
    }
    $stmt->close();
    return $notificaciones;
}
