(() => {
  const MODAL_ID = 'anshEnquiryModal';
  const WEB3FORMS_ACCESS_KEY = '8619e50c-267e-4a57-99d3-82d6af0d360a';
  let autoCloseTimer = null;

  const COUNTRIES = [
    { iso: 'IN', name: 'India', code: '+91' },
    { iso: 'AE', name: 'United Arab Emirates', code: '+971' },
    { iso: 'US', name: 'United States', code: '+1' },
    { iso: 'GB', name: 'United Kingdom', code: '+44' },
    { iso: 'CA', name: 'Canada', code: '+1' },
    { iso: 'AU', name: 'Australia', code: '+61' },
    { iso: 'SG', name: 'Singapore', code: '+65' },
    { iso: 'SA', name: 'Saudi Arabia', code: '+966' },
    { iso: 'QA', name: 'Qatar', code: '+974' },
    { iso: 'KW', name: 'Kuwait', code: '+965' },
    { iso: 'OM', name: 'Oman', code: '+968' },
    { iso: 'BH', name: 'Bahrain', code: '+973' },
    { iso: 'DE', name: 'Germany', code: '+49' },
    { iso: 'FR', name: 'France', code: '+33' },
    { iso: 'IT', name: 'Italy', code: '+39' },
    { iso: 'ES', name: 'Spain', code: '+34' },
    { iso: 'NL', name: 'Netherlands', code: '+31' },
    { iso: 'CH', name: 'Switzerland', code: '+41' },
    { iso: 'NZ', name: 'New Zealand', code: '+64' },
    { iso: 'JP', name: 'Japan', code: '+81' },
    { iso: 'KR', name: 'South Korea', code: '+82' },
    { iso: 'MY', name: 'Malaysia', code: '+60' },
    { iso: 'TH', name: 'Thailand', code: '+66' },
    { iso: 'ID', name: 'Indonesia', code: '+62' },
    { iso: 'HK', name: 'Hong Kong', code: '+852' },
    { iso: 'ZA', name: 'South Africa', code: '+27' },
    { iso: 'NP', name: 'Nepal', code: '+977' },
    { iso: 'LK', name: 'Sri Lanka', code: '+94' },
    { iso: 'BD', name: 'Bangladesh', code: '+880' },
    { iso: 'PK', name: 'Pakistan', code: '+92' },
    { iso: 'BR', name: 'Brazil', code: '+55' },
    { iso: 'MX', name: 'Mexico', code: '+52' },
    { iso: 'RU', name: 'Russia', code: '+7' },
    { iso: 'CN', name: 'China', code: '+86' },
    { iso: 'KE', name: 'Kenya', code: '+254' },
    { iso: 'NG', name: 'Nigeria', code: '+234' },
  ];

  let userManuallySelectedCountry = false;

  function renderFlagSvg(iso) {
    const code = String(iso || 'IN').toUpperCase();
    if (code === 'IN') {
      return '<svg width="20" height="14" viewBox="0 0 20 14" style="display:block;border-radius:2px;box-shadow:0 0 0 1px rgba(0,0,0,.08)"><rect width="20" height="4.67" fill="#FF9933"/><rect y="4.67" width="20" height="4.67" fill="#FFFFFF"/><rect y="9.33" width="20" height="4.67" fill="#138808"/><circle cx="10" cy="7" r="1.6" fill="none" stroke="#000080" stroke-width="0.6"/></svg>';
    }
    if (code === 'AE') {
      return '<svg width="20" height="14" viewBox="0 0 20 14" style="display:block;border-radius:2px;box-shadow:0 0 0 1px rgba(0,0,0,.08)"><rect width="20" height="4.67" fill="#00732F"/><rect y="4.67" width="20" height="4.67" fill="#FFFFFF"/><rect y="9.33" width="20" height="4.67" fill="#000000"/><rect width="5.5" height="14" fill="#FF0000"/></svg>';
    }
    if (code === 'US') {
      return '<svg width="20" height="14" viewBox="0 0 20 14" style="display:block;border-radius:2px;box-shadow:0 0 0 1px rgba(0,0,0,.08)"><rect width="20" height="14" fill="#FFFFFF"/><rect y="0" width="20" height="2" fill="#B22234"/><rect y="4" width="20" height="2" fill="#B22234"/><rect y="8" width="20" height="2" fill="#B22234"/><rect y="12" width="20" height="2" fill="#B22234"/><rect width="9" height="8" fill="#3C3B6E"/></svg>';
    }
    if (code === 'GB') {
      return '<svg width="20" height="14" viewBox="0 0 20 14" style="display:block;border-radius:2px;box-shadow:0 0 0 1px rgba(0,0,0,.08)"><rect width="20" height="14" fill="#012169"/><path d="M0 0L20 14M20 0L0 14" stroke="#FFFFFF" stroke-width="2.4"/><path d="M0 0L20 14M20 0L0 14" stroke="#C8102E" stroke-width="1.2"/><path d="M10 0V14M0 7H20" stroke="#FFFFFF" stroke-width="3.6"/><path d="M10 0V14M0 7H20" stroke="#C8102E" stroke-width="2"/></svg>';
    }
    if (code === 'CA') {
      return '<svg width="20" height="14" viewBox="0 0 20 14" style="display:block;border-radius:2px;box-shadow:0 0 0 1px rgba(0,0,0,.08)"><rect width="20" height="14" fill="#FFFFFF"/><rect width="5" height="14" fill="#FF0000"/><rect x="15" width="5" height="14" fill="#FF0000"/><circle cx="10" cy="7" r="2.6" fill="#FF0000"/></svg>';
    }
    if (code === 'DE') {
      return '<svg width="20" height="14" viewBox="0 0 20 14" style="display:block;border-radius:2px;box-shadow:0 0 0 1px rgba(0,0,0,.08)"><rect width="20" height="4.67" fill="#000000"/><rect y="4.67" width="20" height="4.67" fill="#DD0000"/><rect y="9.33" width="20" height="4.67" fill="#FFCE00"/></svg>';
    }
    if (code === 'FR') {
      return '<svg width="20" height="14" viewBox="0 0 20 14" style="display:block;border-radius:2px;box-shadow:0 0 0 1px rgba(0,0,0,.08)"><rect width="6.67" height="14" fill="#0055A4"/><rect x="6.67" width="6.67" height="14" fill="#FFFFFF"/><rect x="13.33" width="6.67" height="14" fill="#EF4135"/></svg>';
    }
    return `<span style="display:inline-flex;align-items:center;justify-content:center;width:22px;height:15px;border-radius:3px;background:#0e2244;color:#f5deb0;font-size:9.5px;font-weight:800;letter-spacing:0.03em;">${code}</span>`;
  }

  function guessCountryByTimezone() {
    try {
      const tz = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
      if (tz.includes('Kolkata') || tz.includes('Calcutta')) return 'IN';
      if (tz.includes('Dubai')) return 'AE';
      if (tz.includes('Riyadh')) return 'SA';
      if (tz.includes('Qatar')) return 'QA';
      if (tz.includes('Kuwait')) return 'KW';
      if (tz.includes('Muscat')) return 'OM';
      if (tz.includes('Bahrain')) return 'BH';
      if (tz.includes('Singapore')) return 'SG';
      if (tz.includes('London')) return 'GB';
      if (tz.includes('Berlin')) return 'DE';
      if (tz.includes('Paris')) return 'FR';
      if (tz.includes('Sydney') || tz.includes('Melbourne') || tz.includes('Perth') || tz.includes('Brisbane')) return 'AU';
      if (tz.includes('Toronto') || tz.includes('Vancouver')) return 'CA';
      if (tz.startsWith('America/')) return 'US';
      if (tz.includes('Tokyo')) return 'JP';
      if (tz.includes('Auckland')) return 'NZ';
    } catch {}
    return 'IN';
  }

  async function detectUserCountryIso() {
    const endpoints = [
      {
        url: 'https://api.country.is/',
        extract: (d) => d && d.country
      },
      {
        url: 'https://ipwho.is/',
        extract: (d) => (d && d.success !== false ? d.country_code : '')
      },
      {
        url: 'https://ipapi.co/json/',
        extract: (d) => d && d.country_code
      }
    ];

    for (const ep of endpoints) {
      try {
        const ctrl = new AbortController();
        const t = setTimeout(() => ctrl.abort(), 2500);
        const res = await fetch(ep.url, { signal: ctrl.signal, cache: 'no-store' });
        clearTimeout(t);
        if (res.ok) {
          const data = await res.json();
          const iso = String(ep.extract(data) || '').trim().toUpperCase();
          if (iso && COUNTRIES.some(c => c.iso === iso)) {
            return iso;
          }
        }
      } catch {}
    }

    return guessCountryByTimezone();
  }

  function applyCountrySelection(overlay, iso) {
    const ccSel = overlay.querySelector('#enqCountryCode');
    const flagEl = overlay.querySelector('#enqFlag');
    const dialEl = overlay.querySelector('#enqDialText');
    if (!ccSel) return;

    const idx = [...ccSel.options].findIndex(o => o.dataset.iso === iso);
    if (idx >= 0) ccSel.selectedIndex = idx;
    const opt = ccSel.options[ccSel.selectedIndex];
    if (opt) {
      if (flagEl) flagEl.innerHTML = renderFlagSvg(opt.dataset.iso);
      if (dialEl) dialEl.textContent = opt.value;
    }
  }

  function isPopupActionHref(href) {
    if (!href) return false;
    try {
      const decoded = decodeURIComponent(href);
      if (!decoded.includes('elementor-action') || !decoded.includes('popup')) return false;
      const m = decoded.match(/settings=([^&]+)/);
      if (m && m[1]) {
        try {
          return atob(m[1]).includes('1114');
        } catch {}
      }
      return true;
    } catch {
      return href.includes('elementor-action');
    }
  }

  function mapCategoryOption(category, propType) {
    const c = String(category || '').trim().toLowerCase();
    if (c === 'residential') return 'Residential';
    if (c === 'weekend villa' || c === 'weekend villas') return 'Weekend Villas';
    if (c === 'plots') return 'Plots';
    if (c === 'commercial' || c === 'commercial projects') return 'Commercial Projects';
    if (c === 'gift city') return 'GIFT City';
    const t = String(propType || '').trim().toLowerCase();
    if (t.includes('commercial') || t.includes('office') || t.includes('shop')) return 'Commercial Projects';
    if (t.includes('villa')) return 'Weekend Villas';
    if (t.includes('plot')) return 'Plots';
    return '';
  }

  function ensureModal() {
    let overlay = document.getElementById(MODAL_ID);
    if (overlay) return overlay;

    overlay = document.createElement('div');
    overlay.id = MODAL_ID;
    overlay.className = 'ansh-enq-overlay';
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-labelledby', 'anshEnqHeading');

    const countryOptionsHtml = COUNTRIES.map(c =>
      `<option value="${c.code}" data-iso="${c.iso}">${c.name} (${c.code})</option>`
    ).join('');

    overlay.innerHTML = `
      <div class="ansh-enq-card">
        <svg class="ansh-enq-top-wave" viewBox="0 0 320 96" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
          <path d="M88 0C148 38 228 72 320 64V0H88Z" fill="#0D2345"/>
          <path d="M58 0C122 44 218 82 320 71V63C224 72 140 36 86 0H58Z" fill="url(#topGoldGrad)"/>
          <defs>
            <linearGradient id="topGoldGrad" x1="58" y1="0" x2="320" y2="71" gradientUnits="userSpaceOnUse">
              <stop offset="0%" stop-color="#D4AF5A"/>
              <stop offset="55%" stop-color="#F0D78C"/>
              <stop offset="100%" stop-color="#B98D2F"/>
            </linearGradient>
          </defs>
        </svg>

        <button type="button" class="ansh-enq-close" id="anshEnqCloseBtn" aria-label="Close Enquiry Popup">&times;</button>

        <div class="ansh-enq-inner">
          <div class="ansh-enq-header">
            <div class="ansh-enq-badge-icon" aria-hidden="true">
              <i class="fas fa-city"></i>
            </div>
            <div class="ansh-enq-divider-bar" aria-hidden="true"></div>
            <div class="ansh-enq-title-wrap">
              <h3 id="anshEnqHeading">Enquire Now</h3>
              <p>Share your details and requirement, our team will get in touch with you shortly.</p>
            </div>
          </div>

          <div id="anshEnqFeedback" class="ansh-enq-feedback" role="alert"></div>

          <form id="anshEnqForm" novalidate>
            <div class="ansh-enq-grid">
              <div class="ansh-enq-field">
                <label class="ansh-enq-label" for="enqFirstName">
                  <span class="ansh-enq-label-ico"><i class="far fa-user"></i></span>
                  <span>First Name</span>
                  <span class="ansh-enq-req">*</span>
                </label>
                <input type="text" id="enqFirstName" name="first_name" class="ansh-enq-input" placeholder="Enter first name" required>
              </div>

              <div class="ansh-enq-field">
                <label class="ansh-enq-label" for="enqLastName">
                  <span class="ansh-enq-label-ico"><i class="far fa-user"></i></span>
                  <span>Last Name</span>
                  <span class="ansh-enq-req">*</span>
                </label>
                <input type="text" id="enqLastName" name="last_name" class="ansh-enq-input" placeholder="Enter last name" required>
              </div>

              <div class="ansh-enq-field">
                <label class="ansh-enq-label" for="enqEmail">
                  <span class="ansh-enq-label-ico"><i class="far fa-envelope"></i></span>
                  <span>Email Address</span>
                  <span class="ansh-enq-req">*</span>
                </label>
                <input type="email" id="enqEmail" name="email" class="ansh-enq-input" placeholder="Enter your email address" required>
              </div>

              <div class="ansh-enq-field">
                <label class="ansh-enq-label" for="enqPhone">
                  <span class="ansh-enq-label-ico"><i class="fas fa-phone-alt"></i></span>
                  <span>Phone Number</span>
                  <span class="ansh-enq-req">*</span>
                </label>
                <div class="ansh-enq-phone-box">
                  <div class="ansh-enq-cc-wrap">
                    <span class="ansh-enq-flag" id="enqFlag" aria-hidden="true">${renderFlagSvg('IN')}</span>
                    <span class="ansh-enq-dial-text" id="enqDialText">+91</span>
                    <i class="fas fa-chevron-down ansh-enq-cc-caret" aria-hidden="true"></i>
                    <select id="enqCountryCode" name="country_code" class="ansh-enq-cc" aria-label="Country Code">
                      ${countryOptionsHtml}
                    </select>
                  </div>
                  <input type="tel" id="enqPhone" name="phone" placeholder="Enter phone number" required>
                </div>
              </div>

              <div class="ansh-enq-field">
                <label class="ansh-enq-label" for="enqPurpose">
                  <span class="ansh-enq-label-ico"><i class="fas fa-layer-group"></i></span>
                  <span>Requirement / Purpose</span>
                  <span class="ansh-enq-req">*</span>
                </label>
                <select id="enqPurpose" name="purpose" class="ansh-enq-select" required>
                  <option value="" disabled selected>Select requirement / purpose</option>
                  <option value="Buy">Buy</option>
                  <option value="Sell">Sell</option>
                  <option value="Invest">Invest</option>
                  <option value="Rent">Rent</option>
                </select>
              </div>

              <div class="ansh-enq-field">
                <label class="ansh-enq-label" for="enqPropertyType">
                  <span class="ansh-enq-label-ico"><i class="fas fa-th-large"></i></span>
                  <span>Select Property</span>
                  <span class="ansh-enq-req">*</span>
                </label>
                <select id="enqPropertyType" name="property_type" class="ansh-enq-select" required>
                  <option value="" disabled selected>Select property type</option>
                  <option value="Residential">Residential</option>
                  <option value="Weekend Villas">Weekend Villas</option>
                  <option value="Plots">Plots</option>
                  <option value="Commercial Projects">Commercial Projects</option>
                  <option value="GIFT City">GIFT City</option>
                </select>
              </div>

              <div class="ansh-enq-field">
                <label class="ansh-enq-label" for="enqPropertyName">
                  <span class="ansh-enq-label-ico"><i class="fas fa-home"></i></span>
                  <span>Property Name</span>
                  <span class="ansh-enq-req">*</span>
                </label>
                <input type="text" id="enqPropertyName" name="property_name" class="ansh-enq-input" placeholder="Enter property name" required>
              </div>

              <div class="ansh-enq-field">
                <label class="ansh-enq-label" for="enqBudget">
                  <span class="ansh-enq-label-ico"><i class="fas fa-coins"></i></span>
                  <span>Budget</span>
                  <span class="ansh-enq-req">*</span>
                </label>
                <select id="enqBudget" name="budget" class="ansh-enq-select" required>
                  <option value="" disabled selected>Select budget</option>
                  <option value="Below ₹ 50 Lakhs">Below ₹ 50 Lakhs</option>
                  <option value="₹ 50 Lakhs - ₹ 1 Cr">₹ 50 Lakhs - ₹ 1 Cr</option>
                  <option value="₹ 1 Cr - ₹ 2 Cr">₹ 1 Cr - ₹ 2 Cr</option>
                  <option value="₹ 2 Cr - ₹ 5 Cr">₹ 2 Cr - ₹ 5 Cr</option>
                  <option value="₹ 5 Cr+">₹ 5 Cr+</option>
                </select>
              </div>

              <div class="ansh-enq-field full">
                <label class="ansh-enq-label" for="enqMessage">
                  <span class="ansh-enq-label-ico"><i class="far fa-comment-dots"></i></span>
                  <span>Message</span>
                </label>
                <textarea id="enqMessage" name="message" class="ansh-enq-textarea" placeholder="Tell us more about your requirement..."></textarea>
              </div>
            </div>

            <div class="ansh-enq-submit-wrap">
              <button type="submit" id="anshEnqSubmitBtn" class="ansh-enq-submit-btn">
                <span>Submit Enquiry</span>
                <i class="far fa-paper-plane" aria-hidden="true"></i>
              </button>
            </div>
          </form>
          <div id="anshEnqThankYou" class="ansh-enq-thankyou" style="display:none;text-align:center;padding:38px 18px 34px;">
            <div style="width:74px;height:74px;margin:0 auto 18px;border-radius:50%;background:linear-gradient(135deg,#0d2345 0%,#1a3a6b 100%);border:2.5px solid #d4af5a;display:flex;align-items:center;justify-content:center;box-shadow:0 12px 28px rgba(13,35,69,0.2);">
              <svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="#f0d78c" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            </div>
            <h3 style="margin:0 0 10px;font-size:24px;font-weight:800;color:#0d2345;">Thank You!</h3>
            <p id="anshEnqThankYouText" style="margin:0 auto;max-width:420px;font-size:15px;line-height:1.65;color:#475569;">
              Your enquiry has been submitted successfully. Our team will contact you shortly.
            </p>
          </div>
        </div>

        <div class="ansh-enq-bottom-art" aria-hidden="true">
          <svg viewBox="0 0 720 62" preserveAspectRatio="none" fill="none" xmlns="http://www.w3.org/2000/svg">
            <g opacity="0.14" fill="#0E2244">
              <rect x="520" y="10" width="22" height="52" rx="1"/>
              <rect x="548" y="2" width="28" height="60" rx="1"/>
              <rect x="582" y="16" width="20" height="46" rx="1"/>
              <rect x="608" y="6" width="32" height="56" rx="1"/>
              <rect x="646" y="18" width="24" height="44" rx="1"/>
            </g>
            <path d="M0 18C170 46 390 54 720 20V62H0V18Z" fill="#0D2345"/>
            <path d="M0 14C172 42 392 50 720 15V21C390 55 170 47 0 20V14Z" fill="url(#botGoldGrad)"/>
            <defs>
              <linearGradient id="botGoldGrad" x1="0" y1="14" x2="720" y2="21" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#D4AF5A"/>
                <stop offset="50%" stop-color="#F0D78C"/>
                <stop offset="100%" stop-color="#B98D2F"/>
              </linearGradient>
            </defs>
          </svg>
        </div>
      </div>
    `;

    document.body.appendChild(overlay);

    const ccSel = overlay.querySelector('#enqCountryCode');
    const flagEl = overlay.querySelector('#enqFlag');
    const dialEl = overlay.querySelector('#enqDialText');
    ccSel.addEventListener('change', () => {
      userManuallySelectedCountry = true;
      const opt = ccSel.options[ccSel.selectedIndex];
      if (opt) {
        if (flagEl) flagEl.innerHTML = renderFlagSvg(opt.dataset.iso);
        if (dialEl) dialEl.textContent = opt.value;
      }
    });

    // Apply timezone guess immediately, then refine via live IP lookup
    applyCountrySelection(overlay, guessCountryByTimezone());
    detectUserCountryIso().then((iso) => {
      if (!userManuallySelectedCountry) applyCountrySelection(overlay, iso);
    });

    overlay.querySelector('#anshEnqCloseBtn').addEventListener('click', closeEnquiryModal);
    overlay.addEventListener('click', (e) => {
      if (e.target === overlay) closeEnquiryModal();
    });

    const form = overlay.querySelector('#anshEnqForm');
    const tyBox = overlay.querySelector('#anshEnqThankYou');
    const tyText = overlay.querySelector('#anshEnqThankYouText');

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const fb = overlay.querySelector('#anshEnqFeedback');
      const btn = overlay.querySelector('#anshEnqSubmitBtn');

      const payload = {
        first_name: overlay.querySelector('#enqFirstName').value.trim(),
        last_name: overlay.querySelector('#enqLastName').value.trim(),
        email: overlay.querySelector('#enqEmail').value.trim(),
        country_code: overlay.querySelector('#enqCountryCode').value,
        phone: overlay.querySelector('#enqPhone').value.trim(),
        purpose: overlay.querySelector('#enqPurpose').value,
        property_type: overlay.querySelector('#enqPropertyType').value,
        property_name: overlay.querySelector('#enqPropertyName').value.trim(),
        budget: overlay.querySelector('#enqBudget').value,
        message: overlay.querySelector('#enqMessage').value.trim(),
      };

      if (!payload.first_name || !payload.last_name || !payload.email || !payload.phone || !payload.purpose || !payload.property_type || !payload.property_name || !payload.budget) {
        fb.className = 'ansh-enq-feedback show error';
        fb.innerHTML = '<i class="fas fa-exclamation-circle"></i> Please fill in all required fields (*).';
        return;
      }

      btn.disabled = true;
      btn.querySelector('span').textContent = 'Submitting...';

      try {
        if (!WEB3FORMS_ACCESS_KEY || WEB3FORMS_ACCESS_KEY === 'YOUR_WEB3FORMS_ACCESS_KEY') {
          throw new Error('Please add your Web3Forms Access Key in assets/js/enquiry-popup.js.');
        }

        const web3Payload = {
          access_key: WEB3FORMS_ACCESS_KEY,
          subject: `New Property Enquiry: ${payload.property_name || payload.property_type} (${payload.purpose})`,
          from_name: 'Ansh Properties Website',
          name: `${payload.first_name} ${payload.last_name}`.trim(),
          email: payload.email,
          replyto: payload.email,
          phone: `${payload.country_code} ${payload.phone}`.trim(),
          purpose: payload.purpose,
          property_type: payload.property_type,
          property_name: payload.property_name,
          budget: payload.budget,
          message: payload.message || 'N/A',
          page_url: window.location.href,
        };

        const mailRes = await fetch('https://api.web3forms.com/submit', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
          },
          body: JSON.stringify(web3Payload),
        });
        const mailData = await mailRes.json().catch(() => ({}));
        if (!mailRes.ok || !mailData.success) {
          throw new Error(mailData.message || 'Could not send enquiry. Please try again.');
        }

        form.reset();
        fb.className = 'ansh-enq-feedback';
        form.style.display = 'none';
        if (tyText) {
          tyText.textContent = `Thank you, ${payload.first_name}! Your enquiry has been submitted successfully. Our team will contact you shortly.`;
        }
        if (tyBox) tyBox.style.display = 'block';
        detectUserCountryIso().then((iso) => applyCountrySelection(overlay, iso));
        if (autoCloseTimer) clearTimeout(autoCloseTimer);
        autoCloseTimer = setTimeout(() => {
          closeEnquiryModal();
        }, 2500);
      } catch (err) {
        fb.className = 'ansh-enq-feedback show error';
        fb.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + (err.message || 'Submission failed. Please try again.');
      } finally {
        btn.disabled = false;
        btn.querySelector('span').textContent = 'Submit Enquiry';
      }
    });

    return overlay;
  }

  function openEnquiryModal(prefill) {
    const overlay = ensureModal();
    userManuallySelectedCountry = false;
    detectUserCountryIso().then((iso) => {
      if (!userManuallySelectedCountry) applyCountrySelection(overlay, iso);
    });
    const fb = overlay.querySelector('#anshEnqFeedback');
    fb.className = 'ansh-enq-feedback';
    fb.innerHTML = '';
    const formEl = overlay.querySelector('#anshEnqForm');
    const tyEl = overlay.querySelector('#anshEnqThankYou');
    if (formEl) formEl.style.display = '';
    if (tyEl) tyEl.style.display = 'none';

    const propNameInput = overlay.querySelector('#enqPropertyName');
    const propTypeSelect = overlay.querySelector('#enqPropertyType');

    if (prefill && prefill.title) {
      propNameInput.value = prefill.title;
      const mapped = mapCategoryOption(prefill.category, prefill.propertyType);
      if (mapped) propTypeSelect.value = mapped;
    } else {
      propNameInput.value = '';
      propTypeSelect.value = '';
    }

    overlay.classList.add('open');
    document.documentElement.style.overflow = 'hidden';
    document.body.style.overflow = 'hidden';

    setTimeout(() => {
      overlay.querySelector('#enqFirstName')?.focus({ preventScroll: true });
    }, 80);
  }

  function closeEnquiryModal() {
    if (autoCloseTimer) {
      clearTimeout(autoCloseTimer);
      autoCloseTimer = null;
    }
    const overlay = document.getElementById(MODAL_ID);
    if (!overlay) return;
    overlay.classList.remove('open');
    document.documentElement.style.overflow = '';
    document.body.style.overflow = '';
    if (window.location.hash.includes('elementor-action')) {
      try {
        history.replaceState(null, '', window.location.pathname + window.location.search);
      } catch {}
    }
  }

  document.addEventListener('click', (e) => {
    const link = e.target.closest('a[href*="elementor-action"]');
    if (link && isPopupActionHref(link.getAttribute('href'))) {
      e.preventDefault();
      e.stopImmediatePropagation();

      const propBtn = e.target.closest('.ansh-dyn-arrow-btn');
      const card = e.target.closest('.ansh-dyn-card');
      const title =
        propBtn?.dataset.propTitle ||
        card?.querySelector('.ansh-dyn-title')?.textContent?.trim() ||
        '';
      const category =
        propBtn?.dataset.propCategory ||
        card?.querySelector('.ansh-dyn-badge-cat')?.textContent?.trim() ||
        '';
      const propertyType =
        propBtn?.dataset.propType ||
        card?.querySelector('.ansh-dyn-badge-type')?.textContent?.trim() ||
        '';

      openEnquiryModal(title ? { title, category, propertyType } : null);
    }
  }, true);

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeEnquiryModal();
  });

  if (isPopupActionHref(window.location.hash)) {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', () => openEnquiryModal(null));
    } else {
      openEnquiryModal(null);
    }
  }

  const upgradeMobileMenuIcons = () => {
    document.querySelectorAll('.elementor-element-5438bf2 .elementskit-menu-hamburger').forEach((btn) => {
      if (btn.dataset.anshIconUpgraded === '1') return;
      btn.dataset.anshIconUpgraded = '1';
      btn.innerHTML =
        '<svg aria-hidden="true" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" style="fill:none !important;stroke:#ffffff !important;"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>';
    });
    document.querySelectorAll('.elementor-element-5438bf2 .ekit-menu-dropdown-toggle').forEach((toggle) => {
      if (toggle.dataset.anshDdBound === '1') return;
      toggle.dataset.anshDdBound = '1';
      toggle.addEventListener('click', (e) => {
        if (window.innerWidth > 1024) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        const panel = toggle.parentElement?.querySelector('.elementskit-dropdown');
        if (panel) {
          const isOpen = panel.classList.toggle('elementskit-dropdown-open');
          panel.style.display = isOpen ? 'block' : 'none';
        }
      }, true);
    });
  };
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', upgradeMobileMenuIcons);
  } else {
    upgradeMobileMenuIcons();
  }

  window.openAnshEnquiryPopup = openEnquiryModal;
  window.closeAnshEnquiryPopup = closeEnquiryModal;
})();
