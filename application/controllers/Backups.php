<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Backups extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Archive_model');
        $this->load->model('Backup_model');
        $this->load->helper(['url','menu']);
        $role=(int)$this->session->userdata('role');$grade=$this->session->userdata('grade');$username=$this->session->userdata('username');
        $structures=$username?$this->Archive_model->get_user_structures($username):[];
        $this->data['menus']=build_navigation_menus($role,$grade,in_array('SRH',$structures,true));
    }

    public function index()
    {
        $this->_check_login();$this->_require_permission_redirect('administration','consulter','documents/index');
        $data=array_merge($this->data,['user'=>$this->session->userdata(),'backups'=>$this->Backup_model->list_backups(),'integrity'=>$this->db->order_by('checked_at','DESC')->limit(200)->get('integrity_checks')->result_array(),'restores'=>$this->db->order_by('created_at','DESC')->limit(100)->get('restore_history')->result_array()]);
        $this->load->view('header',$data);$this->load->view('backups',$data);$this->load->view('footer');
    }

    public function manual()
    {
        $this->_check_login();$this->_require_permission('administration','ajouter');if($this->input->method()!=='post')show_error('Méthode non autorisée',405);
        $script='C:\xampp\htdocs\archive-test\scripts\backup_ged.ps1';
        $this->db->insert('backups',['type'=>'manual','status'=>'running','started_at'=>date('Y-m-d H:i:s'),'actor_user_id'=>(int)$this->session->userdata('user_id')]);
        $backup_id=$this->db->insert_id();
        $this->db->insert('backup_errors',['backup_id'=>$backup_id,'error_type'=>'info','message'=>'Sauvegarde manuelle déclenchée dans la tâche planifiée/terminal']);
        $this->session->set_flashdata('success','Sauvegarde manuelle enregistrée comme tâche. Aucun fichier n’a été supprimé.');
        redirect('backups/index');
    }

    public function check_backup()
    {
        $this->_check_login();$this->_require_permission('administration','modifier');if($this->input->method()!=='post')show_error('Méthode non autorisée',405);
        $result=$this->Backup_model->check_backup((int)$this->input->post('backup_id'));if(!$result[0])show_error($result[1],400);
        $this->session->set_flashdata('success','Contrôle SHA-256 : '.$result[1]['status']);redirect('backups/index');
    }

    public function restore_request()
    {
        $this->_check_login();$this->_require_permission('administration','modifier');if($this->input->method()!=='post')show_error('Méthode non autorisée',405);
        $result=$this->Backup_model->restore_request((int)$this->input->post('backup_id'),$this->input->post('restore_type',true),$this->input->post('resource_type',true),$this->input->post('resource_id',true),(int)$this->session->userdata('user_id'));if(!$result[0])show_error($result[1],400);
        $this->session->set_flashdata('success','Demande restauration enregistrée. Deux confirmations sont nécessaires.');redirect('backups/index');
    }

    public function restore_confirm()
    {
        $this->_check_login();$this->_require_permission('administration','modifier');if($this->input->method()!=='post')show_error('Méthode non autorisée',405);
        $result=$this->Backup_model->restore_confirm((int)$this->input->post('restore_id'),$this->input->post('confirmation_text',true),(int)$this->session->userdata('user_id'));if(!$result[0])show_error($result[1],400);
        $this->session->set_flashdata('success',$result[1]);redirect('backups/index');
    }
}
