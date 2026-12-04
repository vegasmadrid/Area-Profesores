<?php
/**
 * Teacher Portal: "Protección de datos" tab.
 * Which pupils cannot appear in photos or videos: the teacher's classes first and
 * every course of the school, with an internal photo to recognise them. Secretaría
 * confirms here the revocations requested by the families.
 *
 * Variables: $proteccion (Area_Profesores_Proteccion::datos_portal())
 */

if (!defined('ABSPATH')) {
    exit;
}

$P = 'Area_Profesores_Proteccion';
$ap_pr = $proteccion;
$ap_tipos = $P::tipos();
$ap_origenes = $P::origenes();
$ap_hoy = current_time('Y-m-d');
$ap_pr_flash = get_transient('ap_prot_flash_' . get_current_user_id());
if ($ap_pr_flash) {
    delete_transient('ap_prot_flash_' . get_current_user_id());
}
$ap_badge = function ($estado) use ($P) {
    return '<span class="ap-pr-badge is-' . esc_attr($estado) . '" title="' . esc_attr($P::estado_ayuda($estado)) . '">' . esc_html($P::estado_icono($estado) . ' ' . $P::estado_label($estado)) . '</span>';
};
$ap_ini = function ($n) {
    if (strpos($n, ',') !== false) { // "Apellidos, Nombre"
        $x = explode(',', $n, 2);
        $n = trim($x[1]) . ' ' . trim($x[0]);
    }
    $p = preg_split('/\s+/', trim($n));
    return mb_strtoupper(mb_substr($p[0], 0, 1) . (isset($p[1]) ? mb_substr($p[1], 0, 1) : ''));
};
$ap_foto = function ($a, $grande = false) use ($ap_ini) {
    $cls = 'ap-pr-av' . ($grande ? ' is-big' : '');
    if (!empty($a['foto_url'])) {
        return '<a class="' . $cls . ' has-foto" href="' . esc_url($a['foto_url']) . '" target="_blank" rel="noopener" title="' . esc_attr__('Ver la foto', 'area-profesores') . '"><img src="' . esc_url($a['foto_url']) . '" alt="' . esc_attr($a['nombre']) . '" loading="lazy"></a>';
    }
    return '<span class="' . $cls . '" aria-hidden="true">' . esc_html($ap_ini($a['nombre'])) . '</span>';
};
$ap_form_foto = function ($a) use ($P, $ap_pr) {
    if (!$P::puede_foto($ap_pr['user_id'], $a)) {
        return '';
    }
    ob_start(); ?>
    <form class="ap-pr-foto-form no-print" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="ap_prot_foto">
        <input type="hidden" name="alumno_id" value="<?php echo (int) $a['id']; ?>">
        <?php wp_nonce_field('ap_prot_foto'); ?>
        <label class="ap-btn ap-btn-sm ap-btn-outline ap-pr-foto-btn">📷 <?php echo !empty($a['foto_url']) ? esc_html__('Cambiar foto', 'area-profesores') : esc_html__('Añadir foto', 'area-profesores'); ?>
            <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" capture="environment" hidden>
        </label>
        <?php if (!empty($a['foto_url'])) : ?>
            <button type="submit" class="ap-btn ap-btn-sm ap-btn-link ap-pr-foto-borrar" name="action" value="ap_prot_foto_borrar" data-confirm="<?php esc_attr_e('¿Borrar la foto?', 'area-profesores'); ?>"><?php esc_html_e('Borrar', 'area-profesores'); ?></button>
        <?php endif; ?>
    </form>
    <?php
    return ob_get_clean();
};
$ap_datos_dialogo = function ($a) use ($P, $ap_origenes, $ap_tipos) {
    $h = array();
    foreach (isset($a['hist']) ? $a['hist'] : array() as $x) {
        $h[] = array(
            'f' => $P::fecha_txt($x['fecha']),
            't' => isset($ap_tipos[$x['tipo']]) ? $ap_tipos[$x['tipo']]['corto'] : $x['tipo'],
            'v' => $x['valor'] === 'si' ? __('Autoriza', 'area-profesores') : __('No autoriza', 'area-profesores'),
            'o' => isset($ap_origenes[$x['origen']]) ? $ap_origenes[$x['origen']] : $x['origen'],
            'q' => $x['quien'],
            'd' => $x['detalle'],
        );
    }
    return array('id' => (int) $a['id'], 'nombre' => $a['nombre'], 'prot' => $a['prot'], 'hist' => $h);
};
?>
<div class="ap-records-card ap-pr">
    <div class="ap-enlaces-header">
        <div>
            <h2 class="ap-records-title"><?php esc_html_e('Protección de datos', 'area-profesores'); ?></h2>
            <p class="ap-records-subtitle"><?php esc_html_e('Alumnos que no se pueden sacar en fotos ni vídeos: ni en los espacios de aula ni en la web o las redes sociales. Lo que cuenta es lo que la familia autorizó en la matrícula; la familia puede cambiarlo desde el Área Familias.', 'area-profesores'); ?></p>
        </div>
        <div class="ap-ma-tools no-print">
            <input type="search" id="ap-pr-buscar" placeholder="<?php esc_attr_e('Buscar en todo el colegio…', 'area-profesores'); ?>" aria-label="<?php esc_attr_e('Buscar alumno', 'area-profesores'); ?>">
            <?php if ($ap_pr['todo']) : ?>
                <a class="ap-btn ap-btn-sm ap-btn-outline" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=ap_prot_csv'), 'ap_prot_csv')); ?>"><?php esc_html_e('Descargar (Excel)', 'area-profesores'); ?></a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($ap_pr_flash) : ?>
        <div class="ap-cd-msg is-<?php echo esc_attr($ap_pr_flash['type'] === 'error' ? 'error' : ($ap_pr_flash['type'] === 'info' ? 'info' : 'success')); ?>" role="status"><?php echo esc_html($ap_pr_flash['text']); ?></div>
    <?php endif; ?>

    <ul class="ap-pr-leyenda">
        <?php foreach (array('no', 'revision', 'sin', 'si') as $e) : ?>
            <li><?php echo $ap_badge($e); // phpcs:ignore ?> <span><?php echo esc_html($P::estado_ayuda($e)); ?></span></li>
        <?php endforeach; ?>
    </ul>

    <?php if ($ap_pr['gestion'] && $ap_pr['pendientes']) : ?>
        <!-- Secretaría: revocations to confirm -->
        <section class="ap-pr-bloque ap-pr-pendientes">
            <h3>⏳ <?php printf(esc_html(_n('%d retirada pendiente de confirmar', '%d retiradas pendientes de confirmar', count($ap_pr['pendientes']), 'area-profesores')), count($ap_pr['pendientes'])); ?></h3>
            <p class="ap-pr-nota"><?php esc_html_e('La familia la ha pedido desde el Área Familias. Mientras no la confirmes, el alumno aparece «En revisión» (los profesores ya no le sacan en fotos). Antes de confirmar, asegúrate de que el tutor/a lo sabe. Al confirmar o rechazar se avisa a la familia, al tutor/a y a las cuentas de «Avisos». Recuerda anotarlo en Alexia.', 'area-profesores'); ?></p>
            <?php foreach ($ap_pr['pendientes'] as $s) : $c = Area_Profesores_Cursos::get_curso($s['curso']); $vencida = $s['plazo'] && $s['plazo'] < $ap_hoy; ?>
                <div class="ap-pr-sol<?php echo $vencida ? ' is-vencida' : ''; ?>">
                    <div class="ap-pr-sol-info">
                        <strong><?php echo esc_html($s['nombre']); ?></strong> <span class="ap-pr-curso"><?php echo esc_html($c ? $c['label'] : ''); ?></span>
                        <div><?php echo esc_html(sprintf(__('Retirar: %s', 'area-profesores'), isset($ap_tipos[$s['tipo']]) ? $ap_tipos[$s['tipo']]['label'] : $s['tipo'])); ?></div>
                        <div class="ap-pr-gris"><?php echo esc_html(sprintf(__('Pedida el %1$s por %2$s · confirmar como tarde el %3$s', 'area-profesores'), $P::fecha_txt($s['fecha']), $s['email'], $P::fecha_txt($s['plazo']))); ?><?php if ($vencida) : ?> · <b><?php esc_html_e('plazo pasado', 'area-profesores'); ?></b><?php endif; ?></div>
                        <?php if ($s['motivo'] !== '') : ?><div class="ap-pr-motivo">«<?php echo esc_html($s['motivo']); ?>»</div><?php endif; ?>
                    </div>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="ap-pr-sol-form">
                        <input type="hidden" name="action" value="ap_prot_resolver">
                        <input type="hidden" name="solicitud_id" value="<?php echo (int) $s['id']; ?>">
                        <?php wp_nonce_field('ap_prot_resolver'); ?>
                        <textarea name="nota" rows="2" placeholder="<?php esc_attr_e('Nota (opcional; si rechazas, se envía a la familia)', 'area-profesores'); ?>"></textarea>
                        <div class="ap-pr-sol-btns">
                            <button type="submit" name="decision" value="confirmar" class="ap-btn ap-btn-sm ap-btn-primary" data-confirm="<?php esc_attr_e('¿Confirmar la retirada? Se avisa a la familia, al tutor/a y a las cuentas de «Avisos».', 'area-profesores'); ?>"><?php esc_html_e('Confirmar la retirada', 'area-profesores'); ?></button>
                            <button type="submit" name="decision" value="rechazar" class="ap-btn ap-btn-sm ap-btn-outline" data-confirm="<?php esc_attr_e('¿Rechazar la petición? La autorización sigue vigente y se avisa a la familia.', 'area-profesores'); ?>"><?php esc_html_e('Rechazar', 'area-profesores'); ?></button>
                        </div>
                    </form>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <?php if ($ap_pr['redes']) : ?>
        <!-- Comunicación: check what was already published -->
        <section class="ap-pr-bloque ap-pr-redes">
            <h3>📣 <?php esc_html_e('Comunicación: revisar fotos ya publicadas', 'area-profesores'); ?></h3>
            <p class="ap-pr-nota"><?php esc_html_e('Estas familias han retirado la autorización de imagen. Revisad la web, las redes y los espacios de aula y quitad las fotos en las que se le reconozca; luego pulsad «Hecho».', 'area-profesores'); ?></p>
            <?php foreach ($ap_pr['redes'] as $s) : $c = Area_Profesores_Cursos::get_curso($s['curso']); ?>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="ap-pr-red">
                    <input type="hidden" name="action" value="ap_prot_revisado">
                    <input type="hidden" name="solicitud_id" value="<?php echo (int) $s['id']; ?>">
                    <?php wp_nonce_field('ap_prot_revisado'); ?>
                    <span><strong><?php echo esc_html($s['nombre']); ?></strong> <span class="ap-pr-curso"><?php echo esc_html($c ? $c['label'] : ''); ?></span> · <?php echo esc_html(sprintf(__('retirada confirmada el %s', 'area-profesores'), $P::fecha_txt($s['resuelto']))); ?></span>
                    <button type="submit" class="ap-btn ap-btn-sm ap-btn-outline"><?php esc_html_e('Hecho', 'area-profesores'); ?></button>
                </form>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <?php if ($ap_pr['todo']) : $st = $ap_pr['stats']; ?>
        <div class="ap-pr-stats">
            <div><b><?php echo (int) $st['total']; ?></b><span><?php esc_html_e('alumnos', 'area-profesores'); ?></span></div>
            <div class="is-si"><b><?php echo (int) $st['si']; ?></b><span><?php esc_html_e('imagen autorizada', 'area-profesores'); ?></span></div>
            <div class="is-no"><b><?php echo (int) $st['no']; ?></b><span><?php esc_html_e('sin autorización', 'area-profesores'); ?></span></div>
            <div class="is-revision"><b><?php echo (int) $st['revision']; ?></b><span><?php esc_html_e('en revisión', 'area-profesores'); ?></span></div>
            <div class="is-sin"><b><?php echo (int) $st['sin']; ?></b><span><?php esc_html_e('sin dato', 'area-profesores'); ?></span></div>
            <div><b><?php echo (int) $st['ampa_no']; ?></b><span><?php esc_html_e('no ceden datos al AMPA', 'area-profesores'); ?></span></div>
        </div>
        <?php if ($ap_pr['gestion']) : ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="ap-pr-tutores no-print">
                <input type="hidden" name="action" value="ap_prot_listas_tutores">
                <?php wp_nonce_field('ap_prot_listas_tutores'); ?>
                <button type="submit" class="ap-btn ap-btn-sm ap-btn-outline" data-confirm="<?php esc_attr_e('¿Enviar ahora a cada tutor/a la lista de los alumnos de su clase que no se pueden sacar?', 'area-profesores'); ?>">✉️ <?php esc_html_e('Enviar la lista a todos los tutores', 'area-profesores'); ?></button>
                <small><?php esc_html_e('Se envía sola a cada profesor cuando se le asigna una tutoría. Úsalo, por ejemplo, al empezar el curso.', 'area-profesores'); ?></small>
            </form>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($ap_pr['mis']) : ?>
        <!-- The teacher's classes -->
        <?php foreach ($ap_pr['mis'] as $k) : $c = $ap_pr['cursos'][$k]; $rs = array_filter($c['alumnos'], function ($a) { return $a['prot']['imagen'] !== 'si'; }); ?>
            <section class="ap-pr-bloque ap-pr-mia ap-pr-imprimible" data-print="<?php echo esc_attr($k); ?>">
                <div class="ap-pr-mia-head">
                    <h3><?php echo esc_html($k === $ap_pr['tutoria'] ? sprintf(__('Tu clase: %s', 'area-profesores'), $c['label']) : sprintf(__('Tu clase de %s', 'area-profesores'), $c['label'])); ?></h3>
                    <button type="button" class="ap-btn ap-btn-sm ap-btn-outline no-print ap-pr-print" data-print="<?php echo esc_attr($k); ?>"><?php esc_html_e('Imprimir', 'area-profesores'); ?></button>
                </div>
                <?php if (!$rs) : ?>
                    <p class="ap-pr-ok">🎉 <?php esc_html_e('Todos los alumnos de esta clase tienen la autorización de imagen.', 'area-profesores'); ?></p>
                <?php else : ?>
                    <p class="ap-pr-aviso"><?php printf(esc_html(_n('%d alumno de esta clase no se puede sacar en fotos ni vídeos:', '%d alumnos de esta clase no se pueden sacar en fotos ni vídeos:', count($rs), 'area-profesores')), count($rs)); ?></p>
                    <div class="ap-pr-tarjetas">
                        <?php foreach ($rs as $a) : ?>
                            <div class="ap-pr-tarjeta is-<?php echo esc_attr($a['prot']['imagen']); ?>">
                                <?php echo $ap_foto($a, true); // phpcs:ignore ?>
                                <div class="ap-pr-tarjeta-txt">
                                    <strong><?php echo esc_html($a['nombre']); ?></strong>
                                    <?php echo $ap_badge($a['prot']['imagen']); // phpcs:ignore ?>
                                    <?php echo $ap_form_foto($a); // phpcs:ignore ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- Every course -->
    <section class="ap-pr-bloque ap-pr-todos">
        <div class="ap-pr-mia-head">
            <h3><?php esc_html_e('Todo el colegio', 'area-profesores'); ?></h3>
            <label class="ap-pr-filtro no-print"><input type="checkbox" id="ap-pr-solo" checked> <?php esc_html_e('Solo los que no se pueden sacar', 'area-profesores'); ?></label>
        </div>
        <div class="ap-ma-cursos ap-pr-cursos no-print" role="tablist">
            <button type="button" class="ap-ma-curso is-active" data-curso=""><?php esc_html_e('Todos', 'area-profesores'); ?></button>
            <?php foreach ($ap_pr['cursos'] as $k => $c) : ?>
                <button type="button" class="ap-ma-curso" data-curso="<?php echo esc_attr($k); ?>"><?php echo esc_html($c['label']); ?><?php if ($c['restringidos']) : ?> <span class="is-alerta"><?php echo (int) $c['restringidos']; ?></span><?php endif; ?></button>
            <?php endforeach; ?>
        </div>
        <?php foreach ($ap_pr['cursos'] as $k => $c) : ?>
            <div class="ap-pr-curso-lista ap-pr-imprimible" data-curso="<?php echo esc_attr($k); ?>" data-print="todo-<?php echo esc_attr($k); ?>">
                <div class="ap-pr-mia-head">
                    <h4><?php echo esc_html($c['label']); ?> · <span class="ap-pr-gris"><?php printf(esc_html(_n('%1$d de %2$d alumno sin autorización', '%1$d de %2$d alumnos sin autorización', $c['restringidos'], 'area-profesores')), (int) $c['restringidos'], count($c['alumnos'])); ?></span></h4>
                    <button type="button" class="ap-btn ap-btn-sm ap-btn-link no-print ap-pr-print" data-print="todo-<?php echo esc_attr($k); ?>"><?php esc_html_e('Imprimir', 'area-profesores'); ?></button>
                </div>
                <table class="ap-ma-tabla ap-pr-tabla">
                    <thead><tr>
                        <th class="ap-pr-col-foto"><span class="screen-reader-text"><?php esc_html_e('Foto', 'area-profesores'); ?></span></th>
                        <th><?php esc_html_e('Alumno', 'area-profesores'); ?></th>
                        <th><?php esc_html_e('Fotos y vídeos', 'area-profesores'); ?></th>
                        <?php if ($ap_pr['todo']) : ?>
                            <th><?php esc_html_e('AMPA', 'area-profesores'); ?></th>
                            <th class="ap-pr-col-desde"><?php esc_html_e('Desde', 'area-profesores'); ?></th>
                        <?php endif; ?>
                        <th class="no-print"><span class="screen-reader-text"><?php esc_html_e('Acciones', 'area-profesores'); ?></span></th>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($c['alumnos'] as $a) : $e = $a['prot']['imagen']; ?>
                            <tr class="is-<?php echo esc_attr($e); ?>" data-search="<?php echo esc_attr($a['nombre']); ?>" data-ok="<?php echo $e === 'si' ? '1' : '0'; ?>">
                                <td class="ap-pr-col-foto"><?php echo $e !== 'si' ? $ap_foto($a) : ''; // phpcs:ignore ?></td>
                                <td class="ap-ma-alumno"><?php echo esc_html($a['nombre']); ?><?php if ($a['estado'] === 'pendiente') : ?> <small class="ap-pr-gris"><?php esc_html_e('(pendiente de incorporación)', 'area-profesores'); ?></small><?php endif; ?></td>
                                <td><?php echo $ap_badge($e); // phpcs:ignore ?></td>
                                <?php if ($ap_pr['todo']) : ?>
                                    <td><?php echo $ap_badge($a['prot']['ampa']); // phpcs:ignore ?></td>
                                    <td class="ap-pr-col-desde ap-pr-gris"><?php echo $a['ultimo'] ? esc_html($P::fecha_txt($a['ultimo']['fecha']) . ' · ' . (isset($ap_origenes[$a['ultimo']['origen']]) ? $ap_origenes[$a['ultimo']['origen']] : '')) : '—'; ?></td>
                                <?php endif; ?>
                                <td class="no-print ap-pr-acc">
                                    <?php if ($e !== 'si') { echo $ap_form_foto($a); } // phpcs:ignore ?>
                                    <?php if ($ap_pr['gestion']) : ?>
                                        <button type="button" class="ap-btn ap-btn-sm ap-btn-outline ap-pr-cambiar" data-alumno="<?php echo esc_attr(wp_json_encode($ap_datos_dialogo($a))); ?>"><?php esc_html_e('Cambiar', 'area-profesores'); ?></button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="ap-pr-vacio" hidden><?php esc_html_e('En este curso todos tienen la autorización de imagen.', 'area-profesores'); ?></p>
            </div>
        <?php endforeach; ?>
        <p class="ap-pr-nada" hidden><?php esc_html_e('No hay ningún alumno con ese nombre.', 'area-profesores'); ?></p>
    </section>
