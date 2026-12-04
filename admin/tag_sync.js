(() => {
  const form = document.querySelector('#osm-tag-sync-form');
  const start = document.querySelector('#osm-sync-start');
  const resume = document.querySelector('#osm-sync-resume');
  const pause = document.querySelector('#osm-sync-pause');
  const discard = document.querySelector('#osm-sync-discard');
  const result = document.querySelector('#osm-sync-result');
  const progress = document.querySelector('#osm-sync-progress');
  const counts = document.querySelector('#osm-sync-counts');
  const message = document.querySelector('#osm-sync-message');
  const status = document.querySelector('#osm-sync-status');
  const available = start.dataset.available === '1';
  let enhanced = false;
  let job = null;
  let running = false;
  let pending = true;
  let retryTimer;

  const delay = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

  function render() {
    clearTimeout(retryTimer);
    const retryDelay = (job?.retry_at ?? 0) * 1000 - Date.now();
    start.disabled = (!available && !form.elements.simulate.checked) || pending || running || Boolean(job && !job.done);
    resume.disabled = (!available && !job?.offline) || pending || running || !job || job.done || retryDelay > 0;
    if (retryDelay > 0) retryTimer = setTimeout(render, Math.min(retryDelay, 2147483647));
    pause.disabled = !running;
    discard.disabled = pending || running || !job;
    result.hidden = !job;
    message.textContent = job?.message ?? '';
    if (!job) return;
    progress.max = Math.max(job.total, job.processed, 1);
    progress.value = job.done ? progress.max : job.processed;
    counts.textContent = `${job.processed} / ${job.total}`;
    result.querySelector('[data-offline]').hidden = !job.offline;
    for (const field of ['matched', 'cache_hits', 'exif_found', 'cleaned', 'errors', 'warnings', 'gps_only']) {
      result.querySelector(`[data-count="${field}"]`).textContent = job[field] ?? 0;
    }
    const state = job.done ? 'done' : (running ? 'running' : 'paused');
    status.textContent = [status.dataset[state], job.simulate ? status.dataset.simulate : ''].filter(Boolean).join(' · ');
  }

  async function request(action) {
    const fields = action === 'start' ? new FormData(form) : new FormData();
    fields.set('method', 'osm.tags.syncChunk');
    fields.set('pwg_token', form.elements.pwg_token.value);
    fields.set('osm_sync_action', action);
    fields.set('osm_sync_job', job?.id ?? '');
    for (let attempt = 0; attempt < 6; attempt++) {
      const response = await fetch(form.dataset.syncUrl, { method: 'POST', body: fields, cache: 'no-store' });
      if (!response.ok) {
        throw new Error(status.dataset.requestError);
      }
      const envelope = await response.json().catch(() => {
        throw new Error(status.dataset.requestError);
      });
      if (envelope.stat !== 'ok') throw new Error(envelope.message || status.dataset.requestError);
      const result = envelope.result;
      if (result.error) throw new Error(result.error);
      if (!result.busy) {
        job = result.job;
        return result;
      }
      await delay(500);
    }
    throw new Error(status.dataset.busy);
  }

  async function run(action) {
    if (pending || running) return;
    pending = running = true;
    render();
    let error;
    try {
      if (action === 'start') await request('start');
      while (running && job && !job.done) {
        const previousJob = job.id;
        const response = await request('step');
        if (!job || job.id !== previousJob || response.paused) running = false;
        render();
        if (running && job && !job.done) await delay(100);
      }
    } catch (failure) {
      error = failure.message;
    } finally {
      pending = running = false;
      render();
      if (error) {
        result.hidden = false;
        message.textContent = error;
      }
    }
  }

  form.elements.simulate.addEventListener('change', () => { if (enhanced) render(); });
  start.addEventListener('click', event => {
    if (!enhanced) return;
    event.preventDefault();
    if (form.reportValidity()) run('start');
  });
  resume.addEventListener('click', event => {
    if (!enhanced) return;
    event.preventDefault();
    run('step');
  });
  pause.addEventListener('click', () => {
    running = false;
    render();
  });
  discard.addEventListener('click', async event => {
    if (!enhanced) return;
    event.preventDefault();
    pending = true;
    render();
    let error;
    try {
      await request('discard');
    } catch (failure) {
      error = failure.message;
    } finally {
      pending = false;
      render();
      if (error) message.textContent = error;
    }
  });

  request('status').then(() => {
    enhanced = true;
    pending = false;
    document.getElementById('osm-sync-native').hidden = true;
    render();
  }).catch(error => {
    result.hidden = false;
    message.textContent = error.message;
  });
})();
