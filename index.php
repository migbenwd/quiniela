<?php

/*
Plugin Name: Quiniela Mundial 2026 con Dashboard
Description: Micro SaaS de Quiniela con inicio de sesión de Google, guardado de apuestas por email y panel de administración.
Version: 1.2
Author: Indie Hacker
*/

if (!defined('ABSPATH')) exit;

// 1. CONFIGURACIÓN DEL CALENDARIO GLOBAL (Para uso en Shortcode y Dashboard)
function obtener_calendario_quiniela_2026() {
    return [
        1 => ['local' => 'México', 'visitante' => 'Sudáfrica', 'grupo' => 'Grupo A'],
        2 => ['local' => 'Corea del Sur', 'visitante' => 'República Checa', 'grupo' => 'Grupo A'],
        3 => ['local' => 'Canadá', 'visitante' => 'Bosnia y Herz.', 'grupo' => 'Grupo B'],
        4 => ['local' => 'Catar', 'visitante' => 'Suiza', 'grupo' => 'Grupo B'],
        5 => ['local' => 'Brasil', 'visitante' => 'Marruecos', 'grupo' => 'Grupo C'],
        6 => ['local' => 'Haití', 'visitante' => 'Escocia', 'grupo' => 'Grupo C'],
        7 => ['local' => 'Estados Unidos', 'visitante' => 'Paraguay', 'grupo' => 'Grupo D'],
        8 => ['local' => 'Australia', 'visitante' => 'Turquía', 'grupo' => 'Grupo D'],
        9 => ['local' => 'Alemania', 'visitante' => 'Curaçao', 'grupo' => 'Grupo E'],
        10 => ['local' => 'Costa de Marfil', 'visitante' => 'Ecuador', 'grupo' => 'Grupo E'],
        11 => ['local' => 'Países Bajos', 'visitante' => 'Japón', 'grupo' => 'Grupo F'],
        12 => ['local' => 'Suecia', 'visitante' => 'Túnez', 'grupo' => 'Grupo F']
    ];
}

// 2. REGISTRAR EL SHORTCODE PRINCIPAL
add_shortcode('quiniela_mundial_2026', 'generar_quiniela_mundial_2026');

