// Main JS for Task Tracker - กองการประปา เทศบาลนครภูเก็ต

document.addEventListener('DOMContentLoaded', function () {

  // ── Sidebar Toggle & Persistence ──────────────────────────
  const sidebar               = document.getElementById('sidebar');
  const sidebarOverlay        = document.getElementById('sidebarOverlay');
  const toggleBtn             = document.getElementById('sidebarToggle');
  const sidebarToggleInternal = document.getElementById('sidebarToggleInternal');

  if ((toggleBtn || sidebarToggleInternal) && sidebar) {
    const handleToggle = function (e) {
      if (e) e.preventDefault();
      
      const isMobile = window.innerWidth <= 768;
      const body = document.body;

      if (isMobile) {
        const nowOpen = sidebar.classList.toggle('open');
        if (sidebarOverlay) {
          if (nowOpen) sidebarOverlay.classList.add('show');
          else sidebarOverlay.classList.remove('show');
        }
      } else {
        const nowCollapsed = body.classList.toggle('sidebar-collapsed');
        
        // Update Internal Toggle Icon
        if (sidebarToggleInternal) {
          const icon = sidebarToggleInternal.querySelector('i');
          if (icon) {
            icon.className = nowCollapsed ? 'bi bi-chevron-right' : 'bi bi-chevron-left';
          }
        }
        
        // Save state in cookie (30 days)
        const d = new Date();
        d.setTime(d.getTime() + (30 * 24 * 60 * 60 * 1000));
        document.cookie = `sidebar_collapsed=${nowCollapsed ? '1' : '0'};expires=${d.toUTCString()};path=/;SameSite=Lax`;
      }
    };

    if (toggleBtn) toggleBtn.onclick = handleToggle;
    if (sidebarToggleInternal) sidebarToggleInternal.onclick = handleToggle;

    // Initial icon state check
    if (sidebarToggleInternal && document.body.classList.contains('sidebar-collapsed')) {
      const icon = sidebarToggleInternal.querySelector('i');
      if (icon) icon.className = 'bi bi-chevron-right';
    }

    // Close sidebar on mobile when a link is clicked
    document.querySelectorAll('.sidebar-nav .nav-link').forEach(link => {
      link.addEventListener('click', () => {
        if (window.innerWidth <= 768) {
          sidebar.classList.remove('open');
          if (sidebarOverlay) sidebarOverlay.classList.remove('show');
        }
      });
    });
  }

  if (sidebarOverlay) {
    sidebarOverlay.onclick = function () {
      sidebar.classList.remove('open');
      sidebarOverlay.classList.remove('show');
    };
  }

  // ── User Dropdown ───────────────────────────────────────
  const userBtn  = document.getElementById('userMenuBtn');
  const dropMenu = document.getElementById('userDropdown');

  if (userBtn && dropMenu) {
    userBtn.onclick = function (e) {
      e.stopPropagation();
      dropMenu.classList.toggle('show');
    };

    document.addEventListener('click', function () {
      dropMenu.classList.remove('show');
    });
  }

  // ── Active Nav Link ─────────────────────────────────────
  const currentPath = window.location.pathname;
  document.querySelectorAll('.nav-link').forEach(link => {
    const href = link.getAttribute('href');
    if (href && currentPath.includes(href.replace('../', '').replace('./', ''))) {
      link.classList.add('active');
    }
  });

  // ── File Upload Zone ────────────────────────────────────
  document.querySelectorAll('.upload-zone').forEach(zone => {
    const input    = zone.querySelector('input[type="file"]');
    const fileList = zone.nextElementSibling;

    zone.addEventListener('click', () => input && input.click());

    zone.addEventListener('dragover', e => {
      e.preventDefault();
      zone.classList.add('dragover');
    });

    zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));

    zone.addEventListener('drop', e => {
      e.preventDefault();
      zone.classList.remove('dragover');
      if (input && e.dataTransfer.files.length) {
        input.files = e.dataTransfer.files;
        updateFileList(input, fileList);
      }
    });

    if (input) {
      input.addEventListener('change', () => updateFileList(input, fileList));
    }
  });

  function updateFileList(input, listEl) {
    if (!listEl || !listEl.classList.contains('file-list')) return;
    listEl.innerHTML = '';
    Array.from(input.files).forEach((file, idx) => {
      const ext  = file.name.split('.').pop().toLowerCase();
      const icon = getFileIcon(ext);
      const size = formatFileSize(file.size);
      const item = document.createElement('div');
      item.className = 'file-item';
      item.innerHTML = `<i class="bi ${icon} text-primary"></i>
        <span class="file-name">${file.name}</span>
        <span class="file-size">${size}</span>
        <button type="button" class="remove-file" title="ลบ"><i class="bi bi-x-circle-fill"></i></button>`;
      item.querySelector('.remove-file').addEventListener('click', () => {
        item.remove();
      });
      listEl.appendChild(item);
    });
  }

  function getFileIcon(ext) {
    const map = { pdf: 'bi-file-pdf-fill', jpg: 'bi-image-fill', jpeg: 'bi-image-fill',
      png: 'bi-image-fill', gif: 'bi-image-fill', doc: 'bi-file-word-fill',
      docx: 'bi-file-word-fill', xls: 'bi-file-excel-fill', xlsx: 'bi-file-excel-fill' };
    return map[ext] || 'bi-file-earmark-fill';
  }

  function formatFileSize(bytes) {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / 1048576).toFixed(1) + ' MB';
  }

  // ── Toast Notifications ──────────────────────────────────
  window.showToast = function (message, type = 'info', duration = 3500) {
    let container = document.querySelector('.toast-container');
    if (!container) {
      container = document.createElement('div');
      container.className = 'toast-container';
      document.body.appendChild(container);
    }
    const icons = { success: 'bi-check-circle-fill', error: 'bi-x-circle-fill', info: 'bi-info-circle-fill' };
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `<i class="bi ${icons[type] || icons.info}"></i>
      <span class="toast-msg">${message}</span>
      <button class="toast-close"><i class="bi bi-x"></i></button>`;
    toast.querySelector('.toast-close').addEventListener('click', () => toast.remove());
    container.appendChild(toast);
    setTimeout(() => toast.remove(), duration);
  };

  // Check for flash messages
  const flashMsg = document.querySelector('[data-flash]');
  if (flashMsg) {
    showToast(flashMsg.dataset.flash, flashMsg.dataset.flashType || 'info');
    flashMsg.remove();
  }

  // ── Modal Helpers ────────────────────────────────────────
  window.openModal = function (id) {
    const m = document.getElementById(id);
    if (m) { m.classList.add('show'); document.body.style.overflow = 'hidden'; }
  };

  window.closeModal = function (id) {
    const m = document.getElementById(id);
    if (m) { m.classList.remove('show'); document.body.style.overflow = ''; }
  };

  document.querySelectorAll('[data-modal-open]').forEach(btn => {
    btn.addEventListener('click', () => openModal(btn.dataset.modalOpen));
  });

  document.querySelectorAll('[data-modal-close]').forEach(btn => {
    btn.addEventListener('click', () => closeModal(btn.dataset.modalClose));
  });

  document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', function (e) {
      if (e.target === overlay) closeModal(overlay.id);
    });
  });

  // ── Confirm Delete ───────────────────────────────────────
  window.confirmDelete = function (url, msg) {
    if (confirm(msg || 'ยืนยันการลบรายการนี้?')) {
      window.location.href = url;
    }
  };

  // ── Progress Slider ──────────────────────────────────────
  const progressSlider = document.getElementById('progress_percent');
  const progressDisplay = document.getElementById('progress_display');
  if (progressSlider && progressDisplay) {
    progressSlider.addEventListener('input', function () {
      progressDisplay.textContent = this.value + '%';
    });
  }

  // ── Status Change Conditional Field ─────────────────────
  const statusSelect    = document.getElementById('status');
  const closeReasonWrap = document.getElementById('close_reason_wrap');

  if (statusSelect && closeReasonWrap) {
    function updateCloseReason() {
      closeReasonWrap.style.display = statusSelect.value === 'closed' ? 'block' : 'none';
    }
    statusSelect.addEventListener('change', updateCloseReason);
    updateCloseReason();
  }

  // ── Number Formatter ─────────────────────────────────────
  window.formatNumber = function (n) {
    return new Intl.NumberFormat('th-TH').format(n);
  };

  document.querySelectorAll('.format-number').forEach(el => {
    const v = parseFloat(el.textContent.replace(/,/g, ''));
    if (!isNaN(v)) el.textContent = formatNumber(v);
  });

  // ── Auto-dismiss alerts ──────────────────────────────────
  document.querySelectorAll('.alert[data-auto-dismiss]').forEach(el => {
    setTimeout(() => {
      el.style.opacity = '0';
      el.style.transition = 'opacity .5s';
      setTimeout(() => el.remove(), 500);
    }, parseInt(el.dataset.autoDismiss || 4000));
  });

  // ── Image Preview on Click ───────────────────────────────
  document.querySelectorAll('.timeline-image').forEach(img => {
    img.addEventListener('click', function () {
      const overlay = document.createElement('div');
      overlay.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.85);z-index:99999;display:flex;align-items:center;justify-content:center;cursor:zoom-out;';
      const big = document.createElement('img');
      big.src = this.src;
      big.style.cssText = 'max-width:90%;max-height:90vh;border-radius:8px;box-shadow:0 20px 60px rgba(0,0,0,.5);';
      overlay.appendChild(big);
      overlay.addEventListener('click', () => overlay.remove());
      document.body.appendChild(overlay);
    });
  });

  // ── Department → Division cascade select ─────────────────
  const deptSelect = document.getElementById('department_filter');
  const divSelect  = document.getElementById('division_filter');

  if (deptSelect && divSelect) {
    deptSelect.addEventListener('change', function () {
      const deptId = this.value;
      if (!deptId) {
        Array.from(divSelect.options).forEach(o => o.style.display = 'block');
        divSelect.value = '';
        return;
      }
      Array.from(divSelect.options).forEach(o => {
        if (o.value === '') return;
        o.style.display = o.dataset.dept === deptId ? 'block' : 'none';
      });
      divSelect.value = '';
    });
  }

  // ── Thai Buddhist Era Date Picker ──────────────────────
  window.initThaiDatePicker = function (container) {
    if (typeof flatpickr === 'undefined') return;

    const shortMonths = ['ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];
    const longMonths  = ['มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน','กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];
    const weekdays    = ['อาทิตย์','จันทร์','อังคาร','พุธ','พฤหัส','ศุกร์','เสาร์'];
    const weekdaysShort = ['อา.','จ.','อ.','พ.','พฤ.','ศ.','ส.'];

    const thaiLocale = {
      weekdays: { shorthand: weekdaysShort, longhand: weekdays },
      months: { shorthand: shortMonths, longhand: longMonths },
      firstDayOfWeek: 1,
      rangeSeparator: ' ถึง ',
      weekAbbreviation: 'สัปดาห์',
      scrollTitle: 'เลื่อนเพื่อเพิ่ม',
      toggleTitle: 'คลิกเพื่อสลับ',
      amPM: ['AM','PM'],
      yearAriaLabel: 'ปี',
      time_24hr: true
    };

    const selector = '[data-datepicker="thai"]';
    const targets = container
      ? container.querySelectorAll(selector)
      : document.querySelectorAll(selector);

    targets.forEach(function(el) {
      if (el._flatpickr) el._flatpickr.destroy();

      flatpickr(el, {
        locale: thaiLocale,
        dateFormat: 'Y-m-d',
        altInput: true,
        altFormat: 'j M y',
        allowInput: false,
        formatDate: function(date, format) {
          if (format === 'j M y') {
            const d = date.getDate();
            const m = shortMonths[date.getMonth()];
            const y = (date.getFullYear() + 543).toString().slice(-2);
            return d + ' ' + m + ' ' + y;
          }
          return flatpickr.formatDate(date, format);
        },
        onReady: function(selectedDates, dateStr, instance) {
          const wrap = instance.element.closest('.datepicker-wrap');
          if (wrap && !wrap.querySelector('.calendar-icon')) {
            const icon = document.createElement('i');
            icon.className = 'bi bi-calendar3 calendar-icon';
            icon.style.cssText = 'position:absolute;right:10px;top:50%;transform:translateY(-50%);color:var(--gray-400);pointer-events:none;';
            wrap.style.position = 'relative';
            wrap.appendChild(icon);
          }
          updateYearToBE(instance);
        },
        onMonthChange: (s, d, instance) => setTimeout(() => updateYearToBE(instance), 0),
        onYearChange:  (s, d, instance) => setTimeout(() => updateYearToBE(instance), 0),
        onOpen:        (s, d, instance) => setTimeout(() => updateYearToBE(instance), 0)
      });
    });

    function updateYearToBE(instance) {
      const cal = instance.calendarContainer;
      if (!cal) return;
      // ปรับปีใน input ตัวเลข
      const yearInput = cal.querySelector('.cur-year');
      if (yearInput) {
        const v = parseInt(yearInput.value);
        if (v < 2500) yearInput.value = v + 543;
      }
      // ปรับชื่อเดือนใน header
      const monthEl = cal.querySelector('.cur-month');
      if (monthEl) {
        const idx = instance.currentMonth;
        monthEl.textContent = longMonths[idx];
      }
    }
  };

  initThaiDatePicker();

});

// ── AJAX Helper ──────────────────────────────────────────────
window.ajax = function (url, data, callback, method = 'POST') {
  const formData = data instanceof FormData ? data : new URLSearchParams(data);
  fetch(url, {
    method: method,
    body: formData,
    headers: data instanceof FormData ? {} : { 'Content-Type': 'application/x-www-form-urlencoded' }
  })
    .then(r => r.json())
    .then(callback)
    .catch(err => { console.error(err); showToast('เกิดข้อผิดพลาด กรุณาลองใหม่', 'error'); });
};
