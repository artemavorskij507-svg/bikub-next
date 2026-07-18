import { useCallback, useEffect, useState } from 'react';
import { api, jsonBody } from '../api/client';

const STORAGE_KEY = 'bikube:notification-sound';
const AUDIO_SRC = '/audio/support/support-alert.mp3';

export type SoundStatus = 'unsupported' | 'disabled' | 'enabled' | 'blocked';

/**
 * One shared AudioContext + Audio element for the whole Customer OS tab.
 *
 * Browsers only allow audio playback after a user gesture, so we unlock the
 * context on the first real interaction (pointer/keydown) anywhere on the page.
 * This also fixes the previous bug where the "enabled" preference survived a
 * reload (via localStorage) but the per-instance unlock flag did not, so every
 * realtime toast played silently until the user re-toggled sound in Settings.
 */
let sharedAudio: HTMLAudioElement | null = null;
let sharedContext: AudioContext | null = null;
let sharedUnlocked = false;

function getSharedAudio(): HTMLAudioElement {
  if (!sharedAudio) {
    sharedAudio = new Audio(AUDIO_SRC);
    sharedAudio.preload = 'auto';
  }
  return sharedAudio;
}

function getSharedContext(): AudioContext | null {
  if (sharedContext) return sharedContext;
  const Ctx = window.AudioContext ?? (window as unknown as { webkitAudioContext?: typeof AudioContext }).webkitAudioContext;
  if (!Ctx) return null;
  sharedContext = new Ctx();
  return sharedContext;
}

async function unlockShared(): Promise<boolean> {
  if (sharedUnlocked) return true;
  const ctx = getSharedContext();
  if (!ctx) return false;
  try {
    await ctx.resume();
    sharedUnlocked = true;
  } catch {
    sharedUnlocked = false;
  }
  return sharedUnlocked;
}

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

  // Unlock audio on the first user gesture anywhere in the tab. Realtime toasts
  // are not user gestures, so without this the AudioContext stays suspended and
  // playback is silently blocked after a page reload.
  useEffect(() => {
    const unlock = () => {
      void unlockShared();
    };
    window.addEventListener('pointerdown', unlock, { once: true });
    window.addEventListener('keydown', unlock, { once: true });
    return () => {
      window.removeEventListener('pointerdown', unlock);
      window.removeEventListener('keydown', unlock);
    };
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
    const ok = await unlockShared();
    if (!ok) {
      setStatus('blocked');
      setBlockedNotice(true);
      return;
    }
    setEnabled(true);
    setStatus('enabled');
    setBlockedNotice(false);
    persist(true);
    // Play a single confirmation blip so the user hears the enabled state.
    playTone(getSharedContext(), 520, 740, 0.12);
  }, [persist]);

  const disable = useCallback(() => {
    setEnabled(false);
    setStatus('disabled');
    setBlockedNotice(false);
    persist(false);
  }, [persist]);

  const play = useCallback(() => {
    if (!enabled) return false;
    const ctx = getSharedContext();
    if (ctx && ctx.state === 'suspended') {
      void ctx.resume().catch(() => undefined);
    }
    const audio = getSharedAudio();
    audio.currentTime = 0;
    void audio.play().catch(() => {
      setBlockedNotice(true);
    });
    if (ctx) {
      playTone(ctx, 560, 820, 0.12);
      return true;
    }
    return true;
  }, [enabled]);

  const test = useCallback(async () => {
    const ok = await unlockShared();
    if (!ok) {
      setStatus('blocked');
      setBlockedNotice(true);
      return;
    }
    setEnabled(true);
    setStatus('enabled');
    persist(true);
    const audio = getSharedAudio();
    audio.currentTime = 0;
    void audio.play().catch(() => setBlockedNotice(true));
    playTone(getSharedContext(), 560, 820, 0.14);
  }, [persist]);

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
