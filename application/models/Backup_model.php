<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Backup_model extends CI_Model
{
    public function list_backups()
    {
        return $this->db->order_by('id','DESC')->get('backups')->result_array();
    }

    public function get_backup($id)
    {
        return $this->db->get_where('backups',['id'=>(int)$id])->row_array();
    }

    public function register_backup($type,$primary_path,$secondary_path,$zip_sha,$sql_sha,$size,$file_count,$actor_id,$status='completed')
    {
        $this->db->insert('backups',['type'=>in_array($type,['manual','scheduled'],true)?$type:'manual','status'=>$status,'primary_path'=>$primary_path,'secondary_path'=>$secondary_path,'zip_sha256'=>$zip_sha,'sql_sha256'=>$sql_sha,'size_bytes'=>(int)$size,'file_count'=>(int)$file_count,'started_at'=>date('Y-m-d H:i:s'),'completed_at'=>date('Y-m-d H:i:s'),'actor_user_id'=>(int)$actor_id]);
        return $this->db->insert_id();
    }

    public function check_resource($backup_id,$resource_type,$resource_id,$path,$expected_sha,$checked_by)
    {
        $expected=strtolower(trim((string)$expected_sha));
        $actual=null;$status='missing';$details='Fichier introuvable';
        if(is_file($path)){$actual=strtolower(hash_file('sha256',$path));$status=$actual===($expected!==''?$expected:null)?'ok':'corrupted';$details=$status==='ok'?'Empreinte conforme':'Empreinte différente';}
        $this->db->insert('integrity_checks',['backup_id'=>$backup_id?(int)$backup_id:null,'resource_type'=>$resource_type,'resource_id'=>$resource_id?$resource_id:null,'path'=>$path,'expected_sha256'=>$expected!==''?$expected:null,'actual_sha256'=>$actual,'status'=>$status,'details'=>$details,'checked_by'=>(int)$checked_by]);
        return [true,['status'=>$status,'expected'=>$expected,'actual'=>$actual]];
    }

    public function check_backup($backup_id)
    {
        $backup=$this->get_backup($backup_id);if(!$backup)return [false,'Sauvegarde introuvable'];
        $zip=$backup['primary_path'];
        $zipOk=is_file($zip)&&strtolower(hash_file('sha256',$zip))===strtolower($backup['zip_sha256']);
        $sql=dirname($zip).DIRECTORY_SEPARATOR.'id_antique.sql';
        $sqlOk=is_file($sql)&&strtolower(hash_file('sha256',$sql))===strtolower($backup['sql_sha256']);
        $status=$zipOk&&$sqlOk?'ok':'corrupted';
        if(!$zipOk)$this->db->insert('integrity_checks',['backup_id'=>(int)$backup_id,'resource_type'=>'backup_zip','path'=>$zip,'expected_sha256'=>$backup['zip_sha256'],'actual_sha256'=>is_file($zip)?strtolower(hash_file('sha256',$zip)):null,'status'=>'missing','details'=>'ZIP absent ou différent']);
        if(!$sqlOk)$this->db->insert('integrity_checks',['backup_id'=>(int)$backup_id,'resource_type'=>'database_sql','path'=>$sql,'expected_sha256'=>$backup['sql_sha256'],'actual_sha256'=>is_file($sql)?strtolower(hash_file('sha256',$sql)):null,'status'=>'missing','details'=>'SQL absent ou différent']);
        return [true,['status'=>$status,'zip_ok'=>$zipOk,'sql_ok'=>$sqlOk]];
    }

    public function restore_request($backup_id,$restore_type,$resource_type=null,$resource_id=null,$actor_id=null)
    {
        $allowed=['document','database','files','complete'];if(!in_array($restore_type,$allowed,true))return [false,'Type restauration invalide'];
        $backup=$this->get_backup($backup_id);if(!$backup)return [false,'Sauvegarde introuvable'];
        $check=$this->check_backup($backup_id);if(!$check[0]||$check[1]['status']!=='ok')return [false,'Sauvegarde corrompue ou incomplète'];
        $this->db->insert('restore_history',['backup_id'=>(int)$backup_id,'restore_type'=>$restore_type,'resource_type'=>$resource_type,'resource_id'=>$resource_id,'status'=>'pending','actor_user_id'=>(int)$actor_id,'ip_address'=>$this->input->ip_address()]);
        $id=$this->db->insert_id();
        return $id?[true,$id]:[false,'Demande impossible'];
    }

    public function restore_confirm($restore_id,$confirmation_text,$actor_id)
    {
        $restore=$this->db->get_where('restore_history',['id'=>(int)$restore_id])->row_array();if(!$restore)return [false,'Restauration introuvable'];
        if(strtoupper(trim((string)$confirmation_text))!=='RESTAURATION')return [false,'Texte de confirmation requis'];
        if((int)$restore['first_confirmation_by']===0||$restore['first_confirmation_by']===null){
            $this->db->update('restore_history',['confirmation_text'=>strtoupper(trim((string)$confirmation_text)),'status'=>'confirmed','first_confirmation_by'=>(int)$actor_id,'first_confirmed_at'=>date('Y-m-d H:i:s')],['id'=>(int)$restore_id]);
            return [true,'Première confirmation enregistrée'];
        }
        if((int)$restore['first_confirmation_by']===(int)$actor_id)return [false,'Deuxième confirmation par un autre utilisateur requise'];
        $this->db->update('restore_history',['status'=>'confirmed','second_confirmation_by'=>(int)$actor_id,'second_confirmed_at'=>date('Y-m-d H:i:s')],['id'=>(int)$restore_id]);
        return [true,'Deux confirmations enregistrées — restauration toujours bloquée jusqu’à validation technique'];
    }

    public function cleanup_old_backups()
    {
        return [true,0];
    }
}
