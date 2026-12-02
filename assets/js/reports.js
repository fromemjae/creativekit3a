/**
 * ============================================================
 * assets/js/reports.js — Dedicated JavaScript for Reports Module
 * Paired with: /admin/reports.php
 * Demonstrates:
 *   - 'click' events: Print report & CSV Export
 *   - 'mouseover' / 'mouseout': Interactive bar animations and tooltips
 * ============================================================
 */

'use strict';

document.addEventListener('DOMContentLoaded', () => {

  const printBtn  = document.getElementById('btn-print-report');
  const exportBtn = document.getElementById('btn-export-csv');

  // ============================================================
  // 1. Print Report Handler (Event 1: 'click')
  // ============================================================
  if (printBtn) {
    printBtn.addEventListener('click', () => {
      window.print();
    });
  }

  // ============================================================
  // 2. CSV Export Handler (Event 1: 'click')
  //    Converts HTML report tables into a downloadable CSV file.
  // ============================================================
  if (exportBtn) {
    exportBtn.addEventListener('click', () => {
      // one quoted CSV field: quotes doubled; a value starting with = + - @ gets a leading ' so a spreadsheet never runs it
      const field = (v) => {
        let t = String(v).replace(/\s+/g, ' ').trim();
        if (/^[=+\-@]/.test(t)) t = "'" + t;
        return `"${t.replace(/"/g, '""')}"`;
      };
      // a cell's text without decorations (the staff avatar's initial, icons)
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

      // a Blob, not a data: URL (a # in any cell cut a data: URL short); the BOM lets Excel read ₱ and accents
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

  // ============================================================
  // 3. Interactive Progress Bar Hover (mouseover & mouseout)
  // ============================================================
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