</div>

<?php if ($ap_pr['gestion']) : ?>
    <dialog id="ap-pr-dialog" class="ap-ma-dialog" aria-labelledby="ap-pr-dialog-titulo">
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="ap-ma-dialog-form">
            <input type="hidden" name="action" value="ap_prot_cambiar">
            <input type="hidden" name="alumno_id" value="">
            <?php wp_nonce_field('ap_prot_cambiar'); ?>
            <div class="ap-ma-dialog-head">
                <h3 id="ap-pr-dialog-titulo"></h3>
                <button type="button" class="ap-ma-dialog-x" data-cerrar aria-label="<?php esc_attr_e('Cerrar', 'area-profesores'); ?>">×</button>
            </div>
            <div class="ap-ma-dialog-body">
                <label><strong><?php esc_html_e('Autorización', 'area-profesores'); ?></strong>
                    <select name="tipo">
                        <?php foreach ($ap_tipos as $k => $t) : ?><option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($t['label']); ?></option><?php endforeach; ?>
                    </select></label>
                <div class="ap-pr-dialog-valor">
                    <label><input type="radio" name="valor" value="si" required> ✅ <?php esc_html_e('Autoriza', 'area-profesores'); ?></label>
                    <label><input type="radio" name="valor" value="no"> ⛔ <?php esc_html_e('No autoriza', 'area-profesores'); ?></label>
                </div>
                <label class="ap-ma-motivo"><strong><?php esc_html_e('Motivo', 'area-profesores'); ?> *</strong> <small><?php esc_html_e('(queda en el historial: «Hoja firmada en Secretaría el…», «Lo pide el padre por correo»…)', 'area-profesores'); ?></small>
                    <textarea name="motivo" rows="2" required></textarea></label>
                <p class="ap-pr-gris"><?php esc_html_e('Es efectivo al momento y se avisa al tutor/a y a las cuentas de «Avisos». Si había una petición de la familia pendiente, queda resuelta.', 'area-profesores'); ?></p>
                <div class="ap-pr-hist"></div>
            </div>
            <div class="ap-ma-dialog-foot">
                <button type="button" class="ap-btn ap-btn-outline" data-cerrar><?php esc_html_e('Cancelar', 'area-profesores'); ?></button>
                <button type="submit" class="ap-btn ap-btn-primary"><?php esc_html_e('Guardar y avisar', 'area-profesores'); ?></button>
            </div>
        </form>
    </dialog>
<?php endif; ?>
