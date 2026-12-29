<?php

require_once 'agora_script_base.class.php';

class script_remove_old_email_subscribers_tables extends agora_script_base {

    public $title = 'Esborra les taules antigues de l\'Email Subscribers';
    public $info = 'Esborra les taules wp_es_* de la versió 3 de l\'Email Subscribers, que ja no s\'utilitzen perquè les dades es van copiar
                    a les taules wp_ig_*. Si la migració no s\'ha completat, no esborra res. Dels enviaments fets amb la versió 3 es
                    perd la llista de destinataris, però es continuen mostrant als informes.';

    // Version of the database of the plugin in which the migration of the old tables ends.
    private const MIGRATED_VERSION = '4.0.1';

    // es_deliverreport was not migrated. The plugin only reads it, if it exists, to show the recipients of the old campaigns.
    private const TABLES = [
        'es_deliverreport',
        'es_emaillist',
        'es_notification',
        'es_pluginconfig',
        'es_sentdetails',
        'es_subscriber_ips',
        'es_templatetable',
    ];

    protected function _execute($params = []): bool {
        global $wpdb;

        $tables = array_filter(self::TABLES, [$this, 'table_exists']);

        if (!$tables) {
            $this->output('No hi ha cap taula antiga', 'INFO');
            return true;
        }

        // The old tables are the source of the migration, so they can't be deleted until it has finished.
        $version = (string)get_option('ig_es_db_version', '');

        if ($version === '' || version_compare($version, self::MIGRATED_VERSION, '<')) {
            $this->output('La migració de les taules antigues no s\'ha completat (ig_es_db_version: ' . ($version ?: 'no definida') .
                '). No s\'ha esborrat res', 'ERROR');
            return false;
        }

        $success = true;

        foreach ($tables as $table) {
            $table_name = $wpdb->prefix . $table;
            $rows = (int)$wpdb->get_var("SELECT COUNT(*) FROM `$table_name`");

            if ($wpdb->query("DROP TABLE `$table_name`") === false) {
                $this->output("No s'ha pogut esborrar la taula $table_name: $wpdb->last_error", 'ERROR');
                $success = false;
                continue;
            }

            $this->output("S'ha esborrat la taula $table_name ($rows registres)", 'INFO');
        }

        return $success;
    }

    private function table_exists(string $table): bool {
        global $wpdb;

        $table_name = $wpdb->prefix . $table;

        return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table_name))) === $table_name;
    }

}
