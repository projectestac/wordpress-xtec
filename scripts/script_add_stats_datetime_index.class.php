<?php

require_once 'agora_script_base.class.php';

class script_add_stats_datetime_index extends agora_script_base {

    public $title = 'Afegeix l\'índex datetime a la taula d\'estadístiques';
    public $info = 'Afegeix un índex al camp datetime de la taula wp_stats, si encara no hi és. Accelera la recollida d\'estadístiques, '
        . 'l\'esborrament de les estadístiques antigues i el llistat de l\'extensió xtec-stats. Es pot executar més d\'una vegada.';

    protected function _execute($params = []) {
        global $wpdb;

        $table = $wpdb->prefix . 'stats';

        if (!$wpdb->get_var("SHOW TABLES LIKE '$table'")) {
            $this->output("La taula $table no existeix", 'ERROR');
            return false;
        }

        if ($wpdb->get_var("SHOW INDEX FROM `$table` WHERE Column_name = 'datetime' AND Seq_in_index = 1")) {
            $this->output("La taula $table ja té un índex al camp datetime");
            return true;
        }

        // Online DDL: the table can still be read and written while the index is being built
        $result = $wpdb->query("ALTER TABLE `$table` ADD INDEX `datetime` (`datetime`), ALGORITHM=INPLACE, LOCK=NONE");

        if ($result === false) {
            $this->output("No s'ha pogut afegir l'índex a la taula $table: " . $wpdb->last_error, 'ERROR');
            return false;
        }

        $this->output("S'ha afegit l'índex datetime a la taula $table");

        return true;
    }

}
