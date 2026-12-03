<?php
/**
 * Shortcode Management Class
 * Handles [area_profesores], [comedorhoy], and [loginprofesores] shortcodes.
 */

if (!defined('ABSPATH')) {
    exit;
}

class Area_Profesores_Shortcode {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Teacher portal shortcode (restricted to authorized teachers)
        add_shortcode('area_profesores', array($this, 'render_shortcode'));

        // Kitchen dining room service shortcodes (publicly accessible)
        add_shortcode('comedorhoy', array($this, 'render_comedor_hoy'));
        add_shortcode('comedor_hoy', array($this, 'render_comedor_hoy'));
        add_shortcode('serviciosdehoy', array($this, 'render_comedor_hoy'));

        // Corporate Login & Access Request shortcode (publicly accessible)
        add_shortcode('loginprofesores', array($this, 'render_login_profesores'));
        add_shortcode('login_profesores', array($this, 'render_login_profesores'));

        // Automatic injection: the pages selected in "Área Profesores > Ajustes"
        // render the corresponding screen without needing any shortcode.
        // Late priority so wpautop/page builders do not alter the generated HTML.
        add_filter('the_content', array($this, 'inject_page_content'), 999);

        // Printable manual (every section), for any logged-in teacher.
        add_action('admin_post_ap_manual', array($this, 'render_manual'));

