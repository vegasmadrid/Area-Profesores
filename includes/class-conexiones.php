<?php
/**
 * Área Profesores › Conexiones (Google and Área Familias) and the order of the
 * whole "Área Profesores" menu.
 *
 * Every setting that connects this website with something else lives on one page:
 * the Google Cloud credentials and the Workspace administrator (Chat), the account
 * that creates the families' accounts, the accounts that publish the announcements
 * and the key of the Área Familias. The menu is grouped: day-to-day screens first,
 * then a "Configuración" block with every settings screen.
 */

if (!defined('ABSPATH')) {
    exit;
}

class Area_Profesores_Conexiones {

    const SLUG = 'area-profesores-conexiones';

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('admin_menu', array($this, 'register_menu'), 31);
        add_action('admin_menu', array($this, 'ordenar_menu'), 999);
        add_action('admin_head', array($this, 'estilo_menu'));
    }

    public function register_menu() {
        add_submenu_page('area-profesores', __('Conexiones: Google y Área Familias', 'area-profesores'), __('Conexiones (Google y Familias)', 'area-profesores'), 'manage_options', self::SLUG, array($this, 'render'));
    }

    public static function url($anchor = '') {
        return admin_url('admin.php?page=' . self::SLUG) . ($anchor !== '' ? '#' . $anchor : '');
    }

    public static function flash($text, $type = 'success') {
        set_transient('ap_conexiones_flash_' . get_current_user_id(), array('type' => $type, 'text' => $text), 120);
    }

    public function render() {
        if (!current_user_can('manage_options')) {
            return;
        }
        $google = Area_Profesores_Google::get_settings();
        $google_connected = Area_Profesores_Google::is_connected();
        $flash = get_transient('ap_conexiones_flash_' . get_current_user_id());
        if ($flash) {
            delete_transient('ap_conexiones_flash_' . get_current_user_id());
        }
        include AREA_PROFESORES_PLUGIN_DIR . 'templates/admin-conexiones.php';
    }

    /**
     * Menu order: what is used every day first, then every settings screen under
     * a "Configuración" separator. Entries not listed here (added in the future)
     * stay at the end of the first block.
     */
    public static function orden() {
        return array(
            'dia'    => array('area-profesores', 'area-profesores-solicitudes', 'area-profesores-alumnos', 'area-profesores-reservas', 'area-profesores-comedor', 'area-profesores-aulas', 'area-profesores-chat', 'area-profesores-enlaces'),
            'config' => array('area-profesores-ajustes', self::SLUG, 'area-profesores-cuentas', 'area-profesores-pestanas', 'area-profesores-correos'),
        );
    }

    public function ordenar_menu() {
        global $submenu;
        if (empty($submenu['area-profesores'])) {
            return;
        }
        $por_slug = array();
        foreach ($submenu['area-profesores'] as $item) {
            $por_slug[$item[2]] = $item;
        }
        $orden = self::orden();
        $dia = array();
        foreach ($orden['dia'] as $slug) {
            if (isset($por_slug[$slug])) {
                $dia[] = $por_slug[$slug];
                unset($por_slug[$slug]);
            }
        }
        $config = array();
        foreach ($orden['config'] as $slug) {
            if (isset($por_slug[$slug])) {
                $config[] = $por_slug[$slug];
                unset($por_slug[$slug]);
            }
        }
        // Clearer names in the menu.
        foreach ($config as &$c) {
            if ($c[2] === 'area-profesores-ajustes') {
                $c[0] = __('Ajustes generales', 'area-profesores');
            } elseif ($c[2] === 'area-profesores-correos') {
                $c[0] = __('Avisos por correo', 'area-profesores');
            }
        }
        unset($c);
        $sep = array('<span class="ap-menu-sep">' . esc_html__('Configuración', 'area-profesores') . '</span>', 'manage_options', 'area-profesores-ajustes', '');
        $submenu['area-profesores'] = array_merge($dia, array_values($por_slug), $config ? array($sep) : array(), $config);
    }

    /** The separator is a heading, not a link (all admin screens: the menu is everywhere). */
    public function estilo_menu() {
        echo '<style>#adminmenu .ap-menu-sep{display:block;margin:6px 0 0;padding-top:6px;border-top:1px solid rgba(240,246,252,.2);font-size:11px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:#a7aaad;}#adminmenu a:has(.ap-menu-sep){pointer-events:none;cursor:default;box-shadow:none!important;background:none!important;}</style>';
    }
}
