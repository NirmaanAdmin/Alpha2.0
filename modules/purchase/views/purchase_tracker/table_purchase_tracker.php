<?php

defined('BASEPATH') or exit('No direct script access allowed');

$module_name = 'purchase_tracker';
$date_add_filter_name = 'date_add';
$delivery_filter_name = 'delivery';
$project_filter_name = 'projects';
$vendor_filter_name = 'vendors';
$tracker_status_filter_name = 'tracker_status';
$production_status_filter_name = 'production_status';
$pur_orders_filter_name = 'pur_orders';

$aColumns = [
    'goods_receipt_code',
    'pr_order_id',
    'project',
    'commodity_code',
    'description',
    'po_quantities',
    'quantities',
    'remaining_quantities',
    'supplier_name',
    'date_add',
    'imp_local_status',
    'tracker_status',
    'production_status',
    'payment_date',
    'est_delivery_date',
    'delivery_date',
    'remarks',
    'lead_time_days',
    'advance_payment',
    'shop_submission',
    'shop_approval',
    'actual_remarks'
];
$join = [];
$where = [];

if ($this->ci->input->post('day_vouchers')) {
    $day_vouchers = to_sql_date($this->ci->input->post('day_vouchers'));
    $where[] = 'AND date_add <= "' . $day_vouchers . '"';
}

if ($this->ci->input->post('delivery')) {
    $delivery = $this->ci->input->post('delivery');
    if ($delivery == "undelivered") {
        $where[] = 'AND delivery_status = "0"';
    } else if ($delivery == "partially_delivered") {
        $where[] = 'AND delivery_status = "1"';
    } else if ($delivery == "completely_delivered") {
        $where[] = 'AND delivery_status = "2"';
    } else {
        $where[] = 'AND delivery_status = "0"';
    }
}

if (
    $this->ci->input->post('projects')
    && count($this->ci->input->post('projects')) > 0
) {
    $where[] = 'AND project IN (' . implode(',', $this->ci->input->post('projects')) . ')';
}

if (
    $this->ci->input->post('vendors')
    && count($this->ci->input->post('vendors')) > 0
) {
    $where[] = 'AND supplier_name IN (' . implode(',', $this->ci->input->post('vendors')) . ')';
}

if (
    $this->ci->input->post('tracker_status')
    && count($this->ci->input->post('tracker_status')) > 0
) {
    $where[] = 'AND tracker_status IN (' . implode(',', $this->ci->input->post('tracker_status')) . ')';
}

if (
    $this->ci->input->post('production_status')
    && count($this->ci->input->post('production_status')) > 0
) {
    $where[] = 'AND production_status IN (' . implode(',', $this->ci->input->post('production_status')) . ')';
}

if (
    $this->ci->input->post('pur_orders')
    && count($this->ci->input->post('pur_orders')) > 0
) {
    $where[] = 'AND pr_order_id IN (' . implode(',', $this->ci->input->post('pur_orders')) . ')';
}

$date_add_filter_name_value = !empty($this->ci->input->post('day_vouchers')) ? $this->ci->input->post('day_vouchers') : NULL;
update_module_filter($module_name, $date_add_filter_name, $date_add_filter_name_value);

$delivery_filter_name_value = !empty($this->ci->input->post('delivery')) ? $this->ci->input->post('delivery') : NULL;
update_module_filter($module_name, $delivery_filter_name, $delivery_filter_name_value);

$project_filter_name_value = !empty($this->ci->input->post('projects')) ? implode(',', $this->ci->input->post('projects')) : NULL;
update_module_filter($module_name, $project_filter_name, $project_filter_name_value);

$vendor_filter_name_value = !empty($this->ci->input->post('vendors')) ? implode(',', $this->ci->input->post('vendors')) : NULL;
update_module_filter($module_name, $vendor_filter_name, $vendor_filter_name_value);

$tracker_status_filter_name_value = !empty($this->ci->input->post('tracker_status')) ? implode(',', $this->ci->input->post('tracker_status')) : NULL;
update_module_filter($module_name, $tracker_status_filter_name, $tracker_status_filter_name_value);

$production_status_filter_name_value = !empty($this->ci->input->post('production_status')) ? implode(',', $this->ci->input->post('production_status')) : NULL;
update_module_filter($module_name, $production_status_filter_name, $production_status_filter_name_value);

$pur_orders_filter_name_value = !empty($this->ci->input->post('pur_orders')) ? implode(',', $this->ci->input->post('pur_orders')) : NULL;
update_module_filter($module_name, $pur_orders_filter_name, $pur_orders_filter_name_value);

