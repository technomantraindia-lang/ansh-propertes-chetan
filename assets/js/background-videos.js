(() => {
  const getSettings = (videoContainer) => {
    const owner = videoContainer.closest('[data-settings]');
    if (!owner) return {};
    try {
      return JSON.parse(owner.getAttribute('data-settings') || '{}');
    } catch {
      return {};
    }
  };

  const normaliseUrl = (url) => String(url || '').replace(/\\\//g, '/').trim();

  const getYoutubeId = (url) => {
    try {
      const parsed = new URL(url);
      if (parsed.hostname.includes('youtu.be')) return parsed.pathname.slice(1).split('/')[0];
      if (parsed.hostname.includes('youtube.com')) {
        if (parsed.searchParams.get('v')) return parsed.searchParams.get('v');
        const parts = parsed.pathname.split('/').filter(Boolean);
        const embedIndex = parts.indexOf('embed');
        if (embedIndex >= 0) return parts[embedIndex + 1];
      }
    } catch {}
    return '';
  };

  const mountVideo = (videoContainer) => {
    const settings = getSettings(videoContainer);
    const source = normaliseUrl(settings.background_video_link);
    if (!source) return;

    const youtubeId = getYoutubeId(source);
    if (youtubeId) {
      const iframe = document.createElement('iframe');
      iframe.className = 'ansh-background-video-iframe';
      iframe.title = 'Background video';
      iframe.setAttribute('aria-hidden', 'true');
      iframe.setAttribute('allow', 'autoplay; fullscreen');
      iframe.setAttribute('allowfullscreen', '');
      iframe.src = `https://www.youtube.com/embed/${encodeURIComponent(youtubeId)}?autoplay=1&mute=1&controls=0&loop=1&playlist=${encodeURIComponent(youtubeId)}&playsinline=1&rel=0&modestbranding=1`;
      videoContainer.replaceChildren(iframe);
      return;
    }

    let video = videoContainer.querySelector('video');
    if (!video) {
      video = document.createElement('video');
      video.className = 'elementor-background-video-hosted';
      videoContainer.replaceChildren(video);
    }

    video.autoplay = true;
    video.muted = true;
    video.loop = true;
    video.playsInline = true;
    video.preload = 'auto';
    video.setAttribute('aria-hidden', 'true');
    if (video.getAttribute('src') !== source) {
      video.src = source;
      video.load();
    }
    video.play().catch(() => {});
  };

  const init = () => {
    document.querySelectorAll('.elementor-background-video-container').forEach(mountVideo);
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init, { once: true });
  } else {
    init();
  }
})();
