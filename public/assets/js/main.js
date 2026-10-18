// FILE: /public/assets/js/main.js
(function () {
    'use strict';

    // Confirmation prompts for destructive forms: <form data-confirm="Are you sure?">
    document.addEventListener('submit', function (e) {
        var form = e.target;
        var message = form.getAttribute('data-confirm');
        if (message && !window.confirm(message)) {
            e.preventDefault();
            return;
        }
        // Prevent double submission (e.g. double-clicking "Pay").
        var buttons = form.querySelectorAll('button[type=submit]');
        setTimeout(function () {
            for (var i = 0; i < buttons.length; i++) { buttons[i].disabled = true; }
        }, 0);
    });

    document.addEventListener('click', function (e) {
        var toggle = e.target.closest('[data-toggle]');
        if (toggle) {
            var target = document.getElementById(toggle.getAttribute('data-toggle'));
            if (target) { target.classList.toggle(toggle.getAttribute('data-class') || 'open'); }
        }
        var add = e.target.closest('[data-add-row]');
        if (add) {
            var tbody = document.getElementById(add.getAttribute('data-add-row'));
            var template = tbody.querySelector('tr');
            var row = template.cloneNode(true);
            var inputs = row.querySelectorAll('input');
            for (var i = 0; i < inputs.length; i++) { inputs[i].value = ''; }
            tbody.appendChild(row);
        }
    });

    // Live total for invoice line items.
    function updateTotal() {
        var out = document.getElementById('items-total');
        if (!out) { return; }
        var total = 0;
        var amounts = document.querySelectorAll('input[name="item_amount[]"]');
        for (var i = 0; i < amounts.length; i++) {
            var v = parseFloat(amounts[i].value);
            if (!isNaN(v)) { total += Math.round(v * 100); }
        }
        out.textContent = (total / 100).toFixed(2);
    }
    document.addEventListener('input', updateTotal);

    // Selecting an invoice fills the payment amount with its open balance.
    var invoiceSelect = document.getElementById('pay-invoice');
    if (invoiceSelect) {
        var fill = function () {
            var opt = invoiceSelect.options[invoiceSelect.selectedIndex];
            var amount = document.getElementById('pay-amount');
            if (opt && opt.getAttribute('data-balance') && amount) { amount.value = opt.getAttribute('data-balance'); }
        };
        invoiceSelect.addEventListener('change', fill);
        fill();
    }

    // Auto-dismiss success messages.
    var ok = document.querySelectorAll('.alert-success');
    for (var j = 0; j < ok.length; j++) {
        (function (el) { setTimeout(function () { el.classList.add('hidden'); }, 6000); })(ok[j]);
    }
})();
