import type { ReactNode } from 'react';
import { Theme } from '@astryxdesign/core';
import { bikubeTheme } from '../theme/bikubeTheme';
import { NotificationProvider } from './NotificationProvider';
import { ToastHost } from '../components/feedback/ToastHost';
import type { Viewer } from '../types/api';

/** Uses Astryx's prebuilt production theme; BiKuBe token overrides live in scoped CSS. */
export function CustomerProviders({ viewer, children }: { viewer: Viewer; children: ReactNode }) {
  return (
    <Theme theme={bikubeTheme} mode="dark">
      <NotificationProvider viewer={viewer}>
        {children}
        <ToastHost />
      </NotificationProvider>
    </Theme>
  );
}
