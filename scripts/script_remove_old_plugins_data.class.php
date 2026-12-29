<?php

require_once 'agora_script_base.class.php';

class script_remove_old_plugins_data extends agora_script_base {

    public $title = 'Esborra les dades d\'extensions eliminades';
    public $info = 'Esborra les taules, les opcions i les metadades de les extensions BuddyPress Moderation, BuddyPress Group Email
                    Subscription i BuddyPress Activity Plus, que ja no són al codi. No esborra cap activitat ni cap altre contingut dels
                    usuaris. Es pot executar més d\'una vegada.';

    // The keys are the directories of the plugins. If the directory exists, the data of the plugin is not deleted.
    private const PLUGINS = [
        'bp-moderation' => [
            'tables' => ['bp_mod_contents', 'bp_mod_flags'],
            'options' => ['bp_moderation_db_version', 'bp_moderation_options'],
        ],
        'buddypress-group-email-subscription' => [
            'tables' => ['bpges_queued_items', 'bpges_subscriptions'],
            'options' => [
                'ass_digest_time',
                'ass_weekly_digest',
                '_ges_39_digest_queue_migrated',
                '_ges_39_queued_items_table_created',
                '_ges_39_subscriptions_migrated',
                '_ges_39_subscriptions_table_created',
                '_ges_installed_before_39',
                '_ges_revision_date',
            ],
            'meta' => [
                'usermeta' => ['ass_digest_items'],
                'bp_groups_groupmeta' => ['ass_default_subscription', 'ass_subscribed_users'],
            ],
            'cron' => ['ass_digest_event', 'ass_digest_event_weekly'],
        ],
        'buddypress-activity-plus' => [
            'options' => ['bpfb', 'bpfb_plugin'],
            'meta' => [
                'bp_activity_meta' => ['bpfb_blog_id'],
            ],
        ],
    ];

    private bool $success = true;

    protected function _execute($params = []): bool {
        foreach (self::PLUGINS as $plugin => $data) {
            if (is_dir(WP_PLUGIN_DIR . '/' . $plugin)) {
                $this->output("L'extensió $plugin encara és al codi. No se n'han esborrat les dades", 'WARNING');
                continue;
            }

            $this->output("Extensió $plugin", 'INFO');

            $this->delete_tables($data['tables'] ?? []);
            $this->delete_options($data['options'] ?? []);

            foreach ($data['meta'] ?? [] as $table => $keys) {
                $this->delete_meta($table, $keys);
            }

            foreach ($data['cron'] ?? [] as $hook) {
                if ($events = wp_unschedule_hook($hook)) {
                    $this->output("S'ha esborrat la tasca programada $hook ($events)", 'INFO');
                }
            }
        }

        return $this->success;
    }

    private function delete_tables(array $tables): void {
        global $wpdb;

        foreach (array_filter($tables, [$this, 'table_exists']) as $table) {
            $table_name = $wpdb->prefix . $table;
            $rows = (int)$wpdb->get_var("SELECT COUNT(*) FROM `$table_name`");

            if ($this->query("DROP TABLE `$table_name`", $table_name) !== false) {
                $this->output("S'ha esborrat la taula $table_name ($rows registres)", 'INFO');
            }
        }
    }

    private function delete_options(array $options): void {
        $deleted = array_filter($options, 'delete_option');

        if ($deleted) {
            $this->output('S\'han esborrat les opcions: ' . implode(', ', $deleted), 'INFO');
        }
    }

    private function delete_meta(string $table, array $keys): void {
        global $wpdb;

        // The tables of BuddyPress may not exist.
        if (!$this->table_exists($table)) {
            return;
        }

        $table_name = $wpdb->prefix . $table;

        foreach ($keys as $key) {
            $rows = $this->query($wpdb->prepare("DELETE FROM `$table_name` WHERE `meta_key` = %s", $key), $table_name);

            if ($rows) {
                $this->output("S'han esborrat $rows registres $key de la taula $table_name", 'INFO');
            }
        }
    }

    private function query(string $sql, string $table_name): int|bool {
        global $wpdb;

        $result = $wpdb->query($sql);

        if ($result === false) {
            $this->output("Error a la taula $table_name: $wpdb->last_error", 'ERROR');
            $this->success = false;
        }

        return $result;
    }

    private function table_exists(string $table): bool {
        global $wpdb;

        $table_name = $wpdb->prefix . $table;

        return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table_name))) === $table_name;
    }

}
