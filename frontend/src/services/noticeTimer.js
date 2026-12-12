export function noticeDuration(type) {
  return type === 'error' ? 5000 : 4000;
}

export function createNoticeTimer(onExpire, schedule = setTimeout, cancel = clearTimeout) {
  let handle = null;

  function clear() {
    if (handle === null) return;
    cancel(handle);
    handle = null;
  }

  function start(delay) {
    clear();
    handle = schedule(() => {
      handle = null;
      onExpire();
    }, delay);
  }

  return {
    start,
    clear,
    dispose: clear,
  };
}
