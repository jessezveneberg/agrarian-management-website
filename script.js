document.addEventListener('DOMContentLoaded', function() {
    // Form validation
    const forms = document.querySelectorAll('form:not(.filter-form)');
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            let valid = true;
            const inputs = form.querySelectorAll('input[required], select[required]');
            inputs.forEach(input => {
                if (!input.value.trim()) {
                    valid = false;
                    input.style.borderColor = 'red';
                } else {
                    input.style.borderColor = '#ccc';
                }
            });

            const numbers = form.querySelectorAll('input[type="number"]');
            numbers.forEach(number => {
                if (number.value && number.value < number.min) {
                    valid = false;
                    number.style.borderColor = 'red';
                }
            });

            const emails = form.querySelectorAll('input[type="email"]');
            emails.forEach(email => {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (email.value && !emailRegex.test(email.value)) {
                    valid = false;
                    email.style.borderColor = 'red';
                }
            });

            if (!valid) {
                event.preventDefault();
                alert('Будь ласка, заповніть усі обов’язкові поля коректно!');
            }
        });
    });

    // Table sorting
    const tables = document.querySelectorAll('.sortable');
    tables.forEach(table => {
        const headers = table.querySelectorAll('th[data-sort]');
        headers.forEach(header => {
            header.addEventListener('click', () => {
                const sortKey = header.dataset.sort;
                const currentUrl = new URL(window.location);
                const currentSort = currentUrl.searchParams.get('sort');
                const currentOrder = currentUrl.searchParams.get('order');

                if (currentSort === sortKey && currentOrder === 'asc') {
                    currentUrl.searchParams.set('order', 'desc');
                } else {
                    currentUrl.searchParams.set('sort', sortKey);
                    currentUrl.searchParams.set('order', 'asc');
                }

                window.location.href = currentUrl.toString();
            });
        });
    });

    // CSV export
    window.exportTableToCSV = function(tableId, filename) {
        const table = document.getElementById(tableId);
        const rows = table.querySelectorAll('tr');
        let csv = [];
        rows.forEach(row => {
            const cols = row.querySelectorAll('td, th');
            const rowData = Array.from(cols).map(col => `"${col.innerText.replace(/"/g, '""')}"`).join(',');
            csv.push(rowData);
        });
        const csvContent = 'data:text/csv;charset=utf-8,' + encodeURIComponent('\ufeff' + csv.join('\n'));
        const link = document.createElement('a');
        link.setAttribute('href', csvContent);
        link.setAttribute('download', filename);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    };

    // CSV import
    const importInputs = document.querySelectorAll('input[type="file"][accept=".csv"]');
    importInputs.forEach(input => {
        input.addEventListener('change', function(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const text = e.target.result;
                    const rows = text.split('\n').map(row => row.split(',').map(col => col.replace(/^"|"$/g, '')));
                    console.log('Imported CSV:', rows); // Placeholder for import logic
                    alert('Дані імпортовано! (Логіка імпорту потребує серверної обробки)');
                };
                reader.readAsText(file);
            }
        });
    });
});