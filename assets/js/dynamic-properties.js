(() => {
  const path = window.location.pathname.toLowerCase();
  const pageCategoryMap = {
    'residential.html': 'Residential',
    'commercial.html': 'Commercial',
    'weekend-villa.html': 'Weekend Villa',
    'plots.html': 'Plots',
    'gift-city.html': 'GIFT City',
  };

  let pageFile = path.split('/').pop() || 'index.html';
  if (pageFile === '') pageFile = 'index.html';

  const escapeHtml = (str) =>
    String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');

  const norm = (str) => String(str ?? '').replace(/\s+/g, ' ').trim().toLowerCase();

  const formatPrice = (raw) => {
    const p = String(raw ?? '').trim();
    if (!p) return '';
    if (/^(?:₹|rs\.?|inr|\$|€|£)/i.test(p)) return p;
    return `₹ ${p}`;
  };

  const getCtaHref = () => {
    if (document.querySelector('[data-elementor-id="1114"]')) {
      return '#elementor-action%3Aaction%3Dpopup%3Aopen%26settings%3DeyJpZCI6IjExMTQiLCJ0b2dnbGUiOmZhbHNlfQ%3D%3D';
    }
    return 'contact-us.html';
  };

  const createCardHtml = (prop) => {
    const imgSrc = prop.image_path
      ? escapeHtml(prop.image_path)
      : 'assets/wp-content/uploads/2025/03/ansh-properties-logo-hd.png';

    const specs = [];
    if (prop.configuration) {
      specs.push(
        `<div class="ansh-dyn-spec-row"><span class="ansh-dyn-spec-icon"><i class="fas fa-bed" aria-hidden="true"></i></span><span title="${escapeHtml(prop.configuration)}">${escapeHtml(prop.configuration)}</span></div>`
      );
    }
    if (prop.bathrooms) {
      specs.push(
        `<div class="ansh-dyn-spec-row"><span class="ansh-dyn-spec-icon"><i class="fas fa-shower" aria-hidden="true"></i></span><span title="${escapeHtml(prop.bathrooms)}">${escapeHtml(prop.bathrooms)}</span></div>`
      );
    }
    if (prop.area) {
      specs.push(
        `<div class="ansh-dyn-spec-row"><span class="ansh-dyn-spec-icon"><i class="fas fa-th" aria-hidden="true"></i></span><span title="${escapeHtml(prop.area)}">${escapeHtml(prop.area)}</span></div>`
      );
    }
    if (prop.parking) {
      specs.push(
        `<div class="ansh-dyn-spec-row"><span class="ansh-dyn-spec-icon"><i class="fas fa-car-alt" aria-hidden="true"></i></span><span title="${escapeHtml(prop.parking)}">${escapeHtml(prop.parking)}</span></div>`
      );
    }
    if (prop.possession) {
      specs.push(
        `<div class="ansh-dyn-spec-row full"><span class="ansh-dyn-spec-icon"><i class="fas fa-key" aria-hidden="true"></i></span><span title="${escapeHtml(prop.possession)}">${escapeHtml(prop.possession)}</span></div>`
      );
    }

    const ctaHref = getCtaHref();

    return `
      <article class="ansh-dyn-card">
        <div class="ansh-dyn-img-wrap">
          <img src="${imgSrc}" alt="${escapeHtml(prop.title)}">
          <div class="ansh-dyn-badges">
            <span class="ansh-dyn-badge-cat">${escapeHtml(prop.category || 'Featured')}</span>
            <span class="ansh-dyn-badge-type">${escapeHtml(prop.property_type || prop.category)}</span>
          </div>
        </div>
        <div class="ansh-dyn-body">
          <h3 class="ansh-dyn-title" title="${escapeHtml(prop.title)}">${escapeHtml(prop.title)}</h3>
          <p class="ansh-dyn-price">${escapeHtml(formatPrice(prop.price))}</p>
          ${specs.length ? `<div class="ansh-dyn-specs">${specs.join('')}</div>` : ''}
          <div class="ansh-dyn-footer">
            <div class="ansh-dyn-location" title="${escapeHtml(prop.location || prop.category)}">
              <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
              <span>${escapeHtml(prop.location || prop.category)}</span>
            </div>
            <a class="ansh-dyn-arrow-btn" href="${ctaHref}" data-prop-title="${escapeHtml(prop.title)}" data-prop-category="${escapeHtml(prop.category)}" data-prop-type="${escapeHtml(prop.property_type || '')}" data-prop-price="${escapeHtml(formatPrice(prop.price))}" title="More Details" aria-label="More Details">
              More Details <i class="fas fa-arrow-right" aria-hidden="true"></i>
            </a>
          </div>
        </div>
      </article>
    `;
  };

  const buildSection = (titleText, items) => {
    const wrap = document.createElement('div');
    wrap.className = 'ansh-dyn-section';
    wrap.innerHTML = `
      ${titleText ? `<h2 class="ansh-dyn-heading">${escapeHtml(titleText)}</h2>` : ''}
      <div class="ansh-dyn-grid">
        ${items.map(createCardHtml).join('')}
      </div>
    `;
    return wrap;
  };

  const findHeadingByText = (texts) => {
    const headings = [...document.querySelectorAll('h2.elementor-heading-title, h2, h3')];
    const lowerTargets = texts.map((t) => t.toLowerCase());
    return headings.find((el) => lowerTargets.includes(el.textContent.trim().toLowerCase()));
  };

  const hideStaticCategoryCardRows = () => {
    const cols = [...document.querySelectorAll('.elementor-col-50.elementor-inner-column')];
    const rowsToHide = new Set();

    for (const cardCol of cols) {
      const colH3s = [...cardCol.querySelectorAll('h3.elementor-heading-title')];
      if (colH3s.length !== 2) continue;

      const cardWrapper = cardCol.closest('section.elementor-inner-section')?.closest('.elementor-col-50.elementor-inner-column, .elementor-col-100.elementor-inner-column');
      if (!cardWrapper) continue;
      const rowSection = cardWrapper.closest('section.elementor-inner-section');
      if (rowSection) rowsToHide.add(rowSection);
    }

    rowsToHide.forEach((row) => {
      row.style.display = 'none';
    });
  };

  // Capture original 3 homepage card titles per section once before replacing DOM
  const homepageOrigKeys = new Map();

  const reconcileHomepageSections = (allActiveProps) => {
    const sections = [
      { category: 'Residential', containerClass: 'elementor-element-52cdf6b', viewMoreUrl: 'residential.html' },
      { category: 'Weekend Villa', containerClass: 'elementor-element-8c5a23c', viewMoreUrl: 'weekend-villa.html' },
      { category: 'Plots', containerClass: 'elementor-element-ebd5663', viewMoreUrl: 'plots.html' },
      { category: 'Commercial', containerClass: 'elementor-element-e1fc1d1', viewMoreUrl: 'commercial.html' },
    ];

    for (const sec of sections) {
      const container = document.querySelector(`.${sec.containerClass}`);
      if (!container) continue;

      if (!homepageOrigKeys.has(sec.containerClass)) {
        const cardSlots = [...container.children].filter((el) => el.classList.contains('e-child') && el.querySelector('.ekit-accordion-title'));
        const origTitles = cardSlots.map((c) => norm(c.querySelector('.ekit-accordion-title')?.textContent || ''));
        homepageOrigKeys.set(sec.containerClass, {
          origTitles,
          maxSlots: cardSlots.length > 0 ? cardSlots.length : 3,
        });
      }
      const { origTitles, maxSlots } = homepageOrigKeys.get(sec.containerClass);

      const catProps = allActiveProps.filter((p) => norm(p.category) === norm(sec.category));
      const newUploads = catProps.filter((p) => Number(p.is_seeded) !== 1);

      const usedIds = new Set(newUploads.map((p) => p.id));
      const orderedSeeded = [];
      for (const origKey of origTitles) {
        const compactOrig = origKey.replace(/\s+/g, '');
        const match = allActiveProps.find((p) => {
          if (usedIds.has(p.id)) return false;
          const k1 = norm(p.seed_key).replace(/\s+/g, '');
          const k2 = norm(p.title).replace(/\s+/g, '');
          return k1 === compactOrig || k2 === compactOrig;
        });
        if (match) {
          usedIds.add(match.id);
          orderedSeeded.push(match);
        }
      }
      for (const p of catProps) {
        if (!usedIds.has(p.id)) {
          usedIds.add(p.id);
          orderedSeeded.push(p);
        }
      }

      const top3 = [...newUploads, ...orderedSeeded].slice(0, maxSlots);
      container.classList.add('ansh-home-prop-container');
      container.innerHTML = `
        <div class="ansh-dyn-grid ansh-dyn-grid-home">${top3.map(createCardHtml).join('')}</div>
        <div class="ansh-home-viewmore-wrap">
          <a class="ansh-home-viewmore-btn" href="${sec.viewMoreUrl}">
            <span>View More</span> <i class="fas fa-arrow-right" aria-hidden="true"></i>
          </a>
        </div>
      `;
    }
    window.__ANSH_DYN_DONE__ = true;
  };

  const applyProps = (props) => {
    if (!Array.isArray(props) || !props.length) return;

    document.querySelectorAll('.ansh-dyn-section').forEach((el) => el.remove());

    if (pageCategoryMap[pageFile]) {
      const cat = pageCategoryMap[pageFile];
      const catProps = props.filter((p) => p.status === 'active' && norm(p.category) === norm(cat));

      hideStaticCategoryCardRows();

      if (!catProps.length) return;

      const sectionEl = buildSection('', catProps);
      const anchorHeading =
        findHeadingByText(['Top Selling Properties', 'Residential Projects', 'NRI INVESTMENT GUIDELINES']) ||
        document.querySelector('[data-elementor-type="wp-page"] .elementor-widget-heading');

      if (anchorHeading) {
        const widget = anchorHeading.closest('.elementor-widget') || anchorHeading;
        widget.insertAdjacentElement('afterend', sectionEl);
      } else {
        const footer = document.querySelector('[data-elementor-type="footer"]');
        if (footer) footer.insertAdjacentElement('beforebegin', sectionEl);
        else document.body.appendChild(sectionEl);
      }
      return;
    }

    if (pageFile === 'index.html') {
      const allActive = props.filter((p) => p.status === 'active');
      if (!allActive.length) return;
      reconcileHomepageSections(allActive);
    }
  };

  function extractYoutubeId(rawUrl) {
    const str = String(rawUrl || '').trim();
    if (!str) return '';
    if (/^[a-zA-Z0-9_-]{11}$/.test(str)) return str;
    const m = str.match(/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/i);
    return m ? m[1] : '';
  }

  function renderLatestUpdates(updates) {
    if (pageFile !== 'index.html') return;
    const container = document.querySelector('.elementor-element-4137565');
    if (!container) return;

    const list = (Array.isArray(updates) ? updates : []).filter((u) => {
      const status = String(u?.status || 'active').toLowerCase();
      return status === 'active' && extractYoutubeId(u?.video_id || u?.youtube_url);
    });

    if (!list.length) {
      container.innerHTML =
        '<div class="ansh-updates-empty"><i class="fab fa-youtube" style="color:#dc2626;margin-right:8px;"></i>New YouTube video updates coming soon.</div>';
      container.classList.add('ansh-updates-ready');
      return;
    }

    container.innerHTML = `
      <div class="ansh-updates-grid">
        ${list
          .map((u) => {
            const vid = extractYoutubeId(u.video_id || u.youtube_url);
            const title = escapeHtml(u.title || 'Latest Property Update');
            return `
              <article class="ansh-update-card">
                <div class="ansh-update-frame">
                  <iframe
                    src="https://www.youtube.com/embed/${encodeURIComponent(vid)}?rel=0"
                    title="${title}"
                    loading="lazy"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                    allowfullscreen></iframe>
                </div>
              </article>
            `;
          })
          .join('')}
      </div>
    `;
    container.classList.add('ansh-updates-ready');
  }

  async function loadLatestUpdates() {
    if (pageFile !== 'index.html') return;
    try {
      let cachedHash = '';
      if (Array.isArray(window.__ANSH_LATEST_UPDATES__)) {
        cachedHash = JSON.stringify(window.__ANSH_LATEST_UPDATES__);
        renderLatestUpdates(window.__ANSH_LATEST_UPDATES__);
      }

      if (window.location.protocol !== 'file:') {
        const res = await fetch('backend/api/latest_updates.php', { cache: 'no-store' });
        const ct = res.headers.get('content-type') || '';
        if (res.ok && ct.includes('application/json')) {
          const data = await res.json();
          if (data.ok && Array.isArray(data.updates)) {
            const liveHash = JSON.stringify(data.updates);
            if (liveHash !== cachedHash || !cachedHash) {
              renderLatestUpdates(data.updates);
            }
          }
        }
      }
    } catch {
      // Silently ignore
    }
  }

  function initVideoSoundToggle() {
    const widgets = document.querySelectorAll('.elementor-widget-video');
    widgets.forEach((widget) => {
      const wrapper = widget.querySelector('.elementor-wrapper');
      if (!wrapper || wrapper.querySelector('.ansh-video-sound-btn')) return;

      const settingsRaw = widget.getAttribute('data-settings') || '';
      if (!settingsRaw.includes('"mute":"yes"') && !widget.classList.contains('elementor-element-12fb3c0')) {
        return;
      }

      let isMuted = true;
      const mutedSvg =
        '<svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="23" y1="9" x2="17" y2="15"/><line x1="17" y1="9" x2="23" y2="15"/></svg>';
      const unmutedSvg =
        '<svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/></svg>';

      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'ansh-video-sound-btn';
      btn.setAttribute('aria-pressed', 'false');
      btn.setAttribute('aria-label', 'Unmute video audio');
      btn.innerHTML = `${mutedSvg}<span>Unmute</span>`;
      wrapper.appendChild(btn);

      const ensureJsApi = () => {
        const iframe = wrapper.querySelector('iframe');
        if (!iframe || !iframe.src) return null;
        if (!iframe.src.includes('enablejsapi=1')) {
          const sep = iframe.src.includes('?') ? '&' : '?';
          iframe.src = `${iframe.src}${sep}enablejsapi=1`;
        }
        return iframe;
      };

      const sendYtCommand = (iframe, func, args = []) => {
        try {
          if (iframe?.id && window.YT?.get) {
            const player = window.YT.get(iframe.id);
            if (player && typeof player[func] === 'function') {
              player[func](...args);
              return;
            }
          }
        } catch {
          // Fallback to postMessage
        }
        try {
          iframe?.contentWindow?.postMessage(
            JSON.stringify({ event: 'command', func, args }),
            '*'
          );
        } catch {
          // Ignore cross-origin postMessage errors
        }
      };

      btn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        const iframe = ensureJsApi();
        isMuted = !isMuted;
        if (iframe) {
          if (isMuted) {
            sendYtCommand(iframe, 'mute');
          } else {
            sendYtCommand(iframe, 'unMute');
            sendYtCommand(iframe, 'setVolume', [100]);
            sendYtCommand(iframe, 'playVideo');
          }
        }
        btn.setAttribute('aria-pressed', String(!isMuted));
        btn.setAttribute('aria-label', isMuted ? 'Unmute video audio' : 'Mute video audio');
        btn.innerHTML = isMuted
          ? `${mutedSvg}<span>Unmute</span>`
          : `${unmutedSvg}<span>Mute</span>`;
      });
    });
  }

  function initBackgroundVideoAutoplay() {
    const kickPlay = (iframe) => {
      if (!iframe || !iframe.contentWindow) return;
      try {
        iframe.contentWindow.postMessage(JSON.stringify({ event: 'command', func: 'mute', args: [] }), '*');
        iframe.contentWindow.postMessage(JSON.stringify({ event: 'command', func: 'playVideo', args: [] }), '*');
      } catch {}
    };

    const wireIframe = (iframe) => {
      if (!iframe || iframe.dataset.anshAutoplayWired === '1') return;
      iframe.dataset.anshAutoplayWired = '1';
      if (iframe.src && iframe.src.includes('youtube.com/embed/')) {
        let s = iframe.src;
        if (!s.includes('autoplay=1')) s += (s.includes('?') ? '&' : '?') + 'autoplay=1';
        if (!s.includes('mute=1')) s += '&mute=1';
        if (!s.includes('playsinline=1')) s += '&playsinline=1';
        if (!s.includes('enablejsapi=1')) s += '&enablejsapi=1';
        if (s !== iframe.src) iframe.src = s;
      }
      iframe.addEventListener('load', () => {
        kickPlay(iframe);
        setTimeout(() => kickPlay(iframe), 600);
      });
      kickPlay(iframe);
    };

    const wireVideo = (vid) => {
      if (!vid || vid.dataset.anshAutoplayWired === '1') return;
      vid.dataset.anshAutoplayWired = '1';
      vid.muted = true;
      vid.playsInline = true;
      vid.setAttribute('muted', '');
      vid.setAttribute('playsinline', '');
      if (vid.paused) vid.play().catch(() => {});
    };

    document.querySelectorAll('.elementor-element-73fdcc66 .elementor-background-video-embed').forEach((embed) => {
      if (!embed.querySelector('iframe')) {
        const ifr = document.createElement('iframe');
        ifr.src =
          'https://www.youtube.com/embed/4jnzf1yj48M?autoplay=1&mute=1&controls=0&playsinline=1&rel=0&loop=1&playlist=4jnzf1yj48M&start=12&end=20&enablejsapi=1';
        ifr.setAttribute('allow', 'autoplay; encrypted-media');
        ifr.setAttribute('frameborder', '0');
        embed.appendChild(ifr);
      }
    });

    document.querySelectorAll('.elementor-background-video-container iframe').forEach(wireIframe);
    document.querySelectorAll('.elementor-background-video-hosted').forEach(wireVideo);
    const obs = new MutationObserver(() => {
      document.querySelectorAll('.elementor-element-73fdcc66 .elementor-background-video-embed').forEach((embed) => {
      if (!embed.querySelector('iframe')) {
        const ifr = document.createElement('iframe');
        ifr.src =
          'https://www.youtube.com/embed/4jnzf1yj48M?autoplay=1&mute=1&controls=0&playsinline=1&rel=0&loop=1&playlist=4jnzf1yj48M&start=12&end=20&enablejsapi=1';
        ifr.setAttribute('allow', 'autoplay; encrypted-media');
        ifr.setAttribute('frameborder', '0');
        embed.appendChild(ifr);
      }
    });

    document.querySelectorAll('.elementor-background-video-container iframe').forEach(wireIframe);
      document.querySelectorAll('.elementor-background-video-hosted').forEach(wireVideo);
    });
    obs.observe(document.body, { childList: true, subtree: true });
  }

  async function init() {
    try {
      let cachedHash = '';
      if (Array.isArray(window.__ANSH_PROPERTIES__)) {
        cachedHash = JSON.stringify(window.__ANSH_PROPERTIES__);
        applyProps(window.__ANSH_PROPERTIES__);
      }

      loadLatestUpdates();
      initVideoSoundToggle();
      initBackgroundVideoAutoplay();

      if (window.location.protocol !== 'file:') {
        const res = await fetch('backend/api/properties.php', { cache: 'no-store' });
        const ct = res.headers.get('content-type') || '';
        if (res.ok && ct.includes('application/json')) {
          const data = await res.json();
          if (data.ok && Array.isArray(data.properties)) {
            const liveHash = JSON.stringify(data.properties);
            if (liveHash !== cachedHash) {
              applyProps(data.properties);
            }
          }
        }
      }
    } catch {
      // Silently ignore
    }
  }

  if (document.querySelector('.elementor-element-52cdf6b') || document.querySelector('[data-elementor-type="footer"]')) {
    init();
  } else if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
