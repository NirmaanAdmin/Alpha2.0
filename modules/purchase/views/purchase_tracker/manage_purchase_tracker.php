<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<style>
  .n_width {
    width: 20% !important;
  }

  .dashboard_stat_title {
    font-size: 19px;
    font-weight: bold;
  }

  .dashboard_stat_value {
    font-size: 19px;
  }
</style>
<?php $module_name = 'purchase_tracker'; ?>
<div id="wrapper">
  <div class="content">
    <div class="row">
      <div class="panel_s">
        <div class="panel-body">
          <div class="row">
            <div class="col-md-12" style="padding: 0px;">
              <div class="col-md-12" id="heading">
                <h4 class="no-margin font-bold"><i class="fa fa-shopping-basket" aria-hidden="true"></i> <?php echo _l('client_supply_tracker'); ?></h4>
                <hr />
              </div>
            </div>
            <div class="col-md-12">
              <button class="btn btn-info display-block" type="button" data-toggle="collapse" data-target="#pt-charts-section" aria-expanded="true" aria-controls="pt-charts-section">
                <?php echo _l('Purchase Tracker Charts'); ?> <i class="fa fa-chevron-down toggle-icon"></i>
              </button>
            </div>
          </div>

          <div id="pt-charts-section" class="collapse in">
            <div class="row">
              <div class="col-md-12 mtop20">
                <div class="row">
                  <div class="quick-stats-invoices col-md-3 tw-mb-2 sm:tw-mb-0 n_width">
                    <div class="top_stats_wrapper">
                      <div class="tw-text-neutral-800 mtop5 tw-flex tw-items-center tw-justify-between">
                        <div class="tw-font-medium tw-inline-flex text-neutral-600 tw-items-center tw-truncate">
                          <span class="tw-truncate dashboard_stat_title">Total PO</span>
                        </div>
                        <span class="tw-font-semibold tw-text-neutral-600 tw-shrink-0"></span>
                      </div>
                      <div class="tw-text-neutral-800 mtop15 tw-flex tw-items-center tw-justify-between">
                        <div class="tw-font-medium tw-inline-flex text-neutral-600 tw-items-center tw-truncate">
                          <span class="tw-truncate dashboard_stat_value total_po"></span>
                        </div>
                        <span class="tw-font-semibold tw-text-neutral-600 tw-shrink-0"></span>
                      </div>
                    </div>
                  </div>
                  <div class="quick-stats-invoices col-md-3 tw-mb-2 sm:tw-mb-0 n_width">
                    <div class="top_stats_wrapper">
                      <div class="tw-text-neutral-800 mtop5 tw-flex tw-items-center tw-justify-between">
                        <div class="tw-font-medium tw-inline-flex text-neutral-600 tw-items-center tw-truncate">
                          <span class="tw-truncate dashboard_stat_title">Avg Lead Time (Days)</span>
                        </div>
                        <span class="tw-font-semibold tw-text-neutral-600 tw-shrink-0"></span>
                      </div>
                      <div class="tw-text-neutral-800 mtop15 tw-flex tw-items-center tw-justify-between">
                        <div class="tw-font-medium tw-inline-flex text-neutral-600 tw-items-center tw-truncate">
                          <span class="tw-truncate dashboard_stat_value average_lead_time"></span>
                        </div>
                        <span class="tw-font-semibold tw-text-neutral-600 tw-shrink-0"></span>
                      </div>
                    </div>
                  </div>
                  <div class="quick-stats-invoices col-md-3 tw-mb-2 sm:tw-mb-0 n_width">
                    <div class="top_stats_wrapper">
                      <div class="tw-text-neutral-800 mtop5 tw-flex tw-items-center tw-justify-between">
                        <div class="tw-font-medium tw-inline-flex text-neutral-600 tw-items-center tw-truncate">
                          <span class="tw-truncate dashboard_stat_title">% Delivered (On Time)</span>
                        </div>
                        <span class="tw-font-semibold tw-text-neutral-600 tw-shrink-0"></span>
                      </div>
                      <div class="tw-text-neutral-800 mtop15 tw-flex tw-items-center tw-justify-between">
                        <div class="tw-font-medium tw-inline-flex text-neutral-600 tw-items-center tw-truncate">
                          <span class="tw-truncate dashboard_stat_value percentage_delivered"></span>
                        </div>
                        <span class="tw-font-semibold tw-text-neutral-600 tw-shrink-0"></span>
                      </div>
                    </div>
                  </div>
                  <div class="quick-stats-invoices col-md-3 tw-mb-2 sm:tw-mb-0 n_width">
                    <div class="top_stats_wrapper">
                      <div class="tw-text-neutral-800 mtop5 tw-flex tw-items-center tw-justify-between">
                        <div class="tw-font-medium tw-inline-flex text-neutral-600 tw-items-center tw-truncate">
                          <span class="tw-truncate dashboard_stat_title">% Adv Payments Made</span>
                        </div>
                        <span class="tw-font-semibold tw-text-neutral-600 tw-shrink-0"></span>
                      </div>
                      <div class="tw-text-neutral-800 mtop15 tw-flex tw-items-center tw-justify-between">
                        <div class="tw-font-medium tw-inline-flex text-neutral-600 tw-items-center tw-truncate">
                          <span class="tw-truncate dashboard_stat_value average_advance_payments"></span>
                        </div>
                        <span class="tw-font-semibold tw-text-neutral-600 tw-shrink-0"></span>
                      </div>
                    </div>
                  </div>
                  <div class="quick-stats-invoices col-md-3 tw-mb-2 sm:tw-mb-0 n_width">
                    <div class="top_stats_wrapper">
                      <div class="tw-text-neutral-800 mtop5 tw-flex tw-items-center tw-justify-between">
                        <div class="tw-font-medium tw-inline-flex text-neutral-600 tw-items-center tw-truncate">
                          <span class="tw-truncate dashboard_stat_title">% Shop Dwg Approval</span>
                        </div>
                        <span class="tw-font-semibold tw-text-neutral-600 tw-shrink-0"></span>
                      </div>
                      <div class="tw-text-neutral-800 mtop15 tw-flex tw-items-center tw-justify-between">
                        <div class="tw-font-medium tw-inline-flex text-neutral-600 tw-items-center tw-truncate">
                          <span class="tw-truncate dashboard_stat_value shop_drawings_approval"></span>
                        </div>
                        <span class="tw-font-semibold tw-text-neutral-600 tw-shrink-0"></span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="row mtop20">
              <div class="col-md-6">
                <p class="mbot15 dashboard_stat_title">PO Status Breakdown</p>
                <div style="width: 100%; height: 400px;">
                  <canvas id="barChartPOStatus"></canvas>
                </div>
              </div>
              <div class="col-md-6">
                <p class="mbot15 dashboard_stat_title">Delivery Performance</p>
                <div style="width: 100%; height: 450px;">
                  <canvas id="pieChartDeliveryPerformance"></canvas>
                </div>
              </div>
            </div>
          </div>

          <br />

          <div class="row all_filters">
            <div class="col-md-3">
              <?php
              $input_attr_e = [];
              $input_attr_e['placeholder'] = _l('day_vouchers');
              $date_add = get_module_filter($module_name, 'date_add');
              $date_add_filter_val = '';
              if(!empty($date_add)) {
                if(!empty($date_add->filter_value)) {
                 $date_add_filter_val = date('d-m-Y', strtotime($date_add->filter_value));
                }
              }
              echo render_date_input('date_add', '', $date_add_filter_val, $input_attr_e); ?>
            </div>

            <div class="col-md-3">
              <?php
              $delivery_filter = get_module_filter($module_name, 'delivery');
              $delivery_filter_val = !empty($delivery_filter) ? $delivery_filter->filter_value : '';
              ?>
              <select name="delivery" id="delivery" class="selectpicker" data-live-search="true" data-width="100%" data-none-selected-text="<?php echo _l('delivery_status'); ?>">
                <option value=""></option>
                <option value="undelivered" <?php echo ($delivery_filter_val === 'undelivered') ? 'selected' : ''; ?>><?php echo _l('undelivered'); ?></option>
                <option value="partially_delivered" <?php echo ($delivery_filter_val === 'partially_delivered') ? 'selected' : ''; ?>><?php echo _l('partially_delivered'); ?></option>
                <option value="completely_delivered" <?php echo ($delivery_filter_val === 'completely_delivered') ? 'selected' : ''; ?>><?php echo _l('completely_delivered'); ?></option>
              </select>
            </div>

            <div class="col-md-3 form-group">
              <?php
              $projects_filter = get_module_filter($module_name, 'projects');
              $projects_filter_val = !empty($projects_filter) ? explode(",", $projects_filter->filter_value) : [];
              echo render_select('projects[]', $projects, array('id', 'name'), '', $projects_filter_val, array('data-width' => '100%', 'data-none-selected-text' => _l('project'), 'multiple' => true, 'data-actions-box' => true), array(), 'no-mbot', '', false);
              ?>
            </div>

            <div class="col-md-3 form-group">
              <?php
              $vendors_filter = get_module_filter($module_name, 'vendors');
              $vendors_filter_val = !empty($vendors_filter) ? explode(",", $vendors_filter->filter_value) : [];
              echo render_select('vendors[]', $vendors, array('userid', 'company'), '', $vendors_filter_val, array('data-width' => '100%', 'data-none-selected-text' => _l('vendor'), 'multiple' => true, 'data-actions-box' => true), array(), 'no-mbot', '', false);
              ?>
            </div>

            <div class="col-md-3 form-group">
              <?php
              $tracker_status = get_purchase_tracker_status();
              $tracker_status_filter = get_module_filter($module_name, 'tracker_status');
              $tracker_status_filter_val = !empty($tracker_status_filter) ? explode(",", $tracker_status_filter->filter_value) : [];
              echo render_select('tracker_status[]', $tracker_status, array('id', 'name'), '', $tracker_status_filter_val, array('data-width' => '100%', 'data-none-selected-text' => _l('status'), 'multiple' => true, 'data-actions-box' => true), array(), 'no-mbot', '', false);
              ?>
            </div>

            <div class="col-md-3 form-group">
              <?php
              $production_status = get_purchase_tracker_production_status();
              $production_status_filter = get_module_filter($module_name, 'production_status');
              $production_status_filter_val = !empty($production_status_filter) ? explode(",", $production_status_filter->filter_value) : [];
              echo render_select('production_status[]', $production_status, array('id', 'name'), '', $production_status_filter_val, array('data-width' => '100%', 'data-none-selected-text' => _l('production_status'), 'multiple' => true, 'data-actions-box' => true), array(), 'no-mbot', '', false);
              ?>
            </div>

            <div class="col-md-3 form-group">
              <?php
              $pur_orders_filter = get_module_filter($module_name, 'pur_orders');
              $pur_orders_filter_val = !empty($pur_orders_filter) ? explode(",", $pur_orders_filter->filter_value) : [];
              echo render_select('pur_orders[]', $pur_orders, array('id', 'name'), '', $pur_orders_filter_val, array('data-width' => '100%', 'data-none-selected-text' => _l('Choose From Order'), 'multiple' => true, 'data-actions-box' => true), array(), 'no-mbot', '', false);
              ?>
            </div>

            <div class="col-md-1 form-group">
             <a href="javascript:void(0)" class="btn btn-info btn-icon reset_all_filters">
              <?php echo _l('reset_filter'); ?>
             </a>
            </div>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-md-12" id="small-table">
           <div class="panel_s">
              <div class="panel-body">
                 <?php $table_data = array(
                  _l('Docket code'),
                  _l('Choose From Order'),
                  _l('project'),
                  _l('commodity_code'),
                  _l('description'),
                  _l('po_quantity'),
                  _l('received_quantity'),
                  _l('remaining_quantity'),
                  _l('supplier_name'),
                  _l('day_vouchers'),
                  _l('imported_local'),
                  _l('status'),
                  _l('production_status'),
                  _l('payment_date'),
                  _l('est_delivery_date'),
                  _l('delivery_date'),
                  _l('management_remarks'),
                  _l('lead_time_days'),
                  _l('advance_payment'),
                  _l('shop_drawings_submission'),
                  _l('shop_drawings_approval'),
                  _l('procurement_remarks'),
                 );
                 render_datatable($table_data, 'table_purchase_tracker'); ?>
              </div>
           </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php init_tail(); ?>
<script>
  $(document).ready(function() {
    $('#pt-charts-section').on('shown.bs.collapse', function() {
      $('.toggle-icon').removeClass('fa-chevron-up').addClass('fa-chevron-down');
    });

    $('#pt-charts-section').on('hidden.bs.collapse', function() {
      $('.toggle-icon').removeClass('fa-chevron-down').addClass('fa-chevron-up');
    });
  });
</script>
<?php require 'modules/purchase/assets/js/purchase_tracker_js.php'; ?>
<script src="<?php echo module_dir_url(PURCHASE_MODULE_NAME, 'assets/plugins/charts/chart.js'); ?>?v=<?php echo PURCHASE_REVISION; ?>"></script>
</body>

</html>