<?php
class ControllerExtensionModuleVisualize extends Controller {
    private $error = [];

    public function index() {
        $this->load->language('extension/module/visualize');
        $this->document->setTitle($this->language->get('heading_title'));
        $this->load->model('setting/setting');

        if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
            $this->model_setting_setting->editSetting('module_visualize', $this->request->post);
            $this->session->data['success'] = $this->language->get('text_success');
            $this->response->redirect($this->url->link('marketplace/extension', 'type=module&user_token=' . $this->session->data['user_token'], true));
        }

        $data = [
            'heading_title' => $this->language->get('heading_title'),
            'text_edit'     => $this->language->get('text_edit'),
            'text_enabled'  => $this->language->get('text_enabled'),
            'text_disabled' => $this->language->get('text_disabled'),
            'entry_status'  => $this->language->get('entry_status'),
            'button_save'   => $this->language->get('button_save'),
            'button_cancel' => $this->language->get('button_cancel'),
            'user_token'    => $this->session->data['user_token'],
            'error_warning' => $this->error['warning'] ?? '',
            'action'        => $this->url->link('extension/module/visualize', 'user_token=' . $this->session->data['user_token'], true),
            'cancel'        => $this->url->link('marketplace/extension', 'type=module&user_token=' . $this->session->data['user_token'], true),
            'module_visualize_status' => $this->config->get('module_visualize_status'),
            'header'  => $this->load->controller('common/header'),
            'column_left' => $this->load->controller('common/column_left'),
            'footer'  => $this->load->controller('common/footer'),
        ];

        $this->response->setOutput($this->load->view('extension/module/visualize', $data));
    }

    protected function validate() {
        if (!$this->user->hasPermission('modify', 'extension/module/visualize')) {
            $this->error['warning'] = $this->language->get('error_permission');
        }
        return !$this->error;
    }

    public function install() {
        $this->load->model('extension/module/visualize');
        $this->model_extension_module_visualize->installTables();

        $this->load->model('setting/event');
        $this->model_setting_event->addEvent('visualize_cart', 'catalog/model/checkout/cart/getProducts/after', 'extension/module/visualize_cart/addVisualizePrice');

        $this->model_setting_event->addEvent(
            'visualize_add_status',
            'admin/view/catalog/product_form/before',
            'extension/module/visualize/addModuleStatus'
        );
    }

    public function uninstall() {
        $this->load->model('setting/event');
        $this->model_setting_event->deleteEventByCode('visualize_add_status');
        $this->model_setting_event->deleteEventByCode('visualize_cart');
    }

    public function addModuleStatus(&$route, &$data, &$output) {
        $data['module_visualize_status'] = $this->config->get('module_visualize_status') ?? 1;
    }

    // AJAX: Load Visualize tab content
    public function ajaxProductTab() {
        $this->load->language('extension/module/visualize');
        $this->load->model('extension/module/visualize');

        $product_id = isset($this->request->get['product_id']) ? (int)$this->request->get['product_id'] : 0;

        $data['areas'] = $this->model_extension_module_visualize->getProductAreas($product_id);
        $data['fonts'] = $this->model_extension_module_visualize->getFonts($product_id);
        $data['default_text'] = $this->model_extension_module_visualize->getDefaultText($product_id);

        $data['user_token'] = $this->session->data['user_token'];
        $data['product_id'] = $product_id;

        $this->response->setOutput(
            $this->load->view('extension/module/visualize_product', $data)
        );
    }

    public function save_product_tab() {
        $this->load->model('extension/module/visualize');
        $json = [];

        $post = $this->request->post;

        // Validate token
        if (!isset($post['user_token']) || $post['user_token'] != $this->session->data['user_token']) {
            $json['error'] = 'Invalid token session. Please login again.';
        } else {
            $post['product_id'] = isset($post['product_id']) ? (int)$post['product_id'] : 0;

            if ($post['product_id'] <= 0) {
                $json['error'] = 'Product ID is missing or invalid.';
            } else {
                // 🔥 Ensure image_path gets passed to model
                if (!empty($post['areas'])) {
                    foreach ($post['areas'] as &$area) {
                        if (!isset($area['image_path'])) {
                            $area['image_path'] = null;
                        }
                    }
                }

                $this->model_extension_module_visualize->saveProductData($post);
                $json['success'] = true;
            }
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    public function uploadFont() {
        $json = [];
        $post = $this->request->post;

        // Validate token
        if (!isset($post['user_token']) || $post['user_token'] != $this->session->data['user_token']) {
            $json['error'] = 'Invalid token session. Please login again.';
        } elseif (empty($this->request->files['file']['name'])) {
            $json['error'] = 'No file selected';
        } else {
            $file = $this->request->files['file'];
            $allowed = ['ttf','otf','woff','woff2'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed)) {
                $json['error'] = 'Invalid file type';
            } else {
                $filename = time() . '_' . basename($file['name']);
                $target = DIR_IMAGE . 'fonts/' . $filename;

                if (!is_dir(DIR_IMAGE . 'fonts/')) {
                    mkdir(DIR_IMAGE . 'fonts/', 0777, true);
                }

                if (move_uploaded_file($file['tmp_name'], $target)) {
                    $json['success'] = true;
                    $json['file_name'] = $file['name'];
                    $json['file_path'] = 'image/fonts/' . $filename;
                } else {
                    $json['error'] = 'Failed to upload';
                }
            }
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    // 🔥 NEW: Upload Area Image
    public function uploadAreaImage() {
        $json = [];
        $post = $this->request->post;

        if (!isset($post['user_token']) || $post['user_token'] != $this->session->data['user_token']) {
            $json['error'] = 'Invalid token session. Please login again.';
        } elseif (empty($this->request->files['file']['name'])) {
            $json['error'] = 'No file selected';
        } else {
            $file = $this->request->files['file'];
            $allowed = ['jpg','jpeg','png','gif','webp'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed)) {
                $json['error'] = 'Invalid file type';
            } else {
                $filename = time() . '_' . basename($file['name']);
                $target = DIR_IMAGE . 'visualize/' . $filename;

                if (!is_dir(DIR_IMAGE . 'visualize/')) {
                    mkdir(DIR_IMAGE . 'visualize/', 0777, true);
                }

                if (move_uploaded_file($file['tmp_name'], $target)) {
                    $json['success'] = true;
                    $json['file_name'] = $file['name'];
                    $json['file_path'] = 'image/visualize/' . $filename;
                } else {
                    $json['error'] = 'Failed to upload';
                }
            }
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }
}
