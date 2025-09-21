<?php
class ControllerExtensionModuleVisualize extends Controller {
    public function index($product_id = 0) {
        if (is_array($product_id)) {
            $product_id = (int)($product_id[0] ?? 0);
        } else {
            $product_id = (int)$product_id;
        }

        if (!$product_id) return '';

        $this->load->model('extension/module/visualize');
        $this->load->model('catalog/product');
        $this->load->model('tool/image');

        $product = $this->model_catalog_product->getProduct($product_id);

        $data['product'] = [
            'image' => $product['image'] ? $this->model_tool_image->resize($product['image'], 500, 500) : '',
            'price' => $product['price']
        ];

        $data['product_id'] = $product_id;
        $data['areas'] = $this->model_extension_module_visualize->getProductAreas($product_id);
        $data['fonts'] = $this->model_extension_module_visualize->getFonts($product_id);
        $data['default_text'] = $this->model_extension_module_visualize->getDefaultText($product_id);

        return $this->load->view('extension/module/visualize_product', $data);
    }
}
