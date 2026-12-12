import assert from 'node:assert/strict';
import test from 'node:test';
import { createNoticeTimer, noticeDuration } from '../src/services/noticeTimer.js';

function createFakeTimers() {
  let now = 0;
  let nextId = 0;
  const tasks = new Map();

  return {
    setTimeout(callback, delay) {
      const id = ++nextId;
      tasks.set(id, { callback, dueAt: now + delay });
      return id;
    },
    clearTimeout(id) {
      tasks.delete(id);
    },
    advance(milliseconds) {
      now += milliseconds;
      const dueTasks = [...tasks.entries()]
        .filter(([, task]) => task.dueAt <= now)
        .sort(([, left], [, right]) => left.dueAt - right.dueAt);
      for (const [id, task] of dueTasks) {
        if (!tasks.delete(id)) continue;
        task.callback();
      }
    },
    get pendingCount() {
      return tasks.size;
    },
  };
}

test('success and info notices use four seconds; errors use five', () => {
  assert.equal(noticeDuration('success'), 4000);
  assert.equal(noticeDuration('info'), 4000);
  assert.equal(noticeDuration('error'), 5000);
});

test('restarting a notice timer cancels the previous expiry', () => {
  const timers = createFakeTimers();
  let dismissals = 0;
  const timer = createNoticeTimer(() => dismissals++, timers.setTimeout, timers.clearTimeout);

  timer.start(4000);
  timers.advance(2500);
  timer.start(5000);
  assert.equal(timers.pendingCount, 1);

  timers.advance(4000);
  assert.equal(dismissals, 0);
  timers.advance(1000);
  assert.equal(dismissals, 1);
  assert.equal(timers.pendingCount, 0);
});

test('clearing or disposing a notice timer prevents stale dismissal', () => {
  const timers = createFakeTimers();
  let dismissals = 0;
  const timer = createNoticeTimer(() => dismissals++, timers.setTimeout, timers.clearTimeout);

  timer.start(4000);
  timer.clear();
  timer.start(5000);
  timer.dispose();
  timers.advance(6000);

  assert.equal(dismissals, 0);
  assert.equal(timers.pendingCount, 0);
});
