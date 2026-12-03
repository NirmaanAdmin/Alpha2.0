<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Sitephotos_model extends App_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    public function get_staff_projects()
    {
        if (is_admin()) {
            $this->db->select('id, name');
            $this->db->order_by('id', 'ASC');
            return $this->db->get(db_prefix() . 'projects')->result_array();
        }
        $user_id = get_staff_user_id();
        $this->db->select('p.id, p.name');
        $this->db->from(db_prefix() . 'project_members pm');
        $this->db->join(db_prefix() . 'projects p', 'p.id = pm.project_id', 'inner');
        $this->db->where('pm.staff_id', $user_id);
        $this->db->order_by('p.id', 'ASC');
        return $this->db->get()->result_array();
    }

    public function upload_timeline()
    {
        $upload_path = SITEPHOTOS_TIMELINE_UPLOAD_PATH;
        if (!is_dir($upload_path)) {
            if (!mkdir($upload_path, 0755, true)) {
                return 0;
            }
        }
        $project = $this->input->post('project', true);
        $title = $this->input->post('title', true);
        $description = $this->input->post('description', true);

        if (!isset($_FILES['files']) || !isset($_FILES['files']['name']) || empty($_FILES['files']['name'])
        ) {
            return 0;
        }
        $count = count($_FILES['files']['name']);
        $uploaded = 0;
        for ($i = 0; $i < $count; $i++) {
            if (empty($_FILES['files']['name'][$i]) || $_FILES['files']['error'][$i] != UPLOAD_ERR_OK
            ) {
                continue;
            }
            $_FILES['single_file'] = [
                'name'     => $_FILES['files']['name'][$i],
                'type'     => $_FILES['files']['type'][$i],
                'tmp_name' => $_FILES['files']['tmp_name'][$i],
                'error'    => $_FILES['files']['error'][$i],
                'size'     => $_FILES['files']['size'][$i],
            ];
            $config = [
                'upload_path'   => $upload_path,
                'allowed_types' => 'jpg|jpeg|png|gif|webp',
                'max_size'      => 10240,
                'encrypt_name'  => true,
            ];
            $this->load->library('upload');
            $this->upload->initialize($config);
            if ($this->upload->do_upload('single_file')) {
                $file = $this->upload->data();
                $photo_title = !empty($title) ? $title : $file['orig_name'];
                $insert_data = [
                    'file_name'     => $file['file_name'],
                    'original_name' => $file['orig_name'],
                    'title'         => $photo_title,
                    'description'   => !empty($description) ? $description : null,
                    'project_id'    => !empty($project) ? $project : null,
                    'uploaded_by'   => get_staff_user_id(),
                    'uploaded_at'   => date('Y-m-d H:i:s'),
                ];
                $this->db->insert(db_prefix() . 'site_timeline_photos', $insert_data);
                if ($this->db->affected_rows() > 0) {
                    $uploaded++;
                }
            }
        }
        return $uploaded;
    }

    public function listing_timeline()
    {
        $module_name = 'site_timeline_photos';
        $data = $this->input->post();
        $search = isset($data['search']) ? trim($data['search']) : '';
        $projects = isset($data['project']) && is_array($data['project']) ? $data['project'] : [];
        update_module_filter($module_name, 'project', !empty($projects) ? implode(',', $projects) : NULL);
        $staff_projects = $this->get_staff_projects();
        if (empty($staff_projects)) {
            return [];
        }
        $staff_project_ids = array_column($staff_projects, 'id');
        if (!empty($projects)) {
            $projects = array_intersect($projects, $staff_project_ids);
        } else {
            $projects = $staff_project_ids;
        }
        if (empty($projects)) {
            return [];
        }
        if (!empty($search)) {
            $this->db->group_start();
            $this->db->like('title', $search);
            $this->db->or_like('original_name', $search);
            $this->db->group_end();
        }
        $this->db->where_in('project_id', $projects);
        $this->db->order_by('uploaded_at', 'DESC');
        return $this->db->get(db_prefix() . 'site_timeline_photos')->result_array();
    }

    public function get_timeline($id)
    {
        $this->db->where('id', $id);
        return $this->db->get(db_prefix() . 'site_timeline_photos')->row();
    }

    public function get_timeline_detail($id)
    {
        $this->db->where('id', (int) $id);
        $timeline = $this->db->get(db_prefix() . 'site_timeline_photos')->row();
        if (!$timeline) {
            return null;
        }
        $timeline->uploaded_on = !empty($timeline->uploaded_at) ? date('d M, Y h:i A', strtotime($timeline->uploaded_at)) : '';
        $timeline->uploaded_by_name = !empty($timeline->uploaded_by) ? get_last_action_full_name($timeline->uploaded_by) : '';
        return $timeline;
    }

    public function update_timeline($id)
    {
        $input = $this->input->post();
        $data = [
            'title' => !empty($input['edit_title']) ? $input['edit_title'] : NULL,
            'description' => !empty($input['edit_description']) ? $input['edit_description'] : NULL,
            'project_id' => !empty($input['edit_project']) ? $input['edit_project'] : NULL,
        ];
        $this->db->where('id', $id);
        $this->db->update(db_prefix() . 'site_timeline_photos', $data);
        return $this->db->affected_rows() > 0;
    }

    public function delete_timeline($ids)
    {
        if (empty($ids)) {
            return false;
        }
        if (!is_array($ids)) {
            $ids = [$ids];
        }
        $ids = array_map('intval', $ids);
        $ids = array_filter($ids, function ($id) {
            return $id > 0;
        });
        $ids = array_unique($ids);
        if (empty($ids)) {
            return false;
        }
        $this->db->where_in('id', $ids);
        $photos = $this->db->get(db_prefix() . 'site_timeline_photos')->result_array();
        if (empty($photos)) {
            return false;
        }
        foreach ($photos as $photo) {
            if (!empty($photo['file_name'])) {
                $path = SITEPHOTOS_TIMELINE_UPLOAD_PATH . $photo['file_name'];
                if (file_exists($path) && is_file($path)) {
                    unlink($path);
                }
            }
        }
        $this->db->where_in('id', $ids);
        $this->db->delete(db_prefix() . 'site_timeline_photos');
        return $this->db->affected_rows() > 0;
    }

    public function get_timeline_comments($photo_id)
    {
        $current_staff_id = (int) get_staff_user_id();
        $this->db->select('
            c.id,
            c.timeline_photo_id,
            c.staffid,
            c.comment,
            c.created_at,
            c.updated_at,
            s.firstname,
            s.lastname
        ');
        $this->db->from(db_prefix() . 'site_timeline_photo_comments c');
        $this->db->join(db_prefix() . 'staff s', 's.staffid = c.staffid', 'left');
        $this->db->where('c.timeline_photo_id', (int) $photo_id);
        $this->db->order_by('c.created_at', 'ASC');
        $comments = $this->db->get()->result();
        foreach ($comments as &$comment) {
            $comment->staff_name = trim($comment->firstname . ' ' . $comment->lastname);
            $comment->can_edit = ((int) $comment->staffid === $current_staff_id);
            $comment->can_delete = ((int) $comment->staffid === $current_staff_id);
            $comment->created_on = !empty($comment->created_at) ? date('d M, Y h:i A', strtotime($comment->created_at)) : '';
            $comment->updated_on = !empty($comment->updated_at) ? date('d M, Y h:i A', strtotime($comment->updated_at)) : '';
        }
        return $comments;
    }

    public function get_timeline_comment($comment_id)
    {
        $this->db->where('id', (int) $comment_id);
        return $this->db->get(db_prefix() . 'site_timeline_photo_comments')->row();
    }

    public function add_timeline_comment($data)
    {
        $this->db->insert(db_prefix() . 'site_timeline_photo_comments', $data);
        if ($this->db->affected_rows() > 0) {
            return $this->db->insert_id();
        }
        return false;
    }

    public function update_timeline_comment($comment_id, $data)
    {
        $this->db->where('id', (int) $comment_id);
        $this->db->update(db_prefix() . 'site_timeline_photo_comments', $data);
        return $this->db->affected_rows() >= 0;
    }

    public function delete_timeline_comment($comment_id)
    {
        $this->db->where('id', (int) $comment_id);
        $this->db->delete(db_prefix() . 'site_timeline_photo_comments');
        return $this->db->affected_rows() > 0;
    }

    public function get_primary_vendors($data)
    {
        $response = '';
        $this->db->select('id, email');
        $this->db->where_in('userid', $data);
        $pur_contacts = $this->db->get(db_prefix() . 'pur_contacts')->result_array();
        if (!empty($pur_contacts)) {
            $selected_contacts = array_column($pur_contacts, 'id');
            $response = render_select('vendor_contact[]', $pur_contacts, array('id', 'email'), '' . _l('vendor_contact'), $selected_contacts, ['multiple' => 1, 'data-actions-box' => true], [], '', '', false);
        }
        return $response;
    }

    public function share_timeline($data)
    {
        if (empty($data['document_ids'])) {
            return false;
        }
        $document_ids = array_map('intval', (array) $data['document_ids']);
        $document_ids = array_filter($document_ids);
        if (empty($document_ids)) {
            return false;
        }
        $share_to = isset($data['share_to']) ? $data['share_to'] : '';
        $message = isset($data['message']) ? $data['message'] : '';
        $email_sent = false;
        if ($share_to == 'staff') {
            if (!empty($data['staff'])) {
                $staff_ids = array_map('intval', (array) $data['staff']);
                $staff_ids = array_filter($staff_ids);
                $this->db->where_in('staffid', $staff_ids);
                $staff_list = $this->db->get(db_prefix() . 'staff')->result_array();
                foreach ($staff_list as $staff) {
                    if (empty($staff['email'])) {
                        continue;
                    }
                    foreach ($document_ids as $item_id) {
                        $timeline = $this->get_timeline($item_id);
                        $data_send_mail = new stdClass();
                        $data_send_mail->email = trim($staff['email']);
                        $data_send_mail->link = '<a href="'.site_url('download/file/site_timeline_photos/'.$timeline->id).'">' . $timeline->original_name . '</a>';
                        $data_send_mail->message = $message;
                        $template = mail_template('share_timeline', 'sitephotos', $data_send_mail);
                        $template->send();
                        $email_sent = true;
                    }
                }
            }
        }
        if ($share_to == 'vendor') {
            if (!empty($data['vendor_contact'])) {
                $vendor_contacts = array_map('intval', (array) $data['vendor_contact']);
                $vendor_contacts = array_filter($vendor_contacts);
                $this->db->select('id, email');
                $this->db->where_in('id', $vendor_contacts);
                $contacts = $this->db->get(db_prefix() . 'pur_contacts')->result_array();
                if (!empty($contacts)) {
                    foreach ($contacts as $contact) {
                        if (empty($contact['email'])) {
                            continue;
                        }
                        foreach ($document_ids as $item_id) {
                            $timeline = $this->get_timeline($item_id);
                            $data_send_mail = new stdClass();
                            $data_send_mail->email = trim($contact['email']);
                            $data_send_mail->link = '<a href="'.site_url('download/file/site_timeline_photos/'.$timeline->id).'">' . $timeline->original_name . '</a>';
                            $data_send_mail->message = $message;
                            $template = mail_template('share_timeline', 'sitephotos', $data_send_mail);
                            $template->send();
                            $email_sent = true;
                        }
                    }
                }
            }
        }
        return $email_sent;
    }

    public function update_bulk_project($data)
    {
        if (!isset($data['timeline_ids']) || empty($data['timeline_ids'])) {
            return 'Please select at least one timeline.';
        }
        if (!isset($data['bulk_project']) || empty($data['bulk_project'])) {
            return 'Please select a project.';
        }
        $timeline_ids = $data['timeline_ids'];
        if (!is_array($timeline_ids)) {
            $timeline_ids = explode(',', $timeline_ids);
        }
        $timeline_ids = array_map('intval', $timeline_ids);
        $timeline_ids = array_filter($timeline_ids, function ($id) {
            return $id > 0;
        });
        $timeline_ids = array_values(array_unique($timeline_ids));
        if (empty($timeline_ids)) {
            return 'Invalid timeline IDs.';
        }
        $project_id = (int) $data['bulk_project'];
        if ($project_id <= 0) {
            return 'Invalid project selected.';
        }
        $this->db->where_in('id', $timeline_ids);
        $this->db->update(db_prefix() . 'site_timeline_photos', ['project_id' => $project_id]);
        return true;
    }
}

?>