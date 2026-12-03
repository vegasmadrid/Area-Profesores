<?php
/**
 * Admin View: Área Profesores › Protección de datos.
 * Import of the 2026/27 data-protection form, settings and the reminder to families.
 *
 * Variables: $flash, $ajustes, $preview (analizar_hoja() or false), $importado, $cola, $n_registros
 */

if (!defined('ABSPATH')) {
    exit;
}

$P = 'Area_Profesores_Proteccion';
$ap_url_pestana = $P::url_pestana();
?>
<div class="wrap ap-admin-wrap">
    <div class="ap-admin-header">
        <div class="ap-admin-title-area">
            <span class="ap-admin-badge"><?php esc_html_e('Alumnos y familias', 'area-profesores'); ?></span>
            <h1 class="wp-heading-inline"><?php esc_html_e('Protección de datos', 'area-profesores'); ?></h1>
            <p class="ap-admin-lead"><?php esc_html_e('Autorización del uso de la imagen y de la cesión de datos al AMPA. Lo que cuenta es lo que la familia marca en la matrícula y queda vigente hasta que la familia lo cambie desde el Área Familias (ya no se pasa la hoja cada curso). El día a día (consultar, confirmar retiradas, cambiar a mano, fotos internas) está en la pestaña «Protección de datos» del Área de Profesores.', 'area-profesores'); ?></p>
            <p><a class="button button-primary" href="<?php echo esc_url($ap_url_pestana); ?>"><?php esc_html_e('Abrir la pestaña Protección de datos', 'area-profesores'); ?></a>
               <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=area-profesores-correos')); ?>"><?php esc_html_e('Avisos por correo', 'area-profesores'); ?></a></p>
        </div>
    </div>

    <?php if ($flash) : ?>
        <div class="notice notice-<?php echo esc_attr($flash['type'] === 'error' ? 'error' : ($flash['type'] === 'info' ? 'info' : 'success')); ?> is-dismissible"><p><?php echo esc_html($flash['text']); ?></p></div>
    <?php endif; ?>

    <!-- 1. Importación -->
    <div class="ap-settings-section">
        <h2 class="ap-settings-section-title"><span class="dashicons dashicons-upload"></span> <?php esc_html_e('1. Importar la hoja de cesión de datos 2026/27 (una sola vez)', 'area-profesores'); ?></h2>
        <p><?php esc_html_e('Sube el Excel de respuestas del formulario de principio de curso. Solo se anotaron los alumnos con algún «No consiento»: los que no aparecen quedan como que lo consienten todo. Hay una sola autorización de imagen: si en cualquiera de las columnas de imagen (web y redes, orlas, anuarios, actos) pone «No consiento», queda como NO autorizado. Si un alumno aparece dos veces, vale la respuesta más reciente.', 'area-profesores'); ?></p>
        <?php if ($importado) : ?>
            <p><strong><?php printf(esc_html__('Ya se importó el %s.', 'area-profesores'), esc_html($P::fecha_txt($importado))); ?></strong> <?php esc_html_e('Si vuelves a importar, se añaden líneas nuevas al historial de los alumnos de la hoja; los demás no cambian.', 'area-profesores'); ?></p>
        <?php endif; ?>
        <p><?php printf(esc_html__('Alumnos con algún registro: %d.', 'area-profesores'), (int) $n_registros); ?></p>

        <?php if (!$preview) : ?>
            <form method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="ap_prot_importar_subir">
                <?php wp_nonce_field('ap_prot_importar'); ?>
                <input type="file" name="hoja" accept=".xlsx,.xls,.csv" required>
                <button type="submit" class="button button-primary"><?php esc_html_e('Ver vista previa', 'area-profesores'); ?></button>
            </form>
        <?php else :
            $ap_filas = $preview['filas'];
            $ap_sin = array_filter($ap_filas, function ($f) { return !$f['alumno_id']; });
            $ap_dup = array_filter($ap_filas, function ($f) { return $f['alumno_id'] && !$f['usada']; });
            $ap_alumnos = Area_Profesores_Alumnos::ordenar_por_curso(array_merge(Area_Profesores_Alumnos::buscar_alumnos(array('estado' => 'alta')), Area_Profesores_Alumnos::buscar_alumnos(array('estado' => 'pendiente'))));
            ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="ap_prot_importar_aplicar">
                <?php wp_nonce_field('ap_prot_importar'); ?>
                <p>
                    <?php printf(esc_html__('%1$d filas en la hoja · %2$d no encontradas · %3$d repetidas (se ignora la más antigua) · %4$d alumnos del colegio que no aparecen (consienten).', 'area-profesores'), count($ap_filas), count($ap_sin), count($ap_dup), (int) $preview['resto']); ?>
                </p>
                <?php if ($ap_sin) : ?>
                    <div class="notice notice-warning inline"><p><?php esc_html_e('Estas filas no coinciden con ningún alumno (o con varios). Elige el alumno o déjalas sin asignar (no se importan).', 'area-profesores'); ?></p></div>
                <?php endif; ?>
                <table class="wp-list-table widefat striped ap-table">
                    <thead><tr>
                        <th><?php esc_html_e('Fila', 'area-profesores'); ?></th>
                        <th><?php esc_html_e('Fecha', 'area-profesores'); ?></th>
                        <th><?php esc_html_e('En la hoja', 'area-profesores'); ?></th>
                        <th><?php esc_html_e('Alumno del colegio', 'area-profesores'); ?></th>
                        <th><?php esc_html_e('Imagen', 'area-profesores'); ?></th>
                        <th><?php esc_html_e('AMPA', 'area-profesores'); ?></th>
                        <th><?php esc_html_e('Respuestas', 'area-profesores'); ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($ap_filas as $f) : ?>
                        <tr<?php echo !$f['alumno_id'] ? ' style="background:#fff7e6"' : (!$f['usada'] ? ' style="opacity:.55"' : ''); ?>>
                            <td><?php echo (int) $f['fila']; ?></td>
                            <td><?php echo esc_html($f['fecha'] ? date_i18n('j/n/Y H:i', strtotime($f['fecha'])) : ''); ?></td>
                            <td><?php echo esc_html($f['nombre']); ?><br><small><?php echo esc_html($f['curso_txt']); ?></small></td>
                            <td>
                                <?php if ($f['alumno_id']) : ?>
                                    <?php echo esc_html($f['alumno']); ?>
                                    <?php if (!$f['curso_ok']) : ?><br><small style="color:#b45309"><?php esc_html_e('Otro curso en la web: compruébalo', 'area-profesores'); ?></small><?php endif; ?>
                                    <?php if (!$f['usada']) : ?><br><small><?php esc_html_e('Repetido: vale la respuesta más reciente', 'area-profesores'); ?></small><?php endif; ?>
                                <?php else : ?>
                                    <select name="asignar[<?php echo (int) $f['fila']; ?>]">
                                        <option value=""><?php echo $f['varios'] ? esc_html__('— Varios alumnos con ese nombre: elige —', 'area-profesores') : esc_html__('— No encontrado: elige o déjalo —', 'area-profesores'); ?></option>
                                        <?php foreach ($ap_alumnos as $a) : $c = Area_Profesores_Cursos::get_curso($a['curso']); ?>
                                            <option value="<?php echo (int) $a['id']; ?>"><?php echo esc_html(($c ? $c['label'] . ' · ' : '') . $a['nombre']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $f['imagen'] === 'si' ? '✅' : '⛔'; ?></td>
                            <td><?php echo $f['ampa'] === 'si' ? '✅' : '⛔'; ?></td>
                            <td><small><?php echo esc_html($f['detalle']); ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <p>
                    <button type="submit" class="button button-primary" onclick="return confirm('<?php echo esc_js(__('¿Aplicar la importación? Queda en el historial de cada alumno.', 'area-profesores')); ?>');"><?php esc_html_e('Aplicar', 'area-profesores'); ?></button>
                    <button type="submit" name="cancelar" value="1" class="button"><?php esc_html_e('Cancelar', 'area-profesores'); ?></button>
                </p>
            </form>
        <?php endif; ?>
    </div>

    <!-- 2. Ajustes -->
    <div class="ap-settings-section">
        <h2 class="ap-settings-section-title"><span class="dashicons dashicons-admin-settings"></span> <?php esc_html_e('2. Ajustes', 'area-profesores'); ?></h2>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="ap_prot_ajustes">
            <?php wp_nonce_field('ap_prot_ajustes'); ?>
            <table class="form-table">
                <tr>
                    <th><label for="ap-plazo"><?php esc_html_e('Plazo para confirmar una retirada', 'area-profesores'); ?></label></th>
                    <td><input type="number" id="ap-plazo" name="plazo_dias" min="0" max="30" value="<?php echo (int) $ajustes['plazo_dias']; ?>" class="small-text"> <?php esc_html_e('días laborables', 'area-profesores'); ?>
                        <p class="description"><?php esc_html_e('Cuando una familia pide retirar una autorización, queda «En revisión» y Secretaría la confirma en la pestaña. Pasado este plazo, Secretaría recibe un recordatorio cada día. Nunca se confirma sola.', 'area-profesores'); ?></p></td>
                </tr>
                <tr>
                    <th><label for="ap-texto-fam"><?php esc_html_e('Texto para las familias', 'area-profesores'); ?></label></th>
                    <td><textarea id="ap-texto-fam" name="texto_familias" rows="3" class="large-text"><?php echo esc_textarea($ajustes['texto_familias']); ?></textarea>
                        <p class="description"><?php esc_html_e('Opcional: sale en la opción «Autorizaciones» del Área Familias, debajo de la explicación.', 'area-profesores'); ?></p></td>
                </tr>
            </table>
            <p><button type="submit" class="button button-primary"><?php esc_html_e('Guardar', 'area-profesores'); ?></button></p>
        </form>
    </div>

    <!-- 3. Recordatorio a las familias -->
    <div class="ap-settings-section">
        <h2 class="ap-settings-section-title"><span class="dashicons dashicons-email"></span> <?php esc_html_e('3. Recordatorio a las familias (opcional)', 'area-profesores'); ?></h2>
        <p><?php esc_html_e('Envía a cada familia un correo con lo que tenemos registrado de cada hijo y el enlace para cambiarlo. No tienen que volver a firmar nada. Por ejemplo, una vez al año en septiembre. Se envía de 40 en 40 familias cada minuto.', 'area-profesores'); ?></p>
        <?php if (is_array($cola) && $cola) : ?>
            <p><strong><?php printf(esc_html__('Enviando… quedan %d familias.', 'area-profesores'), count($cola)); ?></strong></p>
        <?php else : ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="ap_prot_recordatorio_familias">
                <?php wp_nonce_field('ap_prot_recordatorio_familias'); ?>
                <button type="submit" class="button" onclick="return confirm('<?php echo esc_js(__('¿Enviar ahora el recordatorio a todas las familias?', 'area-profesores')); ?>');"><?php esc_html_e('Enviar el recordatorio a todas las familias', 'area-profesores'); ?></button>
                <a href="<?php echo esc_url(admin_url('admin.php?page=area-profesores-correos')); ?>"><?php esc_html_e('Ver o cambiar el texto (Avisos › Protección de datos)', 'area-profesores'); ?></a>
            </form>
        <?php endif; ?>
    </div>
</div>
