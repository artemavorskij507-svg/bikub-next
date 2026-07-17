import { useCallback, useEffect, useRef, useState } from 'react';
import { api, jsonBody } from '../api/client';

const STORAGE_KEY = 'bikube:notification-sound';
const AUDIO_SRC = '/audio/support/support-alert.mp3';

export type SoundStatus = 'unsupported' | 'disabled' | 'enabled' | 'blocked';

/**
 * Global, single notification-sound preference for the Customer OS.
 *
 * Rules (per product spec):
 * - The AudioContext is created/unlocked only after a user gesture.
 * - Sound is OFF by default and only plays after the user explicitly enables it.
 * - No audible playback is triggered on initial page load or for historical messages.
 * - Reconnect / refetch never replays already-seen notifications.
 * - If the browser blocks playback, we keep the toast/badge working and surface a
 *   one-time subtle status instead of repeatedly prompting.
 */
export function useNotificationSound() {
  const [enabled, setEnabled] = useState<boolean>(() => {
    try {
      return localStorage.getItem(STORAGE_KEY) === '1';
    } catch {
      return false;
    }
  });
  const [status, setStatus] = useState<SoundStatus>(enabled ? 'enabled' : 'disabled');
  const [blockedNotice, setBlockedNotice] = useState(false);
  const audio = useRef<HTMLAudioElement | null>(null);
  const context = useRef<AudioContext | null>(null);
  const unlocked = useRef(false);

  useEffect(() => {
    audio.current = new Audio(AUDIO_SRC);
    audio.current.preload = 'auto';
    return () => {
      audio.current?.pause();
      void context.current?.close().catch(() => undefined);
    };
  }, []);

  const unlock = useCallback(async () => {
    if (unlocked.current) return;
    const Ctx = window.AudioContext ?? (window as unknown as { webkitAudioContext?: typeof AudioContext }).webkitAudioContext;
    if (!Ctx) {
      setStatus('unsupported');
      return;
    }
    context.current ??= new Ctx();
    try {
      await context.current.resume();
      unlocked.current = true;
    } catch {
      setStatus('blocked');
    }
  }, []);

  const persist = useCallback((value: boolean) => {
    try {
      localStorage.setItem(STORAGE_KEY, value ? '1' : '0');
    } catch {
      /* storage may be unavailable; in-memory state still works */
    }
    // Mirror to the backend preference so the choice survives devices/sessions.
    void api('/account/api/settings', {
      method: 'PATCH',
      body: jsonBody({ sound_notifications: value }),
    }).catch(() => undefined);
  }, []);

  const enable = useCallback(async () => {
    await unlock();
    if (!unlocked.current) {
      setStatus('blocked');
      setBlockedNotice(true);
      return;
    }
    setEnabled(true);
    setStatus('enabled');
    setBlockedNotice(false);
    persist(true);
    // Play a single confirmation blip so the user hears the enabled state.
    void playTone(context.current, 520, 740, 0.12);
  }, [unlock, persist]);

  const disable = useCallback(() => {
    setEnabled(false);
    setStatus('disabled');
    setBlockedNotice(false);
    persist(false);
  }, [persist]);

  const play = useCallback(() => {
    if (!enabled) return false;
    if (!unlocked.current) {
      // Autoplay may be blocked; do not throw, do not prompt repeatedly.
      setBlockedNotice(true);
      return false;
    }
    let played = false;
    if (audio.current) {
      audio.current.currentTime = 0;
      void audio.current.play().catch(() => {
        setBlockedNotice(true);
      });
      played = true;
    }
    if (context.current) {
      playTone(context.current, 560, 820, 0.12);
      played = true;
    }
    return played;
  }, [enabled]);

  const test = useCallback(async () => {
    await unlock();
    if (!unlocked.current) {
      setStatus('blocked');
      setBlockedNotice(true);
      return;
    }
    setEnabled(true);
    setStatus('enabled');
    persist(true);
    if (audio.current) {
      audio.current.currentTime = 0;
      void audio.current.play().catch(() => setBlockedNotice(true));
    }
    playTone(context.current, 560, 820, 0.14);
  }, [unlock, persist]);

  return { enabled, status, blockedNotice, enable, disable, play, test };
}

function playTone(ctx: AudioContext | null, from: number, to: number, duration = 0.1) {
  if (!ctx) return;
  const osc = ctx.createOscillator();
  const gain = ctx.createGain();
  const now = ctx.currentTime;
  osc.frequency.setValueAtTime(from, now);
  osc.frequency.exponentialRampToValueAtTime(to, now + duration * 0.8);
  gain.gain.setValueAtTime(0.05, now);
  gain.gain.exponentialRampToValueAtTime(0.0001, now + duration);
  osc.connect(gain).connect(ctx.destination);
  osc.start(now);
  osc.stop(now + duration);
}
