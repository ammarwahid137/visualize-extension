<?php
class ModelExtensionModuleVisualize extends Model {
    private $table_fonts = 'visualize_fonts';
    private $table_areas = 'visualize_areas';
    private $table_entries = 'product_visualize_entry';

    public function getProductAreas($product_id) {
        $query = $this->db->query("SELECT * FROM `" . DB_PREFIX . $this->table_areas . "` WHERE product_id='" . (int)$product_id . "'");
        return $query->rows;
    }

    public function getFonts($product_id) {
        $query = $this->db->query("SELECT * FROM `" . DB_PREFIX . $this->table_fonts . "` WHERE product_id='" . (int)$product_id . "'");
        return $query->rows;
    }

    public function getDefaultText($product_id) {
        $query = $this->db->query("SELECT text FROM `" . DB_PREFIX . $this->table_entries . "` WHERE product_id='" . (int)$product_id . "' LIMIT 1");
        return $query->row['text'] ?? '';
    }
}
