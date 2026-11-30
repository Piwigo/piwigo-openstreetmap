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
  let job = null;
  let running = false;
  let pending = true;

  const delay = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

  function render() {
    start.disabled = !available || pending || running || Boolean(job && !job.done);
    resume.disabled = !available || pending || running || !job || job.done;
    pause.disabled = !running;
    discard.disabled = pending || running || !job;
    result.hidden = !job;
    message.textContent = job?.message ?? '';
    if (!job) return;
    progress.max = Math.max(job.total, job.processed, 1);
    progress.value = job.done ? progress.max : job.processed;
    counts.textContent = `${job.processed} / ${job.total}`;
    for (const field of ['matched', 'cache_hits', 'errors', 'warnings']) {
      result.querySelector(`[data-count="${field}"]`).textContent = job[field];
    }
    const state = job.done ? 'done' : (running ? 'running' : 'paused');
    status.textContent = [status.dataset[state], job.simulate ? status.dataset.simulate : ''].filter(Boolean).join(' · ');
  }

  async function request(action) {
    const fields = action === 'start' ? new FormData(form) : new FormData();
    fields.set('pwg_token', form.elements.pwg_token.value);
    fields.set('osm_sync_action', action);
    fields.set('osm_sync_job', job?.id ?? '');
    for (let attempt = 0; attempt < 6; attempt++) {
      const response = await fetch(form.action, { method: 'POST', body: fields });
      if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) {
        throw new Error(status.dataset.requestError);
      }
      const result = await response.json();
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

  start.addEventListener('click', () => {
    if (form.reportValidity()) run('start');
  });
  resume.addEventListener('click', () => run('step'));
  pause.addEventListener('click', () => {
    running = false;
    render();
  });
  discard.addEventListener('click', async () => {
    pending = true;
    render();
    try {
      await request('discard');
      render();
    } catch (error) {
      message.textContent = error.message;
    } finally {
      pending = false;
      start.disabled = !available || Boolean(job && !job.done);
      resume.disabled = !available || !job || job.done;
      discard.disabled = !job;
    }
  });

  request('status').catch((error) => {
    result.hidden = false;
    message.textContent = error.message;
  }).then(() => {
    pending = false;
    const error = message.textContent;
    render();
    if (error && !job) {
      result.hidden = false;
      message.textContent = error;
    }
  });
})();
