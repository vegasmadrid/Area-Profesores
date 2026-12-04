<?php
/**
 * Protección de datos: autorización de uso de la imagen y cesión al AMPA.
 *
 * - Lo que cuenta es lo que la familia marca en la matrícula (una casilla de
 *   imágenes y otra del AMPA). La autorización queda dada hasta que la revoquen:
 *   no se vuelve a pedir cada curso.
 * - Cada cambio es una línea nueva de `ap_consentimientos` (nunca se sobrescribe):
 *   el estado actual es la última línea de cada alumno y apartado. Así queda la
 *   prueba de qué autorizó la familia, cuándo y cómo.
 * - La familia puede retirar una autorización desde el Área Familias: queda
 *   «En revisión» (`ap_consent_solicitudes`) hasta que Secretaría (o un
 *   administrador) la confirma, para que dé tiempo a avisar a los tutores.
 *   Volver a autorizar es inmediato.
 * - Los profesores ven, en la pestaña «Protección de datos», qué alumnos no se
 *   pueden sacar en fotos o vídeos; los alumnos sin autorización pueden tener una
 *   foto interna (solo la ven los profesores) para reconocerlos.
 */

if (!defined('ABSPATH')) {
    exit;
}

class Area_Profesores_Proteccion {

    const SLUG = 'area-profesores-proteccion';
    const OPT  = 'ap_proteccion';

