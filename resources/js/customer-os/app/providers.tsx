import type { ReactNode } from 'react';
import { Theme } from '@astryxdesign/core';
import { bikubeTheme } from '../theme/bikubeTheme';

/** Uses Astryx's prebuilt production theme; BiKuBe token overrides live in scoped CSS. */
export function CustomerProviders({ children }: { children: ReactNode }) {
  return <Theme theme={bikubeTheme} mode="dark">{children}</Theme>;
}