function generar_quiniela_mundial_2026() {
    if (is_admin()) return;

    $user_email = '';
    if (is_user_logged_in()) {
        $current_user = wp_get_current_user();
        $user_email = $current_user->user_email;
    }

    $calendario = obtener_calendario_quiniela_2026();
    
    // Agrupamos dinámicamente para la vista del frontend
    $partidos_por_grupo = [];
    foreach ($calendario as $id => $datos) {
        // Mapeo rápido de ISOs para banderas en frontend
        $isos = [
            'México' => 'mx', 'Sudáfrica' => 'za', 'Corea del Sur' => 'kr', 'República Checa' => 'cz',
            'Canadá' => 'ca', 'Bosnia y Herz.' => 'ba', 'Catar' => 'qa', 'Suiza' => 'ch',
            'Brasil' => 'br', 'Marruecos' => 'ma', 'Haití' => 'ht', 'Escocia' => 'gb-sct',
            'Estados Unidos' => 'us', 'Paraguay' => 'py', 'Australia' => 'au', 'Turquía' => 'tr',
            'Alemania' => 'de', 'Curaçao' => 'cw', 'Costa de Marfil' => 'ci', 'Ecuador' => 'ec',
            'Países Bajos' => 'nl', 'Japón' => 'jp', 'Suecia' => 'se', 'Túnez' => 'tn'
        ];
        
        $partidos_por_grupo[$datos['grupo']][] = [
            'id' => $id,
            'local' => $datos['local'],
            'local_iso' => $isos[$datos['local']] ?? 'un',
            'visitante' => $datos['visitante'],
            'visitante_iso' => $isos[$datos['visitante']] ?? 'un',
            'fecha' => '2026-06-12 18:00' // Fecha base estáticaizada para el renderizado
        ];
    }

    // Estilos CSS Responsivos
    echo '
    <script src="https://accounts.google.com/gsi/client" async defer></script>
    <style>
        .quiniela-container { font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #333; max-width: 1200px; margin: 0 auto; }
        .grupo-seccion { margin-bottom: 40px; }
        .grupo-titulo { background: #0f172a; color: white !important; padding: 12px 20px; border-radius: 8px; margin-bottom: 20px; font-size: 1.3rem; text-transform: uppercase; letter-spacing: 1px; }
        .partidos-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px; }
        .partido-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); display: flex; flex-direction: column; justify-content: space-between; transition: transform 0.2s, box-shadow 0.2s; }
        .partido-card:hover { transform: translateY(-3px); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }
        .partido-fecha { font-size: 0.85rem; color: #64748b; text-align: center; margin-bottom: 15px; font-weight: 600; background: #f8fafc; padding: 4px; border-radius: 6px; }
        .equipos-container { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; gap: 10px; }
        .equipo-block { flex: 1; display: flex; flex-direction: column; align-items: center; text-align: center; gap: 8px; width: 40%; }
        .equipo-nombre { font-size: 0.9rem; font-weight: 700; min-height: 35px; display: flex; align-items: center; justify-content: center; color: #1e293b; line-height: 1.2; }
        .bandera { width: 44px; height: 32px; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); object-fit: cover; border: 1px solid #e2e8f0; }
        .input-goles { width: 100%; max-width: 65px; text-align: center; padding: 8px 4px; border: 2px solid #cbd5e1; border-radius: 8px; font-size: 1.2rem; font-weight: bold; color: #0f172a; transition: border-color 0.2s; box-sizing: border-box; }
        .input-goles:focus { border-color: #2563eb; outline: none; background: #f0fdf4; }
        .vs { font-weight: 800; color: #94a3b8; font-size: 1rem; width: 30px; text-align: center; }
        .btn-guardar { background: #2563eb; color: #ffffff; border: none; padding: 12px 15px; border-radius: 8px; cursor: pointer; font-weight: 700; width: 100%; transition: background 0.2s; }
        .btn-guardar:hover { background: #1d4ed8; }
        .btn-guardar:disabled { background: #cbd5e1; cursor: not-allowed; }
        .mensaje-guardado { text-align: center; margin-top: 12px; font-size: 0.9rem; font-weight: 700; min-height: 22px; opacity: 0; }
        .mensaje-guardado.success { color: #16a34a; opacity: 1; }
        .quiniela-bloqueo { background: #ffffff; border: 2px dashed #cbd5e1; padding: 40px 20px; border-radius: 16px; text-align: center; max-width: 500px; margin: 40px auto; }
        .user-conectado-bar { background: #f1f5f9; padding: 8px 16px; border-radius: 30px; display: inline-flex; align-items: center; gap: 8px; font-size: 0.85rem; color: #475569; font-weight: 600; margin-bottom: 25px; }
        .dot-status { width: 8px; height: 8px; background: #10b981; border-radius: 50%; }
        .btn-logout-google { background: #ef4444; color: #ffffff !important; border: none; padding: 8px 16px; border-radius: 30px; font-size: 0.8rem; font-weight: 700; cursor: pointer; margin-left: 10px; }
    </style>
    ';

    ob_start();
    ?>
    <div class="quiniela-container">
        <div id="bloqueo-google" class="quiniela-bloqueo" style="display: none;">
            <h4>🏆 Acceso a la Quiniela 2026</h4>
            <p>Identifica tu cuenta de Google para guardar tus predicciones en tiempo real.</p>
            <div id="g_id_onload"
                data-client_id="137929442794-o8etngqdppjbmk5mjqfe43ju9aikkddk.apps.googleusercontent.com"
                data-context="signin"
                data-ux_mode="popup"
                data-callback="manejarLoginGoogle"
                data-auto_select="true">
            </div>
            <div class="g_id_signin" data-type="standard" data-shape="pill" data-theme="outline" data-size="large"></div>
        </div>

        <div id="contenido-quiniela" style="display: none;">
            <div class="quiniela-user-header">
                <div class="user-conectado-bar">
                    <span class="dot-status"></span> Conectado como: <span id="txt-user-email"></span>
                </div>
                <button type="button" class="btn-logout-google" onclick="cerrarSesionGoogle()">Cerrar sesión</button>
            </div>

            <?php foreach ($partidos_por_grupo as $grupo => $lista_partidos): ?>
                <div class="grupo-seccion">
                    <h3 class="grupo-titulo"><?php echo esc_html($grupo); ?></h3>
                    <div class="partidos-grid">
                        <?php foreach ($lista_partidos as $partido): ?>
                            <div class="partido-card">
                                <form class="form-partido" data-partido-id="<?php echo $partido['id']; ?>">
                                    <div class="equipos-container">
                                        <div class="equipo-block">
                                            <img src="https://flagcdn.com/w80/<?php echo $partido['local_iso']; ?>.png" class="bandera">
                                            <span class="equipo-nombre js-nombre-local"><?php echo $partido['local']; ?></span>
                                            <input type="number" min="0" name="goles_local" class="input-goles" required placeholder="-">
                                        </div>
                                        <div class="vs">VS</div>
                                        <div class="equipo-block">
                                            <img src="https://flagcdn.com/w80/<?php echo $partido['visitante_iso']; ?>.png" class="bandera">
                                            <span class="equipo-nombre js-nombre-visitante"><?php echo $partido['visitante']; ?></span>
                                            <input type="number" min="0" name="goles_visitante" class="input-goles" required placeholder="-">
                                        </div>
                                    </div>
                                    <button type="submit" class="btn-guardar">GUARDAR APUESTA</button>
                                    <div class="mensaje-guardado"></div>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        const wpUserEmail = "<?php echo esc_js($user_email); ?>";
        const sesionCerrada = localStorage.getItem("quiniela_logout") === "true";
        let emailActivo = localStorage.getItem("quiniela_active_email");

        if (!emailActivo && wpUserEmail && !sesionCerrada) {
            emailActivo = wpUserEmail;
            localStorage.setItem("quiniela_active_email", wpUserEmail);
        }

        if (emailActivo && !sesionCerrada) {
            ejecutarLoginVisual(emailActivo);
        } else {
            document.getElementById('contenido-quiniela').style.display = 'none';
            document.getElementById('bloqueo-google').style.display = 'block';
        }
    });

    function manejarLoginGoogle(response) {
        localStorage.removeItem("quiniela_logout");
        const tokens = response.credential.split('.');
        const payload = JSON.parse(atob(tokens[1]));
        if (payload && payload.email) {
            localStorage.setItem("quiniela_active_email", payload.email);
            ejecutarLoginVisual(payload.email);
        }
    }

    function ejecutarLoginVisual(email) {
        window.quinielaUserEmail = email;
        document.getElementById('txt-user-email').innerText = email;
        document.getElementById('bloqueo-google').style.display = 'none';
        document.getElementById('contenido-quiniela').style.display = 'block';
        cargarApuestasGuardadas(email);
    }

    function cargarApuestasGuardadas(email) {
        const formData = new FormData();
        formData.append('action', 'obtener_apuestas_quiniela');
        formData.append('email', email);
        formData.append('nonce', '<?php echo wp_create_nonce("quiniela_nonce"); ?>');

        fetch('<?php echo admin_url('admin-ajax.php'); ?>', { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data) {
                Object.keys(data.data).forEach(partidoId => {
                    const form = document.querySelector(`.form-partido[data-partido-id="${partidoId}"]`);
                    if (form) {
                        form.elements['goles_local'].value = data.data[partidoId].local;
                        form.elements['goles_visitante'].value = data.data[partidoId].visitante;
                    }
                });
            }
        });
    }

    function cerrarSesionGoogle() {
        window.quinielaUserEmail = null;
        localStorage.removeItem("quiniela_active_email");
        localStorage.setItem("quiniela_logout", "true");
        document.querySelectorAll('.form-partido').forEach(form => form.reset());
        document.getElementById('contenido-quiniela').style.display = 'none';
        document.getElementById('bloqueo-google').style.display = 'block';
    }

    document.querySelectorAll('.form-partido').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const formActual = this;
            const btn = formActual.querySelector('.btn-guardar');
            const msgBox = formActual.querySelector('.mensaje-guardado');
            const partidoId = formActual.getAttribute('data-partido-id');
            
            const golesLocal = formActual.elements['goles_local'].value;
            const golesVisitante = formActual.elements['goles_visitante'].value;

            btn.disabled = true;
            btn.innerText = 'GUARDANDO...';

            const formData = new FormData();
            formData.append('action', 'guardar_apuesta_quiniela');
            formData.append('partido_id', partidoId);
            formData.append('goles_local', golesLocal);
            formData.append('goles_visitante', golesVisitante);
            formData.append('email', window.quinielaUserEmail || ''); 
            formData.append('nonce', '<?php echo wp_create_nonce("quiniela_nonce"); ?>');

            fetch('<?php echo admin_url('admin-ajax.php'); ?>', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                btn.disabled = false;
                btn.innerText = 'GUARDAR APUESTA';
                if(data.success) {
                    msgBox.innerText = '⚽ APUESTA GUARDADA';
                    msgBox.classList.add('success');
                    setTimeout(() => msgBox.classList.remove('success'), 3000);
                }
            });
        });
    });
    </script>
    <?php
    return ob_get_clean();
}

// 3. PROCESAR GUARDADO EN BASE DE DATOS
add_action('wp_ajax_guardar_apuesta_quiniela', 'procesar_apuesta_quiniela');
add_action('wp_ajax_nopriv_guardar_apuesta_quiniela', 'procesar_apuesta_quiniela');

function procesar_apuesta_quiniela() {
    check_ajax_referer('quiniela_nonce', 'nonce');

    $partido_id      = intval($_POST['partido_id']);
    $goles_local     = intval($_POST['goles_local']);
    $goles_visitante = intval($_POST['goles_visitante']);
    $email           = sanitize_email($_POST['email']);

    if (empty($email) && is_user_logged_in()) {
        $current_user = wp_get_current_user();
        $email = $current_user->user_email;
    }

    if (!empty($email)) {
        // Guardamos metadatos adicionales como el email plano para poder recuperarlo en el Admin Dashboard
        $meta_key = "quiniela_2026_e_" . md5($email);
        $apuestas_actuales = get_option($meta_key, []);
        
        if (!is_array($apuestas_actuales)) $apuestas_actuales = [];

        // Guardamos el email en el payload interno para listarlo fácilmente en el backend
        $apuestas_actuales['user_email'] = $email;
        $apuestas_actuales[$partido_id] = [
            'local' => $goles_local,
            'visitante' => $goles_visitante,
            'fecha_registro' => current_time('mysql')
        ];

        update_option($meta_key, $apuestas_actuales);
    }
    wp_send_json_success();
}

// 4. AJAX PARA LEER APUESTAS INDIVIDUALEZ
add_action('wp_ajax_obtener_apuestas_quiniela', 'obtener_apuestas_quiniela');
add_action('wp_ajax_nopriv_obtener_apuestas_quiniela', 'obtener_apuestas_quiniela');

function obtener_apuestas_quiniela() {
    check_ajax_referer('quiniela_nonce', 'nonce');
    $email = sanitize_email($_POST['email']);
    if (empty($email)) wp_send_json_error();

    $meta_key = "quiniela_2026_e_" . md5($email);
    $apuestas_guardadas = get_option($meta_key, []);
    wp_send_json_success($apuestas_guardadas);
}


// =========================================================================
// NUEVA FUNCIONALIDAD: MENU DE ADMINISTRADOR Y DASHBOARD DE APUESTAS
// =========================================================================

// 5. REGISTRAR PÁGINA EN EL MENÚ DE WP-ADMIN
add_action('admin_menu', 'registrar_menu_dashboard_quiniela');

function registrar_menu_dashboard_quiniela() {
    add_menu_page(
        'Dashboard Quiniela',           // Título de la página
        '🏆 Quiniela 2026',            // Título del menú
        'manage_options',               // Capacidad requerida (Solo Administradores)
        'quiniela-dashboard',           // Slug único
        'renderizar_dashboard_quiniela',// Función que pinta la vista
        'dashicons-awards',             // Icono del menú
        (float)26.5                     // Posición en el menú
    );
}

// 6. RENDERIZAR LA VISTA INTERNA DEL DASHBOARD (TABLA)
function renderizar_dashboard_quiniela() {
    if (!current_user_can('manage_options')) {
        return;
    }

    global $wpdb;
    $calendario = obtener_calendario_quiniela_2026();

    // Consultamos de forma masiva todas las opciones que pertenezcan a la quiniela
    $resultados = $wpdb->get_results("SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE 'quiniela_2026_e_%'");
    
    ?>
    <div class="wrap" style="margin-top: 20px; font-family: system-ui, sans-serif;">
        <h1 style="font-weight: 800; color: #1e293b; display: inline-flex; align-items: center; gap: 10px;">
            <span>🏆</span> Dashboard Global de Apuestas - Mundial 2026
        </h1>
        <p class="description">Historial completo de pronósticos en tiempo real por usuario registrado.</p>
        
        <hr style="margin: 20px 0; border: none; border-top: 1px solid #cbd5e1;">

        <?php if (empty($resultados)): ?>
            <div class="notice notice-info inline" style="padding: 15px; border-radius: 8px;">
                <p style="font-size: 1rem; margin: 0;"><strong>Aún no hay apuestas registradas.</strong> Los datos aparecerán aquí tan pronto como los usuarios guarden sus primeros pronósticos.</p>
            </div>
        <?php else: ?>
            <div style="background: white; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); overflow-x: auto; margin-top: 15px;">
                <table class="wp-list-table widefat fixed striping posts" style="border: none; min-width: 800px; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                            <th scope="col" style="padding: 15px; font-weight: 700; color: #0f172a; width: 25%;">📧 Correo del Apostador</th>
                            <th scope="col" style="padding: 15px; font-weight: 700; color: #0f172a; width: 55%;">⚽ Pronósticos Realizados (Partido e Historial)</th>
                            <th scope="col" style="padding: 15px; font-weight: 700; color: #0f172a; width: 20%; text-align: center;">📅 Última Modificación</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        foreach ($resultados as $fila) {
                            $datos_apuesta = maybe_unserialize($fila->option_value);
                            
                            if (!is_array($datos_apuesta)) continue;

                            // Recuperar el correo guardado en el payload (o fallback si es antiguo)
                            $email_usuario = isset($datos_apuesta['user_email']) ? esc_html($datos_apuesta['user_email']) : 'Usuario de Google';
                            unset($datos_apuesta['user_email']); // Removemos para procesar solo los partidos

                            $ultima_fecha = '-';
                            ?>
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <!-- Columna Email -->
                                <td style="padding: 15px; vertical-align: top; font-weight: 600; color: #1e293b;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <span style="background: #e0f2fe; color: #0369a1; padding: 4px 8px; border-radius: 6px; font-size: 0.85rem;">👤</span>
                                        <?php echo $email_usuario; ?>
                                    </div>
                                </td>
                                
                                <!-- Columna Apuestas -->
                                <td style="padding: 15px; vertical-align: top;">
                                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 10px;">
                                        <?php 
                                        foreach ($datos_apuesta as $partido_id => $info_goles) {
                                            if (!isset($calendario[$partido_id])) continue;
                                            
                                            $partido = $calendario[$partido_id];
                                            $ultima_fecha = date('d/m/Y H:i', strtotime($info_goles['fecha_registro']));
                                            ?>
                                            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 8px 12px; font-size: 0.85rem; display: flex; justify-content: space-between; align-items: center;">
                                                <div style="color: #475569; font-weight: 500;">
                                                    <small style="display:block; color:#94a3b8; font-size: 0.75rem; text-transform: uppercase;"><?php echo $partido['grupo']; ?></small>
                                                    <?php echo $partido['local']; ?> vs <?php echo $partido['visitante']; ?>
                                                </div>
                                                <div style="background: #0f172a; color: white; font-weight: bold; padding: 4px 8px; border-radius: 6px; font-size: 0.9rem; letter-spacing: 1px;">
                                                    <?php echo $info_goles['local'] . '-' . $info_goles['visitante']; ?>
                                                </div>
                                            </div>
                                            <?php
                                        } 
                                        ?>
                                    </div>
                                </td>

                                <!-- Columna Fecha -->
                                <td style="padding: 15px; vertical-align: middle; text-align: center; color: #64748b; font-weight: 500;">
                                    ⏰ <?php echo $ultima_fecha; ?>
                                </td>
                            </tr>
                            <?php
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <?php
}