$result = data_tables_purchase_tracker_init($aColumns, $join, $where, [
    'id',
    'unit_id',
    'item_detail_id',
    'type',
    'order_item_type'
]);

$output  = $result['output'];
$rResult = $result['rResult'];

foreach ($rResult as $aRow) {
    $row = [];
    if($aRow['order_item_type'] == 'change_order_item') {
        $order_item_type_value = 'change_order';
    } elseif ($aRow['order_item_type'] == 'order_item') {
        $order_item_type_value = 'pur_order';
    } elseif ($aRow['type'] == 1) {
        $order_item_type_value = 'goods_receipt';
    } else {
        $order_item_type_value = 'pur_order';
    }
    for ($i = 0; $i < count($aColumns); $i++) {
        $_data = $aRow[$aColumns[$i]];
        if ($aColumns[$i] == 'goods_receipt_code') {
            $name = '';
            if (!empty($aRow['goods_receipt_code'])) {
                $name .= '<a href="' . admin_url('warehouse/manage_purchase#' . $aRow['id']) . '" target="_blank">' . $aRow['goods_receipt_code'] . '</a>';
            } else {
                $name .= _l('Update');
            }
            $_data = $name;
        } elseif ($aColumns[$i] == 'pr_order_id') {
            $_data = '<a href="' . admin_url('purchase/purchase_order/' . $aRow['pr_order_id']) . '" target="_blank" style="max-width: 400px; word-wrap: break-word; white-space: pre-wrap; display: inline-block;">' . get_pur_order_name($aRow['pr_order_id']) . '</a>';
        } elseif ($aColumns[$i] == 'project') {
            $_data = get_project_name_by_id($aRow['project']);
        } elseif ($aColumns[$i] == 'commodity_code') {
            $_data = '<div style="width: 200px">' . wh_get_item_variatiom($aRow['commodity_code']) . '</div>';
        } elseif ($aColumns[$i] == 'description') {
            $_data = '<div style="width: 300px">' . html_entity_decode($aRow['description']) . '</div>';
        } elseif ($aColumns[$i] == 'po_quantities') {
            $unit_name = '';
            if (is_numeric($aRow['unit_id'])) {
                $unit_name = (get_unit_type($aRow['unit_id']) != null && isset(get_unit_type($aRow['unit_id'])->unit_name)) ? get_unit_type($aRow['unit_id'])->unit_name : '';
            }
            $_data = number_format((float)$aRow['po_quantities'], 2, '.', '') . ' ' . html_entity_decode($unit_name);
        } elseif ($aColumns[$i] == 'quantities') {
            $unit_name = '';
            if (is_numeric($aRow['unit_id'])) {
                $unit_name = (get_unit_type($aRow['unit_id']) != null && isset(get_unit_type($aRow['unit_id'])->unit_name)) ? get_unit_type($aRow['unit_id'])->unit_name : '';
            }
            $_data = number_format((float)$aRow['quantities'], 2, '.', '') . ' ' . html_entity_decode($unit_name);
        } elseif ($aColumns[$i] == 'remaining_quantities') {
            $unit_name = '';
            if (is_numeric($aRow['unit_id'])) {
                $unit_name = (get_unit_type($aRow['unit_id']) != null && isset(get_unit_type($aRow['unit_id'])->unit_name)) ? get_unit_type($aRow['unit_id'])->unit_name : '';
            }
            $_data = number_format((float)$aRow['remaining_quantities'], 2, '.', '') . ' ' . html_entity_decode($unit_name);
        } elseif ($aColumns[$i] == 'supplier_name') {
            $_data = wh_get_vendor_company_name($aRow['supplier_name']);
        } elseif ($aColumns[$i] == 'date_add') {
            $_data = date('d M, Y', strtotime($aRow['date_add']));
        } elseif ($aColumns[$i] == 'imp_local_status') {
            $imp_local_status = '';
            $imp_local_labels = [
                1 => ['label' => 'danger', 'table' => 'not_set', 'text' => _l('not_set')],
                2 => ['label' => 'success', 'table' => 'imported', 'text' => _l('imported')],
                3 => ['label' => 'info', 'table' => 'local', 'text' => _l('local')],
            ];
            if ($aRow['imp_local_status'] > 0) {
                $status = $imp_local_labels[$aRow['imp_local_status']];
                $imp_local_status = '<span class="inline-block label label-' . $status['label'] . '" id="imp_status_span_' . $aRow['item_detail_id'] . '" task-status-table="' . $status['table'] . '">' . $status['text'];

                $imp_local_status .= '<div class="dropdown inline-block mleft5 table-export-exclude">';
                $imp_local_status .= '<a href="#" class="dropdown-toggle text-dark" id="tableImpLocalStatus-' . $aRow['item_detail_id'] . '" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">';
                $imp_local_status .= '<span data-toggle="tooltip" title="' . _l('ticket_single_change_status') . '"><i class="fa fa-caret-down" aria-hidden="true"></i></span>';
                $imp_local_status .= '</a>';
                $imp_local_status .= '<ul class="dropdown-menu dropdown-menu-right" aria-labelledby="tableImpLocalStatus-' . $aRow['item_detail_id'] . '">';
                foreach ($imp_local_labels as $key => $status) {
                    if ($key != $aRow['imp_local_status']) {
                        $imp_local_status .= '<li>
                    <a href="#" onclick="change_imp_local_status(' . $key . ', ' . $aRow['item_detail_id'] . ', ' . htmlspecialchars(json_encode($order_item_type_value), ENT_QUOTES, 'UTF-8') . '); return false;">
                            ' . $status['text'] . '
                        </a>
                    </li>';
                    }
                }
                $imp_local_status .= '</ul>';
                $imp_local_status .= '</div>';
                $imp_local_status .= '</span>';
            }
            $_data = $imp_local_status;
        } elseif ($aColumns[$i] == 'tracker_status') {
            $tracker_status = '';
            $tracker_status_labels = [
                1 => ['label' => 'danger', 'table' => 'not_set', 'text' => _l('not_set')],
                2 => ['label' => 'info', 'table' => 'SPC', 'text' => 'SPC'],
                3 => ['label' => 'info', 'table' => 'RFQ', 'text' => 'RFQ'],
                4 => ['label' => 'info', 'table' => 'FQR', 'text' => 'FQR'],
                5 => ['label' => 'info', 'table' => 'POI', 'text' => 'POI'],
                6 => ['label' => 'info', 'table' => 'PIR', 'text' => 'PIR'],
            ];
            if ($aRow['tracker_status'] > 0) {
                $status = $tracker_status_labels[$aRow['tracker_status']];
                $tracker_status = '<span class="inline-block label label-' . $status['label'] . '" id="tracker_status_span_' . $aRow['item_detail_id'] . '" task-status-table="' . $status['table'] . '">' . $status['text'];

                $tracker_status .= '<div class="dropdown inline-block mleft5 table-export-exclude">';
                $tracker_status .= '<a href="#" class="dropdown-toggle text-dark" id="tableTrackerStatus-' . $aRow['item_detail_id'] . '" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">';
                $tracker_status .= '<span data-toggle="tooltip" title="' . _l('ticket_single_change_status') . '"><i class="fa fa-caret-down" aria-hidden="true"></i></span>';
                $tracker_status .= '</a>';
                $tracker_status .= '<ul class="dropdown-menu dropdown-menu-right" aria-labelledby="tableTrackerStatus-' . $aRow['item_detail_id'] . '">';
                foreach ($tracker_status_labels as $key => $status) {
                    if ($key != $aRow['tracker_status']) {
                        $tracker_status .= '<li>
                      <a href="#" onclick="change_tracker_status(' . $key . ', ' . $aRow['item_detail_id'] . ', ' . htmlspecialchars(json_encode($order_item_type_value), ENT_QUOTES, 'UTF-8') . '); return false;"> 
                          ' . $status['text'] . '
                      </a>
                  </li>';
                    }
                }
                $tracker_status .= '</ul>';
                $tracker_status .= '</div>';
                $tracker_status .= '</span>';
            }
            $_data = $tracker_status;
        } elseif ($aColumns[$i] == 'production_status') {
            $production_status = '';
            $production_labels = [
                1 => ['label' => 'danger', 'table' => 'not_started', 'text' => _l('not_started')],
                2 => ['label' => 'success', 'table' => 'approved', 'text' => _l('approved')],
                3 => ['label' => 'info', 'table' => 'on_going', 'text' => _l('on_going')],
                4 => ['label' => 'warning', 'table' => 'delivered', 'text' => _l('Delivered')],
            ];
            if ($aRow['production_status'] > 0) {
                $status = $production_labels[$aRow['production_status']];
                $production_status = '<span class="inline-block label label-' . $status['label'] . '" id="status_span_' . $aRow['item_detail_id'] . '" task-status-table="' . $status['table'] . '">' . $status['text'];
                $production_status .= '<div class="dropdown inline-block mleft5 table-export-exclude">';
                $production_status .= '<a href="#" class="dropdown-toggle text-dark" id="tablePurOderStatus-' . $aRow['item_detail_id'] . '" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">';
                $production_status .= '<span data-toggle="tooltip" title="' . _l('ticket_single_change_status') . '"><i class="fa fa-caret-down" aria-hidden="true"></i></span>';
                $production_status .= '</a>';
                $production_status .= '<ul class="dropdown-menu dropdown-menu-right" aria-labelledby="tablePurOderStatus-' . $aRow['item_detail_id'] . '">';
                foreach ($production_labels as $key => $status) {
                    if ($key != $aRow['production_status']) {
                        $production_status .= '<li>
                      <a href="#" onclick="change_production_status(' . $key . ', ' . $aRow['item_detail_id'] . ', ' . htmlspecialchars(json_encode($order_item_type_value), ENT_QUOTES, 'UTF-8') . '); return false;"> 
                          ' . $status['text'] . '
                      </a>
                  </li>';
                    }
                }
                $production_status .= '</ul>';
                $production_status .= '</div>';
                $production_status .= '</span>';
            }
            $_data = $production_status;
        } elseif ($aColumns[$i] == 'payment_date') {
            $_data = '<input type="date" class="form-control payment-date-input"
              value="' . htmlspecialchars($aRow['payment_date']) . '"
              data-id="' . $aRow['item_detail_id'] . '"
              data-type="' . $order_item_type_value . '"
            >';
        } elseif ($aColumns[$i] == 'est_delivery_date') {
            $_data = '<input type="date" class="form-control est-delivery-date-input"
              value="' . htmlspecialchars($aRow['est_delivery_date']) . '"
              data-id="' . $aRow['item_detail_id'] . '"
              data-type="' . $order_item_type_value . '"
            >';
        } elseif ($aColumns[$i] == 'delivery_date') {
            $_data = '<input type="date" class="form-control delivery-date-input"
              value="' . htmlspecialchars($aRow['delivery_date']) . '"
              data-id="' . $aRow['item_detail_id'] . '"
              data-type="' . $order_item_type_value . '"
            >';
        } elseif ($aColumns[$i] == 'remarks') {
            $remarks = $aRow['remarks'];
            $_data = '<textarea style="width: 154px;height: 50px;" 
                class="form-control remarks-input"
                data-id="' . $aRow['item_detail_id'] . '" 
                data-type="' . $order_item_type_value . '"
            >'.htmlspecialchars($remarks).'</textarea>';
        } elseif ($aColumns[$i] == 'lead_time_days') {
            $_data = '<div class="form-group">
                <input type="number" id="lead_time_days" name="lead_time_days" class="form-control" min="0" max="100" 
                   value="' . $aRow['lead_time_days'] . '" 
                   data-id="' . $aRow['item_detail_id'] . '" 
                   data-type="' . $order_item_type_value . '"
                >
            </div>';
        } elseif ($aColumns[$i] == 'advance_payment') {
            $_data = '<div class="form-group">
                <input type="number" id="advance_payment" name="advance_payment" class="form-control" min="0" max="100" 
                   value="' . $aRow['advance_payment'] . '" 
                   data-id="' . $aRow['item_detail_id'] . '" 
                   data-type="' . $order_item_type_value . '"
                >
            </div>';
        } elseif ($aColumns[$i] == 'shop_submission') {
            $_data = '<input type="date" id="shop_submission" name="shop_submission" class="form-control"
               value="' . htmlspecialchars($aRow['shop_submission']) . '"
               data-id="' . $aRow['item_detail_id'] . '"
               data-type="' . $order_item_type_value . '"
            >';
        } elseif ($aColumns[$i] == 'shop_approval') {
            $_data = '<input type="date" id="shop_approval" name="shop_approval" class="form-control"
               value="' . htmlspecialchars($aRow['shop_approval']) . '"
               data-id="' . $aRow['item_detail_id'] . '"
               data-type="' . $order_item_type_value . '"
            >';
        } elseif ($aColumns[$i] == 'actual_remarks') {
            $_data = '<textarea style="width: 154px;height: 50px;" 
                class="form-control" 
                name="actual_remarks"
                data-id="' . $aRow['item_detail_id'] . '" 
                data-type="' . $order_item_type_value . '"
            >'.htmlspecialchars($aRow['actual_remarks']).'</textarea>';
        }

        $row[] = $_data;
    }
    $output['aaData'][] = $row;
}

?>