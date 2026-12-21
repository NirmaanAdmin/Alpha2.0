<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * General function for all datatables, performs search,additional select,join,where,orders
 * @param  array $aColumns           table columns
 * @param  mixed $sIndexColumn       main column in table for bettter performing
 * @param  string $sTable            table name
 * @param  array  $join              join other tables
 * @param  array  $where             perform where in query
 * @param  array  $additionalSelect  select additional fields
 * @param  string $sGroupBy group results
 * @return array
 */
function data_tables_init($aColumns, $sIndexColumn, $sTable, $join = [], $where = [], $additionalSelect = [], $sGroupBy = '', $searchAs = [], $having = '', $module ='')
{
    $CI          = &get_instance();
    $data      = $CI->input->post();

    /*
     * Paging
     */
    $sLimit = '';
    if ((is_numeric($CI->input->post('start'))) && $CI->input->post('length') != '-1') {
        $sLimit = 'LIMIT ' . intval($CI->input->post('start')) . ', ' . intval($CI->input->post('length'));
    }

    $allColumns = [];

    foreach ($aColumns as $column) {
        // if found only one dot
        if (substr_count($column, '.') == 1 && strpos($column, ' as ') === false) {
            $_column = explode('.', $column);
            if (isset($_column[1])) {
                if (startsWith($_column[0], db_prefix())) {
                    $_prefix = prefixed_table_fields_wildcard($_column[0], $_column[0], $_column[1]);
                    array_push($allColumns, $_prefix);
                } else {
                    array_push($allColumns, $column);
                }
            } else {
                array_push($allColumns, $_column[0]);
            }
        } else {
            array_push($allColumns, $column);
        }
    }

    /*
     * Ordering
     */
    $nullColumnsAsLast = get_null_columns_that_should_be_sorted_as_last();

    $sOrder = '';
if ($CI->input->post('order')) {
    $sOrder = 'ORDER BY ';
    foreach ($CI->input->post('order') as $key => $val) {
        $columnName = $aColumns[intval($data['order'][$key]['column'])];
        $dir        = strtoupper($data['order'][$key]['dir']);
        $type       = $data['order'][$key]['type'] ?? null;

        // Security
        if (!in_array($dir, ['ASC', 'DESC'])) {
            $dir = 'ASC';
        }

        if (strpos($columnName, ' as ') !== false) {
            $columnName = strbefore($columnName, ' as');
        }

        if ((in_array($sTable . '.' . $columnName, $nullColumnsAsLast)
            || in_array($columnName, $nullColumnsAsLast))) {
            $sOrder .= $columnName . ' IS NULL ' . $dir . ', ' . $columnName;
        } else {
            if ($type === 'number') {
                $sOrder .= hooks()->apply_filters('datatables_query_order_column', 'CAST(' . $columnName . ' as SIGNED)', $sTable);
            } elseif ($type === 'date_picker') {
                $sOrder .= hooks()->apply_filters('datatables_query_order_column', 'CAST(' . $columnName . ' as DATE)', $sTable);
            } elseif ($type === 'date_picker_time') {
                $sOrder .= hooks()->apply_filters('datatables_query_order_column', 'CAST(' . $columnName . ' as DATETIME)', $sTable);
            } else {
                $sOrder .= hooks()->apply_filters('datatables_query_order_column', $columnName, $sTable);
            }
        }

        $sOrder .= ' ' . $dir . ', ';
    }

    if (trim($sOrder) == 'ORDER BY') {
        $sOrder = '';
    }

    $sOrder = rtrim($sOrder, ', ');

    // If the $module parameter is set, add custom ordering
    if (!empty($module)) {
        $additionalOrder = '';

        // Add specific ordering logic based on the module value
        if ($module === 'purchase_request') {
            $additionalOrder = '(status = 1) DESC, ';
        } 

        // Prepend additional order conditions
        $sOrder = 'ORDER BY ' . $additionalOrder . ltrim($sOrder, 'ORDER BY ');
    }

    if (
        get_option('save_last_order_for_tables') == '1'
        && $CI->input->post('last_order_identifier')
        && $CI->input->post('order')
    ) {
        $indexedOnly = [];
        foreach ($CI->input->post('order') as $row) {
            $indexedOnly[] = array_values($row);
        }

        $meta_name = $CI->input->post('last_order_identifier') . '-table-last-order';
        update_staff_meta(get_staff_user_id(), $meta_name, json_encode($indexedOnly, JSON_NUMERIC_CHECK));
    }
}

    /*
     * Filtering
     * NOTE this does not match the built-in DataTables filtering which does it
     * word by word on any field. It's possible to do here, but concerned about efficiency
     * on very large tables, and MySQL's regex functionality is very limited
     */
    $sWhere = '';
    if ((isset($data['search'])) && $data['search']['value'] != '') {
        $search_value = $data['search']['value'];
        $search_value = trim($search_value);

        $sWhere             = 'WHERE (';
        $sMatchCustomFields = [];

        // Not working, do not use it
        $useMatchForCustomFieldsTableSearch = hooks()->apply_filters('use_match_for_custom_fields_table_search', 'false');

        for ($i = 0; $i < count($aColumns); $i++) {
            $columnName = $aColumns[$i];
            if (strpos($columnName, ' as ') !== false) {
                $columnName = strbefore($columnName, ' as');
            }

            if (stripos($columnName, 'AVG(') === false && stripos($columnName, 'SUM(') === false) {
                if (($data['columns'][$i]) && $data['columns'][$i]['searchable'] == 'true') {
                    if (isset($searchAs[$i])) {
                        $columnName = $searchAs[$i];
                    }

                    // Custom fields values are FULLTEXT and should be searched with MATCH
                    // Not working ATM
                    if ($useMatchForCustomFieldsTableSearch === 'true' && startsWith($columnName, 'ctable_')) {
                        $sMatchCustomFields[] = $columnName;
                    } else {
                        $sWhere .= 'convert(' . $columnName . ' USING utf8)' . " LIKE '%" . $CI->db->escape_like_str($search_value) . "%' ESCAPE '!' OR ";
                    }
                }
            }
        }

        if (count($sMatchCustomFields) > 0) {
            $s = $CI->db->escape_str($search_value);
            foreach ($sMatchCustomFields as $matchCustomField) {
                $sWhere .= "MATCH ({$matchCustomField}) AGAINST (CONVERT(BINARY('{$s}') USING utf8)) OR ";
            }
        }

        if (count($additionalSelect) > 0) {
            foreach ($additionalSelect as $searchAdditionalField) {
                if (strpos($searchAdditionalField, ' as ') !== false) {
                    $searchAdditionalField = strbefore($searchAdditionalField, ' as');
                }

                if (stripos($columnName, 'AVG(') === false && stripos($columnName, 'SUM(') === false) {
                    // Use index
                    $sWhere .= 'convert(' . $searchAdditionalField . ' USING utf8)' . " LIKE '%" . $CI->db->escape_like_str($search_value) . "%'ESCAPE '!' OR ";
                }
            }
        }

        $sWhere = substr_replace($sWhere, '', -3);
        $sWhere .= ')';
    } else {
        // Check for custom filtering
        $searchFound = 0;
        $sWhere      = 'WHERE (';

        foreach ($aColumns as $i => $column) {
            if (isset($data['columns'][$i]) && $data['columns'][$i]['searchable'] == 'true') {
                $search_value = $data['columns'][$i]['search']['value'];
                $columnName = $column;

                if (strpos($columnName, ' as ') !== false) {
                    $columnName = strbefore($columnName, ' as');
                }

                if ($search_value != '') {
                    // Add condition for current column
                    $likeClause = $CI->db->escape_like_str($search_value);
                    $sWhere .= "convert($columnName USING utf8) LIKE '%$likeClause%' ESCAPE '!' OR ";

                    // Process additional select fields if any
                    if (count($additionalSelect) > 0) {
                        foreach ($additionalSelect as $searchAdditionalField) {
                            $sWhere .= "convert($searchAdditionalField USING utf8) LIKE '%$likeClause%' ESCAPE '!' OR ";
                        }
                    }

                    $searchFound++;
                }
            }
        }

        if ($searchFound > 0) {
            $sWhere = substr_replace($sWhere, '', -3);
            $sWhere .= ')';
        } else {
            $sWhere = '';
        }
    }

    /*
     * SQL queries
     * Get data to display
     */
    $additionalColumns = '';
    if (count($additionalSelect) > 0) {
        $additionalColumns = ',' . implode(',', $additionalSelect);
    }

    $where = implode(' ', $where);

    if ($sWhere == '') {
        $where = trim($where);
        if (startsWith($where, 'AND') || startsWith($where, 'OR')) {
            if (startsWith($where, 'OR')) {
                $where = substr($where, 2);
            } else {
                $where = substr($where, 3);
            }
            $where = 'WHERE ' . $where;
        }
    }

    $join = implode(' ', $join);

    $havingSet = '';
    if (!empty($having)) {
        $havingSet = 'HAVING ' . $having;
    }

    $resultQuery = '
    SELECT ' . str_replace(' , ', ' ', implode(', ', $allColumns)) . ' ' . $additionalColumns . "
    FROM $sTable
    " . $join . "
    $sWhere
    " . $where . "
    $sGroupBy
    $havingSet
    $sOrder
    $sLimit
    ";

    $rResult = hooks()->apply_filters(
        'datatables_sql_query_results',
        $CI->db->query($resultQuery)->result_array(),
        [
            'table' => $sTable,
            'limit' => $sLimit,
            'order' => $sOrder,
        ]
    );

    /* Data set length after filtering */
    $iFilteredTotal = $CI->db->query("
        SELECT COUNT(*) as iFilteredTotal
        FROM $sTable
        " . $join . "
        $sWhere
        " . $where . "
        $sGroupBy
    ")->row()->iFilteredTotal;

    if (startsWith($where, 'AND')) {
        $where = 'WHERE ' . substr($where, 3);
    }

    /* Total data set length */
    $iTotal = $CI->db->query("SELECT COUNT(*) as iTotal from $sTable $join $where")->row()->iTotal;

    return [
        'rResult' => $rResult,
        'output'  => [
            'draw'                 => $data['draw'] ? intval($data['draw']) : 0,
            'iTotalRecords'        => $iTotal,
            'iTotalDisplayRecords' => $iFilteredTotal,
            'aaData'               => [],
        ],
    ];
}

/**
 * Used in data_tables_init function to fix sorting problems when duedate is null
 * Null should be always last
 * @return array
 */
function get_null_columns_that_should_be_sorted_as_last()
{
    $columns = [
        db_prefix() . 'projects.deadline',
        db_prefix() . 'tasks.duedate',
        db_prefix() . 'contracts.dateend',
        db_prefix() . 'subscriptions.date_subscribed',
    ];

    return hooks()->apply_filters('null_columns_sort_as_last', $columns);
}
/**
 * Render table used for datatables
 * @param  array  $headings           [description]
 * @param  string $class              table class / added prefix table-$class
 * @param  array  $additional_classes
 * @return string                     formatted table
 */
/**
 * Render table used for datatables
 * @param  array   $headings
 * @param  string  $class              table class / add prefix eq.table-$class
 * @param  array   $additional_classes additional table classes
 * @param  array   $table_attributes   table attributes
 * @param  boolean $tfoot              includes blank tfoot
 * @return string
 */
function render_datatable($headings = [], $class = '', $additional_classes = [''], $table_attributes = [])
{
    $_additional_classes = '';
    $_table_attributes   = ' ';
    if (count($additional_classes) > 0) {
        $_additional_classes = ' ' . implode(' ', $additional_classes);
    }
    $CI      = &get_instance();
    $browser = $CI->agent->browser();
    $IEfix   = '';
    if ($browser == 'Internet Explorer') {
        $IEfix = 'ie-dt-fix';
    }

    foreach ($table_attributes as $key => $val) {
        $_table_attributes .= $key . '=' . '"' . $val . '" ';
    }

    $table = '<div class="' . $IEfix . '"><table' . $_table_attributes . 'class="dt-table-loading table table-' . $class . '' . $_additional_classes . '">';
    $table .= '<thead>';
    $table .= '<tr>';
    foreach ($headings as $heading) {
        if (!is_array($heading)) {
            $table .= '<th>' . $heading . '</th>';
        } else {
            $th_attrs = '';
            if (isset($heading['th_attrs'])) {
                foreach ($heading['th_attrs'] as $key => $val) {
                    $th_attrs .= $key . '=' . '"' . $val . '" ';
                }
            }
            $th_attrs = ($th_attrs != '' ? ' ' . $th_attrs : $th_attrs);
            $table .= '<th' . $th_attrs . '>' . $heading['name'] . '</th>';
        }
    }
    $table .= '</tr>';
    $table .= '</thead>';
    $table .= '<tbody></tbody>';
    $table .= '</table></div>';
    echo $table;
}

/**
 * Translated datatables language based on app languages
 * This feature is used on both admin and customer area
 * @return array
 */
function get_datatables_language_array()
{
    $lang = [
        'emptyTable'        => preg_replace("/{(\d+)}/", _l('dt_entries'), _l('dt_empty_table')),
        'info'              => preg_replace("/{(\d+)}/", _l('dt_entries'), _l('dt_info')),
        'infoEmpty'         => preg_replace("/{(\d+)}/", _l('dt_entries'), _l('dt_info_empty')),
        'infoFiltered'      => preg_replace("/{(\d+)}/", _l('dt_entries'), _l('dt_info_filtered')),
        'lengthMenu'        => '_MENU_',
        'loadingRecords'    => _l('dt_loading_records'),
        'processing'        => '<div class="dt-loader"></div>',
        'search'            => '<div class="input-group"><span class="input-group-addon"><span class="fa fa-search"></span></span>',
        'searchPlaceholder' => _l('dt_search'),
        'zeroRecords'       => _l('dt_zero_records'),
        'paginate'          => [
            'first'    => _l('dt_paginate_first'),
            'last'     => _l('dt_paginate_last'),
            'next'     => _l('dt_paginate_next'),
            'previous' => _l('dt_paginate_previous'),
        ],
        'aria' => [
            'sortAscending'  => _l('dt_sort_ascending'),
            'sortDescending' => _l('dt_sort_descending'),
        ],
    ];

    return hooks()->apply_filters('datatables_language_array', $lang);
}

/**
 * Function that will parse filters for datatables and will return based on a couple conditions.
 * The returned result will be pushed inside the $where variable in the table SQL
 * @param  array $filter
 * @return string
 */
function prepare_dt_filter($filter)
{
    $filter = implode(' ', $filter);
    if (startsWith($filter, 'AND')) {
        $filter = substr($filter, 3);
    } elseif (startsWith($filter, 'OR')) {
        $filter = substr($filter, 2);
    }

    return $filter;
}
/**
 * Get table last order
 * @param  string $tableID table unique identifier id
 * @return string
 */
function get_table_last_order($tableID)
{
    return htmlentities(get_staff_meta(get_staff_user_id(), $tableID . '-table-last-order'));
}

function data_tables_purchase_tracker_init($aColumns, $join = [], $where = [], $additionalSelect = [], $sGroupBy = '', $having = '')
{
    $CI = &get_instance();
    $data = $CI->input->post();

    /*
     * Paging
     */
    $sLimit = '';
    if ((is_numeric($CI->input->post('start'))) && $CI->input->post('length') != '-1') {
        $sLimit = 'LIMIT ' . intval($CI->input->post('start')) . ', ' . intval($CI->input->post('length'));
    }

    $sTable = "(
        SELECT combined_orders.*
        FROM (
            SELECT 
                gr.id AS id,
                gr.goods_receipt_code,
                gr.supplier_code AS supplier_name,
                gr.buyer_id,
                gr.pr_order_id,
                gr.date_add,
                gr.approval,
                1 AS type,
                gr.project,
                NULL AS order_item_type,
                grd.id AS item_detail_id,
                grd.commodity_code,
                grd.description,
                COALESCE(pod.po_quantities, 0) AS po_quantities,
                grd.quantities,
                (COALESCE(pod.po_quantities, 0) - COALESCE(grd.quantities, 0)) AS remaining_quantities,
                grd.unit_id,
                grd.imp_local_status,
                grd.tracker_status,
                grd.production_status,
                grd.payment_date,
                grd.est_delivery_date,
                COALESCE(grd.delivery_date, gr.date_add) AS delivery_date,
                grd.remarks,
                grd.lead_time_days,
                COALESCE(grd.advance_payment, 0) AS advance_payment,
                grd.shop_submission,
                grd.shop_approval,
                grd.actual_remarks,
                po.delivery_status
            FROM tblgoods_receipt_detail AS grd
            LEFT JOIN tblgoods_receipt AS gr ON gr.id = grd.goods_receipt_id
            LEFT JOIN (
                SELECT pur_order, item_code, SUM(quantity) AS po_quantities
                FROM tblpur_order_detail
                GROUP BY pur_order, item_code
            ) AS pod ON pod.pur_order = gr.pr_order_id AND pod.item_code = grd.commodity_code
            LEFT JOIN tblpur_orders AS po ON po.id = pod.pur_order

            UNION ALL

            SELECT
                po.id AS id,
                '' AS goods_receipt_code,
                po.vendor AS supplier_name,
                po.id AS buyer_id,
                po.id AS pr_order_id,
                po.datecreated AS date_add,
                po.approve_status AS approval,
                2 AS type,
                po.project,
                CASE
                    WHEN cod.id IS NOT NULL THEN 'change_order_item'
                    WHEN pod.id IS NOT NULL THEN 'order_item'
                    ELSE NULL
                END AS order_item_type,
                CASE
                    WHEN cod.id IS NOT NULL THEN cod.id
                    ELSE pod.id
                END AS item_detail_id,
                CASE
                    WHEN cod.id IS NOT NULL THEN cod.item_code
                    ELSE pod.item_code
                END AS commodity_code,
                CASE
                    WHEN cod.id IS NOT NULL THEN cod.description
                    ELSE pod.description
                END AS description,
                CASE
                    WHEN cod.id IS NOT NULL THEN cod.quantity
                    ELSE pod.quantity
                END AS po_quantities,
                0 AS quantities,
                CASE
                    WHEN cod.id IS NOT NULL THEN cod.quantity
                    ELSE pod.quantity
                END AS remaining_quantities,
                CASE
                    WHEN cod.id IS NOT NULL THEN cod.unit_id
                    ELSE pod.unit_id
                END AS unit_id,
                CASE
                    WHEN cod.id IS NOT NULL THEN cod.imp_local_status
                    ELSE pod.imp_local_status
                END AS imp_local_status,
                CASE
                    WHEN cod.id IS NOT NULL THEN cod.tracker_status
                    ELSE pod.tracker_status
                END AS tracker_status,
                CASE
                    WHEN cod.id IS NOT NULL THEN cod.production_status
                    ELSE pod.production_status
                END AS production_status,
                CASE
                    WHEN cod.id IS NOT NULL THEN cod.payment_date
                    ELSE pod.payment_date
                END AS payment_date,
                CASE
                    WHEN cod.id IS NOT NULL THEN cod.est_delivery_date
                    ELSE pod.est_delivery_date
                END AS est_delivery_date,
                CASE
                    WHEN cod.id IS NOT NULL THEN cod.delivery_date
                    ELSE pod.delivery_date
                END AS delivery_date,
                CASE
                    WHEN cod.id IS NOT NULL THEN cod.management_remarks
                    ELSE pod.remarks
                END AS remarks,
                CASE
                    WHEN cod.id IS NOT NULL THEN cod.lead_time_days
                    ELSE pod.lead_time_days
                END AS lead_time_days,
                CASE
                    WHEN cod.id IS NOT NULL THEN COALESCE(cod.advance_payment, 0)
                    ELSE COALESCE(pod.advance_payment, 0)
                END AS advance_payment,
                CASE
                    WHEN cod.id IS NOT NULL THEN cod.shop_submission
                    ELSE pod.shop_submission
                END AS shop_submission,
                CASE
                    WHEN cod.id IS NOT NULL THEN cod.shop_approval
                    ELSE pod.shop_approval
                END AS shop_approval,
                CASE
                    WHEN cod.id IS NOT NULL THEN cod.actual_remarks
                    ELSE pod.actual_remarks
                END AS actual_remarks,
                po.delivery_status
            FROM tblpur_order_detail AS pod
            LEFT JOIN tblpur_orders AS po ON po.id = pod.pur_order
            LEFT JOIN (
                SELECT co1.id, co1.po_order_id
                FROM tblco_orders AS co1
                INNER JOIN (
                    SELECT po_order_id, MAX(id) AS latest_id
                    FROM tblco_orders
                    GROUP BY po_order_id
                ) AS latest_co ON latest_co.latest_id = co1.id
            ) AS co ON co.po_order_id = po.id
            LEFT JOIN tblco_order_detail AS cod ON cod.pur_order = co.id AND cod.item_code = pod.item_code
            WHERE po.status_goods = 0
            GROUP BY po.id, COALESCE(cod.item_code, pod.item_code)
        ) AS combined_orders
    ) AS final_result";

    $allColumns = [];
    foreach ($aColumns as $column) {
        if (strpos($column, ' as ') !== false) {
            // Extract alias and real column name
            $aliasColumn = strbefore($column, ' as');
            $aliasName = strafter($column, ' as ');
            $allColumns[] = "$aliasColumn AS $aliasName";
        } else {
            $allColumns[] = $column;
        }
    }

    /*
     * Ordering
     */
    $sOrder = '';
    if ($CI->input->post('order')) {
        $sOrder = 'ORDER BY ';
        foreach ($CI->input->post('order') as $key => $val) {
            $columnName = $aColumns[intval($data['order'][$key]['column'])];
            $dir = strtoupper($data['order'][$key]['dir']);
            $type = $data['order'][$key]['type'] ?? null;

            if (!in_array($dir, ['ASC', 'DESC'])) {
                $dir = 'ASC';
            }

            if (strpos($columnName, ' as ') !== false) {
                $columnName = strbefore($columnName, ' as');
            }

            if ($type === 'text') {
                $sOrder .= "CONVERT($columnName USING utf8) COLLATE utf8_general_ci $dir, ";
            } elseif ($type === 'number') {
                $sOrder .= "CAST($columnName AS SIGNED) $dir, ";
            } elseif ($type === 'date_picker') {
                $sOrder .= "CAST($columnName AS DATE) $dir, ";
            } elseif ($type === 'date_picker_time') {
                $sOrder .= "CAST($columnName AS DATETIME) $dir, ";
            } else {
                $sOrder .= "$columnName $dir, ";
            }
        }
        $sOrder = rtrim($sOrder, ', ');
    }

    /*
     * Filtering
     */
    $sWhere = '';
    if ((isset($data['search'])) && $data['search']['value'] != '') {
        $search_value = trim($data['search']['value']);
        $sWhere = 'WHERE (';

        foreach ($aColumns as $i => $column) {
            $columnName = strpos($column, ' as ') !== false ? strbefore($column, ' as') : $column;

            if (isset($data['columns'][$i]) && $data['columns'][$i]['searchable'] == 'true') {
                $sWhere .= "CONVERT($columnName USING utf8) LIKE '%" . $CI->db->escape_like_str($search_value) . "%' ESCAPE '!' OR ";
            }
        }

        $sWhere = substr($sWhere, 0, -3) . ')';
    }

    /*
     * SQL Queries
     */
    $additionalColumns = '';
    if (count($additionalSelect) > 0) {
        $additionalColumns = ',' . implode(',', $additionalSelect);
    }

    $where = implode(' ', $where);

    if ($sWhere == '') {
        $where = trim($where);
        if (startsWith($where, 'AND') || startsWith($where, 'OR')) {
            if (startsWith($where, 'OR')) {
                $where = substr($where, 2);
            } else {
                $where = substr($where, 3);
            }
            $where = 'WHERE ' . $where;
        }
    }

    $join = implode(' ', $join);

    $havingSet = '';
    if (!empty($having)) {
        $havingSet = 'HAVING ' . $having;
    }

    $resultQuery = "
    SELECT " . str_replace(' , ', ' ', implode(', ', $allColumns)) . " $additionalColumns
    FROM $sTable
    $join
    $sWhere
    $where
    $sGroupBy
    $havingSet
    $sOrder
    $sLimit
    ";

    $rResult = hooks()->apply_filters(
        'datatables_sql_query_results',
        $CI->db->query($resultQuery)->result_array(),
        [
            'table' => $sTable,
            'limit' => $sLimit,
            'order' => $sOrder,
        ]
    );

    /* Data set length after filtering */
    $iFilteredTotal = $CI->db->query("
        SELECT COUNT(*) as iFilteredTotal
        FROM $sTable
        $join
        $sWhere
        $where
        $sGroupBy
    ")->row()->iFilteredTotal;

    if (startsWith($where, 'AND')) {
        $where = 'WHERE ' . substr($where, 3);
    }

    /* Total data set length */
    $iTotal = $CI->db->query("SELECT COUNT(*) as iTotal FROM $sTable $join $where")->row()->iTotal;

    return [
        'rResult' => $rResult,
        'output' => [
            'draw' => $data['draw'] ? intval($data['draw']) : 0,
            'iTotalRecords' => $iTotal,
            'iTotalDisplayRecords' => $iFilteredTotal,
            'aaData' => [],
        ],
    ];
}