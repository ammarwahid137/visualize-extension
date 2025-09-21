<?php
class ModelExtensionModuleVisualize extends Model {
    private $table_fonts = 'visualize_fonts';
    private $table_areas = 'visualize_areas';
    private $table_entries = 'product_visualize_entry';

    public function installTables() {
        $this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . $this->table_fonts . "` (
            `font_id` INT(11) NOT NULL AUTO_INCREMENT,
            `product_id` INT(11) NOT NULL,
            `name` VARCHAR(255) NOT NULL,
            `file_path` VARCHAR(512) NOT NULL,
            PRIMARY KEY (`font_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . $this->table_areas . "` (
            `area_id` INT NOT NULL AUTO_INCREMENT,
            `product_id` INT NOT NULL,
            `name` VARCHAR(255) DEFAULT '',
            `width` INT NOT NULL,
            `height` INT NOT NULL,
            `center_x` INT NOT NULL,
            `center_y` INT NOT NULL,
            `rotation` INT NOT NULL DEFAULT 0,
            `align` VARCHAR(10) NOT NULL DEFAULT 'left',
            `color` VARCHAR(32) NOT NULL DEFAULT '#000000',
            `price_adjust` DECIMAL(15,4) NOT NULL DEFAULT 0,
            `image_path` VARCHAR(512) DEFAULT NULL, -- NEW COLUMN
            PRIMARY KEY (`area_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . $this->table_entries . "` (
            `entry_id` INT(11) NOT NULL AUTO_INCREMENT,
            `product_id` INT(11) NOT NULL,
            `area_id` INT(11) NOT NULL,
            `font_id` INT(11) DEFAULT NULL,
            `text` VARCHAR(512) DEFAULT '',
            PRIMARY KEY (`entry_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    }

    // Admin Product Tab Functions
    public function getProductAreas($product_id) {
        return $this->db->query("SELECT * FROM `" . DB_PREFIX . $this->table_areas . "` WHERE product_id='" . (int)$product_id . "'")->rows;
    }

    public function getFonts($product_id) {
        return $this->db->query("SELECT * FROM `" . DB_PREFIX . $this->table_fonts . "` WHERE product_id='" . (int)$product_id . "'")->rows;
    }

    public function getDefaultText($product_id) {
        $row = $this->db->query("SELECT text FROM `" . DB_PREFIX . $this->table_entries . "` WHERE product_id='" . (int)$product_id . "' LIMIT 1")->row;
        return $row['text'] ?? '';
    }

    public function saveProductData($data) {
        $product_id = (int)($data['product_id'] ?? 0);

        // --- Areas ---
        if (!empty($data['areas'])) {
            $this->db->query("DELETE FROM `" . DB_PREFIX . $this->table_areas . "` WHERE product_id='" . $product_id . "'");
            foreach ($data['areas'] as $area) {
                $name        = isset($area['name']) ? $this->db->escape($area['name']) : '';
                $width       = isset($area['width']) ? (int)$area['width'] : 0;
                $height      = isset($area['height']) ? (int)$area['height'] : 0;
                $center_x    = isset($area['center_x']) ? (int)$area['center_x'] : 0;
                $center_y    = isset($area['center_y']) ? (int)$area['center_y'] : 0;
                $rotation    = isset($area['rotation']) ? (int)$area['rotation'] : 0;
                $align       = isset($area['align']) ? $this->db->escape($area['align']) : '';
                $color       = isset($area['color']) ? $this->db->escape($area['color']) : '';
                $price_adjust = isset($area['price_adjust']) ? (float)$area['price_adjust'] : 0.0;
                $image_path  = isset($area['image_path']) ? $this->db->escape($area['image_path']) : null; // NEW FIELD

                $this->db->query("INSERT INTO `" . DB_PREFIX . $this->table_areas . "` SET
                    product_id='" . $product_id . "',
                    name='" . $name . "',
                    width='" . $width . "',
                    height='" . $height . "',
                    center_x='" . $center_x . "',
                    center_y='" . $center_y . "',
                    rotation='" . $rotation . "',
                    align='" . $align . "',
                    color='" . $color . "',
                    price_adjust='" . $price_adjust . "',
                    image_path=" . ($image_path !== null ? ("'" . $image_path . "'") : "NULL"));
            }
        }

        // --- Fonts ---
        if (!empty($data['fonts'])) {
            $this->db->query("DELETE FROM `" . DB_PREFIX . $this->table_fonts . "` WHERE product_id='" . $product_id . "'");
            foreach ($data['fonts'] as $font) {
                $name      = isset($font['name']) ? $this->db->escape($font['name']) : '';
                $file_path = isset($font['file_path']) ? $this->db->escape($font['file_path']) : '';

                $this->db->query("INSERT INTO `" . DB_PREFIX . $this->table_fonts . "` SET
                    product_id='" . $product_id . "',
                    name='" . $name . "',
                    file_path='" . $file_path . "'");
            }
        }

        // --- Default text ---
        if (isset($data['default_text'])) {
            $text = $this->db->escape($data['default_text']);

            // delete previous entries for this product
            $this->db->query("DELETE FROM `" . DB_PREFIX . $this->table_entries . "` WHERE product_id='" . $product_id . "'");

            // get all areas and fonts for this product
            $areas = $this->db->query("SELECT area_id FROM `" . DB_PREFIX . $this->table_areas . "` WHERE product_id='" . $product_id . "'")->rows;
            $fonts = $this->db->query("SELECT font_id FROM `" . DB_PREFIX . $this->table_fonts . "` WHERE product_id='" . $product_id . "'")->rows;

            foreach ($areas as $area) {
                foreach ($fonts as $font) {
                    $this->db->query("INSERT INTO `" . DB_PREFIX . $this->table_entries . "` SET
                        product_id='" . $product_id . "',
                        area_id='" . (int)$area['area_id'] . "',
                        font_id='" . (int)$font['font_id'] . "',
                        text='" . $text . "'");
                }
            }
        }

    }

}
