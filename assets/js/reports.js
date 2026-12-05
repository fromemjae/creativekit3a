'use strict';

document.addEventListener('DOMContentLoaded', () => {

  const printBtn  = document.getElementById('btn-print-report');
  const exportBtn = document.getElementById('btn-export-csv');

  if (printBtn) {
    printBtn.addEventListener('click', () => {
      window.print();
    });
  }

  if (exportBtn) {
    exportBtn.addEventListener('click', () => {
      const field = (v) => {
        let t = String(v).replace(/\s+/g, ' ').trim();
        if (/^[=+\-@]/.test(t)) t = "'" + t;
        return `"${t.replace(/"/g, '""')}"`;
      };
      const cellText = (cell) => {
        const c = cell.cloneNode(true);
        c.querySelectorAll('.staff-avatar, i, svg, .sr-only').forEach((x) => x.remove());
        return c.innerText || c.textContent || '';
      };
      let csv = 'CreativeKit 3A - Executive System Report\n';
      csv += 'Generated on: ' + new Date().toLocaleString() + '\n\n';

      document.querySelectorAll('.report-table').forEach((table) => {
        const title = table.closest('.report-section')?.querySelector('h2')?.innerText.trim() || 'Report';
        csv += field(title) + '\n';
        csv += Array.from(table.querySelectorAll('thead th')).map((th) => field(cellText(th))).join(',') + '\n';
        table.querySelectorAll('tbody tr').forEach((row) => {
          csv += Array.from(row.querySelectorAll('td')).map((td) => field(cellText(td))).join(',') + '\n';
        });
        csv += '\n';
      });

      const blob = new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8' });
      const href = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = href;
      link.download = `CreativeKit3A_Report_${new Date().toISOString().slice(0, 10)}.csv`;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
      setTimeout(() => URL.revokeObjectURL(href), 1000);
    });
  }

  const progressBars = document.querySelectorAll('.progress-bar-wrap');
  progressBars.forEach((bar) => {
    bar.addEventListener('mouseover', () => {
      const fill = bar.querySelector('.progress-bar-fill');
      if (fill) {
        fill.style.boxShadow = '0 0 10px rgba(255, 107, 0, 0.6)';
        fill.style.filter = 'brightness(1.15)';
      }
    });

    bar.addEventListener('mouseout', () => {
      const fill = bar.querySelector('.progress-bar-fill');
      if (fill) {
        fill.style.boxShadow = '';
        fill.style.filter = '';
      }
    });
  });

});