        // The Área and the kitchen page show personal and live data: never cached.
        add_action('template_redirect', array($this, 'no_cache_pages'), 1);
    }

    /**
     * The pages of the Área (login, teachers' area, kitchen) must not be stored by the
     * browser, the hosting or a cache plugin: otherwise a teacher can see an old
     * version (e.g. an old form) after an update or the data of the day before.
     */
    public function no_cache_pages() {
        $id = get_queried_object_id();
        if (!$id || !is_singular() || !isset($this->get_injected_pages()[$id])) {
            return;
        }
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true); // WP Super Cache, W3 Total Cache, WP Rocket…
        }
        do_action('litespeed_control_set_nocache', 'Área Profesores'); // LiteSpeed Cache
        nocache_headers(); // browser and proxies (no-store, must-revalidate)
        header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0, private', true);
    }

    public function render_manual() {
        nocache_headers();
        include AREA_PROFESORES_PLUGIN_DIR . 'templates/manual-imprimir.php';
        exit;
    }

    /**
     * Map of configured page ID => render callback.
     */
    private function get_injected_pages() {
        $map = array();

        $pages = array(
            'login_page_id'   => 'render_login_profesores',
            'area_page_id'    => 'render_shortcode',
            'comedor_page_id' => 'render_comedor_hoy',
        );

        foreach ($pages as $setting => $callback) {
            $page_id = absint(Area_Profesores_Admin::get_setting($setting, 0));
            if ($page_id && !isset($map[$page_id])) {
                $map[$page_id] = $callback;
            }
        }

        return $map;
    }

    /**
     * Replace the content of the configured pages with the plugin screens.
     */
    public function inject_page_content($content) {
        if (is_admin() || is_feed() || !is_singular() || doing_filter('get_the_excerpt')) {
            return $content;
        }

        $post_id = get_the_ID();
        if (!$post_id || (int) $post_id !== (int) get_queried_object_id()) {
            return $content;
        }

        $map = $this->get_injected_pages();
        if (!isset($map[$post_id])) {
            return $content;
        }

        // Render only once per request (some themes/builders call the_content several times).
        static $rendered = array();
        if (isset($rendered[$post_id])) {
            return $rendered[$post_id];
        }

        $callback = $map[$post_id];
        $rendered[$post_id] = $this->$callback();

        return $rendered[$post_id];
    }

    /**
     * Render the [area_profesores] shortcode (Restricted to logged-in teachers)
     */
    public function render_shortcode($atts = array()) {
        // Enqueue frontend CSS and JS
        wp_enqueue_style('area-profesores-frontend');
        wp_enqueue_script('area-profesores-frontend');

        // Check 1: User is logged in?
        if (!is_user_logged_in()) {
            return $this->render_restricted_view('not_logged_in');
        }

        // Every registered user is a teacher.
        return $this->render_teacher_portal(get_current_user_id());
    }

    /**
     * Render Restricted Access View
     */
    private function render_restricted_view($reason) {
        ob_start();
        $login_url = Area_Profesores_Access::get_login_url(get_permalink());

        include AREA_PROFESORES_PLUGIN_DIR . 'templates/restricted.php';
        return ob_get_clean();
    }

    /**
     * Render Teacher Portal Dashboard
     */
    private function render_teacher_portal($user_id) {
        $user = get_userdata($user_id);
        $tutoria = Area_Profesores_Admin::get_user_tutoria($user_id);
        $available_classes = Area_Profesores_Comedor::get_available_classes();
        $available_stages = Area_Profesores_Comedor::get_available_stages();
        $today = current_time('Y-m-d');
        $today_formatted = date_i18n(get_option('date_format'), strtotime($today));

        // Get teacher's existing submissions for today
        $today_records = Area_Profesores_Comedor::get_records_by_user_and_date($user_id, $today);

        // Which tabs this person sees (Área Profesores › Pestañas).
        $P = 'Area_Profesores_Pestanas';
        $pestanas = $P::config();

        // Useful links, notice for teachers and logout URL
        $enlaces = Area_Profesores_Enlaces::get_for_user($user_id);
        $aviso = trim((string) Area_Profesores_Admin::get_setting('aviso_profesores', ''));
        $logout_url = Area_Profesores_Access::get_logout_url();

        // Comunicados a familias (Google Chat), for Dirección and Comunicación
        $is_direccion = Area_Profesores_Chat::puede_comunicados($user_id);
        $chat_grupos = $is_direccion ? Area_Profesores_Chat::get_espacios_agrupados() : array();
        $logo_url = Area_Profesores_Admin::get_setting('logo_url', '');

        // Espacios de aula (family Chat spaces of every course)
        $espacios_aula = Area_Profesores_Aulas::get_espacios_para_profesores($user_id);

        // Mis alumnos (tutoría, assigned classes, or all for Dirección/Secretaría)
        $mis_alumnos = $P::ve($user_id, 'alumnos') ? Area_Profesores_Alumnos::datos_mis_alumnos($user_id) : array('cursos' => array(), 'total' => 0);
        $mi_curso = (string) get_user_meta($user_id, Area_Profesores_Cursos::META_CURSO, true);

        // Comedor diario (Primer Ciclo, Infantil y Primaria) and, for Secretaría and Administración, the monthly count.
        $comedor = $P::ve($user_id, 'comedor') ? Area_Profesores_Comensales::datos_portal($user_id) : null;
        $comensales_mes = null;
        if (Area_Profesores_Comensales::puede_ver_mes($user_id)) {
            $mes = isset($_GET['ap_mes']) ? sanitize_text_field(wp_unslash($_GET['ap_mes'])) : '';
            $mes = preg_match('/^\d{4}-\d{2}$/', $mes) ? $mes : current_time('Y-m');
            $comensales_mes = array('mes' => $mes, 'adm' => Area_Profesores_Comensales::administracion($mes));
        }
        if ($comedor !== null) {
            wp_enqueue_script('area-profesores-comedor');
        }

        // Reservas de las familias (services) of the visible courses; Portería sees every course.
        $reservas = null;
        if ($P::ve($user_id, 'reservas')) {
            // Teachers: their pupils (and, if they choose "Todo el centro", every course);
            // whoever has no pupils (Portería…): every course.
            $es_porteria = Area_Profesores_Cuentas::tiene($user_id, 'porteria');
            $visibles = $es_porteria ? true : Area_Profesores_Alumnos::cursos_visibles($user_id);
            if ($visibles !== true && empty($visibles)) {
                $visibles = true;
            }
            $res_elegir = $visibles !== true; // only those who normally see their pupils
            $res_todo = $res_elegir && isset($_GET['ap_rv']) && $_GET['ap_rv'] === 'todos';
            if ($res_todo) {
                $visibles = true;
            }
            $hoy = current_time('Y-m-d');
            $f = isset($_GET['ap_res']) ? sanitize_text_field(wp_unslash($_GET['ap_res'])) : '';
            $f = preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) ? $f : $hoy;
            $proximos = array();
            for ($i = 0, $t = strtotime($hoy . ' 12:00:00 UTC'); count($proximos) < 7 && $i < 14; $i++, $t += DAY_IN_SECONDS) {
                if ((int) gmdate('N', $t) <= 5) {
                    $d = gmdate('Y-m-d', $t);
                    $proximos[$d] = count(Area_Profesores_Reservas::del_dia($d, $visibles));
                }
            }
            $reservas = array(
                'fecha'    => $f,
                'hoy'      => $hoy,
                'lista'    => Area_Profesores_Reservas::del_dia($f, $visibles),
                'proximos' => $proximos,
                'todos'    => $visibles === true,
                'elegir'   => $res_elegir,
                'todo'     => $res_todo,
                'porteria' => Area_Profesores_Reservas::datos_porteria($user_id),
            );
        }

        // Nuevas familias: enrolment requests (Secretaría, Dirección and Administración by default).
        $matriculas = Area_Profesores_Matriculas::datos_portal($user_id);

        // Protección de datos: who cannot appear in photos (every teacher).
        $proteccion = Area_Profesores_Proteccion::datos_portal($user_id);

        // Ayuda: manual of the tabs this teacher can see.
        $ayuda = array(
            'mv' => array(
                'comedor'     => $comedor !== null && empty($comedor['solo_mi_comida']),
                'mi_comida'   => $comedor !== null && !empty($comedor['profe']),
                'alumnos'     => !empty($mis_alumnos['cursos']),
                'reservas'    => $reservas !== null,
                'comensales'  => $comensales_mes !== null,
                'matriculas'  => $matriculas !== null,
                'comunicados' => $is_direccion,
                'enlaces'     => $P::ve($user_id, 'enlaces'),
                'espacios'    => $P::ve($user_id, 'espacios'),
                'proteccion'  => $proteccion !== null,
                'proteccion_gestion' => $proteccion !== null && $proteccion['gestion'],
            ),
            'completo_url' => admin_url('admin-post.php?action=ap_manual'),
        );

        ob_start();
        include AREA_PROFESORES_PLUGIN_DIR . 'templates/dashboard.php';
        return ob_get_clean();
    }

    /**
     * Render [comedorhoy] shortcode (Public view for kitchen & school)
     */
    public function render_comedor_hoy($atts = array()) {
        wp_enqueue_style('area-profesores-frontend');
        wp_enqueue_script('area-profesores-frontend');

        $today = current_time('Y-m-d');
        $fecha = isset($_GET['fecha']) && !empty($_GET['fecha']) ? sanitize_text_field(wp_unslash($_GET['fecha'])) : $today;

        // Validate date format (YYYY-MM-DD)
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            $fecha = $today;
        }

        // Previous and next date calculation
        $prev_date = date('Y-m-d', strtotime($fecha . ' -1 day'));
        $next_date = date('Y-m-d', strtotime($fecha . ' +1 day'));

        // Formatted date string in local language
        $fecha_timestamp = strtotime($fecha);
        $fecha_formatted = date_i18n(get_option('date_format'), $fecha_timestamp);
        $day_of_week = date_i18n('l', $fecha_timestamp);
        $fecha_formatted = $day_of_week . ', ' . $fecha_formatted;

        // Retrieve data
        $records = Area_Profesores_Comedor::get_records_by_date($fecha);
        $summary = Area_Profesores_Comedor::get_summary_by_date($fecha);

        // Course keys (EP3A) → labels (3º EP A).
        foreach ((array) $records as $r) {
            $c = Area_Profesores_Cursos::get_curso($r->clase);
            if ($c) {
                $r->clase = $c['label'];
            }
        }

        // Classes of the daily dining-room system not validated yet.
        $pendientes = array();
        if ($fecha === $today && Area_Profesores_Comensales::es_lectivo($fecha)) {
            foreach (Area_Profesores_Comensales::estados($fecha) as $e) {
                if (!$e['registro'] && $e['alumnos']) {
                    $pendientes[] = $e['label'];
                }
            }
        }
        $alergias = Area_Profesores_Comensales::alergias_dia($fecha);
        $profes_no = Area_Profesores_Comensales::profes_no_comen($fecha);
        $comedores = Area_Profesores_Comensales::por_comedores($fecha);
        wp_enqueue_script('area-profesores-comedor');
        $vivo_url = add_query_arg(array('action' => 'ap_comedor_estado', 'fecha' => $fecha), admin_url('admin-ajax.php'));

        // Diets to cook (always from the current reservations of the pupils who eat).
        $dietas_dia = Area_Profesores_Comensales::dietas_dia($fecha);
        $alergicos_faltan_list = array();

        if (!empty($records)) {
            foreach ($records as $r) {
                if (!empty(trim($r->alergicos_faltan))) {
                    $alergicos_faltan_list[] = array(
                        'clase' => $r->clase,
                        'etapa' => $r->etapa,
                        'texto' => $r->alergicos_faltan,
                    );
                }
            }
        }

        ob_start();
        include AREA_PROFESORES_PLUGIN_DIR . 'templates/servicios-de-hoy.php';
        return ob_get_clean();
    }

    /**
     * Render [loginprofesores] shortcode (Corporate login & access request)
     */
    public function render_login_profesores($atts = array()) {
        wp_enqueue_style('area-profesores-frontend');
        wp_enqueue_script('area-profesores-frontend');

        $is_logged_in = is_user_logged_in();
        $user_id = $is_logged_in ? get_current_user_id() : 0;
        $is_profesor = $is_logged_in ? Area_Profesores_Admin::is_user_profesor($user_id) : false;

        // Start page after login (configurable in Ajustes)
        $area_url = Area_Profesores_Access::get_start_url();

        $tribanda_url = Area_Profesores_Admin::get_setting('tribanda_url', 'https://profesores.casadelavirgen.es/wp-content/uploads/2021/04/Tribanda-corporativa-SUP-e1611846970284-1536x130-1-1024x87.png');
        $logo_url = Area_Profesores_Admin::get_setting('logo_url', 'https://profesores.casadelavirgen.es/wp-content/uploads/2019/06/cropped-Logo_Color_MARGENES-2.png');
        $login_button_text = Area_Profesores_Admin::get_setting('login_button_text', 'Accede usando tu cuenta de profesor');
        $allowed_domain = Area_Profesores_Admin::get_setting('allowed_domain', 'casadelavirgen.es');
        $available_classes = Area_Profesores_Comedor::get_available_classes();

        // Target URL after Nextend Social Login
        // Target after login: the configured start page, or the page the visitor
        // originally requested (only same-site URLs, prevents open redirects).
        $requested = !empty($_GET['redirect_to']) ? esc_url_raw(wp_unslash($_GET['redirect_to'])) : '';
        $redirect_target = Area_Profesores_Access::resolve_login_redirect($requested);
        $google_login_url = Area_Profesores_Solicitudes::get_nextend_google_login_url($redirect_target);

        // Aviso tras un intento de entrada bloqueado (sin validar, rechazado u otro dominio).
        $acceso_aviso = isset($_GET['ap_acceso']) ? sanitize_key(wp_unslash($_GET['ap_acceso'])) : '';

        ob_start();
        include AREA_PROFESORES_PLUGIN_DIR . 'templates/login-profesores.php';
        return ob_get_clean();
    }
}