    private static $instance = null;
    private static $cache = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('admin_menu', array($this, 'register_menu'), 12);
        foreach (array('cambiar', 'resolver', 'revisado', 'foto', 'foto_borrar', 'ver_foto', 'csv', 'listas_tutores', 'importar_subir', 'importar_aplicar', 'ajustes', 'recordatorio_familias') as $a) {
            add_action('admin_post_ap_prot_' . $a, array($this, 'handle_' . $a));
        }
        // Daily: reminders of revocations past their deadline, family reminder batches.
        add_action('init', array(__CLASS__, 'tareas_diarias'), 30);
        add_action('ap_prot_lote_familias', array(__CLASS__, 'enviar_lote_familias'));
        // A teacher gets a tutoría: e-mail with the pupils that cannot appear in photos.
        add_action('added_user_meta', array(__CLASS__, 'tutoria_cambiada'), 10, 4);
        add_action('updated_user_meta', array(__CLASS__, 'tutoria_cambiada'), 10, 4);
        // Pupils discharged / deleted: their internal photo is deleted.
        add_action('ap_alumno_borrado', array(__CLASS__, 'borrar_foto'));
    }

    /* ---------------------------------------------------------------------
     * Tablas
     * ------------------------------------------------------------------- */

    public static function t($name) {
        global $wpdb;
        return $wpdb->prefix . 'ap_' . $name;
    }

    public static function create_tables() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $c = $wpdb->get_charset_collate();

        dbDelta("CREATE TABLE " . self::t('consentimientos') . " (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            alumno_id BIGINT(20) UNSIGNED NOT NULL,
            tipo VARCHAR(20) NOT NULL DEFAULT '',
            valor VARCHAR(5) NOT NULL DEFAULT '',
            origen VARCHAR(20) NOT NULL DEFAULT '',
            fecha DATETIME NOT NULL,
            user_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            quien VARCHAR(190) NOT NULL DEFAULT '',
            detalle TEXT DEFAULT NULL,
            PRIMARY KEY  (id),
            KEY alumno (alumno_id, tipo)
        ) $c;");

        dbDelta("CREATE TABLE " . self::t('consent_solicitudes') . " (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            alumno_id BIGINT(20) UNSIGNED NOT NULL,
            tipo VARCHAR(20) NOT NULL DEFAULT '',
            estado VARCHAR(12) NOT NULL DEFAULT 'pendiente',
            fecha DATETIME NOT NULL,
            email VARCHAR(190) NOT NULL DEFAULT '',
            motivo TEXT DEFAULT NULL,
            plazo DATE DEFAULT NULL,
            resuelto DATETIME DEFAULT NULL,
            resuelto_por BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            nota TEXT DEFAULT NULL,
            revisado DATETIME DEFAULT NULL,
            revisado_por BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY  (id),
            KEY alumno (alumno_id, estado),
            KEY estado (estado)
        ) $c;");
    }

    /* ---------------------------------------------------------------------
     * Apartados y ajustes
     * ------------------------------------------------------------------- */

    /**
     * The consents of the enrolment form (Área Familias › matrícula):
     * key => { label, corto, desc, campo (field of the enrolment), profes (teachers see it) }.
     */
    public static function tipos() {
        return array(
            'imagen' => array(
                'label'  => __('Uso de la imagen', 'area-profesores'),
                'corto'  => __('Imagen', 'area-profesores'),
                'desc'   => __('Fotos y vídeos del alumno (y su nombre) en los espacios de aula, la web, las redes sociales, orlas, reportajes, anuarios y revistas del colegio, y en medios de comunicación.', 'area-profesores'),
                'campo'  => 'rgpd_imagenes',
                'profes' => true,
            ),
            'ampa' => array(
                'label'  => __('Cesión de datos al AMPA', 'area-profesores'),
                'corto'  => __('AMPA', 'area-profesores'),
                'desc'   => __('Para la gestión de actividades y clases extraescolares y el cobro de la cuota.', 'area-profesores'),
                'campo'  => 'rgpd_ampa',
                'profes' => false,
            ),
        );
    }

    public static function origenes() {
        return array(
            'hoja'       => __('Hoja de cesión de datos 2026/27', 'area-profesores'),
            'matricula'  => __('Matrícula', 'area-profesores'),
            'familia'    => __('La familia (Área Familias)', 'area-profesores'),
            'revocacion' => __('Retirada pedida por la familia y confirmada', 'area-profesores'),
            'secretaria' => __('Secretaría', 'area-profesores'),
        );
    }

    public static function ajustes() {
        $o = get_option(self::OPT, array());
        $o = is_array($o) ? $o : array();
        return array_merge(array(
            'plazo_dias'   => 3,     // working days Secretaría has to confirm a revocation
            'texto_familias' => '',  // extra text in the Área Familias
        ), $o);
    }

    /** Working days after today. */
    public static function fecha_plazo($dias = null) {
        $dias = $dias === null ? (int) self::ajustes()['plazo_dias'] : (int) $dias;
        $t = strtotime(current_time('Y-m-d') . ' 12:00:00 UTC');
        while ($dias > 0) {
            $t += DAY_IN_SECONDS;
            if ((int) gmdate('N', $t) <= 5) {
                $dias--;
            }
        }
        return gmdate('Y-m-d', $t);
    }

    /* ---------------------------------------------------------------------
     * Permisos
     * ------------------------------------------------------------------- */

    /** Confirm revocations and change consents: Secretaría and administrators. */
    public static function puede_gestionar($user_id) {
        return $user_id && (user_can($user_id, 'manage_options') || Area_Profesores_Alumnos::es_secretaria($user_id));
    }

    /** Every section, the AMPA column and the download: + Dirección, Comunicación, Administración. */
    public static function puede_ver_todo($user_id) {
        if (self::puede_gestionar($user_id)) {
            return true;
        }
        foreach (array('direccion', 'comunicacion', 'administracion') as $r) {
            if (Area_Profesores_Cuentas::tiene($user_id, $r)) {
                return true;
            }
        }
        return false;
    }

    /** Check the published photos after a revocation: Comunicación, Dirección and administrators. */
    public static function puede_revisar_redes($user_id) {
        return $user_id && (user_can($user_id, 'manage_options') || Area_Profesores_Cuentas::tiene($user_id, 'comunicacion') || Area_Profesores_Cuentas::tiene($user_id, 'direccion'));
    }

    /** Internal photo: Secretaría, administrators and the teachers who have the pupil. */
    public static function puede_foto($user_id, $alumno) {
        if (!$user_id || !$alumno) {
            return false;
        }
        if (self::puede_gestionar($user_id) || Area_Profesores_Cuentas::tiene($user_id, 'direccion')) {
            return true;
        }
        $v = Area_Profesores_Alumnos::cursos_visibles($user_id);
        return $v === true || in_array($alumno['curso'], (array) $v, true);
    }

    /* ---------------------------------------------------------------------
     * Lectura
     * ------------------------------------------------------------------- */

    /**
     * Current consents and pending revocations of every pupil.
     *
     * @return array alumno_id => { tipo => { valor, fecha, origen, quien, detalle }, _pend => { tipo => solicitud } }
     */
    public static function todos($refrescar = false) {
        if (self::$cache !== null && !$refrescar) {
            return self::$cache;
        }
        global $wpdb;
        $tc = self::t('consentimientos');
        $out = array();
        $rows = $wpdb->get_results("SELECT c.* FROM $tc c INNER JOIN (SELECT MAX(id) id FROM $tc GROUP BY alumno_id, tipo) u ON u.id = c.id", ARRAY_A);
        foreach ((array) $rows as $r) {
            $out[(int) $r['alumno_id']][$r['tipo']] = $r;
        }
        $pend = $wpdb->get_results('SELECT * FROM ' . self::t('consent_solicitudes') . " WHERE estado = 'pendiente' ORDER BY id", ARRAY_A);
        foreach ((array) $pend as $p) {
            $out[(int) $p['alumno_id']]['_pend'][$p['tipo']] = $p;
        }
        return self::$cache = $out;
    }

    /**
     * State of one consent of a pupil: 'si', 'no', 'revision' (the family asked to
     * withdraw it, pending confirmation) or 'sin' (no data).
     */
    public static function estado($alumno_id, $tipo = 'imagen') {
        $t = self::todos();
        $a = isset($t[(int) $alumno_id]) ? $t[(int) $alumno_id] : array();
        if (!empty($a['_pend'][$tipo])) {
            return 'revision';
        }
        if (empty($a[$tipo])) {
            return 'sin';
        }
        return $a[$tipo]['valor'] === 'si' ? 'si' : 'no';
    }

    /** May the pupil appear in photos and videos? (only "sí") */
    public static function restringido($alumno_id) {
        return self::estado($alumno_id, 'imagen') !== 'si';
    }

    public static function estado_label($estado, $tipo = 'imagen') {
        $l = array(
            'si'       => __('Autorizado', 'area-profesores'),
            'no'       => __('No autorizado', 'area-profesores'),
            'revision' => __('En revisión', 'area-profesores'),
            'sin'      => __('Sin dato', 'area-profesores'),
        );
        return isset($l[$estado]) ? $l[$estado] : $estado;
    }

    public static function estado_icono($estado) {
        $i = array('si' => '✅', 'no' => '⛔', 'revision' => '⏳', 'sin' => '⚪');
        return isset($i[$estado]) ? $i[$estado] : '';
    }

    /** Short explanation for teachers. */
    public static function estado_ayuda($estado) {
        $l = array(
            'si'       => __('Se le puede sacar en fotos y vídeos (espacios de aula, web y redes).', 'area-profesores'),
            'no'       => __('No se le puede sacar en fotos ni vídeos: ni en los espacios de aula ni en redes.', 'area-profesores'),
            'revision' => __('La familia ha pedido retirar la autorización y Secretaría la está revisando: no le saques en fotos ni vídeos.', 'area-profesores'),
            'sin'      => __('No consta la autorización: no le saques en fotos ni vídeos hasta que Secretaría lo registre.', 'area-profesores'),
        );
        return isset($l[$estado]) ? $l[$estado] : '';
    }

    /** History of a pupil (consents and requests), newest first. */
    public static function historial($alumno_id) {
        global $wpdb;
        $c = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::t('consentimientos') . ' WHERE alumno_id = %d ORDER BY id DESC', $alumno_id), ARRAY_A);
        $s = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::t('consent_solicitudes') . ' WHERE alumno_id = %d ORDER BY id DESC', $alumno_id), ARRAY_A);
        return array('consentimientos' => (array) $c, 'solicitudes' => (array) $s);
    }

    public static function get_solicitud($id) {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::t('consent_solicitudes') . ' WHERE id = %d', $id), ARRAY_A);
    }

    /** Pending revocations (oldest first) with the pupil. */
    public static function pendientes() {
        global $wpdb;
        $rows = $wpdb->get_results('SELECT s.*, a.nombre, a.curso FROM ' . self::t('consent_solicitudes') . ' s LEFT JOIN ' . Area_Profesores_Alumnos::t('alumnos') . " a ON a.id = s.alumno_id WHERE s.estado = 'pendiente' ORDER BY s.id", ARRAY_A);
        return (array) $rows;
    }

    /** Confirmed image revocations that Comunicación has not checked yet. */
    public static function por_revisar_redes() {
        global $wpdb;
        $rows = $wpdb->get_results('SELECT s.*, a.nombre, a.curso FROM ' . self::t('consent_solicitudes') . ' s LEFT JOIN ' . Area_Profesores_Alumnos::t('alumnos') . " a ON a.id = s.alumno_id WHERE s.estado = 'confirmada' AND s.tipo = 'imagen' AND s.revisado IS NULL ORDER BY s.id", ARRAY_A);
        return (array) $rows;
    }

    /* ---------------------------------------------------------------------
     * Escritura
     * ------------------------------------------------------------------- */

    /**
     * Records a consent (a new line, only if it changes the current value unless $forzar).
     *
     * @return bool changed
     */
    public static function registrar($alumno_id, $tipo, $valor, $origen, $detalle = '', $quien = '', $forzar = false, $fecha = '') {
        global $wpdb;
        if (!isset(self::tipos()[$tipo]) || !in_array($valor, array('si', 'no'), true)) {
            return false;
        }
        $t = self::todos();
        $actual = isset($t[(int) $alumno_id][$tipo]) ? $t[(int) $alumno_id][$tipo]['valor'] : '';
        if ($actual === $valor && !$forzar) {
            return false;
        }
        if ($quien === '' && get_current_user_id()) {
            $quien = wp_get_current_user()->display_name;
        }
        $wpdb->insert(self::t('consentimientos'), array(
            'alumno_id' => (int) $alumno_id,
            'tipo'      => $tipo,
            'valor'     => $valor,
            'origen'    => $origen,
            'fecha'     => $fecha !== '' ? $fecha : Area_Profesores_Alumnos::now(),
            'user_id'   => get_current_user_id(),
            'quien'     => mb_substr((string) $quien, 0, 190),
            'detalle'   => mb_substr((string) $detalle, 0, 5000),
        ));
        Area_Profesores_Alumnos::log($origen === 'familia' ? 'familia' : 'backend', 'alumno', (int) $alumno_id, 'proteccion', array(
            $tipo => array($actual === '' ? '—' : $actual, $valor),
        ));
        self::$cache = null;
        return true;
    }

    /**
     * A family asks for a change (Área Familias).
     *
     * @param string $accion 'revocar' (withdraw, pending confirmation), 'autorizar' (immediate)
     *                       or 'anular' (cancel its pending withdrawal).
     * @return array|WP_Error { mensaje }
     */
    public static function solicitud_familia($alumno_id, $tipo, $accion, $email, $motivo = '') {
        global $wpdb;
        $tipos = self::tipos();
        $alumno = Area_Profesores_Alumnos::get_alumno($alumno_id);
        if (!$alumno || !isset($tipos[$tipo])) {
            return new WP_Error('ap_prot', __('Datos no válidos.', 'area-profesores'));
        }
        $estado = self::estado($alumno_id, $tipo);
        $motivo = mb_substr(sanitize_textarea_field((string) $motivo), 0, 1000);
        $pend = isset(self::todos()[(int) $alumno_id]['_pend'][$tipo]) ? self::todos()[(int) $alumno_id]['_pend'][$tipo] : null;
        $apartado = $tipos[$tipo]['label'];

        if ($accion === 'revocar') {
            if ($estado === 'revision') {
                return new WP_Error('ap_prot', __('Ya habéis pedido retirar esta autorización: secretaría la está revisando.', 'area-profesores'));
            }
            if ($estado === 'no') {
                return new WP_Error('ap_prot', __('Esta autorización ya está retirada.', 'area-profesores'));
            }
            $plazo = self::fecha_plazo();
            $wpdb->insert(self::t('consent_solicitudes'), array(
                'alumno_id' => (int) $alumno_id,
                'tipo'      => $tipo,
                'estado'    => 'pendiente',
                'fecha'     => Area_Profesores_Alumnos::now(),
                'email'     => $email,
                'motivo'    => $motivo,
                'plazo'     => $plazo,
            ));
            Area_Profesores_Alumnos::log('familia', 'alumno', (int) $alumno_id, 'proteccion', array($tipo => array($estado, 'revision')));
            self::$cache = null;
            self::avisar('proteccion_solicitud', $alumno, array(
                'apartado' => $apartado,
                'familia'  => $email,
                'motivo'   => $motivo !== '' ? $motivo : '—',
                'plazo'    => self::fecha_txt($plazo),
            ));
            $msg = sprintf(__('Hemos recibido vuestra petición de retirar la autorización «%1$s» de %2$s. Secretaría la confirmará en unos días (como tarde el %3$s) y mientras tanto ya no se le sacará en fotos. Os avisaremos por correo.', 'area-profesores'), $apartado, $alumno['nombre'], self::fecha_txt($plazo));
            self::correo_familia($email, $alumno, $msg);
            return array('mensaje' => $msg);
        }

        if ($accion === 'anular') {
            if (!$pend) {
                return new WP_Error('ap_prot', __('No hay ninguna petición pendiente que anular.', 'area-profesores'));
            }
            $wpdb->update(self::t('consent_solicitudes'), array('estado' => 'anulada', 'resuelto' => Area_Profesores_Alumnos::now(), 'nota' => __('Anulada por la familia', 'area-profesores')), array('id' => (int) $pend['id']));
            Area_Profesores_Alumnos::log('familia', 'alumno', (int) $alumno_id, 'proteccion', array($tipo => array('revision', self::estado_sin_pendiente($alumno_id, $tipo))));
            self::$cache = null;
            self::avisar('proteccion_autoriza', $alumno, array(
                'apartado' => $apartado,
                'familia'  => $email,
                'cambio'   => __('La familia ha anulado su petición de retirar la autorización: se mantiene como estaba (autorizada).', 'area-profesores'),
            ));
            $msg = sprintf(__('Hemos anulado vuestra petición: la autorización «%1$s» de %2$s sigue vigente.', 'area-profesores'), $apartado, $alumno['nombre']);
            self::correo_familia($email, $alumno, $msg);
            return array('mensaje' => $msg);
        }

        if ($accion === 'autorizar') {
            if ($estado === 'si') {
                return new WP_Error('ap_prot', __('Esta autorización ya está dada.', 'area-profesores'));
            }
            if ($pend) {
                $wpdb->update(self::t('consent_solicitudes'), array('estado' => 'anulada', 'resuelto' => Area_Profesores_Alumnos::now(), 'nota' => __('La familia vuelve a autorizar', 'area-profesores')), array('id' => (int) $pend['id']));
            }
            self::registrar($alumno_id, $tipo, 'si', 'familia', $motivo !== '' ? $motivo : __('Autorizado por la familia desde el Área Familias.', 'area-profesores'), $email, $estado === 'revision');
            self::avisar('proteccion_autoriza', $alumno, array(
                'apartado' => $apartado,
                'familia'  => $email,
                'cambio'   => __('La familia da la autorización desde el Área Familias. Es efectiva desde ahora.', 'area-profesores'),
            ));
            $msg = sprintf(__('Gracias. Queda registrada la autorización «%1$s» de %2$s. Podéis retirarla cuando queráis desde aquí.', 'area-profesores'), $apartado, $alumno['nombre']);
            self::correo_familia($email, $alumno, $msg);
            return array('mensaje' => $msg);
        }

        return new WP_Error('ap_prot', __('Acción no válida.', 'area-profesores'));
    }

    private static function estado_sin_pendiente($alumno_id, $tipo) {
        $t = self::todos();
        return isset($t[(int) $alumno_id][$tipo]) ? $t[(int) $alumno_id][$tipo]['valor'] : 'sin';
    }

    /**
     * Secretaría confirms or rejects a revocation.
     *
     * @return true|WP_Error
     */
    public static function resolver($sol_id, $confirmar, $nota = '') {
        global $wpdb;
        $s = self::get_solicitud($sol_id);
        if (!$s || $s['estado'] !== 'pendiente') {
            return new WP_Error('ap_prot', __('Esa petición ya no está pendiente.', 'area-profesores'));
        }
        $alumno = Area_Profesores_Alumnos::get_alumno($s['alumno_id']);
        $tipos = self::tipos();
        $apartado = isset($tipos[$s['tipo']]) ? $tipos[$s['tipo']]['label'] : $s['tipo'];
        $nota = mb_substr(sanitize_textarea_field((string) $nota), 0, 1000);
        $wpdb->update(self::t('consent_solicitudes'), array(
            'estado'       => $confirmar ? 'confirmada' : 'rechazada',
            'resuelto'     => Area_Profesores_Alumnos::now(),
            'resuelto_por' => get_current_user_id(),
            'nota'         => $nota,
        ), array('id' => (int) $s['id']));
        self::$cache = null;
        if ($confirmar) {
            self::registrar($s['alumno_id'], $s['tipo'], 'no', 'revocacion',
                sprintf(__('Pedido por la familia (%1$s) el %2$s. Confirmado por %3$s.', 'area-profesores'), $s['email'], self::fecha_txt($s['fecha']), wp_get_current_user()->display_name) . ($s['motivo'] !== '' ? ' ' . sprintf(__('Motivo: %s', 'area-profesores'), $s['motivo']) : ''),
                $s['email'], true);
        } else {
            Area_Profesores_Alumnos::log('backend', 'alumno', (int) $s['alumno_id'], 'proteccion', array($s['tipo'] => array('revision', self::estado_sin_pendiente($s['alumno_id'], $s['tipo']))));
        }
        if ($alumno) {
            self::avisar('proteccion_resuelta', $alumno, array(
                'apartado'  => $apartado,
                'resultado' => $confirmar
                    ? ($s['tipo'] === 'imagen'
                        ? __('CONFIRMADA: desde hoy no se le puede sacar en fotos ni vídeos (ni en los espacios de aula ni en redes). Comunicación: revisad si hay fotos suyas publicadas.', 'area-profesores')
                        : __('CONFIRMADA: ya no se pueden ceder sus datos al AMPA.', 'area-profesores'))
                    : __('NO se retira: la autorización sigue vigente.', 'area-profesores'),
                'nota'      => $nota !== '' ? $nota : '—',
                'quien'     => wp_get_current_user()->display_name,
            ));
            self::correo_familia($s['email'], $alumno, $confirmar
                ? sprintf(__('Secretaría ha confirmado la retirada de la autorización «%1$s» de %2$s. Hemos avisado a su tutor/a y al resto del colegio.', 'area-profesores'), $apartado, $alumno['nombre'])
                : sprintf(__('Secretaría ha revisado vuestra petición sobre la autorización «%1$s» de %2$s y se mantiene como estaba.', 'area-profesores'), $apartado, $alumno['nombre']) . ($nota !== '' ? "\n\n" . $nota : ''));
        }
        return true;
    }

    /**
     * Secretaría changes a consent by hand (paper form, phone call…). Immediate.
     */
    public static function cambiar($alumno_id, $tipo, $valor, $motivo) {
        global $wpdb;
        $alumno = Area_Profesores_Alumnos::get_alumno($alumno_id);
        if (!$alumno || !isset(self::tipos()[$tipo]) || !in_array($valor, array('si', 'no'), true)) {
            return new WP_Error('ap_prot', __('Datos no válidos.', 'area-profesores'));
        }
        $antes = self::estado($alumno_id, $tipo);
        // A pending request is closed by this decision.
        $pend = isset(self::todos()[(int) $alumno_id]['_pend'][$tipo]) ? self::todos()[(int) $alumno_id]['_pend'][$tipo] : null;
        if ($pend) {
            $wpdb->update(self::t('consent_solicitudes'), array(
                'estado' => $valor === 'no' ? 'confirmada' : 'rechazada', 'resuelto' => Area_Profesores_Alumnos::now(),
                'resuelto_por' => get_current_user_id(), 'nota' => $motivo,
            ), array('id' => (int) $pend['id']));
            self::$cache = null;
        }
        $cambio = self::registrar($alumno_id, $tipo, $valor, 'secretaria', $motivo, '', (bool) $pend);
        if ($cambio || $pend) {
            self::avisar('proteccion_resuelta', $alumno, array(
                'apartado'  => self::tipos()[$tipo]['label'],
                'resultado' => sprintf(__('Secretaría lo cambia: %1$s → %2$s.', 'area-profesores'), self::estado_label($antes), self::estado_label($valor)),
                'nota'      => $motivo !== '' ? $motivo : '—',
                'quien'     => wp_get_current_user()->display_name,
            ));
        }
        return $cambio || $pend;
    }

    /* ---------------------------------------------------------------------
     * Avisos
     * ------------------------------------------------------------------- */

    public static function fecha_txt($f) {
        return $f ? date_i18n('j/n/Y', strtotime(substr((string) $f, 0, 10) . ' 12:00:00')) : '';
    }

    private static function alumno_txt($alumno) {
        $c = Area_Profesores_Cursos::get_curso($alumno['curso']);
        return $alumno['nombre'] . ($c ? ' (' . $c['label'] . ')' : '');
    }

    /** Notice to the accounts chosen in "Avisos" and, if marked, the pupil's tutors. */
    private static function avisar($key, $alumno, $vars) {
        $conf = Area_Profesores_Correos::get($key);
        $para = $conf['tutores'] ? Area_Profesores_Alumnos::emails_tutores($alumno['curso']) : array();
        $vars['alumno'] = self::alumno_txt($alumno);
        $vars['enlace'] = self::url_pestana();
        Area_Profesores_Correos::enviar($key, $para, $vars);
    }

    private static function correo_familia($email, $alumno, $mensaje) {
        if (!is_email($email)) {
            return;
        }
        Area_Profesores_Correos::enviar('proteccion_familia', array($email), array(
            'alumno'  => self::alumno_txt($alumno),
            'mensaje' => $mensaje,
        ));
    }

    public static function url_pestana() {
        $id = absint(Area_Profesores_Admin::get_setting('area_page_id', 0));
        return ($id ? get_permalink($id) : home_url('/')) . '#proteccion';
    }

    /**
     * Daily (first visit of the day, it does not depend on WP-Cron): reminder to
     * Secretaría of the revocations past their deadline.
     */
    public static function tareas_diarias() {
        $hoy = current_time('Y-m-d');
        if (get_option('ap_prot_diario') === $hoy) {
            return;
        }
        update_option('ap_prot_diario', $hoy, false);
        $vencidas = array_filter(self::pendientes(), function ($p) use ($hoy) {
            return $p['plazo'] && $p['plazo'] < $hoy;
        });
        if ($vencidas) {
            $l = array();
            $tipos = self::tipos();
            foreach ($vencidas as $p) {
                $c = Area_Profesores_Cursos::get_curso($p['curso']);
                $l[] = '- ' . $p['nombre'] . ($c ? ' (' . $c['label'] . ')' : '') . ': ' . (isset($tipos[$p['tipo']]) ? $tipos[$p['tipo']]['label'] : $p['tipo']) . ' — ' . sprintf(__('pedida el %1$s, plazo el %2$s', 'area-profesores'), self::fecha_txt($p['fecha']), self::fecha_txt($p['plazo']));
            }
            Area_Profesores_Correos::enviar('proteccion_plazo', array(), array('lista' => implode("\n", $l), 'n' => count($l), 'enlace' => self::url_pestana()));
        }
    }

    /* ---------------------------------------------------------------------
     * Listas para los tutores
     * ------------------------------------------------------------------- */

    /** Pupils of a course without image authorisation (no / revisión / sin dato). */
    public static function restringidos_curso($curso) {
        $out = array();
        foreach (Area_Profesores_Alumnos::buscar_alumnos(array('curso' => $curso, 'estado' => 'alta')) as $a) {
            $e = self::estado($a['id'], 'imagen');
            if ($e !== 'si') {
                $a['prot'] = $e;
                $out[] = $a;
            }
        }
        return $out;
    }

    /** E-mail to a tutor with the pupils of their class that cannot appear in photos. */
    public static function enviar_lista_tutor($user_id) {
        $u = get_userdata($user_id);
        $curso = (string) get_user_meta($user_id, Area_Profesores_Cursos::META_CURSO, true);
        $c = Area_Profesores_Cursos::get_curso($curso);
        if (!$u || !$c || !is_email($u->user_email)) {
            return false;
        }
        $l = array();
        foreach (self::restringidos_curso($curso) as $a) {
            $l[] = '- ' . $a['nombre'] . ': ' . self::estado_icono($a['prot']) . ' ' . self::estado_label($a['prot']);
        }
        return Area_Profesores_Correos::enviar('proteccion_lista_tutor', array($u->user_email), array(
            'nombre' => $u->display_name,
            'curso'  => $c['label'],
            'lista'  => $l ? implode("\n", $l) : __('Todos los alumnos de tu clase tienen la autorización de imagen. 🎉', 'area-profesores'),
            'enlace' => self::url_pestana(),
        ));
    }

    /** A teacher gets a (different) tutoría → their list, once per request. */
    public static function tutoria_cambiada($meta_id, $user_id, $meta_key, $value) {
        if ($meta_key !== Area_Profesores_Cursos::META_CURSO || (string) $value === '' || !Area_Profesores_Cursos::get_curso((string) $value)) {
            return;
        }
        static $hecho = array();
        if (isset($hecho[$user_id])) {
            return;
        }
        $hecho[$user_id] = true;
        add_action('shutdown', function () use ($user_id) {
            Area_Profesores_Proteccion::enviar_lista_tutor($user_id);
        });
    }

    /* ---------------------------------------------------------------------
     * Recordatorio a las familias (opcional, se lanza a mano)
     * ------------------------------------------------------------------- */

    public static function texto_familia($familia_id) {
        $A = 'Area_Profesores_Alumnos';
        $hijos = $A::alumnos_de_familias(array($familia_id), true);
        $l = array();
        foreach (isset($hijos[$familia_id]) ? $hijos[$familia_id] : array() as $h) {
            $p = array();
            foreach (self::tipos() as $k => $t) {
                $p[] = $t['label'] . ': ' . self::estado_label(self::estado($h['id'], $k));
            }
            $l[] = '- ' . $h['nombre'] . "\n   " . implode("\n   ", $p);
        }
        return implode("\n", $l);
    }

    public static function enviar_lote_familias() {
        $cola = get_option('ap_prot_cola_familias', array());
        if (!is_array($cola) || !$cola) {
            return;
        }
        $lote = array_splice($cola, 0, 40);
        update_option('ap_prot_cola_familias', $cola, false);
        $A = 'Area_Profesores_Alumnos';
        $g = Area_Profesores_Google::familias();
        $af = isset($g['familias_url']) ? trim((string) $g['familias_url']) : '';
        foreach ($lote as $fid) {
            $f = $A::get_familia($fid);
            if (!$f) {
                continue;
            }
            $texto = self::texto_familia($fid);
            $emails = $A::emails_array($f['emails']);
            if ($texto === '' || !$emails) {
                continue;
            }
            Area_Profesores_Correos::enviar('proteccion_recordatorio_familias', $emails, array(
                'familia' => $f['nombre'],
                'lista'   => $texto,
                'enlace'  => $af !== '' ? $af : home_url('/'),
            ));
        }
        if ($cola) {
            wp_schedule_single_event(time() + 60, 'ap_prot_lote_familias');
        }
    }

    /* ---------------------------------------------------------------------
     * Foto interna de los alumnos sin autorización
     * ------------------------------------------------------------------- */

    private static function dir_fotos() {
        $u = wp_upload_dir();
        $dir = trailingslashit($u['basedir']) . 'ap-privado/alumnos';
        if (!is_dir($dir)) {
            wp_mkdir_p($dir);
        }
        $base = dirname($dir);
        if (!file_exists($base . '/.htaccess')) {
            @file_put_contents($base . '/.htaccess', "Require all denied\nDeny from all\n");
        }
        foreach (array($base, $dir) as $d) {
            if (!file_exists($d . '/index.php')) {
                @file_put_contents($d . '/index.php', "<?php\n// Silence is golden.\n");
            }
        }
        return $dir;
    }

    public static function foto_path($alumno) {
        $f = isset($alumno['foto']) ? (string) $alumno['foto'] : '';
        if ($f === '' || !preg_match('/^[a-z0-9\-]+\.jpg$/', $f)) {
            return '';
        }
        $p = self::dir_fotos() . '/' . $f;
        return file_exists($p) ? $p : '';
    }

    public static function foto_url($alumno) {
        if (self::foto_path($alumno) === '') {
            return '';
        }
        return add_query_arg(array('action' => 'ap_prot_ver_foto', 'id' => (int) $alumno['id'], 'v' => substr(md5($alumno['foto']), 0, 6)), admin_url('admin-post.php'));
    }

    public static function borrar_foto($alumno_id) {
        global $wpdb;
        $a = is_array($alumno_id) ? $alumno_id : Area_Profesores_Alumnos::get_alumno($alumno_id);
        if (!$a) {
            return;
        }
        $p = self::foto_path($a);
        if ($p !== '') {
            @unlink($p);
        }
        $wpdb->update(Area_Profesores_Alumnos::t('alumnos'), array('foto' => ''), array('id' => (int) $a['id']));
    }

    /* ---------------------------------------------------------------------
     * Datos para el Área de Profesores y el Área Familias
     * ------------------------------------------------------------------- */

    /**
     * Data of the "Protección de datos" tab.
     */
    public static function datos_portal($user_id) {
        if (!Area_Profesores_Pestanas::ve($user_id, 'proteccion')) {
            return null;
        }
        $alumnos = array_merge(
            Area_Profesores_Alumnos::buscar_alumnos(array('estado' => 'alta')),
            Area_Profesores_Alumnos::buscar_alumnos(array('estado' => 'pendiente'))
        );
        $alumnos = Area_Profesores_Alumnos::ordenar_por_curso($alumnos);
        $todos = self::todos();
        $cursos = array();
        $stats = array('total' => 0, 'si' => 0, 'no' => 0, 'revision' => 0, 'sin' => 0, 'ampa_no' => 0);
        foreach (Area_Profesores_Cursos::get_cursos() as $k => $c) {
            $cursos[$k] = array('label' => $c['label'], 'etapa' => $c['etapa'], 'alumnos' => array(), 'restringidos' => 0);
        }
        foreach ($alumnos as $a) {
            if (!isset($cursos[$a['curso']])) {
                continue;
            }
            $a['prot'] = array();
            foreach (array_keys(self::tipos()) as $tk) {
                $a['prot'][$tk] = self::estado($a['id'], $tk);
            }
            $a['ultimo'] = isset($todos[(int) $a['id']]['imagen']) ? $todos[(int) $a['id']]['imagen'] : null;
            $a['pend'] = isset($todos[(int) $a['id']]['_pend']) ? $todos[(int) $a['id']]['_pend'] : array();
            $a['foto_url'] = $a['prot']['imagen'] !== 'si' ? self::foto_url($a) : '';
            $cursos[$a['curso']]['alumnos'][] = $a;
            if ($a['estado'] === 'alta') {
                $stats['total']++;
                $stats[$a['prot']['imagen']]++;
                if ($a['prot']['ampa'] !== 'si') {
                    $stats['ampa_no']++;
                }
                if ($a['prot']['imagen'] !== 'si') {
                    $cursos[$a['curso']]['restringidos']++;
                }
            }
        }
        $cursos = array_filter($cursos, function ($c) {
            return !empty($c['alumnos']);
        });
        // Secretaría: history of each pupil for the "Cambiar" dialog.
        if (self::puede_gestionar($user_id)) {
            global $wpdb;
            $hist = array();
            foreach ((array) $wpdb->get_results('SELECT alumno_id, tipo, valor, origen, fecha, quien, detalle FROM ' . self::t('consentimientos') . ' ORDER BY id DESC', ARRAY_A) as $h) {
                if (!isset($hist[$h['alumno_id']]) || count($hist[$h['alumno_id']]) < 10) {
                    $hist[$h['alumno_id']][] = $h;
                }
            }
            foreach ($cursos as $k => $c) {
                foreach ($c['alumnos'] as $i => $a) {
                    $cursos[$k]['alumnos'][$i]['hist'] = isset($hist[$a['id']]) ? $hist[$a['id']] : array();
                }
            }
        }
        $mis = Area_Profesores_Alumnos::cursos_visibles($user_id);
        $tutoria = (string) get_user_meta($user_id, Area_Profesores_Cursos::META_CURSO, true);
        $mis = $mis === true ? array() : (array) $mis;
        $gestion = self::puede_gestionar($user_id);
        return array(
            'cursos'    => $cursos,
            'mis'       => array_values(array_intersect($mis, array_keys($cursos))),
            'tutoria'   => $tutoria,
            'stats'     => $stats,
            'gestion'   => $gestion,
            'todo'      => self::puede_ver_todo($user_id),
            'redes'     => self::puede_revisar_redes($user_id) ? self::por_revisar_redes() : array(),
            'pendientes'=> self::pendientes(),
            'user_id'   => $user_id,
        );
    }

    /** Consents of a child for the Área Familias API. */
    public static function para_familia($alumno_id) {
        $t = self::todos();
        $out = array();
        foreach (self::tipos() as $k => $tipo) {
            $e = self::estado($alumno_id, $k);
            $ult = isset($t[(int) $alumno_id][$k]) ? $t[(int) $alumno_id][$k] : null;
            $p = isset($t[(int) $alumno_id]['_pend'][$k]) ? $t[(int) $alumno_id]['_pend'][$k] : null;
            $out[$k] = array(
                'estado' => $e,
                'label'  => $tipo['label'],
                'desc'   => $tipo['desc'],
                'desde'  => $ult ? substr($ult['fecha'], 0, 10) : '',
                'origen' => $ult ? $ult['origen'] : '',
                'pedido' => $p ? substr($p['fecha'], 0, 10) : '',
                'plazo'  => $p ? (string) $p['plazo'] : '',
            );
        }
        return $out;
    }

    /* ---------------------------------------------------------------------
     * Acciones del Área de Profesores (admin-post)
     * ------------------------------------------------------------------- */

    private static function volver($msg, $type = 'success', $alumno_id = 0) {
        set_transient('ap_prot_flash_' . get_current_user_id(), array('type' => $type, 'text' => $msg), 120);
        $back = wp_get_referer() ? wp_get_referer() : self::url_pestana();
        $back = preg_replace('/#.*$/', '', $back);
        if (strpos($back, admin_url()) === 0) {
            wp_safe_redirect($back);
        } else {
            wp_safe_redirect($back . '#proteccion');
        }
        exit;
    }

    private static function requiere($ok, $nonce) {
        if (!is_user_logged_in() || !$ok) {
            wp_die(esc_html__('No tienes permisos para realizar esta acción.', 'area-profesores'));
        }
        check_admin_referer($nonce);
    }

    public function handle_cambiar() {
        self::requiere(self::puede_gestionar(get_current_user_id()), 'ap_prot_cambiar');
        $motivo = isset($_POST['motivo']) ? sanitize_textarea_field(wp_unslash($_POST['motivo'])) : '';
        if (trim($motivo) === '') {
            self::volver(__('Escribe el motivo del cambio (por ejemplo, «Hoja firmada en Secretaría el …»).', 'area-profesores'), 'error');
        }
        $r = self::cambiar(absint($_POST['alumno_id'] ?? 0), sanitize_key($_POST['tipo'] ?? ''), sanitize_key($_POST['valor'] ?? ''), $motivo);
        if (is_wp_error($r)) {
            self::volver($r->get_error_message(), 'error');
        }
        self::volver($r ? __('Cambio guardado y avisado.', 'area-profesores') : __('No había nada que cambiar.', 'area-profesores'));
    }

    public function handle_resolver() {
        self::requiere(self::puede_gestionar(get_current_user_id()), 'ap_prot_resolver');
        $r = self::resolver(absint($_POST['solicitud_id'] ?? 0), ($_POST['decision'] ?? '') === 'confirmar', wp_unslash($_POST['nota'] ?? ''));
        if (is_wp_error($r)) {
            self::volver($r->get_error_message(), 'error');
        }
        self::volver(($_POST['decision'] ?? '') === 'confirmar'
            ? __('Retirada confirmada. Se ha avisado a la familia, al tutor/a y a las cuentas de «Avisos».', 'area-profesores')
            : __('Petición rechazada: la autorización sigue vigente. Se ha avisado a la familia.', 'area-profesores'));
    }

    public function handle_revisado() {
        self::requiere(self::puede_revisar_redes(get_current_user_id()), 'ap_prot_revisado');
        global $wpdb;
        $wpdb->update(self::t('consent_solicitudes'), array('revisado' => Area_Profesores_Alumnos::now(), 'revisado_por' => get_current_user_id()), array('id' => absint($_POST['solicitud_id'] ?? 0)));
        self::volver(__('Anotado: publicaciones revisadas.', 'area-profesores'));
    }

    public function handle_foto() {
        $alumno = Area_Profesores_Alumnos::get_alumno(absint($_POST['alumno_id'] ?? 0));
        self::requiere(self::puede_foto(get_current_user_id(), $alumno), 'ap_prot_foto');
        if (empty($_FILES['foto']['tmp_name']) || !is_uploaded_file($_FILES['foto']['tmp_name'])) {
            self::volver(__('Elige una foto.', 'area-profesores'), 'error');
        }
        if ((int) $_FILES['foto']['size'] > 10 * MB_IN_BYTES) {
            self::volver(__('La foto es demasiado grande (máximo 10 MB).', 'area-profesores'), 'error');
        }
        $info = @getimagesize($_FILES['foto']['tmp_name']);
        if (!$info || !in_array($info[2], array(IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF), true)) {
            self::volver(__('Formato no admitido: usa una foto JPG, PNG o WebP.', 'area-profesores'), 'error');
        }
        $ed = wp_get_image_editor($_FILES['foto']['tmp_name']);
        if (is_wp_error($ed)) {
            self::volver(__('No se ha podido procesar la foto.', 'area-profesores'), 'error');
        }
        $ed->resize(480, 480, false);
        $ed->set_quality(82);
        $nombre = (int) $alumno['id'] . '-' . wp_generate_password(24, false, false);
        $nombre = strtolower(preg_replace('/[^A-Za-z0-9\-]/', '', $nombre)) . '.jpg';
        $saved = $ed->save(self::dir_fotos() . '/' . $nombre, 'image/jpeg');
        if (is_wp_error($saved)) {
            self::volver(__('No se ha podido guardar la foto.', 'area-profesores'), 'error');
        }
        self::borrar_foto($alumno);
        global $wpdb;
        $wpdb->update(Area_Profesores_Alumnos::t('alumnos'), array('foto' => $nombre), array('id' => (int) $alumno['id']));
        Area_Profesores_Alumnos::log('backend', 'alumno', (int) $alumno['id'], 'foto', __('Foto interna añadida', 'area-profesores'));
        self::volver(sprintf(__('Foto de %s guardada. Solo la ven los profesores.', 'area-profesores'), $alumno['nombre']));
    }

    public function handle_foto_borrar() {
        $alumno = Area_Profesores_Alumnos::get_alumno(absint($_POST['alumno_id'] ?? 0));
        self::requiere(self::puede_foto(get_current_user_id(), $alumno), 'ap_prot_foto');
        self::borrar_foto($alumno);
        Area_Profesores_Alumnos::log('backend', 'alumno', (int) $alumno['id'], 'foto', __('Foto interna borrada', 'area-profesores'));
        self::volver(__('Foto borrada.', 'area-profesores'));
    }

    /** Serves an internal photo (only logged-in users of the Área de Profesores). */
    public function handle_ver_foto() {
        if (!is_user_logged_in()) {
            status_header(403);
            exit;
        }
        $a = Area_Profesores_Alumnos::get_alumno(absint($_GET['id'] ?? 0));
        $p = $a ? self::foto_path($a) : '';
        if ($p === '') {
            status_header(404);
            exit;
        }
        nocache_headers();
        header('Content-Type: image/jpeg');
        header('Cache-Control: private, no-store, max-age=0');
        header('Content-Length: ' . filesize($p));
        header('X-Robots-Tag: noindex');
        readfile($p);
        exit;
    }

    public function handle_csv() {
        self::requiere(self::puede_ver_todo(get_current_user_id()), 'ap_prot_csv');
        $d = self::datos_portal(get_current_user_id());
        $orig = self::origenes();
        $filas = array(array('Curso', 'Alumno', 'Estado', 'Imagen', 'AMPA', 'Desde', 'Origen', 'Foto interna'));
        foreach ($d ? $d['cursos'] : array() as $c) {
            foreach ($c['alumnos'] as $a) {
                $filas[] = array(
                    $c['label'], $a['nombre'], $a['estado'] === 'alta' ? 'Alta' : 'Pendiente de incorporación',
                    self::estado_label($a['prot']['imagen']), self::estado_label($a['prot']['ampa']),
                    $a['ultimo'] ? self::fecha_txt($a['ultimo']['fecha']) : '',
                    $a['ultimo'] && isset($orig[$a['ultimo']['origen']]) ? $orig[$a['ultimo']['origen']] : '',
                    $a['foto_url'] !== '' ? 'Sí' : '',
                );
            }
        }
        nocache_headers();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="proteccion-de-datos-' . current_time('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        foreach ($filas as $f) {
            fputcsv($out, $f, ';');
        }
        fclose($out);
        exit;
    }

    public function handle_listas_tutores() {
        self::requiere(self::puede_gestionar(get_current_user_id()), 'ap_prot_listas_tutores');
        $n = 0;
        foreach (get_users(array('meta_key' => Area_Profesores_Cursos::META_CURSO, 'meta_compare' => '!=', 'meta_value' => '', 'fields' => 'ID')) as $uid) {
            if (self::enviar_lista_tutor((int) $uid)) {
                $n++;
            }
        }
        self::volver(sprintf(_n('Lista enviada a %d tutor/a.', 'Lista enviada a %d tutores.', $n, 'area-profesores'), $n));
    }

    /* ---------------------------------------------------------------------
     * Backend: Área Profesores › Protección de datos
     * ------------------------------------------------------------------- */

    public function register_menu() {
        add_submenu_page('area-profesores', __('Protección de datos', 'area-profesores'), __('Protección de datos', 'area-profesores'), 'manage_options', self::SLUG, array($this, 'render_admin'));
    }

    public function render_admin() {
        if (!current_user_can('manage_options')) {
            return;
        }
        $flash = get_transient('ap_prot_flash_' . get_current_user_id());
        if ($flash) {
            delete_transient('ap_prot_flash_' . get_current_user_id());
        }
        $ajustes = self::ajustes();
        $preview = get_transient('ap_prot_import_' . get_current_user_id());
        $importado = get_option('ap_prot_importado', '');
        $cola = get_option('ap_prot_cola_familias', array());
        if (is_array($cola) && $cola && !wp_next_scheduled('ap_prot_lote_familias')) {
            self::enviar_lote_familias(); // WP-Cron stopped: go on from here
            $cola = get_option('ap_prot_cola_familias', array());
        }
        global $wpdb;
        $n_registros = (int) $wpdb->get_var('SELECT COUNT(DISTINCT alumno_id) FROM ' . self::t('consentimientos'));
        include AREA_PROFESORES_PLUGIN_DIR . 'templates/admin-proteccion.php';
    }

    public function handle_ajustes() {
        self::requiere(current_user_can('manage_options'), 'ap_prot_ajustes');
        $o = self::ajustes();
        $o['plazo_dias'] = max(0, min(30, absint($_POST['plazo_dias'] ?? 3)));
        $o['texto_familias'] = sanitize_textarea_field(wp_unslash($_POST['texto_familias'] ?? ''));
        update_option(self::OPT, $o, false);
        self::volver(__('Ajustes guardados.', 'area-profesores'));
    }

    public function handle_recordatorio_familias() {
        self::requiere(current_user_can('manage_options'), 'ap_prot_recordatorio_familias');
        global $wpdb;
        $ids = array_map('intval', $wpdb->get_col('SELECT id FROM ' . Area_Profesores_Alumnos::t('familias') . ' ORDER BY id'));
        update_option('ap_prot_cola_familias', $ids, false);
        self::enviar_lote_familias();
        self::volver(sprintf(__('Enviando el recordatorio a %d familias (de 40 en 40, cada minuto).', 'area-profesores'), count($ids)));
    }

    /* ---------------------------------------------------------------------
     * Importación de la hoja de cesión de datos (Excel de Google Forms)
     * ------------------------------------------------------------------- */

    /**
     * Reads the answers of the 2026/27 form: one row per pupil with some "NO CONSIENTO".
     * Columns: timestamp, name, surnames, course, web/redes, orlas, anuarios, actos, AMPA.
     * Image = NO if any of the four image columns is NO (there is a single image box now).
     * Pupils not in the file consent everything. If a pupil appears twice, the newest row wins.
     */
    public static function analizar_hoja($rows) {
        $A = 'Area_Profesores_Alumnos';
        $cab = array_map(function ($v) {
            return remove_accents(mb_strtolower((string) $v));
        }, isset($rows[0]) ? $rows[0] : array());
        $col = array('nombre' => -1, 'apellidos' => -1, 'curso' => -1, 'marca' => 0, 'img' => array(), 'ampa' => -1);
        foreach ($cab as $i => $h) {
            if ($col['nombre'] < 0 && strpos($h, 'nombre') !== false) {
                $col['nombre'] = $i;
            } elseif ($col['apellidos'] < 0 && strpos($h, 'apellido') !== false) {
                $col['apellidos'] = $i;
            } elseif ($col['curso'] < 0 && strpos($h, 'curso') === 0) {
                $col['curso'] = $i;
            } elseif (strpos($h, 'ampa') !== false) {
                $col['ampa'] = $i;
            } elseif (preg_match('/redes|orlas|anuarios|actos|imagen/', $h) && strpos($h, '[') !== false) {
                $col['img'][] = $i;
            }
        }
        if ($col['nombre'] < 0 || $col['apellidos'] < 0 || !$col['img']) {
            return new WP_Error('ap_prot', __('No reconozco las columnas: tiene que ser el Excel de respuestas del formulario (Nombre, Apellidos, Curso y las columnas de Consiento / No consiento).', 'area-profesores'));
        }

        // Pupils by name key.
        $por_clave = array();
        foreach (array_merge($A::buscar_alumnos(array('estado' => 'alta')), $A::buscar_alumnos(array('estado' => 'pendiente'))) as $a) {
            $por_clave[$A::clave_nombre($a['nombre'])][] = $a;
        }
        $label_a_curso = array();
        foreach (Area_Profesores_Cursos::get_cursos() as $k => $c) {
            $label_a_curso[remove_accents(mb_strtolower($c['label']))] = $k;
        }

        $filas = array();
        foreach (array_slice($rows, 1) as $n => $r) {
            $nombre = trim(preg_replace('/\s+/', ' ', (string) ($r[$col['nombre']] ?? '')));
            $apellidos = trim(preg_replace('/\s+/', ' ', (string) ($r[$col['apellidos']] ?? '')));
            if ($nombre === '' && $apellidos === '') {
                continue;
            }
            $img = 'si';
            $detalle = array();
            foreach ($col['img'] as $ci) {
                $v = mb_strtoupper(trim((string) ($r[$ci] ?? '')));
                if (strpos($v, 'NO') === 0) {
                    $img = 'no';
                }
                if (preg_match('/\[(.+)\]/', (string) $rows[0][$ci], $m)) {
                    $detalle[] = $m[1] . ': ' . ($v !== '' ? $v : '—');
                }
            }
            $ampa = 'si';
            if ($col['ampa'] >= 0 && strpos(mb_strtoupper(trim((string) ($r[$col['ampa']] ?? ''))), 'NO') === 0) {
                $ampa = 'no';
            }
            $curso_txt = $col['curso'] >= 0 ? trim((string) ($r[$col['curso']] ?? '')) : '';
            $curso = isset($label_a_curso[remove_accents(mb_strtolower($curso_txt))]) ? $label_a_curso[remove_accents(mb_strtolower($curso_txt))] : '';
            $cands = isset($por_clave[$A::clave_nombre($nombre . ' ' . $apellidos)]) ? $por_clave[$A::clave_nombre($nombre . ' ' . $apellidos)] : array();
            if (count($cands) > 1 && $curso !== '') {
                $cands = array_values(array_filter($cands, function ($a) use ($curso) {
                    return $a['curso'] === $curso;
                }));
            }
            $fecha = self::fecha_hoja($r[$col['marca']] ?? '');
            $filas[] = array(
                'fila'      => $n + 2,
                'fecha'     => $fecha,
                'nombre'    => $nombre . ' ' . $apellidos,
                'curso_txt' => $curso_txt,
                'imagen'    => $img,
                'ampa'      => $ampa,
                'detalle'   => implode(' · ', $detalle),
                'alumno_id' => count($cands) === 1 ? (int) $cands[0]['id'] : 0,
                'alumno'    => count($cands) === 1 ? $cands[0]['nombre'] : '',
                'curso_ok'  => count($cands) === 1 ? ($curso === '' || $cands[0]['curso'] === $curso) : true,
                'varios'    => count($cands) > 1,
                'usada'     => true,
            );
        }

        // Repeated pupils: the newest row wins.
        $ultima = array();
        foreach ($filas as $i => $f) {
            if (!$f['alumno_id']) {
                continue;
            }
            if (!isset($ultima[$f['alumno_id']]) || strcmp($f['fecha'], $filas[$ultima[$f['alumno_id']]]['fecha']) >= 0) {
                if (isset($ultima[$f['alumno_id']])) {
                    $filas[$ultima[$f['alumno_id']]]['usada'] = false;
                }
                $ultima[$f['alumno_id']] = $i;
            } else {
                $filas[$i]['usada'] = false;
            }
        }
        $resto = 0;
        foreach ($por_clave as $lista) {
            foreach ($lista as $a) {
                if (!isset($ultima[(int) $a['id']])) {
                    $resto++;
                }
            }
        }
        return array('filas' => $filas, 'resto' => $resto);
    }

    private static function fecha_hoja($v) {
        $v = trim((string) $v);
        if (is_numeric($v)) { // Excel serial date
            return gmdate('Y-m-d H:i:s', (int) round(((float) $v - 25569) * 86400));
        }
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})(?:\s+(\d{1,2}):(\d{2})(?::(\d{2}))?)?#', $v, $m)) {
            return sprintf('%04d-%02d-%02d %02d:%02d:%02d', $m[3], $m[2], $m[1], $m[4] ?? 0, $m[5] ?? 0, $m[6] ?? 0);
        }
        $t = strtotime($v);
        return $t ? gmdate('Y-m-d H:i:s', $t) : '';
    }

    /**
     * Applies an analysed sheet. $manual: row number => pupil id (rows not found).
     *
     * @return array { no, si, resto }
     */
    public static function aplicar_importacion($r, $manual = array()) {
        // Manual matches chosen for the rows that were not found.
        foreach ($r['filas'] as $i => $f) {
            if (!$f['alumno_id'] && !empty($manual[$f['fila']])) {
                $r['filas'][$i]['alumno_id'] = $manual[$f['fila']];
            }
        }
        // Newest row wins (again, with the manual matches).
        $ult = array();
        foreach ($r['filas'] as $i => $f) {
            if ($f['alumno_id'] && (!isset($ult[$f['alumno_id']]) || strcmp($f['fecha'], $r['filas'][$ult[$f['alumno_id']]]['fecha']) >= 0)) {
                $ult[$f['alumno_id']] = $i;
            }
        }
        $orig = __('Hoja de cesión de datos 2026/27', 'area-profesores');
        $n_no = 0;
        $n_si = 0;
        foreach ($ult as $aid => $i) {
            $f = $r['filas'][$i];
            $det = sprintf(__('%1$s (respuesta del %2$s): %3$s', 'area-profesores'), $orig, self::fecha_txt($f['fecha']), $f['detalle']);
            self::registrar($aid, 'imagen', $f['imagen'], 'hoja', $det, '', true, $f['fecha'] !== '' ? $f['fecha'] : '');
            self::registrar($aid, 'ampa', $f['ampa'], 'hoja', $det, '', true, $f['fecha'] !== '' ? $f['fecha'] : '');
            $f['imagen'] === 'no' ? $n_no++ : $n_si++;
        }
        // Everybody else (not in the file): consents everything — only if they have no record yet.
        $resto = 0;
        $todos = self::todos(true);
        foreach (array_merge(Area_Profesores_Alumnos::buscar_alumnos(array('estado' => 'alta')), Area_Profesores_Alumnos::buscar_alumnos(array('estado' => 'pendiente'))) as $a) {
            if (isset($ult[(int) $a['id']])) {
                continue;
            }
            foreach (array('imagen', 'ampa') as $tk) {
                if (empty($todos[(int) $a['id']][$tk])) {
                    self::registrar($a['id'], $tk, 'si', 'hoja', __('No aparece en la hoja de cesión de datos 2026/27 (solo se anotaron los alumnos con algún «No consiento»): consiente.', 'area-profesores'));
                }
            }
            $resto++;
        }
        return array('no' => $n_no, 'si' => $n_si, 'resto' => $resto);
    }

    public function handle_importar_subir() {
        self::requiere(current_user_can('manage_options'), 'ap_prot_importar');
        if (empty($_FILES['hoja']['tmp_name']) || !is_uploaded_file($_FILES['hoja']['tmp_name'])) {
            self::volver(__('Elige el fichero Excel.', 'area-profesores'), 'error');
        }
        $rows = Area_Profesores_Hoja_Calculo::leer($_FILES['hoja']['tmp_name'], sanitize_file_name($_FILES['hoja']['name']));
        if (is_wp_error($rows)) {
            self::volver($rows->get_error_message(), 'error');
        }
        $r = self::analizar_hoja($rows);
        if (is_wp_error($r)) {
            self::volver($r->get_error_message(), 'error');
        }
        set_transient('ap_prot_import_' . get_current_user_id(), $r, HOUR_IN_SECONDS);
        self::volver(__('Revisa la vista previa y pulsa «Aplicar».', 'area-profesores'), 'info');
    }

    public function handle_importar_aplicar() {
        self::requiere(current_user_can('manage_options'), 'ap_prot_importar');
        $uid = get_current_user_id();
        $r = get_transient('ap_prot_import_' . $uid);
        if (!empty($_POST['cancelar']) || !is_array($r)) {
            delete_transient('ap_prot_import_' . $uid);
            self::volver(__('Importación cancelada.', 'area-profesores'), 'info');
        }
        $manual = isset($_POST['asignar']) && is_array($_POST['asignar']) ? array_map('absint', wp_unslash($_POST['asignar'])) : array();
        $res = self::aplicar_importacion($r, $manual);
        $n_no = $res['no'];
        $n_si = $res['si'];
        $resto = $res['resto'];
        delete_transient('ap_prot_import_' . $uid);
        update_option('ap_prot_importado', current_time('mysql'), false);
        self::volver(sprintf(__('Importado: %1$d alumnos sin autorización de imagen, %2$d de la hoja con imagen autorizada y %3$d que no aparecen (consienten).', 'area-profesores'), $n_no, $n_si, $resto));
    }
}
