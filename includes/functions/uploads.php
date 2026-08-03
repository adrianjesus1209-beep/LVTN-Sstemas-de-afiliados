<?php
/*
 * ----------------------------------------------------------------------
 *  AYUDANTES DE SUBIDA DE ARCHIVOS
 *
 *  Función reutilizable para guardar la foto de perfil de un usuario:
 *  valida el tipo y tamaño, elimina la foto anterior y actualiza la
 *  base de datos. Antes este código vivía dentro de edit_process.php.
 * ----------------------------------------------------------------------
 */

/**
 * Guarda la foto de perfil de un usuario.
 * @param mysqli $conn     Conexión activa a la base de datos.
 * @param int    $user_id  ID del usuario.
 * @param array  $archivo  Elemento $_FILES['foto_perfil'].
 * @return bool True si se guardó correctamente.
 * @throws Exception Si el archivo no es válido o falla la subida.
 */
function guardar_foto_perfil($conn, $user_id, $archivo) {
    $upload_dir = UPLOAD_DIR;
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $max_size = 1 * 1024 * 1024; // 1MB

    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Hubo un error al subir el archivo.");
    }

    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    if (!in_array($archivo['type'], $allowed_types)) {
        throw new Exception("Formato de imagen no permitido (solo JPG, PNG, GIF).");
    }
    if ($archivo['size'] > $max_size) {
        throw new Exception("La imagen es demasiado grande (máximo 1MB).");
    }

    // Borrar la foto antigua para no acumular basura en el servidor.
    $stmt_old_pic = $conn->prepare("SELECT foto_perfil FROM usuarios WHERE id = ?");
    $stmt_old_pic->bind_param("i", $user_id);
    $stmt_old_pic->execute();
    $old_pic_name = $stmt_old_pic->get_result()->fetch_assoc()['foto_perfil'];
    if ($old_pic_name && $old_pic_name !== 'default.png' && file_exists($upload_dir . $old_pic_name)) {
        unlink($upload_dir . $old_pic_name);
    }
    $stmt_old_pic->close();

    // Nombre de archivo único para evitar conflictos.
    $file_extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    $new_filename = 'user_' . $user_id . '_' . uniqid() . '.' . $file_extension;
    $destination = $upload_dir . $new_filename;

    if (!move_uploaded_file($archivo['tmp_name'], $destination)) {
        throw new Exception("Hubo un error al subir el archivo. Inténtalo de nuevo.");
    }

    // Actualizamos el nombre del archivo en la base de datos.
    $stmt_update_pic = $conn->prepare("UPDATE usuarios SET foto_perfil = ? WHERE id = ?");
    $stmt_update_pic->bind_param("si", $new_filename, $user_id);
    $stmt_update_pic->execute();
    $stmt_update_pic->close();

    return true;
}
