<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pay Role Processing</title>
    <link rel="stylesheet" href="<?= base_url('asset/css/payroll.css') ?>">
</head>

<body>
    <?= view('navbar/sidebar') ?>
    <div class="container payrole-container">
        <div class="header payrole-header">
            <h3>PayRole</h3>
        </div>
        <div class="body payrole-body">
            <div class="body-table-header">
                <div id='date_selection_container'>
                    <div class="input-box">
                        <label for="oe-month-selecting">Month</label>
                        <select name="oe-month-selecting" id="oe-month-selecting">

                        </select>
                    </div>
                    <div class="input-box">
                        <label for="oe-year-selecting">Year</label>
                        <select name="oe-year-selecting" id="oe-year-selecting">

                        </select>
                    </div>
                    <button class="h-btn" id="date_selection_submit-btn">Search</button>
                </div>
                <button class="h-btn" id="showSelectedBtn">Show Selected Only</button>
                <button class="h-btn" id="showAllBtn">Show All</button>
                <p>Total: <strong class="total-selected-amount">0</strong></p>
            </div>
            <div class="body table-body">
                <table id="attendanceTable">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="checkAll" /></th>
                            <th>ID</th>
                            <th>Name</th>
                            <!-- <th>Total work </br> Minutes</th> -->
                            <th>Present</th>
                            <th>Absent</th>
                            <th>Compensation</th>
                            <th>Lop Days</th>
                            <!-- <th>OD</th> -->
                            <!-- <th>WFH</th> -->
                            <!-- <th>otherSaterday</th> -->
                            <!-- <th>Not Applied</th> -->
                            <!-- <th>Rejected Leave</th> -->
                            <!-- <th>Approved Leave</th> -->
                            <th>Sortfall</th>
                            <th>Actual hours</th>
                            <th>Expected hours</th>
                            <!-- <th>perday Salary</th> -->
                            <th>Permission Hours</th>
                            <th>Current Salery</th>
                            <th>Additional <br> Pay</th>
                            <th>Dedection</th>
                            <th>Payable Days</th>
                            <th>Total Salary</th>
                        </tr>
                    </thead>
                    <tbody>

                    </tbody>
                </table>
                <button id="generateNEFTBtn">Generate NEFT</button>
            </div>
        </div>
    </div>

    <!-- POPUP -->
    <div class="overflow"></div>
    <div class="pop-up pop-additionalpay-container">
        <div class="popup-cont">
            <h4 id="popup-header"></h4>
            <input type="hidden" name="popup_transaction_type" id="popup_transaction_type">
            <form action="#" class="popup-details popup-amount-form" id="popup-amount-form">
                <input type="hidden" name="popup-emp-id" id="popup-emp-id">
                <div class="popup-empname">Name : <strong><span id="nameoftheemployee"></span></strong></div>
                <div class="popup-paytype-select">
                    <label for="popup-pay-type">Type Of Pay</label>
                    <select name="popup-pay-type" id="popup-pay-type">

                    </select>
                    <div class="error" id="error_popup-pay-type"></div>
                </div>
                <div class="popup-amount-container">
                    <label for="popup-amout-input">Amount</label>
                    <input type="number" name="popup-amout-input" id="popup-amout-input">
                    <input type="number" name="popup-balence-amout-input" id="popup-balence-amout-input" disabled>
                    <div class="error" id='error-popup-amount-input'></div>
                </div>
                <div class="popup-description-container">
                    <label for="popup-additional-pay-description">Description</label>
                    <textarea name="popup-additional-pay-description" id="popup-additional-pay-description"></textarea>
                    <div class="error" id='error_popup-pay-decription'></div>
                </div>
                <button class="popup-additional-submit-btn" id='popup_add_amount_submit_btn'>submit</button>
            </form>
        </div>
    </div>
    <div id="popup-message" class="popup-box" style="display:none;"></div>

    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">

    <!-- jQuery (needed for DataTables) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script>
        // loadmonthandyear();

        $(document).ready(function() {

            $.ajax({
                url: '<?= base_url() ?>/payrole/loadmonthandyear',
                method: 'GET',
                success: function(responce) {
                    $('#oe-month-selecting').empty();
                    $('#oe-year-selecting').empty();

                    const month = responce.months;
                    const year = responce.years;

                    month.forEach((month, index) => {
                        let selected = responce.selectedmonth == index + 1 ? 'selected' : '';
                        $('#oe-month-selecting').append(`
                            <option value='${index+1}' ${selected}>${month}</option>
                        `)
                    })
                    year.forEach((y, index) => {
                        let selected = responce.selectedyear == y ? 'selected' : '';
                        $('#oe-year-selecting').append(`
                            <option  value='${y}' ${selected}>${y}</option>
                        `)
                    })
                    loadpayroletable();

                    console.log($('#oe-month-selecting').val());
                    console.log($('#oe-year-selecting').val());

                }
            })
        })


        $(document).on('click', '#date_selection_submit-btn', function(e) {
            e.preventDefault();
            loadpayroletable();
        })


        // setInterval(function(){
        //     loadpayroletable();
        // }, 2000)

        function loadpayroletable() {
            $('#attendanceTable tbody').empty()

            let month = $('#oe-month-selecting').val();
            let year = $('#oe-year-selecting').val();

            console.log($('#oe-month-selecting').val());
            console.log($('#oe-year-selecting').val());
            // console.log('method Called...')
            $.ajax({
                url: `<?= base_url() ?>/payrole/getattendance/${month}/${year}`,
                method: 'GET',
                success: function(responce) {
                    console.log(responce);
                   

                    if ($.fn.DataTable.isDataTable('#attendanceTable')) {
                        $('#attendanceTable').DataTable().destroy();
                    }

                    console.log(responce);
                    const tableBody = $('#attendanceTable tbody');
                    tableBody.empty();
                    const data = Object.values(responce.data);
                    const month = responce.monthdays;

                    let rowsHtml = '';

                    data.forEach((row, index) => {
                        rowsHtml += `
            <tr>
                <td><input type="checkbox" class="rowCheckbox" data-empid="${row.emp_id}" data-name="${row.name}" data-netpay="${row.netpay}" data-ac="${row.account_no}" data-ifsc="${row.ifsc}" /></td>
                <td>${row.emp_id}</td>
                <td>${row.name}</td>
                <td>${row.presentDays}</td>
                <td>${row.absentDays}</td>
                <td>${row.compensation}</td>
                <td>${row.lop_days}</td>
                <td>${row.sortfall}</td>
                <td>${row.actual_present}</td>
                <td>${row.totalOEHours}</td>
                <td>${row.permission_hours}</td>
                <td>₹${row.currecnt_salary}</td>
                <td>
                    <a href="#" class="payroll-addition-pay-btn" data-id="${row.emp_id}" data-name="${row.name}">
                        ₹${row.additional || '0.00'}
                    </a>
                    <div class="hover-popup">
                        ${row.additional_data?.map(item => 
                            `<strong>${item.type}:</strong> ₹${item.payed || '0.00'}`
                        ).join('<br>') || 'No data'}
                    </div>
                </td>
                <td>
                    <a href='#' class='payroll-dedection-btn' data-id='${row.emp_id}' data-name='${row.name}'>
                        ₹${row.deduction || 0}
                    </a>
                    <div class="hover-popup">
                        ${row.deduction_data?.map(item => 
                            `<strong>${item.type}:</strong> ₹${item.payed || '0.00'}`
                        ).join('<br>') || 'No data'}
                    </div>    
                </td>
                <td>${(month + row.compensation) - row.lop_days}</td>
                <td>₹${row.netpay}</td>
            </tr>
        `;
                    });

                    tableBody.empty().append(rowsHtml); // ✅ now append all at once

                    // ✅ Reinitialize DataTable after all rows are in place
                    if ($.fn.DataTable.isDataTable('#attendanceTable')) {
                        $('#attendanceTable').DataTable().destroy();
                    }
                    $('#attendanceTable').DataTable({
                        paging: false,
                        info: false,
                        lengthChange: false,
                        searching: true,
                        ordering: true
                    });
                }
            });

        }


        //showing popup
        $(document).on('click', '.payroll-addition-pay-btn, .payroll-dedection-btn', function() {

            $('#popup-amout-input').prop('disabled', true);

            $('#popup-amount-form').trigger('reset');

            $('.pop-up').fadeIn();
            $('.overflow').fadeIn();

            const currentClass = $(this).attr('class');

            let id = $(this).data('id');
            let name = $(this).data('name');

            $('#popup-header').text('');
            $('#nameoftheemployee').text('');
            $('#popup-emp-id').val('');
            $('#popup-balence-amout-input').val('');
            $('#popup_transaction_type').val('');


            $('#nameoftheemployee').text(name);
            $('#popup-emp-id').val(id);

            if (currentClass == 'payroll-addition-pay-btn') {
                $('#popup-header').text('Additional Pay');
                $('#popup_transaction_type').val('0');
            } else {
                $('#popup-header').text('Dedection Pay');
                $('#popup_transaction_type').val('1');
            }

            $.ajax({
                url: '<?= base_url() ?>/payrole/loadtypeofpays/',
                method: 'GET',
                success: function(response) {
                    let select = $('#popup-pay-type'); // Your <select> tag ID
                    select.empty(); // Optional: clear previous options
                    select.append('<option value="" selected disabled>Select Payment Type</option>'); // Default option

                    $.each(response, function(value, text) {
                        select.append(`<option value="${value}">${text}</option>`);
                    });
                },
                error: function() {
                    alert('Failed to load payment types.');
                }
            })

        })


        // load pay type 
        $(document).on('change', '#popup-pay-type', function() {

            let type = $(this).val();
            if (!type) {
                $('#popup-amout-input').prop('disabled', true);
            }
            $('#popup-amout-input').prop('disabled', false);

            let emp_id = $('#popup-emp-id').val();
            $('#popup-balence-amout-input').val('');
            let transaction_type = $('#popup_transaction_type').val();

            $.ajax({
                url: '<?= base_url() ?>/payrole/get_additional_pay_details',
                method: 'POST',
                data: {
                    type: type,
                    emp_id: emp_id
                },
                success: function(responce) {

                    if (responce.status == 'error') {
                        alert('❗Somthing went Rong : Datas not sended.')
                    }

                    if (responce.status == 'success') {
                        let amount = responce.data != null ? responce.data : 0;
                        $('#popup-balence-amout-input').val(amount);
                        $('#popup-balence-amout-input').attr('data-original', amount);
                    }
                }
            })
        })

        // live calculation in exist amount and entered amount
        $(document).ready(function() {
            $('#popup-amout-input').on('input', function() {
                let inputVal = $(this).val();
                let entered_val = parseFloat(inputVal);
                let exist_val = parseFloat($('#popup-balence-amout-input').attr('data-original')) || 0; // store original value
                let trans = $('#popup_transaction_type').val();

                $('.error-popup-amount-input').text(''); // Clear previous error

                if (inputVal === '') {
                    // Input is empty – reset to original value
                    $('#popup-balence-amout-input').val(exist_val);
                    return;
                }

                if (trans === '0') {
                    // Addition
                    $('#popup-balence-amout-input').val(exist_val + entered_val);
                } else {
                    // Subtraction
                    if (exist_val >= entered_val) {
                        $('#popup-balence-amout-input').val(exist_val - entered_val);
                    } else {
                        $('.error-popup-amount-input').text('Invalid Amount, Please Check');
                        $(this).val('');
                        $('#popup-balence-amout-input').val(exist_val); // Reset to original
                    }
                }
            });

            // Store original value when modal/input loads
            $('#popup-balence-amout-input').each(function() {
                $(this).attr('data-original', $(this).val());
            });
        });



        // submiting additional pay
        $(document).on('click', '#popup_add_amount_submit_btn', function(e) {
            e.preventDefault();

            let emp_id = $('#popup-emp-id').val();
            let type = $('#popup-pay-type').val();
            let amount = parseFloat($('#popup-amout-input').val()) || 0; // ensure it's a number
            let note = $('#popup-additional-pay-description').val();
            let trans = $('#popup_transaction_type').val() == 0 ? 'Credit' : 'Debit';


            let isempty = false;

            if (!amount) {
                $('#error-popup-amount-input').text('Enter Amount.');
                isempty = true;
            }
            if (!note) {
                $('#error_popup-pay-decription').text('Enter Description.');
                isempty = true;
            }
            if (!type) {
                $('#error_popup-pay-type').text('Select Type.');
                isempty = true;
            }
            if (isempty) return;

            console.log(`${emp_id} , ${type}, ${amount}, ${note}, ${trans}`)
            // return;

            $.ajax({
                url: '<?= base_url('/payrole/savepayments') ?>',
                type: 'POST',
                data: {
                    empid: emp_id,
                    type: type,
                    amount: amount,
                    note: note,
                    trans: trans,
                    payment: 'salary'
                },
                // contentType: 'application/x-www-form-urlencoded; charset=UTF-8', // 👈 Add this
                // processData: true, // 👈 Ensures jQuery formats it correctly
                success: function(response) {
                    if (response.status === 'success') {
                        loadpayroletable();
                        showPopup('Payment saved successfully', 'success');
                        $('#popup-amount-form').trigger('reset');

                    } else if (response.status === 'no_open_balance') {
                        showPopup('No open balance found for deduction.', 'error');
                    } else {
                        showPopup('Error saving payment. Please try again.', 'error');
                    }
                },
                error: function(err) {
                    console.log(err);
                    showPopup('Server error occurred.', 'error');
                }
            });
        });



        function showPopup(message, type = 'success') {
            const popup = $('#popup-message');
            popup.removeClass('error').removeClass('success'); // reset
            popup.addClass(type === 'error' ? 'error' : 'success'); // apply class
            popup.text(message).fadeIn();

            setTimeout(() => {
                popup.fadeOut();
            }, 3000); // hide after 3 seconds
        }

        $(document).on('click', '.overflow, .popup-close-btn', function() {
            $('.pop-up').fadeOut();
            $('.overflow').fadeOut();
        })

        // check Box
        $(document).on('change', '#checkAll', function() {
            $('.rowCheckbox').prop('checked', $(this).prop('checked'));
        });

        $('#showSelectedBtn').on('click', function() {
            $('#attendanceTable tbody tr').each(function() {
                const checkbox = $(this).find('.rowCheckbox');
                if (!checkbox.is(':checked')) {
                    $(this).hide();
                } else {
                    $(this).show();
                }
            });
        });

        $('#showAllBtn').on('click', function() {
            $('#attendanceTable tbody tr').show();
        });



        // generate NEFT
        $(document).ready(function() {
            $('#generateNEFTBtn').on('click', function() {
                sendRequest('generateNeftDocument', 'NEFT_Report.docx');
                sendRequest('generateNeftExcel', 'NEFT_Report.xlsx');
            });
        })

        $(document).on('change', '.rowCheckbox, #checkAll', function() {
            $('.total-selected-amount').text('');
            let total = 0;
            $('.rowCheckbox:checked').each(function() {
                total += $(this).data('netpay');
            });
            $('.total-selected-amount').text(total);

        })

        function sendRequest(endpoint, filename) {
            const selectedEmployees = [];

            $('.rowCheckbox:checked').each(function() {
                selectedEmployees.push({
                    emp_id: $(this).data('empid'),
                    name: $(this).data('name'),
                    netpay: $(this).data('netpay'),
                    account: $(this).data('ac'),
                    ifsc: $(this).data('ifsc')
                });
            });

            if (selectedEmployees.length === 0) {
                alert("Please select at least one employee.");
                return;
            }

            $.ajax({
                url: `<?= base_url() ?>/payrole/${endpoint}`,
                method: 'POST',
                data: {
                    data: selectedEmployees
                },
                xhrFields: {
                    responseType: 'blob'
                },
                success: function(blob, status, xhr) {
                    const disposition = xhr.getResponseHeader('Content-Disposition');
                    let finalFilename = filename;

                    if (disposition && disposition.indexOf('filename=') !== -1) {
                        finalFilename = disposition.split('filename=')[1].replace(/['"]/g, '');
                    }

                    const link = document.createElement('a');
                    link.href = window.URL.createObjectURL(blob);
                    link.download = finalFilename;
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                },
                error: function(xhr, status, error) {
                    console.error('Download failed:', error);
                }
            });
        }
    </script>

</body>

</html>