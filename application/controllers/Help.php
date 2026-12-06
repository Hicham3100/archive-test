<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Help extends MY_Controller
{
    private $pdf_path;

    public function __construct()
    {
        parent::__construct();

        if (!$this->session->userdata('user_id')) {
            redirect('auth/login');
        }

        $this->load->model('Archive_model');
        $this->load->helper(['url', 'download', 'menu']);

        $role = (int) $this->session->userdata('role');
        $grade = $this->session->userdata('grade');
        $username = $this->session->userdata('username');
        $structures = $username ? $this->Archive_model->get_user_structures($username) : [];

        $this->data['menus'] = build_navigation_menus(
            $role,
            $grade,
            in_array('SRH', $structures, true)
        );

        $this->pdf_path = APPPATH . 'private_docs' . DIRECTORY_SEPARATOR . 'recueil_procedures.pdf';
    }

    public function index()
    {
        $this->_check_login();

        $language = $this->session->userdata('language') ?: 'french';
        if (!in_array($language, ['french', 'arabic'], true)) {
            $language = 'french';
        }

        $this->lang->load('help', $language);

        $data = array_merge($this->data, [
            'user' => $this->session->userdata(),
            'page_title' => $this->lang->line('help_welcome_title'),
            'help_language' => $language === 'arabic' ? 'ar' : 'fr',
            'help_direction' => $language === 'arabic' ? 'rtl' : 'ltr',
            'pdf_available' => is_file($this->pdf_path)
        ]);

        $this->load->view('header', $data);
        $this->load->view('help/index', $data);
        $this->load->view('footer');
    }

    public function guide()
    {
        $this->_check_login();

        $language = $this->session->userdata('language') ?: 'french';
        if (!in_array($language, ['french', 'arabic'], true)) {
            $language = 'french';
        }

        $this->lang->load('help', $language);

        $data = array_merge($this->data, [
            'user' => $this->session->userdata(),
            'page_title' => $this->lang->line('help_guide_title'),
            'help_language' => $language === 'arabic' ? 'ar' : 'fr',
            'help_direction' => $language === 'arabic' ? 'rtl' : 'ltr'
        ]);

        $this->load->view('header', $data);
        $this->load->view('help/guide', $data);
        $this->load->view('footer');
    }

    public function download_recueil()
    {
        if (!$this->session->userdata('user_id')) {
            redirect('auth/login');
        }

        if (!is_file($this->pdf_path)) {
            show_404();
        }

        force_download(
            'Recueil_Procedures_GED.pdf',
            file_get_contents($this->pdf_path)
        );
    }

    public function download()
    {
        $this->download_recueil();
    }
}
