'use client';

import { cn } from '@/lib/utils';
import { Label as LabelPrimitive } from 'radix-ui';
import * as React from 'react';

export function Label({
  className,
  ...props
}: React.ComponentProps<typeof LabelPrimitive.Root>) {
  return (
    <LabelPrimitive.Root
      className={cn('text-sm leading-none font-medium', className)}
      {...props}
    />
  );
}
