<?php
/**
 * Plugin Name: BookingPress Holidays Card
 * Plugin URI: https://awaxis.me/bookingpress-holidays-card
 * Description: Displays BookingPress upcoming holidays in a visually appealing card format. Use shortcode [bookingpress_holidays_card]
 * Version: 1.0.0
 * Author: Awaxis
 * Author URI: https://awaxis.me/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: bookingpress-holidays-card
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class BookingPress_Holidays_Card {

    /**
     * Constructor
     */
    public function __construct() {
        // Register shortcode
        add_shortcode('bookingpress_holidays_card', array($this, 'render_holidays_card'));

        // Enqueue styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_styles'));
    }

    /**
     * Enqueue plugin styles
     */
    public function enqueue_styles() {
        wp_enqueue_style(
            'bookingpress-holidays-card',
            plugin_dir_url(__FILE__) . 'assets/css/holidays-card.css',
            array(),
            '1.0.0'
        );
    }

    /**
     * Get upcoming holidays from BookingPress database
     *
     * @return array Array of holiday objects grouped by parent
     */
    private function get_upcoming_holidays($limit = 3) {
        global $wpdb;

        $table_name = $wpdb->prefix . 'bookingpress_default_daysoff';

        // Check if table exists
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
            return array();
        }

        // Get current date
        $today = current_time('Y-m-d');

        // Calculate 3 months from now
        $three_months_later = date('Y-m-d', strtotime('+' . $limit . ' months', current_time('timestamp')));

        // Query holidays within the next 3 months, grouped by bookingpress_dayoff_parent
        // For multi-day holidays, get the MIN start date and MAX end date
        $query = $wpdb->prepare(
            "SELECT
                bookingpress_name,
                bookingpress_dayoff_date as start_date,
                bookingpress_dayoff_enddate as end_date
            FROM $table_name
            WHERE bookingpress_dayoff_parent = 0 AND 
            DATE(bookingpress_dayoff_date) >= %s AND 
            DATE(bookingpress_dayoff_date) <= %s
            ORDER BY start_date ASC",
            $today,
            $three_months_later
        );

        $holidays = $wpdb->get_results($query);

        return $holidays ? $holidays : array();
    }

    /**
     * Format date for display
     *
     * @param string $date Date string
     * @return string Formatted date
     */
    private function format_date($date) {
        if (empty($date)) {
            return '';
        }

        $timestamp = strtotime($date);
        return date_i18n(get_option('date_format'), $timestamp);
    }

    /**
     * Render the holidays card shortcode
     *
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    public function render_holidays_card($atts) {
        // Default attributes
        $atts = shortcode_atts(array(
            'limit' => '3',
            'border_radius' => '10px',
            'background_color' => '#ffffff',
            'title_color' => '#333333',
            'text_color' => '#666666',
            'border_color' => '#e0e0e0',
            'title' => __('Hinweis zu unseren Betriebsferien 💇‍♀️🌸', 'bookingpress-holidays-card'),
        ), $atts, 'bookingpress_holidays_card');

        // Get holidays
        $holidays = $this->get_upcoming_holidays($atts['limit']);

        // If no holidays found, return empty string
        if (empty($holidays)) {
            return '';
        }

        // Start output buffering
        ob_start();

        // Custom styles based on shortcode attributes
        $custom_style = sprintf(
            'style="
                border-radius: %s;
                background-color: %s;
                border-color: %s;
            "',
            esc_attr($atts['border_radius']),
            esc_attr($atts['background_color']),
            esc_attr($atts['border_color'])
        );

        $title_style = sprintf(
            'style="color: %s;"',
            esc_attr($atts['title_color'])
        );

        $text_style = sprintf(
            'style="color: %s;"',
            esc_attr($atts['text_color'])
        );

        ?>
        <div class="bpc-holidays-card" <?php echo $custom_style; ?>>
            <h3 class="bpc-holidays-title" <?php echo $title_style; ?>>
                <?php echo esc_html($atts['title']); ?>
            </h3>
            <div class="bpc-holidays-list">
                <div style="text-align: center;">
                <?php
                    $start = $this->format_date($holidays[0]->start_date);
                    $end = $this->format_date($holidays[0]->end_date);
                    
                    echo __('Unser Salon bleibt ', 'bookingpress-holidays-card');
                    // Show end date if it's different from start date
                    if (!empty($end) && $end !== $start) {
                        echo __('vom <strong>', 'bookingpress-holidays-card') . esc_html($start) . __('</strong> bis <strong>', 'bookingpress-holidays-card') . esc_html($end) . __('</strong>', 'bookingpress-holidays-card');
                    } else {
                        echo __('am <strong>', 'bookingpress-holidays-card') . esc_html($start) . __('</strong>', 'bookingpress-holidays-card');
                    }
                    echo __(' geschlossen. <br>', 'bookingpress-holidays-card');
                    echo __('Termine sind wieder ab dem <strong>', 'bookingpress-holidays-card');
                    if (!empty($end)) {
                        echo date('d-m-Y', strtotime('+1 days', strtotime($end)));
                    } else {
                        echo date('d-m-Y', strtotime('+1 days', strtotime($start)));
                    }
                    echo __('</strong> buchbar.', 'bookingpress-holidays-card');
                ?>
                </div>
                <?php if (count($holidays) > 1): ?>
                <div><?php echo esc_html(__('Bevorstehende Schließungstage:', 'bookingpress-holidays-card')); ?></div>
                <?php foreach (array_slice($holidays, 1) as $holiday): ?>
                <div class="bpc-holiday-item" <?php echo $text_style; ?>>
                    <div class="bpc-holiday-name">
                        <span class="bpc-holiday-icon">🗓️</span>
                        <?php echo esc_html($holiday->bookingpress_name); ?>
                    </div>
                    <div class="bpc-holiday-dates">
                        <span class="bpc-holiday-date">
                            <?php
                            $start = $this->format_date($holiday->start_date);
                            $end = $this->format_date($holiday->end_date);

                            echo esc_html($start);

                            // Show end date if it's different from start date
                            if (!empty($end) && $end !== $start) {
                                echo ' - ' . esc_html($end);
                            }
                            ?>
                        </span>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php

        return ob_get_clean();
    }
}

// Initialize the plugin
new BookingPress_Holidays_Card();
