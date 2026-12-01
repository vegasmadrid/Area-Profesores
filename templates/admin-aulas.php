<?php
/**
 * Admin View: Aulas
 * Screen under "Área Profesores > Aulas"
 */

if (!defined('ABSPATH')) {
    exit;
}

$ap_etapas = Area_Profesores_Cursos::get_etapas();
?>

<div class="wrap ap-admin-wrap">
    <div class="ap-admin-header">
        <div class="ap-admin-title-area">
            <span class="ap-admin-badge"><?php esc_html_e('Área Profesores', 'area-profesores'); ?></span>
            <h1 class="wp-heading-inline"><?php esc_html_e('Aulas', 'area-profesores'); ?></h1>
            <p class="ap-admin-lead">
                <?php esc_html_e('Cada aula con su tutor/a y su espacio de familias en Google Chat. Cambia lo que necesites y pulsa "Guardar aulas".', 'area-profesores'); ?>
            </p>
        </div>
        <div class="ap-aulas-actions">
            <a class="button button-primary" href="<?php echo esc_url(admin_url('admin.php?page=area-profesores-aulas&view=pasar')); ?>"><?php esc_html_e('Pasar de curso…', 'area-profesores'); ?></a>
        </div>
    </div>

    <?php if ($flash) : ?>
        <div class="notice notice-<?php echo esc_attr($flash['type']); ?> is-dismissible"><p><?php echo esc_html($flash['text']); ?></p></div>
    <?php endif; ?>

    <?php if (is_array($backup) && !empty($backup['fecha'])) : ?>
        <div class="notice notice-info">
            <p>
                <?php printf(
                    esc_html__('Último "Pasar de curso": %s.', 'area-profesores'),
                    esc_html(wp_date(get_option('date_format') . ' H:i', $backup['fecha']))
                ); ?>
                <a class="button button-small" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=ap_deshacer_curso'), 'ap_deshacer_curso')); ?>" onclick="return confirm('<?php echo esc_js(__('¿Devolver cada espacio al curso que tenía antes del último cambio?', 'area-profesores')); ?>');"><?php esc_html_e('Deshacer', 'area-profesores'); ?></a>
            </p>
        </div>
    <?php endif; ?>

    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="ap_save_aulas">
        <?php wp_nonce_field('ap_save_aulas'); ?>

        <div class="ap-card-table-wrap">
            <table class="wp-list-table widefat ap-table ap-chat-table ap-aulas-table">
                <thead>
                    <tr>
                        <th style="width: 140px;"><?php esc_html_e('Aula', 'area-profesores'); ?></th>
                        <th><?php esc_html_e('Tutor/a', 'area-profesores'); ?></th>
                        <th><?php esc_html_e('Espacio de familias', 'area-profesores'); ?></th>
                        <th style="width: 260px;"><?php esc_html_e('Estado', 'area-profesores'); ?></th>
                    </tr>
                </thead>
                <?php foreach ($aulas as $etapa => $filas) : ?>
                    <tbody>
                        <tr class="ap-chat-group-row"><th colspan="4"><?php echo esc_html($ap_etapas[$etapa]); ?></th></tr>
                        <?php foreach ($filas as $key => $a) :
                            $tutor_id = !empty($a['tutores']) ? $a['tutores'][0]->ID : 0;
                            $esp = !empty($a['espacios']) ? $a['espacios'][0] : null;
                        ?>
                            <tr>
                                <td><strong><?php echo esc_html($a['curso']['label']); ?></strong></td>
                                <td>
                                    <select name="tutor[<?php echo esc_attr($key); ?>]" class="widefat">
                                        <option value="0"><?php esc_html_e('— Sin tutor/a —', 'area-profesores'); ?></option>
                                        <?php foreach ($profesores as $p) : ?>
                                            <option value="<?php echo esc_attr($p->ID); ?>" <?php selected($tutor_id, $p->ID); ?>><?php echo esc_html($p->display_name); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (count($a['tutores']) > 1) : ?>
                                        <span class="ap-aula-warn"><?php printf(esc_html__('También tutores: %s', 'area-profesores'), esc_html(implode(', ', wp_list_pluck(array_slice($a['tutores'], 1), 'display_name')))); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <select name="espacio[<?php echo esc_attr($key); ?>]" class="widefat">
                                        <option value=""><?php esc_html_e('— Sin espacio —', 'area-profesores'); ?></option>
                                        <?php foreach ($espacios_promocion as $e) : ?>
                                            <option value="<?php echo esc_attr($e['id']); ?>" <?php selected($esp ? $esp['id'] : '', $e['id']); ?>>
                                                <?php echo esc_html($e['subtitulo'] !== '' && $e['curso'] !== '' ? $e['subtitulo'] . ' · ' . __('ahora', 'area-profesores') . ' ' . $e['titulo'] : $e['titulo'] . ($e['curso'] === '' ? ' · ' . __('sin curso', 'area-profesores') : '')); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (count($a['espacios']) > 1) : ?>
                                        <span class="ap-aula-warn"><?php esc_html_e('Hay más de un espacio con este curso; al guardar solo quedará el elegido.', 'area-profesores'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($esp) : ?>
                                        <?php if ($esp['conectado']) : ?>
                                            <span class="ap-status-pill ap-status-success"><?php esc_html_e('Webhook', 'area-profesores'); ?></span>
                                        <?php else : ?>
                                            <span class="ap-status-pill ap-status-warning"><?php esc_html_e('Sin webhook', 'area-profesores'); ?></span>
                                        <?php endif; ?>
                                        <?php if ($esp['chat_url']) : ?>
                                            <a href="<?php echo esc_url($esp['chat_url']); ?>" target="_blank" rel="noopener"><?php esc_html_e('Abrir', 'area-profesores'); ?></a>
                                        <?php endif; ?>
                                        <?php if ($esp['nombre_chat'] !== '') : ?>
                                            <br><span class="ap-chat-sub" style="margin-left:0;">💬 <?php echo esc_html($esp['nombre_chat']); ?></span>
                                        <?php endif; ?>
                                    <?php else : ?>
                                        <span class="ap-status-pill ap-status-danger"><?php esc_html_e('Sin espacio', 'area-profesores'); ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php endforeach; ?>
            </table>
        </div>

        <div class="ap-admin-footer">
            <button type="submit" class="button button-primary button-large"><?php esc_html_e('Guardar aulas', 'area-profesores'); ?></button>
            <span class="description" style="margin-left: 12px;">
                <?php esc_html_e('Si quitas a un tutor/a de su aula y no lo pones en otra, queda como especialista.', 'area-profesores'); ?>
            </span>
        </div>
    </form>

    <script>
    // A teacher / space chosen in one row is cleared from any other row.
    (function () {
        ['tutor', 'espacio'].forEach(function (name) {
            var selects = document.querySelectorAll('select[name^="' + name + '["]');
            selects.forEach(function (sel) {
                sel.addEventListener('change', function () {
                    if (!sel.value || sel.value === '0') { return; }
                    selects.forEach(function (other) {
                        if (other !== sel && other.value === sel.value) {
                            other.value = name === 'tutor' ? '0' : '';
                            other.closest('tr').classList.add('ap-aula-changed');
                        }
                    });
                    sel.closest('tr').classList.add('ap-aula-changed');
                });
            });
        });
    })();
    </script>

    <?php if (!empty($sin_curso)) : ?>
        <div class="ap-settings-card ap-chat-help">
            <h2 class="ap-settings-section-title"><span class="dashicons dashicons-warning"></span> <?php esc_html_e('Espacios sin curso asignado', 'area-profesores'); ?></h2>
            <p><?php echo esc_html(implode(', ', wp_list_pluck($sin_curso, 'titulo'))); ?></p>
            <p class="description"><?php esc_html_e('No aparecen al publicar comunicados ni en los listados de espacios. Asígnales un aula arriba o, si ya han terminado en el colegio, márcalos como "Promoción anterior" en Espacios de Chat.', 'area-profesores'); ?></p>
        </div>
    <?php endif; ?>

    <div class="ap-aulas-cards">
        <!-- Google Chat API -->
        <div class="ap-settings-card ap-chat-help" id="ap-google">
            <h2 class="ap-settings-section-title"><span class="dashicons dashicons-admin-network"></span> <?php esc_html_e('Conexión con Google Chat (opcional)', 'area-profesores'); ?></h2>
            <p><?php esc_html_e('Los webhooks solo publican mensajes. Para leer y cambiar el nombre de los espacios desde aquí hace falta conectar con la API de Google Chat una sola vez.', 'area-profesores'); ?></p>

            <?php if ($google_connected) : ?>
                <p><span class="ap-status-pill ap-status-success"><?php esc_html_e('Conectado', 'area-profesores'); ?></span>
                    <?php echo esc_html($google['email']); ?>
                    <?php echo $google['admin_access'] ? esc_html__('(acceso de administrador)', 'area-profesores') : ''; ?>
                </p>
                <p>
                    <a class="button" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=ap_leer_nombres'), 'ap_leer_nombres')); ?>"><?php esc_html_e('Leer nombres desde Google Chat', 'area-profesores'); ?></a>
                    <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=area-profesores-aulas&view=renombrar')); ?>"><?php esc_html_e('Renombrar espacios en Google Chat…', 'area-profesores'); ?></a>
                </p>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" autocomplete="off">
                <input type="hidden" name="action" value="ap_google_save">
                <?php wp_nonce_field('ap_google_save'); ?>
                <p>
                    <label><strong><?php esc_html_e('Plantilla del nombre del espacio', 'area-profesores'); ?></strong></label><br>
                    <input type="text" name="plantilla" class="widefat" value="<?php echo esc_attr($google['plantilla']); ?>">
                    <span class="description"><?php echo wp_kses(__('Ejemplo: <code>{curso} (PROMOCIÓN {promocion})</code> → "3º EP A (PROMOCIÓN 2036 A)". También: <code>{año}</code>, <code>{grupo}</code>, <code>{etapa}</code>.', 'area-profesores'), array('code' => array())); ?></span>
                </p>
                <details <?php echo Area_Profesores_Google::is_configured() ? '' : 'open'; ?>>
                    <summary><strong><?php esc_html_e('Credenciales de Google Cloud', 'area-profesores'); ?></strong></summary>
                    <ol class="ap-google-steps">
                        <li><?php echo wp_kses(__('En <a href="https://console.cloud.google.com/" target="_blank" rel="noopener">Google Cloud Console</a>, con la cuenta del colegio, crea un proyecto.', 'area-profesores'), array('a' => array('href' => array(), 'target' => array(), 'rel' => array()))); ?></li>
                        <li><?php esc_html_e('Activa la "Google Chat API" y, en su pestaña "Configuración", rellena el nombre de la app (es obligatorio aunque no se use como bot).', 'area-profesores'); ?></li>
                        <li><?php esc_html_e('En "Pantalla de consentimiento de OAuth" elige tipo "Interno".', 'area-profesores'); ?></li>
                        <li><?php esc_html_e('En "Credenciales" crea un "ID de cliente de OAuth" de tipo "Aplicación web" con este URI de redirección autorizado:', 'area-profesores'); ?><br><code><?php echo esc_html(Area_Profesores_Google::get_redirect_uri()); ?></code></li>
                        <li><?php esc_html_e('Copia aquí el ID de cliente y el secreto, guarda y pulsa "Conectar con Google" con una cuenta de administrador de Google Workspace.', 'area-profesores'); ?></li>
                    </ol>
                    <p>
                        <label><strong><?php esc_html_e('ID de cliente', 'area-profesores'); ?></strong></label><br>
                        <input type="text" name="client_id" class="widefat" value="<?php echo esc_attr($google['client_id']); ?>">
                    </p>
                    <p>
                        <label><strong><?php esc_html_e('Secreto de cliente', 'area-profesores'); ?></strong></label><br>
                        <input type="password" name="client_secret" class="widefat" value="" placeholder="<?php echo $google['client_secret'] !== '' ? esc_attr__('(guardado; déjalo vacío para mantenerlo)', 'area-profesores') : ''; ?>">
                    </p>
                    <p>
                        <label><input type="checkbox" name="admin_access" value="1" <?php checked($google['admin_access']); ?>> <?php esc_html_e('Usar acceso de administrador (permite cambiar cualquier espacio del colegio sin ser miembro)', 'area-profesores'); ?></label>
                    </p>
                </details>
                <p><button type="submit" class="button"><?php esc_html_e('Guardar', 'area-profesores'); ?></button></p>
            </form>

            <?php if (Area_Profesores_Google::is_configured()) : ?>
                <p>
                    <?php if ($google_connected) : ?>
                        <a class="button button-link-delete" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=ap_google_disconnect'), 'ap_google_disconnect')); ?>"><?php esc_html_e('Desconectar', 'area-profesores'); ?></a>
                    <?php else : ?>
                        <a class="button button-primary" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=ap_google_connect'), 'ap_google_connect')); ?>"><?php esc_html_e('Conectar con Google', 'area-profesores'); ?></a>
                    <?php endif; ?>
                </p>
            <?php endif; ?>
            <?php if ($google_connected && !Area_Profesores_Google::puede_anadir_miembros()) : ?>
                <div class="notice notice-warning inline"><p><?php esc_html_e('Para que la web pueda meter la cuenta del colegio en los espacios, desconecta y vuelve a pulsar "Conectar con Google" con tu cuenta de administrador: se pedirá el permiso nuevo para gestionar los miembros de los espacios.', 'area-profesores'); ?></p></div>
            <?php endif; ?>
        </div>

        <!-- Cuentas de las familias (Admin SDK) -->
        <?php $ap_gf = Area_Profesores_Google::familias(); $ap_gf_ok = Area_Profesores_Google::familias_conectada(); ?>
        <div class="ap-settings-card ap-chat-help" id="ap-google-familias">
            <h2 class="ap-settings-section-title"><span class="dashicons dashicons-groups"></span> <?php esc_html_e('Cuentas de las familias nuevas (Google Admin)', 'area-profesores'); ?></h2>
            <p><?php esc_html_e('Para que Secretaría cree con un clic la cuenta del colegio de cada familia nueva (pestaña «Nuevas familias»), conecta una vez la cuenta que tiene el rol «Alta de familias» en Google Admin. Nadie más necesita su contraseña.', 'area-profesores'); ?></p>
            <ol class="ap-google-steps">
                <li><?php esc_html_e('En Google Admin, la cuenta (p. ej. areaprofesores@) tiene un rol con: Usuarios › Leer, Crear, Cambiar contraseña y Forzar el cambio de contraseña, y Unidades organizativas › Leer, asignado solo a la unidad de las familias.', 'area-profesores'); ?></li>
                <li><?php esc_html_e('Para meter las cuentas nuevas en el grupo de familias, esa cuenta tiene también un rol con Grupos › Leer y Actualizar (o es administradora del propio grupo).', 'area-profesores'); ?></li>
                <li><?php esc_html_e('En Google Cloud, en el mismo proyecto que la conexión de Google Chat, está habilitada la «Admin SDK API» y la pantalla de consentimiento es de tipo «Interno».', 'area-profesores'); ?></li>
            </ol>
            <?php if ($ap_gf_ok) : ?>
                <p><span class="ap-status-pill ap-status-success"><?php esc_html_e('Conectada', 'area-profesores'); ?></span> <strong><?php echo esc_html($ap_gf['email']); ?></strong> · <?php printf(esc_html__('desde el %s', 'area-profesores'), esc_html(date_i18n('j/m/Y', strtotime($ap_gf['conectado'])))); ?></p>
            <?php elseif (!Area_Profesores_Google::is_configured()) : ?>
                <div class="notice notice-warning inline"><p><?php esc_html_e('Primero configura las credenciales de Google Cloud en la conexión con Google Chat (arriba).', 'area-profesores'); ?></p></div>
            <?php endif; ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('ap_google_familias_guardar'); ?>
                <input type="hidden" name="action" value="ap_google_familias_guardar">
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="ap-gf-ou"><?php esc_html_e('Unidad organizativa', 'area-profesores'); ?></label></th>
                        <td><input type="text" id="ap-gf-ou" name="ou" class="regular-text code" value="<?php echo esc_attr($ap_gf['ou']); ?>">
                            <p class="description"><?php esc_html_e('Donde se crean las cuentas, tal cual sale en Google Admin (mayúsculas incluidas). Ej.: /MADRID/Familias', 'area-profesores'); ?></p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ap-gf-grupo"><?php esc_html_e('Grupo de familias', 'area-profesores'); ?></label></th>
                        <td><input type="email" id="ap-gf-grupo" name="grupo" class="regular-text code" value="<?php echo esc_attr($ap_gf['grupo']); ?>">
                            <p class="description"><?php esc_html_e('Cada cuenta nueva se añade a este grupo de Google. Vacío = no se añade a ninguno.', 'area-profesores'); ?></p>
                            <?php if ($ap_gf_ok && $ap_gf['grupo'] !== '' && !Area_Profesores_Google::puede_grupo()) : ?>
                                <div class="notice notice-warning inline"><p><?php esc_html_e('Falta el permiso para el grupo: pulsa «Volver a conectar» (abajo) con la misma cuenta y acepta el permiso nuevo.', 'area-profesores'); ?></p></div>
                            <?php endif; ?></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Al aprobar una solicitud', 'area-profesores'); ?></th>
                        <td><label><input type="checkbox" name="auto" value="1" <?php checked($ap_gf['auto']); ?>> <?php esc_html_e('Crear la cuenta automáticamente (si no hay dudas con los hermanos ni con la cuenta)', 'area-profesores'); ?></label></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ap-gf-url"><?php esc_html_e('Dirección del Área Familias', 'area-profesores'); ?></label></th>
                        <td><input type="url" id="ap-gf-url" name="familias_url" class="regular-text" value="<?php echo esc_attr($ap_gf['familias_url']); ?>" placeholder="<?php echo esc_attr(Area_Profesores_Matriculas::url_familias()); ?>">
                            <p class="description"><?php esc_html_e('Sale con un código QR en la hoja de credenciales. Si la dejas vacía se usa la que envía el Área Familias.', 'area-profesores'); ?></p></td>
                    </tr>
                </table>
                <?php submit_button(__('Guardar', 'area-profesores'), 'secondary', 'submit', false); ?>
            </form>
            <?php if (Area_Profesores_Google::is_configured()) : ?>
                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px;">
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <?php wp_nonce_field('ap_google_familias'); ?>
                        <input type="hidden" name="action" value="ap_google_familias">
                        <input type="hidden" name="email" value="<?php echo esc_attr($ap_gf['email'] !== '' ? $ap_gf['email'] : 'areaprofesores@' . Area_Profesores_Matriculas::dominio()); ?>">
                        <button type="submit" class="button button-primary"><?php echo $ap_gf_ok ? esc_html__('Volver a conectar', 'area-profesores') : esc_html__('Conectar la cuenta que crea las familias', 'area-profesores'); ?></button>
                    </form>
                    <?php if ($ap_gf_ok) : ?>
                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="return confirm('<?php echo esc_js(__('¿Quitar la conexión? Secretaría no podrá crear cuentas hasta que se vuelva a conectar.', 'area-profesores')); ?>');">
                            <?php wp_nonce_field('ap_google_familias_quitar'); ?>
                            <input type="hidden" name="action" value="ap_google_familias_quitar">
                            <button type="submit" class="button"><?php esc_html_e('Quitar la conexión', 'area-profesores'); ?></button>
                        </form>
                    <?php endif; ?>
                </div>
                <?php if (!Area_Profesores_Google::puede_anadir_miembros()) : ?>
                    <p class="description"><?php esc_html_e('Para que las familias entren solas en el espacio de Google Chat de su clase cuando empiecen, hace falta la conexión de administrador de Google Chat con permiso para gestionar miembros (arriba).', 'area-profesores'); ?></p>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- Cuentas para publicar los comunicados (API de Google Chat) -->
        <div class="ap-settings-card ap-chat-help" id="ap-cuentas-publicar">
            <h2 class="ap-settings-section-title"><span class="dashicons dashicons-megaphone"></span> <?php esc_html_e('Cuentas para publicar los comunicados', 'area-profesores'); ?></h2>
            <p><?php esc_html_e('Con una cuenta conectada, los comunicados se publican con la API de Google Chat: aparecen enviados por esa cuenta y la imagen o el PDF se adjuntan y se guardan en Google (no en esta web), como cuando se publica a mano.', 'area-profesores'); ?></p>
            <ul class="ap-google-steps">
                <li><strong><?php esc_html_e('Compartida', 'area-profesores'); ?></strong> <?php esc_html_e('(por ejemplo colegio@): la pueden usar Dirección y Comunicación para publicar sin conocer su contraseña.', 'area-profesores'); ?></li>
                <li><strong><?php esc_html_e('Solo para mí', 'area-profesores'); ?></strong> <?php esc_html_e(': solo la ve y la usa quien la conecta.', 'area-profesores'); ?></li>
            </ul>
            <?php $ap_cuentas = Area_Profesores_Google::cuentas(); $ap_ce = Area_Profesores_Google::cuenta_espacios(); ?>
            <?php if ($ap_cuentas) : ?>
                <table class="widefat striped">
                    <tbody>
                        <?php foreach ($ap_cuentas as $ap_c) : $ap_u = $ap_c['propietario'] ? get_userdata($ap_c['propietario']) : null; ?>
                            <tr>
                                <td><strong><?php echo esc_html($ap_c['email']); ?></strong><br>
                                    <span class="description"><?php echo !empty($ap_c['compartida']) ? esc_html__('Compartida: Dirección y Comunicación', 'area-profesores') : esc_html(sprintf(__('Solo para %s', 'area-profesores'), $ap_u ? $ap_u->display_name : '?')); ?>
                                        <?php if ($ap_c['email'] === $ap_ce) : ?> · <?php esc_html_e('se añade a todos los espacios', 'area-profesores'); ?><?php endif; ?></span></td>
                                <td style="text-align:right;">
                                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="return confirm('<?php echo esc_js(__('¿Quitar esta cuenta? No se podrá publicar con ella hasta volver a conectarla.', 'area-profesores')); ?>');">
                                        <input type="hidden" name="action" value="ap_google_cuenta_quitar">
                                        <input type="hidden" name="email" value="<?php echo esc_attr($ap_c['email']); ?>">
                                        <?php wp_nonce_field('ap_google_cuenta_quitar'); ?>
                                        <button type="submit" class="button button-link-delete"><?php esc_html_e('Quitar', 'area-profesores'); ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?>
                <p class="description"><?php esc_html_e('Todavía no hay ninguna cuenta: los comunicados se publican con los webhooks de cada espacio.', 'area-profesores'); ?></p>
            <?php endif; ?>

            <?php if (Area_Profesores_Google::is_configured()) : ?>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="ap-cuenta-nueva">
                    <input type="hidden" name="action" value="ap_google_cuenta">
                    <?php wp_nonce_field('ap_google_cuenta'); ?>
                    <p><label><strong><?php esc_html_e('Conectar una cuenta', 'area-profesores'); ?></strong><br>
                        <input type="email" name="email" class="regular-text" placeholder="colegio@casadelavirgen.es"></label></p>
                    <p><label><input type="radio" name="compartida" value="1" checked> <?php esc_html_e('Compartida (Dirección y Comunicación)', 'area-profesores'); ?></label>
                        <label style="margin-left:12px;"><input type="radio" name="compartida" value=""> <?php esc_html_e('Solo para mí', 'area-profesores'); ?></label></p>
                    <p><button type="submit" class="button button-primary"><?php esc_html_e('Conectar con Google', 'area-profesores'); ?></button>
                        <span class="description"><?php esc_html_e('Google pedirá iniciar sesión con esa cuenta y aceptar el permiso para enviar mensajes.', 'area-profesores'); ?></span></p>
                </form>
            <?php endif; ?>

            <?php if ($ap_ce !== '') : ?>
                <hr>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="ap_google_miembros">
                    <?php wp_nonce_field('ap_google_miembros'); ?>
                    <p><strong><?php esc_html_e('Meter la cuenta en los espacios', 'area-profesores'); ?></strong><br>
                        <?php printf(esc_html__('La cuenta compartida %s tiene que ser miembro de los espacios para publicar. Se añade sola al dar de alta un espacio nuevo y al publicar en uno en el que no esté; con este botón se añade ahora a todos.', 'area-profesores'), '<strong>' . esc_html($ap_ce) . '</strong>'); ?></p>
                    <p><button type="submit" class="button" <?php disabled(!Area_Profesores_Google::puede_anadir_miembros()); ?>><?php esc_html_e('Añadir a todos los espacios', 'area-profesores'); ?></button>
                        <?php if (!Area_Profesores_Google::puede_anadir_miembros()) : ?><span class="description"><?php esc_html_e('(antes vuelve a conectar la cuenta de administrador, arriba)', 'area-profesores'); ?></span><?php endif; ?></p>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
