<?php
/*
 * ----------------------------------------------------------------------
 *  LÓGICA DE NEGOCIO PARA COMISIONES
 *
 *  Este archivo es como el "libro de reglas" de las comisiones.
 *  No muestra ninguna página, solo contiene la función que calcula
 *  cuánto gana un asesor por cada venta, en qué nivel está y
 *  cuánto le falta para el siguiente, basado en su número de afiliados.
 * ----------------------------------------------------------------------
 */

// El precio de la membresía se define en config/config.php como
// la constante MEMBERSHIP_PRICE. Cargamos la configuración por si
// este archivo se usa sin que antes se haya cargado db_connection.php.
require_once __DIR__ . '/../config/config.php';

/**
 * La función principal que hace toda la magia.
 * Le das el número de afiliados de un asesor y te devuelve
 * todos los detalles sobre su nivel de comisión actual.
 *
 * @param int $active_affiliates_count El número total de afiliados activos de un asesor.
 * @return array Un "paquete" (array) con todos los detalles de la comisión.
 */
function get_commission_details($active_affiliates_count) {
    
    // --- PASO 1: DEFINIR LOS NIVELES Y SUS REGLAS ---
    
    // Empezamos con los valores por defecto del Nivel 1 (Junior).
    // Si el usuario no cumple las condiciones de los otros niveles, se quedará con estos.
    $percentage = 75;
    $tier_name = 'Asesor Junior';
    $current_tier_start = 1;   // Este nivel empieza con el primer afiliado.
    $next_tier_goal = 11;      // Necesita 11 para pasar al siguiente nivel.
    
    // Nivel 2: Senior
    // Si el número de afiliados está entre 11 y 25...
    if ($active_affiliates_count >= 11 && $active_affiliates_count <= 25) {
        // ...sobrescribimos los valores por defecto con los de este nivel.
        $percentage = 80;
        $tier_name = 'Asesor Senior';
        $current_tier_start = 11;
        $next_tier_goal = 26;
    } 
    // Nivel 3: Maestro (Nivel Máximo)
    // Si tiene 26 o más afiliados...
    elseif ($active_affiliates_count >= 26) {
        // ...sobrescribimos con los valores del nivel más alto.
        $percentage = 90;
        $tier_name = 'Asesor Maestro';
        $current_tier_start = 26;
        $next_tier_goal = 26; // La meta es la misma que el inicio, indicando que ya no hay más niveles.
    }

    // --- PASO 2: CALCULAR LA GANANCIA Y EL PROGRESO ---

    // Calculamos la ganancia por venta con una simple regla de tres.
    $commission_amount_per_sale = (MEMBERSHIP_PRICE * $percentage) / 100;
    
    // Lógica para la Barra de Progreso que se ve en la página de perfil.
    $is_max_level = ($active_affiliates_count >= 26);
    $progress_percentage = 0;

    if (!$is_max_level) {
        // Si NO está en el nivel máximo, calculamos su progreso actual.
        // 1. ¿Cuántos afiliados ha conseguido DENTRO de su nivel actual?
        $affiliates_in_current_tier = $active_affiliates_count - $current_tier_start;
        // 2. ¿Cuántos afiliados necesita en TOTAL para pasar este nivel?
        $total_needed_for_tier = $next_tier_goal - $current_tier_start;
        // 3. Calculamos el porcentaje de progreso.
        if ($total_needed_for_tier > 0) { // Evitamos dividir por cero.
            $progress_percentage = ($affiliates_in_current_tier / $total_needed_for_tier) * 100;
        }
    } else {
        // Si ya está en el nivel máximo, la barra siempre está al 100%.
        $progress_percentage = 100;
    }

    // --- PASO 3: EMPAQUETAR Y DEVOLVER LOS RESULTADOS ---
    // Devolvemos un array con toda la información bien organizada.
    // La página que llamó a esta función (ej: editar-perfil.php) recibirá
    // este "paquete" y usará cada dato donde lo necesite.
    return [
        'percentage' => $percentage,                  // El % de comisión actual.
        'amount_per_sale' => $commission_amount_per_sale, // La ganancia en $ por venta.
        'tier_name' => $tier_name,                    // El nombre del nivel actual (Junior, Senior...).
        'current_tier_start' => $current_tier_start,  // El número de afiliados con el que empezó este nivel.
        'next_tier_goal' => $next_tier_goal,          // La meta para el siguiente nivel.
        'is_max_level' => $is_max_level,              // Un simple 'true' o 'false' para saber si ya llegó al máximo.
        'progress_percentage' => $progress_percentage // El % para la barra de progreso visual.
    ];
}
?>