<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-exam-bulk]').forEach(function (container) {
            const rows = Array.from(container.querySelectorAll('[data-exam-bulk-row]'));
            const selectAll = container.querySelector('[data-exam-bulk-all]');
            const button = container.querySelector('[data-exam-bulk-submit]');
            const toolbar = container.querySelector('[data-exam-bulk-toolbar]');
            const count = container.querySelector('[data-exam-bulk-count]');

            function updateSelection() {
                const selected = rows.filter(function (row) { return row.checked; }).length;
                if (button) button.disabled = selected === 0;
                if (toolbar) toolbar.hidden = selected === 0;
                if (count) count.textContent = String(selected);
                if (selectAll) {
                    selectAll.checked = rows.length > 0 && selected === rows.length;
                    selectAll.indeterminate = selected > 0 && selected < rows.length;
                }
            }

            rows.forEach(function (row) { row.addEventListener('change', updateSelection); });
            if (selectAll) {
                selectAll.addEventListener('change', function () {
                    rows.forEach(function (row) { row.checked = selectAll.checked; });
                    updateSelection();
                });
            }
            const form = container.querySelector('[data-exam-bulk-form]');
            if (form) {
                form.addEventListener('submit', function (event) {
                    const selected = rows.filter(function (row) { return row.checked; });
                    if (selected.length === 0) {
                        event.preventDefault();
                        return;
                    }
                    if (!window.confirm(form.dataset.confirm || 'Lanjutkan tindakan untuk data yang dipilih?')) {
                        event.preventDefault();
                    }
                });
            }
            updateSelection();
        });
    });
</script>
