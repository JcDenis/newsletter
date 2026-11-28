/*global dotclear */
'use strict';

// Sending of a letter by small batches
dotclear.ready(() => {
  const data = dotclear.getData('newsletter_send');
  const buttons = document.querySelectorAll('button.newsletter-send');
  const progress = document.getElementById('newsletter-progress');
  if (!data?.id || !progress || buttons.length === 0) {
    return;
  }

  let stopped = false;
  let total = 0;

  const show = (text, error = false) => {
    progress.textContent = text;
    progress.classList.toggle('error', error);
  };

  const disable = (state) => {
    for (const button of buttons) {
      if (button.dataset.step !== 'stop') {
        button.disabled = state;
      }
    }
  };

  const call = (step) => {
    dotclear.jsonServicesPost(
      'newsletterSend',
      (payload) => {
        if (payload.error) {
          show(`${data.error} ${payload.error}`, true);
          disable(false);
          return;
        }
        total += payload.sent || 0;
        if (payload.done) {
          show(step === 'stop' ? data.stopped : data.done);
          globalThis.location.reload();
          return;
        }
        show(data.progress.replace('%1$d', total).replace('%2$d', payload.remaining));
        if (stopped) {
          show(data.stopped);
          disable(false);
          return;
        }
        call('next');
      },
      { id: data.id, step },
      () => {
        show(data.interrupted, true);
        disable(false);
      },
    );
  };

  for (const button of buttons) {
    button.addEventListener('click', (event) => {
      event.preventDefault();
      const step = button.dataset.step;
      if (step === 'stop') {
        stopped = true;
        call('stop');
        return;
      }
      if (step === 'start' && !globalThis.confirm(data.confirm)) {
        return;
      }
      stopped = false;
      total = 0;
      disable(true);
      call(step);
    });
  }
});
