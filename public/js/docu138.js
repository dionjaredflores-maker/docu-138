document.addEventListener('DOMContentLoaded', () => {
  const I18N = window.IAPPSTONDO_I18N || {};

  // 1. Offline / Online availability notice
  const offlineBar = document.getElementById('offlineBar');
  const syncOnlineState = () => {
    if (offlineBar) {
      offlineBar.hidden = navigator.onLine !== false;
    }
  };
  window.addEventListener('offline', syncOnlineState);
  window.addEventListener('online', syncOnlineState);
  syncOnlineState();

  // 2. Responsive Hamburger Menu & Breakpoint Fit Engine
  const burger = document.getElementById('burger');
  const menu = document.getElementById('menu');
  const burgerText = document.getElementById('burgerText');

  const setMenu = (open) => {
    if (!menu || !burger) return;
    menu.classList.toggle('open', open);
    burger.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (burgerText) burgerText.textContent = open ? (I18N.nav_close || 'Close') : (I18N.nav_menu || 'Menu');
  };

  if (burger && menu) {
    burger.addEventListener('click', () => setMenu(!menu.classList.contains('open')));
    menu.addEventListener('click', (e) => {
      if (e.target && e.target.tagName === 'A') setMenu(false);
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') setMenu(false);
    });
  }

  // Staff sidebar drawer toggle, close button & backdrop
  const staffBurger = document.getElementById('staffBurger');
  const staffSide = document.getElementById('staffSide');
  const staffBurgerText = document.getElementById('staffBurgerText');
  const staffBackdrop = document.getElementById('staffBackdrop');
  const staffClose = document.getElementById('staffClose');
  const setStaffDrawer = (open, restoreFocus = false) => {
    if (!staffSide || !staffBurger) return;
    staffSide.classList.toggle('open', open);
    staffBurger.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (staffBurgerText) staffBurgerText.textContent = open ? 'Close' : 'Menu';
    if (staffBackdrop) staffBackdrop.hidden = !open;
    document.body.classList.toggle('drawer-open', open);
    if (!open && restoreFocus) staffBurger.focus();
  };
  if (staffBurger && staffSide) {
    staffBurger.addEventListener('click', () => {
      setStaffDrawer(!staffSide.classList.contains('open'));
    });
    if (staffClose) {
      staffClose.addEventListener('click', () => setStaffDrawer(false, true));
    }
    if (staffBackdrop) {
      staffBackdrop.addEventListener('click', () => setStaffDrawer(false, true));
    }
    staffSide.addEventListener('click', (e) => {
      if (e.target && e.target.closest('a')) setStaffDrawer(false);
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && staffSide.classList.contains('open')) setStaffDrawer(false, true);
    });
  }

  const fit = () => {
    const h = document.documentElement;
    const fs = parseFloat(getComputedStyle(h).fontSize) || 17;
    const w = h.clientWidth / fs;

    h.classList.toggle('w47', w < 47);
    h.classList.remove('compact');

    const bar = document.querySelector('.bar');
    const brand = document.querySelector('.brand');
    const ul = menu ? menu.querySelector('ul') : null;
    if (bar && brand && ul) {
      const need = brand.offsetWidth + ul.offsetWidth + 32;
      if (need > bar.clientWidth || window.innerWidth <= 820) {
        h.classList.add('compact');
      } else {
        setMenu(false);
      }
    }

    const hd = document.querySelector('.dtop') || document.querySelector('header');
    const hh = hd ? hd.offsetHeight : 0;
    h.style.setProperty('--hh', hh + 'px');
  };

  window.addEventListener('resize', fit);
  window.addEventListener('load', fit);
  fit();
  if (document.fonts && document.fonts.ready) {
    document.fonts.ready.then(fit);
  }

  // 3. Secret 5-tap shortcut on footer "DOCU-138" to open Staff Portal
  const secretEl = document.getElementById('secret');
  if (secretEl) {
    let taps = 0;
    let timer = null;
    secretEl.addEventListener('click', () => {
      taps += 1;
      clearTimeout(timer);
      timer = setTimeout(() => { taps = 0; }, 3000);
      if (taps >= 5) {
        taps = 0;
        window.location.href = '/admin/login';
      }
    });
  }

  // 4. Real-Time Strict Field Guards (Alphabetical Names & Exact Numeric Counts)
  document.querySelectorAll('[data-alpha-only]').forEach((inp) => {
    inp.addEventListener('input', () => {
      const cleaned = inp.value
        .replace(/[^A-Za-zÀ-ÖØ-öø-ÿ\s.\-']/g, '')
        .replace(/^[^A-Za-zÀ-ÖØ-öø-ÿ]+/, '');
      if (cleaned !== inp.value) {
        inp.value = cleaned;
      }
    });
  });

  document.querySelectorAll('[data-no-leading-special]').forEach((inp) => {
    const stripPattern = inp.type === 'email' ? /^[^A-Za-z0-9]+/ : /^[^A-Za-zÀ-ÖØ-öø-ÿ0-9]+/;
    inp.addEventListener('input', () => {
      const cleaned = inp.value.replace(stripPattern, '');
      if (cleaned !== inp.value) {
        inp.value = cleaned;
      }
    });
  });

  document.querySelectorAll('[data-digits-only]').forEach((inp) => {
    const maxLen = parseInt(inp.getAttribute('data-digits-only') || '0', 10);
    const counterId = inp.getAttribute('data-counter-target');
    const counterEl = counterId ? document.getElementById(counterId) : null;

    const syncDigits = () => {
      let digits = inp.value.replace(/\D/g, '');
      if (maxLen > 0 && digits.length > maxLen) {
        digits = digits.slice(0, maxLen);
      }
      if (digits !== inp.value) {
        inp.value = digits;
      }
      if (counterEl && maxLen > 0) {
        counterEl.textContent = `${digits.length} / ${maxLen} ${I18N.digits_label || 'digits'}`;
        counterEl.classList.toggle('is-full', digits.length === maxLen);
      }
    };

    inp.addEventListener('input', syncDigits);
    syncDigits();
  });

  // 5. AJAX CAPTCHA Refresh
  document.querySelectorAll('[data-captcha-refresh]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const targetId = btn.getAttribute('data-captcha-refresh');
      const frame = document.getElementById(targetId);
      if (!frame) return;

      btn.disabled = true;
      const originalText = btn.textContent;
      btn.textContent = I18N.captcha_loading || 'Loading...';

      try {
        const res = await fetch('/captcha/refresh', {
          headers: { 'Accept': 'application/json' },
          cache: 'no-store',
        });
        if (res.ok) {
          const data = await res.json();
          if (data.data_uri) {
            frame.innerHTML = `<img src="${data.data_uri}" width="210" height="64" alt="Security verification code" style="border-radius:8px;display:block">`;
          }
        }
      } catch (e) {
        console.error('CAPTCHA refresh failed', e);
      } finally {
        btn.disabled = false;
        btn.textContent = originalText;
      }
    });
  });

  // 6. Copy to clipboard, QR SVG Download & .txt Receipt Download
  document.querySelectorAll('[data-copy-target]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const el = document.getElementById(btn.getAttribute('data-copy-target'));
      if (!el) return;
      try {
        await navigator.clipboard.writeText(el.textContent.trim());
        const old = btn.textContent;
        btn.textContent = I18N.copied || 'Copied!';
        setTimeout(() => { btn.textContent = old; }, 1800);
      } catch (_) {}
    });
  });

  document.querySelectorAll('[data-download-qr]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const box = document.getElementById(btn.getAttribute('data-download-qr'));
      const svg = box ? box.querySelector('svg') : null;
      if (!svg) return;
      const serializer = new XMLSerializer();
      const source = '<?xml version="1.0" encoding="UTF-8"?>\n' + serializer.serializeToString(svg);
      const blob = new Blob([source], { type: 'image/svg+xml;charset=utf-8' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = btn.getAttribute('data-filename') || 'iAppsTondo-MIS-QR.svg';
      document.body.appendChild(a);
      a.click();
      a.remove();
      URL.revokeObjectURL(url);
    });
  });

  document.querySelectorAll('[data-download-receipt]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const ref = btn.getAttribute('data-ref') || 'B138';
      const pin = btn.getAttribute('data-pin') || '';
      const docName = btn.getAttribute('data-doc') || 'Barangay Document';
      const name = btn.getAttribute('data-name') || '';
      const reqs = btn.getAttribute('data-reqs') || '';
      const qrUrl = btn.getAttribute('data-qr-url') || '';

      const lines = [
        'iAppsTondo-MIS · BARANGAY 138, BALUT, TONDO, MANILA DOCUMENT REQUEST RECEIPT',
        'Barangay 138, Zone 12, District 1, Balut, Tondo, Manila',
        '======================================================',
        `Document Requested : ${docName} (Free of Charge)`,
        `Applicant Name     : ${name}`,
        `QR Tracking Link   : ${qrUrl}`,
        `Reference Number   : ${ref} (Optional)`,
        `Secret 6-Digit PIN : ${pin}`,
        'Request Validity   : 14 days from submission',
        '======================================================',
        `Bring upon pickup  : ${reqs}`,
        'Check your status  : Scan your QR Code or visit /track',
      ].join('\r\n');

      const blob = new Blob([lines], { type: 'text/plain;charset=utf-8' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `iAppsTondo-MIS-${ref}.txt`;
      document.body.appendChild(a);
      a.click();
      a.remove();
      URL.revokeObjectURL(url);
    });
  });

  // 7. Tracking Page Segmented Tabs & QR Code Scanner (Camera + Image Upload)
  const trackTabBtns = Array.from(document.querySelectorAll('[data-track-tab]'));
  const trackPanels = Array.from(document.querySelectorAll('[data-track-panel]'));
  if (trackTabBtns.length > 0) {
    const switchTrackTab = (name) => {
      trackTabBtns.forEach((b) => {
        const active = b.dataset.trackTab === name;
        b.classList.toggle('is-active', active);
        b.setAttribute('aria-selected', active ? 'true' : 'false');
      });
      trackPanels.forEach((p) => {
        p.hidden = p.dataset.trackPanel !== name;
      });
    };

    trackTabBtns.forEach((btn) => {
      btn.addEventListener('click', () => switchTrackTab(btn.dataset.trackTab));
    });

    if (window.location.hash === '#manual') {
      switchTrackTab('manual');
    }
  }

  const startQrBtn = document.getElementById('startQrScanBtn');
  const qrVideoWrap = document.getElementById('qrVideoWrap');
  const qrVideo = document.getElementById('qrVideo');
  const qrUpload = document.getElementById('qrImageUpload');
  const qrStatus = document.getElementById('qrScanStatus');

  const navigateFromQrPayload = (raw) => {
    const val = String(raw || '').trim();
    if (!val) return false;

    const m = val.match(/\/track\/qr\/([a-fA-F0-9]{16,64})/);
    if (m) {
      window.location.href = `/track/qr/${m[1]}`;
      return true;
    }

    if (/^[a-fA-F0-9]{24,64}$/.test(val)) {
      window.location.href = `/track/qr/${val}`;
      return true;
    }

    if (val.startsWith(window.location.origin + '/track')) {
      window.location.href = val;
      return true;
    }

    return false;
  };

  let jsQrPromise = null;
  const loadJsQr = () => {
    if (window.jsQR) return Promise.resolve(window.jsQR);
    if (!jsQrPromise) {
      jsQrPromise = new Promise((resolve, reject) => {
        const s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js';
        s.async = true;
        s.onload = () => resolve(window.jsQR);
        s.onerror = reject;
        document.head.appendChild(s);
      });
    }
    return jsQrPromise;
  };

  const decodeImageData = async (source, width, height) => {
    if ('BarcodeDetector' in window) {
      try {
        const detector = new window.BarcodeDetector({ formats: ['qr_code'] });
        const codes = await detector.detect(source);
        if (codes && codes.length > 0 && codes[0].rawValue) {
          return codes[0].rawValue;
        }
      } catch (_) {}
    }

    try {
      const jsQR = await loadJsQr();
      if (jsQR) {
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(source, 0, 0, width, height);
        const imgData = ctx.getImageData(0, 0, width, height);
        const code = jsQR(imgData.data, width, height);
        if (code && code.data) return code.data;
      }
    } catch (_) {}

    return null;
  };

  if (qrUpload) {
    qrUpload.addEventListener('change', async () => {
      const file = qrUpload.files && qrUpload.files[0];
      if (!file) return;
      if (qrStatus) qrStatus.textContent = I18N.qr_reading || 'Reading QR Code image...';

      try {
        const img = new Image();
        const objectUrl = URL.createObjectURL(file);
        img.onload = async () => {
          const decoded = await decodeImageData(img, img.naturalWidth || 400, img.naturalHeight || 400);
          URL.revokeObjectURL(objectUrl);
          if (decoded && navigateFromQrPayload(decoded)) {
            if (qrStatus) qrStatus.textContent = I18N.qr_found || 'QR Code recognized! Opening your status...';
          } else if (qrStatus) {
            qrStatus.textContent = I18N.qr_not_found || 'No valid iAppsTondo-MIS QR Code found in this image.';
          }
        };
        img.onerror = () => {
          URL.revokeObjectURL(objectUrl);
          if (qrStatus) qrStatus.textContent = I18N.qr_file_err || 'Unable to read the selected file.';
        };
        img.src = objectUrl;
      } catch (_) {
        if (qrStatus) qrStatus.textContent = I18N.qr_read_err || 'Error reading QR Code image.';
      }
    });
  }

  if (startQrBtn && qrVideo && qrVideoWrap) {
    let mediaStream = null;
    let scanTimer = null;

    const stopScanner = () => {
      if (scanTimer) {
        clearInterval(scanTimer);
        scanTimer = null;
      }
      if (mediaStream) {
        mediaStream.getTracks().forEach((t) => t.stop());
        mediaStream = null;
      }
      qrVideoWrap.hidden = true;
      const lbl = startQrBtn.querySelector('span');
      if (lbl) lbl.textContent = I18N.open_camera || 'Open Camera';
    };

    startQrBtn.addEventListener('click', async () => {
      if (mediaStream) {
        stopScanner();
        if (qrStatus) qrStatus.textContent = I18N.cam_closed || 'Camera scanner closed.';
        return;
      }

      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        if (qrStatus) qrStatus.textContent = I18N.cam_unsupported || 'Live camera is not supported in this browser.';
        return;
      }

      try {
        mediaStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
        qrVideo.srcObject = mediaStream;
        await qrVideo.play();
        qrVideoWrap.hidden = false;
        const lbl = startQrBtn.querySelector('span');
        if (lbl) lbl.textContent = I18N.close_camera || 'Close Camera';
        if (qrStatus) qrStatus.textContent = I18N.cam_aim || 'Center your QR Code inside the camera...';

        scanTimer = setInterval(async () => {
          if (qrVideo.readyState < 2) return;
          const decoded = await decodeImageData(qrVideo, qrVideo.videoWidth || 640, qrVideo.videoHeight || 480);
          if (decoded && navigateFromQrPayload(decoded)) {
            stopScanner();
          }
        }, 450);
      } catch (_) {
        stopScanner();
        if (qrStatus) qrStatus.textContent = I18N.cam_denied || 'Camera permission denied.';
      }
    });
  }

  // 8. Clear draft on confirmation screen
  const DRAFT_KEY = 'docu138_draft_v1';
  if (document.body.dataset.clearDraft === '1') {
    try { localStorage.removeItem(DRAFT_KEY); } catch (_) {}
  }

  // 9. 3-Step Request Wizard (#docuRequestForm)
  const form = document.getElementById('docuRequestForm');
  if (form) {
    const steps = Array.from(form.querySelectorAll('.step'));
    const bars = Array.from(document.querySelectorAll('#wizardProgress i'));
    const stepperItems = Array.from(document.querySelectorAll('#wizardStepper .st'));
    const stepNameEl = document.getElementById('stepName');
    const reviewEl = document.getElementById('reviewBox');
    const purposeInput = document.getElementById('pur');
    const bm = document.getElementById('bm');
    const bd = document.getElementById('bd');
    const by = document.getElementById('by');
    const hiddenBirthdate = document.getElementById('birthdateHidden');
    const draftNotice = document.getElementById('draftNotice');
    const clearDraftBtn = document.getElementById('clearDraftBtn');

    const stepLabels = I18N.step_labels || [
      'Step 1 of 3: Choose a document',
      'Step 2 of 3: Enter your details',
      'Step 3 of 3: Review and submit',
    ];

    const getSelectedDoc = () => form.querySelector('input[name="document_slug"]:checked');

    const syncDocumentFields = () => {
      const checked = getSelectedDoc();
      const tpl = checked ? (checked.dataset.template || '') : '';
      const slug = checked ? checked.value : '';

      if (slug && form.dataset.baseAction) {
        form.action = form.dataset.baseAction.replace('__SLUG__', slug);
      }

      const toggleGroup = (el, visible) => {
        if (!el) return;
        el.hidden = !visible;
        el.querySelectorAll('input, select, textarea').forEach((inp) => {
          inp.disabled = !visible;
        });
      };

      ['jobseeker', 'business', 'building', 'closure'].forEach((name) => {
        toggleGroup(document.getElementById(`extra-${name}`), tpl === name);
      });

      const needsBirthdate = tpl === 'jobseeker';
      const needsSex = tpl !== 'business';
      const needsHomeAddress = ['clearance', 'certificate', 'indigency', 'jobseeker'].includes(tpl);
      const needsPurpose = !['jobseeker', 'business'].includes(tpl);

      const bdayField = document.getElementById('f-bday');
      const bdayCols = document.getElementById('bdayCols');
      const sexCol = document.getElementById('sexCol');
      const bdaySexGrid = document.getElementById('bdaySexGrid');
      const bdayLegend = document.getElementById('bdayLegend');
      const nameLegend = document.getElementById('nameLegend');
      const docSecTitle = document.getElementById('docSecTitle');

      toggleGroup(bdayCols, needsBirthdate);
      toggleGroup(sexCol, needsSex);
      if (bdayField) bdayField.hidden = !needsBirthdate && !needsSex;
      if (bdaySexGrid) bdaySexGrid.classList.toggle('sex-only', needsSex && !needsBirthdate);
      if (bdayLegend) bdayLegend.textContent = needsBirthdate ? (I18N.bday_sex_legend || 'Birthdate & Sex *') : (I18N.sex_legend || 'Sex *');
      if (nameLegend) {
        nameLegend.textContent = tpl === 'closure'
          ? (I18N.owner_name_legend || 'Owner Full Name *')
          : (tpl === 'business' ? (I18N.rep_name_legend || 'Applicant / Representative Name *') : (I18N.full_name_legend || 'Full name *'));
      }
      if (docSecTitle) {
        docSecTitle.textContent = {
          business: I18N.sec_business || 'Business Permit Details',
          building: I18N.sec_building || 'Building Permit Details',
          closure: I18N.sec_closure || 'Business Closure Details',
          jobseeker: I18N.sec_jobseeker || 'First Time Job Seeker Details',
        }[tpl] || (I18N.sec_purpose || 'Purpose of Request');
      }

      toggleGroup(document.getElementById('f-addr'), needsHomeAddress);
      toggleGroup(document.getElementById('f-purpose'), needsPurpose);

      document.querySelectorAll('.purpose-chip[data-for]').forEach((chip) => {
        const list = (chip.dataset.for || '').split(',').filter(Boolean);
        chip.hidden = tpl !== '' && list.length > 0 && !list.includes(tpl);
      });
    };

    document.querySelectorAll('.purpose-chip[data-purpose]').forEach((chip) => {
      chip.addEventListener('click', () => {
        if (!purposeInput) return;
        purposeInput.value = chip.getAttribute('data-purpose') || '';
        document.querySelectorAll('.purpose-chip').forEach((c) => c.classList.remove('is-selected'));
        chip.classList.add('is-selected');
        setBad('f-purpose', false);
        saveDraft();
      });
    });

    const syncBirthdate = () => {
      if (!bm || !bd || !by || !hiddenBirthdate) return;
      if (bm.value && bd.value && by.value) {
        const m = String(bm.value).padStart(2, '0');
        const d = String(bd.value).padStart(2, '0');
        hiddenBirthdate.value = `${by.value}-${m}-${d}`;
      } else {
        hiddenBirthdate.value = '';
      }
    };
    [bm, bd, by].forEach((sel) => sel && sel.addEventListener('change', syncBirthdate));

    const setBad = (fieldId, on, customMsg) => {
      const f = document.getElementById(fieldId);
      if (!f) return on;
      const m = f.querySelector('.msg');
      f.classList.toggle('bad', on);
      if (m) {
        if (customMsg) m.textContent = customMsg;
        m.hidden = !on;
      }
      f.querySelectorAll('input:not([type=radio]):not([type=checkbox]), select, textarea').forEach((el) => {
        if (on) el.setAttribute('aria-invalid', 'true');
        else el.removeAttribute('aria-invalid');
      });
      return on;
    };

    const draftFields = [
      'first_name', 'middle_name', 'last_name', 'suffix', 'sex',
      'birth_month', 'birth_day', 'birth_year', 'address', 'phone', 'email',
      'purpose', 'years_of_residency', 'business_name', 'owner_or_entity',
      'business_address', 'closure_date', 'building_description', 'building_location',
    ];

    const saveDraft = () => {
      try {
        const data = {};
        const doc = getSelectedDoc();
        if (doc && form.dataset.preselected !== '1') {
          data.document_slug = doc.value;
        }
        draftFields.forEach((name) => {
          const el = form.querySelector(`[name="${name}"]:not([disabled])`) || form.querySelector(`[name="${name}"]`);
          if (el && el.value.trim() !== '') {
            data[name] = el.value;
          }
        });
        if (Object.keys(data).length > 0) {
          localStorage.setItem(DRAFT_KEY, JSON.stringify(data));
        }
      } catch (_) {}
    };

    const restoreDraftIfEmpty = () => {
      if (form.dataset.hasErrors === '1') return;
      try {
        const raw = localStorage.getItem(DRAFT_KEY);
        if (!raw) return;
        const data = JSON.parse(raw);
        let restored = false;

        if (data.document_slug && form.dataset.preselected !== '1' && form.dataset.startStep === '2' && !getSelectedDoc()) {
          const radio = form.querySelector(`input[name="document_slug"][value="${CSS.escape(data.document_slug)}"]`);
          if (radio) {
            radio.checked = true;
            restored = true;
          }
        }
        draftFields.forEach((name) => {
          if (!data[name]) return;
          form.querySelectorAll(`[name="${name}"]`).forEach((el) => {
            if (!el.value) {
              el.value = data[name];
              el.dispatchEvent(new Event('input', { bubbles: true }));
              restored = true;
            }
          });
        });

        if (restored && draftNotice) {
          draftNotice.hidden = false;
        }
      } catch (_) {}
    };

    if (clearDraftBtn) {
      clearDraftBtn.addEventListener('click', () => {
        try { localStorage.removeItem(DRAFT_KEY); } catch (_) {}
        form.reset();
        if (hiddenBirthdate) hiddenBirthdate.value = '';
        if (draftNotice) draftNotice.hidden = true;
        form.querySelectorAll('.bad').forEach((f) => setBad(f.id, false));
        syncDocumentFields();
        go(1);
      });
    }

    const docConfirmModal = document.getElementById('docConfirmModal');
    const docConfirmName = document.getElementById('docConfirmName');
    const docConfirmIcon = document.getElementById('docConfirmIcon');
    const docConfirmYes = document.getElementById('docConfirmYes');
    const docConfirmNo = document.getElementById('docConfirmNo');
    let pendingDocRadio = null;

    const openDocConfirm = (radio) => {
      pendingDocRadio = radio;
      if (docConfirmName) docConfirmName.textContent = radio.dataset.name || radio.value;
      if (docConfirmIcon && radio.dataset.icon) docConfirmIcon.src = radio.dataset.icon;
      if (docConfirmModal) {
        docConfirmModal.hidden = false;
        if (docConfirmYes) docConfirmYes.focus();
      }
    };

    const closeDocConfirm = (restoreFocus = true) => {
      if (docConfirmModal) docConfirmModal.hidden = true;
      const target = pendingDocRadio;
      pendingDocRadio = null;
      if (restoreFocus && target) target.focus();
    };

    form.querySelectorAll('input[name="document_slug"]').forEach((r) => {
      r.addEventListener('click', (e) => {
        if (!docConfirmModal) {
          r.checked = true;
          setBad('f-doc', false);
          syncDocumentFields();
          saveDraft();
          go(2);
          return;
        }
        e.preventDefault();
        openDocConfirm(r);
      });
    });

    if (docConfirmYes) {
      docConfirmYes.addEventListener('click', () => {
        if (!pendingDocRadio) return;
        pendingDocRadio.checked = true;
        setBad('f-doc', false);
        syncDocumentFields();
        saveDraft();
        closeDocConfirm(false);
        go(2);
      });
    }

    if (docConfirmNo) {
      docConfirmNo.addEventListener('click', () => closeDocConfirm(true));
    }

    if (docConfirmModal) {
      docConfirmModal.addEventListener('click', (e) => {
        if (e.target === docConfirmModal) closeDocConfirm(true);
      });
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !docConfirmModal.hidden) {
          closeDocConfirm(true);
        }
      });
    }

    form.querySelectorAll('input, select, textarea').forEach((el) => {
      const eventName = el.tagName === 'SELECT' || el.type === 'checkbox' ? 'change' : 'input';
      el.addEventListener(eventName, () => {
        const parentField = el.closest('.f');
        if (parentField && parentField.id && parentField.classList.contains('bad')) {
          setBad(parentField.id, false);
        }
        el.classList.remove('e', 'is-invalid');
        if (el.name && el.name !== 'captcha_code' && el.name !== 'website_hp') {
          saveDraft();
        }
      });
    });

    let currentStep = 1;
    const go = (n, scroll = true) => {
      currentStep = n;
      steps.forEach((s) => { s.hidden = Number(s.dataset.step) !== n; });
      bars.forEach((b, i) => b.classList.toggle('on', i < n));
      stepperItems.forEach((st) => {
        const idx = Number(st.dataset.st);
        st.classList.toggle('on', idx === n);
        st.classList.toggle('done', idx < n);
      });
      if (stepNameEl) {
        stepNameEl.textContent = stepLabels[n - 1] || '';
        if (scroll) {
          stepNameEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
          stepNameEl.focus({ preventScroll: true });
        }
      }
    };

    const fullName = () => {
      const fn = (document.getElementById('fn')?.value || '').trim();
      const mn = (document.getElementById('mn')?.value || '').trim();
      const ln = (document.getElementById('ln')?.value || '').trim();
      const sx = document.getElementById('sx')?.value || '';
      return [fn, mn, ln, sx].filter(Boolean).join(' ');
    };

    const normalizePhoneInput = (raw) => {
      let digits = String(raw || '').replace(/\D/g, '');
      if (digits.startsWith('639') && digits.length === 12) digits = '0' + digits.slice(2);
      return digits;
    };

    const alphaRegex = /^[A-Za-zÀ-ÖØ-öø-ÿ][A-Za-zÀ-ÖØ-öø-ÿ\s.\-']*$/;
    const noLeadingSpecialRegex = /^[A-Za-zÀ-ÖØ-öø-ÿ0-9]/;

    const validateStep = (n) => {
      let ok = true;
      let firstBad = null;
      const fail = (id, sel, msg, msgId) => {
        ok = false;
        setBad(id, true, msg);
        if (msgId) {
          const m = document.getElementById(msgId);
          if (m) {
            m.textContent = msg;
            m.hidden = false;
          }
        }
        if (!firstBad) firstBad = document.querySelector(sel);
      };

      if (n === 1) {
        if (!getSelectedDoc()) {
          fail('f-doc', 'input[name="document_slug"]', I18N.val_choose_doc || 'Please select a document before continuing.');
        } else {
          setBad('f-doc', false);
        }
      }

      if (n === 2) {
        const fnEl = document.getElementById('fn');
        const mnEl = document.getElementById('mn');
        const lnEl = document.getElementById('ln');
        const fnVal = fnEl.value.trim();
        const mnVal = mnEl ? mnEl.value.trim() : '';
        const lnVal = lnEl.value.trim();

        const fnBad = fnVal.length < 2 || !alphaRegex.test(fnVal);
        const mnBad = mnVal !== '' && !alphaRegex.test(mnVal);
        const lnBad = lnVal.length < 2 || !alphaRegex.test(lnVal);
        fnEl.classList.toggle('e', fnBad);
        if (mnEl) mnEl.classList.toggle('e', mnBad);
        lnEl.classList.toggle('e', lnBad);

        if (fnBad || mnBad || lnBad) {
          fail('f-name', fnBad ? '#fn' : (mnBad ? '#mn' : '#ln'), I18N.val_name || 'Name must start with a letter and contain alphabetical letters only.');
        } else {
          setBad('f-name', false);
        }

        const checked = getSelectedDoc();
        const tpl = checked ? checked.dataset.template : '';
        let computedAge = null;

        if (tpl === 'jobseeker') {
          const bv = bm.value && bd.value && by.value;
          let bok = false;
          if (bv) {
            const dt = new Date(Number(by.value), Number(bm.value) - 1, Number(bd.value));
            const today = new Date();
            bok = dt.getFullYear() === Number(by.value)
              && dt.getMonth() === Number(bm.value) - 1
              && dt.getDate() === Number(bd.value)
              && dt < today;
            if (bok) {
              computedAge = today.getFullYear() - dt.getFullYear()
                - ((today.getMonth() < dt.getMonth() || (today.getMonth() === dt.getMonth() && today.getDate() < dt.getDate())) ? 1 : 0);
            }
          }
          const sexEl = document.getElementById('sex');
          if (!bok || !sexEl.value) {
            const msg = !bok
              ? (bv ? (I18N.val_bday_invalid || 'Invalid date.') : (I18N.val_bday_missing || 'Select birth date and sex.'))
              : (I18N.val_sex || 'Select Male or Female.');
            fail('f-bday', !bok ? (bv ? '#bd' : '#bm') : '#sex', msg);
          } else {
            setBad('f-bday', false);
            syncBirthdate();
          }
        } else if (tpl !== 'business') {
          const sexEl = document.getElementById('sex');
          if (!sexEl.value) {
            fail('f-bday', '#sex', I18N.val_sex || 'Select Male or Female.');
          } else {
            setBad('f-bday', false);
          }
        }

        if (['clearance', 'certificate', 'indigency', 'jobseeker'].includes(tpl)) {
          const addrEl = document.getElementById('addr');
          const addrVal = addrEl.value.trim();
          if (addrVal.length < 6 || !noLeadingSpecialRegex.test(addrVal) || /[<>]/.test(addrVal)) {
            fail('f-addr', '#addr', I18N.val_addr || 'Enter a valid Barangay 138 address.');
          } else {
            setBad('f-addr', false);
          }
        } else {
          setBad('f-addr', false);
        }

        const phoneEl = document.getElementById('ph');
        const emailEl = document.getElementById('em');
        const ph = normalizePhoneInput(phoneEl.value);
        const em = emailEl.value.trim();

        if (!ph && !em) {
          fail('f-phone', '#ph', I18N.val_contact_one || 'Enter an 11-digit mobile number or email address.');
        } else if (ph && !/^09\d{9}$/.test(ph)) {
          fail('f-phone', '#ph', I18N.val_phone || 'Mobile number must be 11 digits starting with 09.');
        } else {
          setBad('f-phone', false);
        }

        if (em && !/^[A-Za-z0-9][A-Za-z0-9._%+\-]*@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/.test(em)) {
          fail('f-email', '#em', I18N.val_email || 'Enter a valid email address or leave blank.');
        } else {
          setBad('f-email', false);
        }

        if (!['jobseeker', 'business'].includes(tpl)) {
          const pVal = purposeInput.value.trim();
          if (pVal.length < 3 || !noLeadingSpecialRegex.test(pVal) || /[<>]/.test(pVal)) {
            fail('f-purpose', '#pur', I18N.val_purpose || 'Enter a valid purpose.');
          } else {
            setBad('f-purpose', false);
          }
        } else {
          setBad('f-purpose', false);
        }

        if (tpl === 'jobseeker') {
          const yrs = document.getElementById('years_of_residency');
          const oath = document.getElementById('oath_accepted');
          const yVal = Number(yrs.value);
          const exceedsAge = computedAge !== null && yVal > Math.max(1, computedAge);
          if (!/^\d+$/.test(yrs.value) || yVal < 1 || yVal > 120 || exceedsAge) {
            fail('f-years', '#years_of_residency', I18N.val_years || 'Enter 1 to 120 years (not exceeding your age).');
          } else {
            setBad('f-years', false);
          }
          if (!oath.checked) {
            fail('f-oath', '#oath_accepted', I18N.val_oath || 'Please check the Oath of Undertaking.', 'oathMsg');
          } else {
            const om = document.getElementById('oathMsg');
            if (om) om.hidden = true;
          }
        } else if (tpl === 'business') {
          const bn = document.getElementById('business_name');
          const bo = document.getElementById('owner_or_entity');
          const ba = document.getElementById('business_address');
          if (bn.value.trim().length < 2 || !noLeadingSpecialRegex.test(bn.value.trim()) || /[<>]/.test(bn.value)) fail('f-bizname', '#business_name', I18N.val_biz_name || 'Enter a valid business name.');
          else setBad('f-bizname', false);
          if (bo && bo.value.trim() !== '' && (!noLeadingSpecialRegex.test(bo.value.trim()) || /[<>]/.test(bo.value))) fail('f-bizowner', '#owner_or_entity', I18N.val_biz_owner || 'Invalid owner name.');
          else setBad('f-bizowner', false);
          if (ba.value.trim().length < 6 || !noLeadingSpecialRegex.test(ba.value.trim()) || /[<>]/.test(ba.value)) fail('f-bizaddr', '#business_address', I18N.val_biz_addr || 'Enter a valid business address.');
          else setBad('f-bizaddr', false);
        } else if (tpl === 'building') {
          const bdesc = document.getElementById('building_description');
          const bloc = document.getElementById('building_location');
          if (bdesc.value.trim().length < 3 || !noLeadingSpecialRegex.test(bdesc.value.trim()) || /[<>]/.test(bdesc.value)) fail('f-blddesc', '#building_description', I18N.val_bldg_desc || 'Enter a valid building description.');
          else setBad('f-blddesc', false);
          if (bloc.value.trim().length < 6 || !noLeadingSpecialRegex.test(bloc.value.trim()) || /[<>]/.test(bloc.value)) fail('f-bldloc', '#building_location', I18N.val_bldg_loc || 'Enter a valid construction location.');
          else setBad('f-bldloc', false);
        } else if (tpl === 'closure') {
          const cbn = document.getElementById('closure_business_name');
          const cdt = document.getElementById('closure_date');
          const cba = document.getElementById('closure_business_address');
          const todayIso = new Date().toISOString().slice(0, 10);
          if (cbn.value.trim().length < 2 || !noLeadingSpecialRegex.test(cbn.value.trim()) || /[<>]/.test(cbn.value)) fail('f-clsbiz', '#closure_business_name', I18N.val_biz_name || 'Enter a valid business name.');
          else setBad('f-clsbiz', false);
          if (!cdt.value || cdt.value > todayIso) fail('f-clsdate', '#closure_date', I18N.val_closure_date || 'Select a valid closure date.');
          else setBad('f-clsdate', false);
          if (cba.value.trim().length < 6 || !noLeadingSpecialRegex.test(cba.value.trim()) || /[<>]/.test(cba.value)) fail('f-clsaddr', '#closure_business_address', I18N.val_biz_addr || 'Enter a valid business address.');
          else setBad('f-clsaddr', false);
        }
      }

      if (n === 3) {
        const cap = document.getElementById('captcha_code');
        if (cap && cap.value.trim().length !== 6) {
          fail('f-captcha', '#captcha_code', I18N.val_captcha || 'Type the 6 characters shown in the security box.');
        } else {
          setBad('f-captcha', false);
        }

        const consent = document.getElementById('consent');
        const cm = document.getElementById('consentMsg');
        if (consent && !consent.checked) {
          ok = false;
          if (cm) {
            cm.textContent = I18N.val_consent || 'Please check the Data Privacy agreement box.';
            cm.hidden = false;
          }
          if (!firstBad) firstBad = consent;
        } else if (cm) {
          cm.hidden = true;
        }
      }

      if (firstBad) firstBad.focus();
      return ok;
    };

    const populateReview = () => {
      if (!reviewEl) return;
      const docOpt = getSelectedDoc();
      const noneTxt = I18N.none || 'None';
      const docName = docOpt ? (docOpt.dataset.name || docOpt.value) : noneTxt;
      const tpl = docOpt ? docOpt.dataset.template : '';
      const monthName = bm.options[bm.selectedIndex]?.text || '';
      const rows = [
        [I18N.review_doc || 'Document', `${docName} (${I18N.review_free || 'Free'})`],
        [I18N.review_fullname || 'Full name', fullName()],
      ];

      if (tpl !== 'business') {
        const sexSel = document.getElementById('sex');
        rows.push([I18N.review_sex || 'Sex', sexSel?.options[sexSel.selectedIndex]?.text || sexSel?.value || '']);
      }
      if (tpl === 'jobseeker') {
        rows.push([I18N.review_bday || 'Birthdate', `${monthName} ${bd.value}, ${by.value}`]);
        rows.push([I18N.review_years || 'Years in Barangay 138', `${document.getElementById('years_of_residency')?.value || ''} ${I18N.review_years_unit || 'year(s)'}`]);
      }
      if (['clearance', 'certificate', 'indigency', 'jobseeker'].includes(tpl)) {
        rows.push([I18N.review_addr || 'Home address', document.getElementById('addr')?.value || '']);
      }

      rows.push([I18N.review_mobile || 'Mobile number', document.getElementById('ph')?.value || noneTxt]);
      rows.push([I18N.review_email || 'Email', document.getElementById('em')?.value || noneTxt]);

      if (tpl === 'business') {
        rows.push([I18N.review_biz_name || 'Business name', document.getElementById('business_name')?.value || '']);
        const own = document.getElementById('owner_or_entity')?.value?.trim();
        if (own) rows.push([I18N.review_biz_owner || 'Owner / Corporation', own]);
        rows.push([I18N.review_biz_addr || 'Business address', document.getElementById('business_address')?.value || '']);
      } else if (tpl === 'building') {
        rows.push([I18N.review_bldg_desc || 'Building / project', document.getElementById('building_description')?.value || '']);
        rows.push([I18N.review_bldg_loc || 'Site address', document.getElementById('building_location')?.value || '']);
      } else if (tpl === 'closure') {
        rows.push([I18N.review_biz_name || 'Business name', document.getElementById('closure_business_name')?.value || '']);
        rows.push([I18N.review_closure_date || 'Date business closed', document.getElementById('closure_date')?.value || '']);
        rows.push([I18N.review_biz_addr || 'Business address', document.getElementById('closure_business_address')?.value || '']);
      }

      if (!['jobseeker', 'business'].includes(tpl)) {
        rows.push([I18N.review_purpose || 'Purpose', purposeInput?.value || '']);
      }

      reviewEl.innerHTML = rows.map(([k, v]) =>
        `<div><dt>${escapeHtml(k)}</dt><dd>${escapeHtml(v)}</dd></div>`
      ).join('');
    };

    form.querySelectorAll('[data-next]').forEach((btn) => {
      btn.addEventListener('click', () => {
        if (validateStep(currentStep)) {
          if (currentStep === 2) populateReview();
          go(currentStep + 1);
        }
      });
    });

    form.querySelectorAll('[data-prev]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const targetStep = currentStep - 1;
        if (targetStep === 1) {
          form.querySelectorAll('input[name="document_slug"]').forEach((r) => {
            r.checked = false;
          });
          syncDocumentFields();
        }
        go(targetStep);
      });
    });

    form.addEventListener('submit', (e) => {
      if (currentStep === 1) {
        e.preventDefault();
        const checked = getSelectedDoc();
        if (checked && docConfirmModal) openDocConfirm(checked);
        else validateStep(1);
        return;
      }
      if (currentStep !== 3) {
        e.preventDefault();
        const nb = form.querySelector(`.step[data-step="${currentStep}"] [data-next]`);
        if (nb) nb.click();
        return;
      }
      if (!validateStep(1) || !validateStep(2) || !validateStep(3)) {
        e.preventDefault();
        if (!validateStep(1)) go(1);
        else if (!validateStep(2)) go(2);
        else go(3);
        return;
      }

      const submitBtn = form.querySelector('button[type="submit"]');
      if (submitBtn) {
        submitBtn.classList.add('is-busy');
        submitBtn.disabled = true;
        submitBtn.textContent = I18N.btn_sending || 'Sending...';
      }
    });

    restoreDraftIfEmpty();
    syncDocumentFields();
    syncBirthdate();

    const errStep = steps.find((s) => s.querySelector('.bad, .is-invalid, .msg:not([hidden])'));
    if (errStep) {
      const n = Number(errStep.dataset.step);
      if (n === 3) populateReview();
      go(n, false);
    } else if (form.dataset.startStep) {
      go(Number(form.dataset.startStep), false);
    }
  }

  // 10. Double-submit prevention & branded confirmation modal for irreversible staff actions
  const adminConfirmModal = document.getElementById('adminConfirmModal');
  const adminConfirmText = document.getElementById('adminConfirmText');
  const adminConfirmOk = document.getElementById('adminConfirmOk');
  const adminConfirmCancel = document.getElementById('adminConfirmCancel');
  let pendingConfirmBtn = null;

  const closeAdminConfirm = (restoreFocus = true) => {
    if (adminConfirmModal) adminConfirmModal.hidden = true;
    const target = pendingConfirmBtn;
    pendingConfirmBtn = null;
    if (restoreFocus && target) target.focus();
  };

  if (adminConfirmModal && adminConfirmOk && adminConfirmCancel) {
    adminConfirmOk.addEventListener('click', () => {
      const btn = pendingConfirmBtn;
      closeAdminConfirm(false);
      if (!btn) return;
      btn.dataset.confirmed = '1';
      const parentForm = btn.closest('form');
      if (parentForm && typeof parentForm.requestSubmit === 'function') {
        parentForm.requestSubmit(btn);
      } else {
        btn.click();
      }
    });
    adminConfirmCancel.addEventListener('click', () => closeAdminConfirm(true));
    adminConfirmModal.addEventListener('click', (e) => {
      if (e.target === adminConfirmModal) closeAdminConfirm(true);
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !adminConfirmModal.hidden) {
        closeAdminConfirm(true);
      }
    });
  }

  document.querySelectorAll('button[data-confirm]').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      if (btn.dataset.confirmed === '1') {
        delete btn.dataset.confirmed;
        return;
      }
      const msg = btn.getAttribute('data-confirm');
      if (!msg) return;
      if (adminConfirmModal && adminConfirmText && adminConfirmOk) {
        e.preventDefault();
        pendingConfirmBtn = btn;
        adminConfirmText.textContent = msg;
        adminConfirmModal.hidden = false;
        adminConfirmOk.focus();
      } else if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  document.querySelectorAll('form[data-busy-submit]').forEach((f) => {
    f.addEventListener('submit', () => {
      const btn = f.querySelector('button[type="submit"]');
      if (btn) {
        btn.classList.add('is-busy');
        btn.disabled = true;
        const lbl = btn.getAttribute('data-busy-label');
        if (lbl) btn.textContent = lbl;
      }
    });
  });

  // 11. Admin verify decision helper
  const verifyForm = document.getElementById('adminVerifyForm');
  if (verifyForm) {
    const proofSel = verifyForm.querySelector('[name="proof_type"]');
    const noteBox = verifyForm.querySelector('[name="note"]');
    verifyForm.querySelectorAll('button[name="decision"]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const dec = btn.value;
        if (proofSel) proofSel.required = (dec === 'approve');
        if (noteBox) noteBox.required = (dec !== 'approve');
      });
    });
  }

  // 12. Mobile-Only Carousels (Home 3 Steps & Request 7 Document Cards)
  document.querySelectorAll('[data-mobile-carousel]').forEach((wrap) => {
    const track = wrap.querySelector('.mcar-track');
    const slides = Array.from(wrap.querySelectorAll('.mcar-slide'));
    const prevBtn = wrap.querySelector('[data-mcar-prev]');
    const nextBtn = wrap.querySelector('[data-mcar-next]');
    const dotsBox = wrap.querySelector('[data-mcar-dots]');
    const countEl = wrap.querySelector('[data-mcar-count]');
    if (!track || slides.length < 2) return;

    let activeIdx = 0;
    const dots = slides.map((_, idx) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 'mcar-dot' + (idx === 0 ? ' is-active' : '');
      b.setAttribute('aria-label', `${idx + 1} / ${slides.length}`);
      b.addEventListener('click', () => scrollToSlide(idx));
      if (dotsBox) dotsBox.appendChild(b);
      return b;
    });

    const syncUi = (idx) => {
      activeIdx = Math.max(0, Math.min(slides.length - 1, idx));
      dots.forEach((d, i) => d.classList.toggle('is-active', i === activeIdx));
      if (countEl) countEl.textContent = `${activeIdx + 1} / ${slides.length}`;
      if (prevBtn) prevBtn.disabled = activeIdx === 0;
      if (nextBtn) nextBtn.disabled = activeIdx === slides.length - 1;
    };

    const scrollToSlide = (idx) => {
      const clamped = Math.max(0, Math.min(slides.length - 1, idx));
      const slide = slides[clamped];
      if (!slide) return;
      track.scrollTo({ left: slide.offsetLeft - track.offsetLeft, behavior: 'smooth' });
      syncUi(clamped);
    };

    if (prevBtn) prevBtn.addEventListener('click', () => scrollToSlide(activeIdx - 1));
    if (nextBtn) nextBtn.addEventListener('click', () => scrollToSlide(activeIdx + 1));

    let scrollDebounce = null;
    track.addEventListener('scroll', () => {
      clearTimeout(scrollDebounce);
      scrollDebounce = setTimeout(() => {
        const slideW = slides[0].getBoundingClientRect().width || 1;
        const idx = Math.round(track.scrollLeft / (slideW + 14));
        syncUi(idx);
      }, 60);
    }, { passive: true });

    syncUi(0);
  });

  // 13. Client Satisfaction Rating Pop-Up Modal (post-submission)
  const satModal = document.getElementById('satisfactionModal');
  const satForm = document.getElementById('satisfactionForm');
  if (satModal && satForm) {
    const satStars = Array.from(satModal.querySelectorAll('.sat-star'));
    const satValInput = document.getElementById('satRatingValue');
    const satLabel = document.getElementById('satRatingLabel');
    const satErr = document.getElementById('satErrorMsg');
    const satSkip = document.getElementById('satSkipBtn');
    const satSubmit = document.getElementById('satSubmitBtn');
    const openSatBtn = document.getElementById('openSatisfactionBtn');
    const satBanner = document.getElementById('satThanksBanner');
    const satLabels = I18N.sat_labels || { 1: '1/5', 2: '2/5', 3: '3/5', 4: '4/5', 5: '5/5' };
    let selectedStar = 0;

    const paintStars = (val, isHover = false) => {
      satStars.forEach((btn) => {
        const s = Number(btn.dataset.star);
        btn.classList.toggle('is-active', !isHover && s <= selectedStar);
        btn.classList.toggle('is-hover', isHover && s <= val);
        btn.setAttribute('aria-checked', String(s === selectedStar));
      });
      if (satLabel) {
        const showVal = isHover ? val : selectedStar;
        satLabel.textContent = showVal > 0 ? (satLabels[showVal] || `${showVal} / 5`) : '\u00A0';
      }
    };

    satStars.forEach((btn) => {
      const s = Number(btn.dataset.star);
      btn.addEventListener('mouseenter', () => paintStars(s, true));
      btn.addEventListener('mouseleave', () => paintStars(0, false));
      btn.addEventListener('click', () => {
        selectedStar = s;
        if (satValInput) satValInput.value = String(s);
        if (satErr) satErr.hidden = true;
        paintStars(s, false);
      });
    });

    const openSat = () => {
      satModal.hidden = false;
      if (satStars[4]) satStars[4].focus();
    };
    const closeSat = () => {
      satModal.hidden = true;
    };

    if (satSkip) satSkip.addEventListener('click', closeSat);
    if (openSatBtn) openSatBtn.addEventListener('click', openSat);
    satModal.addEventListener('click', (e) => {
      if (e.target === satModal) closeSat();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !satModal.hidden) closeSat();
    });

    if (satModal.dataset.autoOpen === '1') {
      setTimeout(openSat, 450);
    }

    satForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!selectedStar || selectedStar < 1 || selectedStar > 5) {
        if (satErr) {
          satErr.textContent = I18N.sat_err_star || 'Please select 1 to 5 stars.';
          satErr.hidden = false;
        }
        return;
      }

      if (satSubmit) satSubmit.disabled = true;
      try {
        const formData = new FormData(satForm);
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch(satForm.action, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrf,
          },
          body: formData,
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.ok) {
          closeSat();
          if (openSatBtn) openSatBtn.hidden = true;
          if (satBanner) {
            satBanner.textContent = data.message || I18N.sat_thanks || 'Thank you!';
            satBanner.hidden = false;
          }
        } else {
          const msg = data.message || Object.values(data.errors || {})[0]?.[0] || 'Unable to submit rating.';
          if (satErr) {
            satErr.textContent = msg;
            satErr.hidden = false;
          }
        }
      } catch (_) {
        if (satErr) {
          satErr.textContent = 'Connection error. Please try again.';
          satErr.hidden = false;
        }
      } finally {
        if (satSubmit) satSubmit.disabled = false;
      }
    });
  }
});

function escapeHtml(str) {
  return String(str).replace(/[&<>"']/g, (m) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;',
  }[m]));
}
