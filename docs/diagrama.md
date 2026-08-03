```mermaid
erDiagram
    usuarios {
        int id PK "ID único del usuario"
        varchar username UK "Nombre de usuario (único)"
        varchar email UK "Email (único)"
        varchar password "Contraseña (encriptada con hash)"
        varchar nombre_completo "Nombre completo del usuario"
        varchar telegram_usuario UK "Usuario de Telegram (único, opcional)"
        varchar foto_perfil "Nombre del archivo de la foto"
        varchar codigo_referido_propio UK "Código que el usuario comparte"
        varchar codigo_referido_usado "Código que el usuario usó al registrarse"
        enum estado_cuenta "'pendiente_pago', 'activo'"
        enum rol "'usuario', 'admin'"
        timestamp fecha_registro "Fecha de creación de la cuenta"
    }

    pagos {
        int id PK "ID único del pago"
        int id_usuario FK "ID del usuario que realiza el pago"
        varchar codigo_comprobante "Código del comprobante enviado"
        enum estado "'pendiente', 'aprobado'"
        int verificado_por FK "ID del admin que aprobó el pago"
        timestamp fecha_registro "Fecha de envío del comprobante"
        timestamp fecha_verificacion "Fecha de aprobación del pago"
    }

    comisiones {
        int id PK "ID único de la comisión"
        int id_pago FK "ID del pago que generó esta comisión"
        int id_asesor FK "ID del asesor que recibe la comisión"
        int id_nuevo_usuario FK "ID del nuevo usuario cuya compra generó la comisión"
        decimal monto_total "Monto de la venta original"
        decimal porcentaje_comision "Porcentaje aplicado en ese momento"
        decimal monto_comision "Monto final a pagar al asesor"
        enum estado "'pendiente_pago', 'pagada'"
        timestamp fecha_creacion "Fecha en que se generó la comisión"
        timestamp fecha_pago "Fecha en que se pagó al asesor"
    }

    datos_bancarios_asesores {
        int id_usuario PK, FK "ID del usuario (clave única, uno a uno)"
        varchar banco_transferencia "Código del banco para transferencia"
        varchar nombre_titular "Nombre del titular de la cuenta"
        text numero_cuenta "N° de cuenta (ENCRIPTADO)"
        varchar banco_pagomovil "Código del banco para Pago Móvil"
        text cedula_pagomovil "Cédula (ENCRIPTADA)"
        text telefono_pagomovil "Teléfono (ENCRIPTADO)"
    }

    notificaciones {
        int id PK "ID único de la notificación"
        int id_usuario FK "ID del usuario que recibe la notificación"
        text mensaje "Texto de la notificación"
        varchar tipo "Tipo de notificación (ej. 'comision_pagada')"
        varchar enlace "URL a la que dirige la notificación"
        tinyint leida "0 = no leída, 1 = leída"
        timestamp fecha_creacion "Fecha de creación"
    }

    usuarios ||--o{ pagos : "realiza"
    usuarios ||--o{ notificaciones : "recibe"
    usuarios ||--o| datos_bancarios_asesores : "posee"
    pagos ||--o| comisiones : "genera"
    usuarios }o--o{ comisiones : "es_asesor_de"
    usuarios }o--o{ comisiones : "es_cliente_de"
    usuarios }o--o{ pagos : "es_verificado_por"