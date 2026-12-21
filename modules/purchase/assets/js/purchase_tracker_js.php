<script>

  "use strict";

  var PurchaseTrackerParams = {
    "day_vouchers": "input[name='date_add']",
    "delivery": "select[name='delivery']",
    "projects": "select[name='projects[]']",
    "vendors": "select[name='vendors[]']",
    "tracker_status": "select[name='tracker_status[]']",
    "production_status": "select[name='production_status[]']",
    "pur_orders" : "select[name='pur_orders[]']"
  };

  var table_purchase_tracker = $('.table-table_purchase_tracker');
  initDataTable(table_purchase_tracker, admin_url + 'purchase/table_purchase_tracker', [], [], PurchaseTrackerParams, [9, 'desc']);

  $(document).on('change', 'input[name="date_add"], select[name="delivery"], select[name="projects[]"], select[name="vendors[]"], select[name="tracker_status[]"], select[name="production_status[]"], select[name="pur_orders[]"]' , function() {
    table_purchase_tracker.DataTable().ajax.reload();
    get_purchase_tracker_dashboard();
  });

  $(document).on('click', '.reset_all_filters', function () {
    var filterArea = $('.all_filters');
    filterArea.find('input').val("");
    filterArea.find('select').selectpicker("val", "");
    table_purchase_tracker.DataTable().ajax.reload();
    get_purchase_tracker_dashboard();
  });

  $('select[name="projects[]"]').on('change', function () {
    $('select[name="projects[]"]').selectpicker('refresh');
  });

  $('select[name="vendors[]"]').on('change', function () {
    $('select[name="vendors[]"]').selectpicker('refresh');
  });

  $('select[name="tracker_status[]"]').on('change', function () {
    $('select[name="tracker_status[]"]').selectpicker('refresh');
  });

  $('select[name="production_status[]"]').on('change', function () {
    $('select[name="production_status[]"]').selectpicker('refresh');
  });

  $('select[name="pur_orders[]"]').on('change', function () {
    $('select[name="pur_orders[]"]').selectpicker('refresh');
  });

  get_purchase_tracker_dashboard();

  function get_purchase_tracker_dashboard() {
    "use strict";

    var data = {
      date_add: $('input[name="date_add"]').val(),
      delivery: $('select[name="delivery"]').val(),
      projects: $('select[name="projects[]"]').val(),
      vendors: $('select[name="vendors[]"]').val(),
      tracker_status: $('select[name="tracker_status[]"]').val(),
      production_status: $('select[name="production_status[]"]').val(),
      pur_orders: $('select[name="pur_orders[]"]').val()
    }

    $.post(admin_url + 'purchase/get_purchase_tracker_charts', data).done(function(response){
      response = JSON.parse(response);

      // Update value summaries
      $('.total_po').text(response.total_po);
      $('.average_lead_time').text(response.average_lead_time);
      $('.percentage_delivered').text(response.percentage_delivered+'%');
      $('.average_advance_payments').text(response.average_advance_payments+'%');
      $('.shop_drawings_approval').text(response.shop_drawings_approval+'%');

      // PO Status Breakdown
      var statusBarCtx = document.getElementById('barChartPOStatus').getContext('2d');
      var statusLabels = response.bar_status_name;
      var statusData = response.bar_status_value;

      if (window.barTopPOStatus) {
        barTopPOStatus.data.labels = statusLabels;
        barTopPOStatus.data.datasets[0].data = statusData;
        barTopPOStatus.update();
      } else {
        window.barTopPOStatus = new Chart(statusBarCtx, {
          type: 'bar',
          data: {
            labels: statusLabels,
            datasets: [{
              label: 'Value',
              data: statusData,
              backgroundColor: 'rgba(153, 102, 255, 0.7)',
              borderColor: 'rgba(153, 102, 255, 1)',
              borderWidth: 1
            }]
          },
          options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: {
                display: false
              }
            },
            scales: {
              x: {
                beginAtZero: true,
                title: {
                  display: true,
                  text: 'Value'
                }
              },
              y: {
                ticks: {
                  autoSkip: false
                },
                title: {
                  display: true,
                  text: 'Status'
                }
              }
            }
          }
        });
      }

      // PIE CHART
      var deliveryPerformancePieCtx = document.getElementById('pieChartDeliveryPerformance').getContext('2d');
      var deliveryPerformancePieLabels = response.delivery_performance_labels;
      var deliveryPerformancePieData = response.delivery_performance_values;

      if (window.deliveryPerformancePieChart) {
        deliveryPerformancePieChart.data.labels = deliveryPerformancePieLabels;
        deliveryPerformancePieChart.data.datasets[0].data = deliveryPerformancePieData;
        deliveryPerformancePieChart.update();
      } else {
        window.deliveryPerformancePieChart = new Chart(deliveryPerformancePieCtx, {
          type: 'pie',
          data: {
            labels: deliveryPerformancePieLabels,
            datasets: [{
              data: deliveryPerformancePieData,
              backgroundColor: ['#00008B', '#1E90FF'],
              borderColor: '#fff',
              borderWidth: 1
            }]
          },
          options: {
            responsive: true,
            plugins: {
              legend: {
                position: 'bottom'
              },
              tooltip: {
                callbacks: {
                  label: function(context) {
                    var label = context.label || '';
                    var value = context.formattedValue;
                    return `${label}: ${value}%`;
                  }
                }
              }
            }
          }
        });
      }

    });
  }

  $('body').on('change', '.payment-date-input', function(e) {
    e.preventDefault();
    var rowId = $(this).data('id');
    var paymentDate = $(this).val();
    var type = $(this).data('type');
    $.post(admin_url + 'purchase/update_pt_payment_date', {
      id: rowId,
      payment_date: paymentDate,
      type: type
    }).done(function(response) {
      response = JSON.parse(response);
      if (response.success) {
        alert_float('success', response.message);
        table_purchase_tracker.DataTable().ajax.reload();
      } else {
        alert_float('danger', response.message);
      }
    });
  });

  $('body').on('change', '.est-delivery-date-input', function(e) {
    e.preventDefault();
    var rowId = $(this).data('id');
    var estDeliveryDate = $(this).val();
    var type = $(this).data('type');
    $.post(admin_url + 'purchase/update_pt_est_delivery_date', {
      id: rowId,
      est_delivery_date: estDeliveryDate,
      type: type
    }).done(function(response) {
      response = JSON.parse(response);
      if (response.success) {
        alert_float('success', response.message);
        table_purchase_tracker.DataTable().ajax.reload();
      } else {
        alert_float('danger', response.message);
      }
    });
  });

  $('body').on('change', '.delivery-date-input', function(e) {
    e.preventDefault();
    var rowId = $(this).data('id');
    var DeliveryDate = $(this).val();
    var type = $(this).data('type');
    $.post(admin_url + 'purchase/update_pt_delivery_date', {
      id: rowId,
      delivery_date: DeliveryDate,
      type: type
    }).done(function(response) {
      response = JSON.parse(response);
      if (response.success) {
        alert_float('success', response.message);
        table_purchase_tracker.DataTable().ajax.reload();
      } else {
        alert_float('danger', response.message);
      }
    });
  });

  $('body').on('change', '.remarks-input', function(e) {
    e.preventDefault();
    var rowId = $(this).data('id');
    var remarks = $(this).val();
    var type = $(this).data('type');
    $.post(admin_url + 'purchase/update_pt_remarks', {
      id: rowId,
      remarks: remarks,
      type: type
    }).done(function(response) {
      response = JSON.parse(response);
      if (response.success) {
        alert_float('success', response.message);
        table_purchase_tracker.DataTable().ajax.reload();
      } else {
        alert_float('danger', response.message);
      }
    });
  });

  $('body').on('change', 'input[name="lead_time_days"]', function(e) {
    e.preventDefault();
    var rowId = $(this).data('id');
    var lead_time_days = $(this).val();
    var type = $(this).data('type');
    $.post(admin_url + 'purchase/update_pt_lead_time_days', {
      id: rowId,
      lead_time_days: lead_time_days,
      type: type
    }).done(function(response) {
      response = JSON.parse(response);
      if (response.success) {
        alert_float('success', response.message);
        table_purchase_tracker.DataTable().ajax.reload();
      } else {
        alert_float('danger', response.message);
      }
    });
  });

  $('body').on('change', 'input[name="advance_payment"]', function(e) {
    e.preventDefault();
    var rowId = $(this).data('id');
    var advance_payment = $(this).val();
    var type = $(this).data('type');
    $.post(admin_url + 'purchase/update_pt_advance_payment', {
      id: rowId,
      advance_payment: advance_payment,
      type: type
    }).done(function(response) {
      response = JSON.parse(response);
      if (response.success) {
        alert_float('success', response.message);
        table_purchase_tracker.DataTable().ajax.reload();
      } else {
        alert_float('danger', response.message);
      }
    });
  });

  $('body').on('change', 'input[name="shop_submission"]', function(e) {
    e.preventDefault();
    var rowId = $(this).data('id');
    var shop_submission = $(this).val();
    var type = $(this).data('type');
    $.post(admin_url + 'purchase/update_pt_shop_submission', {
      id: rowId,
      shop_submission: shop_submission,
      type: type
    }).done(function(response) {
      response = JSON.parse(response);
      if (response.success) {
        alert_float('success', response.message);
        table_purchase_tracker.DataTable().ajax.reload();
      } else {
        alert_float('danger', response.message);
      }
    });
  });

  $('body').on('change', 'input[name="shop_approval"]', function(e) {
    e.preventDefault();
    var rowId = $(this).data('id');
    var shop_approval = $(this).val();
    var type = $(this).data('type');
    $.post(admin_url + 'purchase/update_pt_shop_approval', {
      id: rowId,
      shop_approval: shop_approval,
      type: type
    }).done(function(response) {
      response = JSON.parse(response);
      if (response.success) {
        alert_float('success', response.message);
        table_purchase_tracker.DataTable().ajax.reload();
      } else {
        alert_float('danger', response.message);
      }
    });
  });

  $('body').on('change', 'textarea[name="actual_remarks"]', function(e) {
    e.preventDefault();
    var rowId = $(this).data('id');
    var actual_remarks = $(this).val();
    var type = $(this).data('type');
    $.post(admin_url + 'purchase/update_pt_actual_remarks', {
      id: rowId,
      actual_remarks: actual_remarks,
      type: type
    }).done(function(response) {
      response = JSON.parse(response);
      if (response.success) {
        alert_float('success', response.message);
        table_purchase_tracker.DataTable().ajax.reload();
      } else {
        alert_float('danger', response.message);
      }
    });
  });

  function change_production_status(status, id, type) {
    "use strict";
    if (id > 0) {
      $.post(admin_url + 'purchase/change_pt_production_status/' + status + '/' + id + '/' + type)
        .done(function(response) {
          try {
            response = JSON.parse(response);

            if (response.success) {
              var $statusSpan = $('#status_span_' + id);

              // Remove all status-related classes
              $statusSpan.removeClass('label-danger label-success label-info label-warning label-primary label-purple label-teal label-orange label-green label-defaul label-secondaryt');

              // Add the new class and update content
              if (response.class) {
                $statusSpan.addClass('label-' + response.class);
              }
              if (response.status_str) {
                $statusSpan.html(response.status_str + ' ' + (response.html || ''));
              }

              // Display success message
              alert_float('success', response.mess);
              table_purchase_tracker.DataTable().ajax.reload();
            } else {
              // Display warning message if the operation fails
              alert_float('warning', response.mess);
            }
          } catch (e) {
            console.error('Error parsing server response:', e);
            alert_float('danger', 'Invalid server response');
          }
        })
        .fail(function(xhr, status, error) {
          console.error('AJAX Error:', error);
          alert_float('danger', 'Failed to update status');
        });
    }
  }

  function change_imp_local_status(status, id, type) {
    "use strict";
    if (id > 0) {
      $.post(admin_url + 'purchase/change_pt_imp_local_status/' + status + '/' + id + '/' + type)
        .done(function(response) {
          try {
            response = JSON.parse(response);

            if (response.success) {
              var $statusSpan = $('#imp_status_span_' + id);

              // Remove all status-related classes
              $statusSpan.removeClass('label-danger label-success label-info label-warning label-primary label-purple label-teal label-orange label-green label-defaul label-secondaryt');

              // Add the new class and update content
              if (response.class) {
                $statusSpan.addClass('label-' + response.class);
              }
              if (response.status_str) {
                $statusSpan.html(response.status_str + ' ' + (response.html || ''));
              }

              // Display success message
              alert_float('success', response.mess);
              table_purchase_tracker.DataTable().ajax.reload();
            } else {
              // Display warning message if the operation fails
              alert_float('warning', response.mess);
            }
          } catch (e) {
            console.error('Error parsing server response:', e);
            alert_float('danger', 'Invalid server response');
          }
        })
        .fail(function(xhr, status, error) {
          console.error('AJAX Error:', error);
          alert_float('danger', 'Failed to update status');
        });
    }
  }

  function change_tracker_status(status, id, type) {
    "use strict";
    if (id > 0) {
      $.post(admin_url + 'purchase/change_pt_tracker_status/' + status + '/' + id + '/' + type)
        .done(function(response) {
          try {
            response = JSON.parse(response);

            if (response.success) {
              var $statusSpan = $('#tracker_status_span_' + id);

              // Remove all status-related classes
              $statusSpan.removeClass('label-danger label-success label-info label-warning label-primary label-purple label-teal label-orange label-green label-defaul label-secondaryt');

              // Add the new class and update content
              if (response.class) {
                $statusSpan.addClass('label-' + response.class);
              }
              if (response.status_str) {
                $statusSpan.html(response.status_str + ' ' + (response.html || ''));
              }

              // Display success message
              alert_float('success', response.mess);
              table_purchase_tracker.DataTable().ajax.reload();
            } else {
              // Display warning message if the operation fails
              alert_float('warning', response.mess);
            }
          } catch (e) {
            console.error('Error parsing server response:', e);
            alert_float('danger', 'Invalid server response');
          }
        })
        .fail(function(xhr, status, error) {
          console.error('AJAX Error:', error);
          alert_float('danger', 'Failed to update status');
        });
    }
  }

</script>