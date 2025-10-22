<?php
/**
 * Plugin Name: WooCommerce Timed Popups
 * Description: Show timed promotional popups with product links
 * Version: 1.0.0
 * Author: Your Name
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Check if WooCommerce is active
if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
    return;
}

// Define plugin constants
define('WTC_POPUP_PATH', plugin_dir_path(__FILE__));
define('WTC_POPUP_URL', plugin_dir_url(__FILE__));

class WooCommerceTimedPopups {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
    }
    
    public function init() {
        // Admin hooks
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'admin_init'));
        
        // Frontend hooks
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_footer', array($this, 'display_popup'));
        
        // AJAX hooks
        add_action('wp_ajax_wtc_dismiss_popup', array($this, 'dismiss_popup'));
        add_action('wp_ajax_nopriv_wtc_dismiss_popup', array($this, 'dismiss_popup'));
    }
    
    public function add_admin_menu() {
        add_options_page(
            'Timed Popups Settings',
            'WC Timed Popups',
            'manage_options',
            'wc-timed-popups',
            array($this, 'admin_page')
        );
    }
    
    public function admin_init() {
        register_setting('wtc_popup_settings', 'wtc_popup_options');
        
        add_settings_section(
            'wtc_main_section',
            'Popup Settings',
            array($this, 'section_callback'),
            'wc-timed-popups'
        );
        
        add_settings_field(
            'popup_enabled',
            'Enable Popup',
            array($this, 'checkbox_callback'),
            'wc-timed-popups',
            'wtc_main_section',
            array('label_for' => 'popup_enabled', 'option_name' => 'popup_enabled')
        );
        
        add_settings_field(
            'popup_title',
            'Popup Title',
            array($this, 'text_callback'),
            'wc-timed-popups',
            'wtc_main_section',
            array('label_for' => 'popup_title', 'option_name' => 'popup_title')
        );
        
        add_settings_field(
            'popup_content',
            'Popup Content',
            array($this, 'textarea_callback'),
            'wc-timed-popups',
            'wtc_main_section',
            array('label_for' => 'popup_content', 'option_name' => 'popup_content')
        );
        
        add_settings_field(
            'popup_link',
            'Popup Link',
            array($this, 'text_callback'),
            'wc-timed-popups',
            'wtc_main_section',
            array('label_for' => 'popup_link', 'option_name' => 'popup_link')
        );
        
        add_settings_field(
            'popup_link_text',
            'Button Text',
            array($this, 'text_callback'),
            'wc-timed-popups',
            'wtc_main_section',
            array('label_for' => 'popup_link_text', 'option_name' => 'popup_link_text')
        );
        
        add_settings_field(
            'popup_times',
            'Display Times',
            array($this, 'times_callback'),
            'wc-timed-popups',
            'wtc_main_section',
            array('label_for' => 'popup_times', 'option_name' => 'popup_times')
        );
        
        add_settings_field(
            'popup_delay',
            'Display Delay (seconds)',
            array($this, 'number_callback'),
            'wc-timed-popups',
            'wtc_main_section',
            array('label_for' => 'popup_delay', 'option_name' => 'popup_delay')
        );
    }
    
    public function section_callback() {
        echo '<p>Configure your timed promotional popup settings below.</p>';
    }
    
    public function checkbox_callback($args) {
        $options = get_option('wtc_popup_options');
        $checked = isset($options[$args['option_name']]) ? $options[$args['option_name']] : 0;
        echo '<input type="checkbox" id="' . esc_attr($args['option_name']) . '" name="wtc_popup_options[' . esc_attr($args['option_name']) . ']" value="1" ' . checked(1, $checked, false) . ' />';
        echo '<label for="' . esc_attr($args['option_name']) . '"> Enable the popup</label>';
    }
    
    public function text_callback($args) {
        $options = get_option('wtc_popup_options');
        $value = isset($options[$args['option_name']]) ? $options[$args['option_name']] : '';
        echo '<input type="text" id="' . esc_attr($args['option_name']) . '" name="wtc_popup_options[' . esc_attr($args['option_name']) . ']" value="' . esc_attr($value) . '" class="regular-text" />';
    }
    
    public function textarea_callback($args) {
        $options = get_option('wtc_popup_options');
        $value = isset($options[$args['option_name']]) ? $options[$args['option_name']] : '';
        echo '<textarea id="' . esc_attr($args['option_name']) . '" name="wtc_popup_options[' . esc_attr($args['option_name']) . ']" rows="5" class="large-text">' . esc_textarea($value) . '</textarea>';
    }
    
    public function number_callback($args) {
        $options = get_option('wtc_popup_options');
        $value = isset($options[$args['option_name']]) ? $options[$args['option_name']] : '5';
        echo '<input type="number" id="' . esc_attr($args['option_name']) . '" name="wtc_popup_options[' . esc_attr($args['option_name']) . ']" value="' . esc_attr($value) . '" min="0" step="1" class="small-text" />';
    }
    
    public function times_callback($args) {
        $options = get_option('wtc_popup_options');
        $times = isset($options[$args['option_name']]) ? $options[$args['option_name']] : array();
        
        echo '<div class="popup-times">';
        for ($i = 0; $i < 3; $i++) {
            $start = isset($times[$i]['start']) ? $times[$i]['start'] : '';
            $end = isset($times[$i]['end']) ? $times[$i]['end'] : '';
            
            echo '<div style="margin-bottom: 10px;">';
            echo '<input type="time" name="wtc_popup_options[' . esc_attr($args['option_name']) . '][' . $i . '][start]" value="' . esc_attr($start) . '" placeholder="Start time" />';
            echo ' to ';
            echo '<input type="time" name="wtc_popup_options[' . esc_attr($args['option_name']) . '][' . $i . '][end]" value="' . esc_attr($end) . '" placeholder="End time" />';
            echo '</div>';
        }
        echo '<p class="description">Leave times empty to show popup all day. Use 24-hour format.</p>';
        echo '</div>';
    }
    
    public function admin_page() {
        ?>
        <div class="wrap">
            <h1>WooCommerce Timed Popups</h1>
            
            <form method="post" action="options.php">
                <?php
                settings_fields('wtc_popup_settings');
                do_settings_sections('wc-timed-popups');
                submit_button();
                ?>
            </form>
            
            <div class="usage-info">
                <h3>Usage Information:</h3>
                <p>For product links, use the product URL. You can find this by editing the product in WooCommerce and copying the "Product URL".</p>
                <p>Example: <?php echo site_url('/product/your-product-slug/'); ?></p>
            </div>
        </div>
        
        <style>
        .popup-times input[type="time"] {
            margin: 0 5px;
        }
        .usage-info {
            margin-top: 30px;
            padding: 20px;
            background: #f9f9f9;
            border-left: 4px solid #0073aa;
        }
        </style>
        <?php
    }
    
    public function enqueue_scripts() {
        if (!$this->should_show_popup()) {
            return;
        }
        
        wp_enqueue_style('wtc-popup-style', WTC_POPUP_URL . 'assets/popup.css', array(), '1.0.0');
        wp_enqueue_script('wtc-popup-script', WTC_POPUP_URL . 'assets/popup.js', array('jquery'), '1.0.0', true);
        
        $options = get_option('wtc_popup_options');
        $delay = isset($options['popup_delay']) ? intval($options['popup_delay']) : 5;
        
        wp_localize_script('wtc-popup-script', 'wtc_popup_params', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'delay' => $delay * 1000, // Convert to milliseconds
            'nonce' => wp_create_nonce('wtc_popup_nonce')
        ));
    }
    
    public function display_popup() {
        if (!$this->should_show_popup()) {
            return;
        }
        
        $options = get_option('wtc_popup_options');
        $title = isset($options['popup_title']) ? $options['popup_title'] : 'Special Offer!';
        $content = isset($options['popup_content']) ? $options['popup_content'] : 'Check out our amazing deal!';
        $link = isset($options['popup_link']) ? $options['popup_link'] : '';
        $link_text = isset($options['popup_link_text']) ? $options['popup_link_text'] : 'Shop Now';
        ?>
        
        <div id="wtc-timed-popup" class="wtc-popup" style="display: none;">
            <div class="wtc-popup-overlay"></div>
            <div class="wtc-popup-content">
                <button class="wtc-popup-close">&times;</button>
                <h3><?php echo esc_html($title); ?></h3>
                <div class="wtc-popup-message">
                    <?php echo wp_kses_post(wpautop($content)); ?>
                </div>
                <?php if ($link): ?>
                <div class="wtc-popup-actions">
                    <a href="<?php echo esc_url($link); ?>" class="wtc-popup-button button">
                        <?php echo esc_html($link_text); ?>
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php
    }
    
    private function should_show_popup() {
        // Check if popup is enabled
        $options = get_option('wtc_popup_options');
        if (!isset($options['popup_enabled']) || !$options['popup_enabled']) {
            return false;
        }
        
        // Check if user has dismissed the popup
        if (isset($_COOKIE['wtc_popup_dismissed']) && $_COOKIE['wtc_popup_dismissed'] === '1') {
            return false;
        }
        
        // Check time restrictions
        return $this->is_within_scheduled_times();
    }
    
    private function is_within_scheduled_times() {
        $options = get_option('wtc_popup_options');
        $times = isset($options['popup_times']) ? $options['popup_times'] : array();
        
        // If no times are set, show always
        $has_times = false;
        foreach ($times as $time_slot) {
            if (!empty($time_slot['start']) && !empty($time_slot['end'])) {
                $has_times = true;
                break;
            }
        }
        
        if (!$has_times) {
            return true;
        }
        
        $current_time = current_time('H:i');
        
        foreach ($times as $time_slot) {
            if (empty($time_slot['start']) || empty($time_slot['end'])) {
                continue;
            }
            
            if ($current_time >= $time_slot['start'] && $current_time <= $time_slot['end']) {
                return true;
            }
        }
        
        return false;
    }
    
    public function dismiss_popup() {
        check_ajax_referer('wtc_popup_nonce', 'nonce');
        
        // Set cookie for 24 hours
        setcookie('wtc_popup_dismissed', '1', time() + (24 * 60 * 60), '/');
        
        wp_die('1');
    }
}

new WooCommerceTimedPopups();
?>