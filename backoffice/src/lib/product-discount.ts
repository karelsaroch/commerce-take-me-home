type Window = { validFrom: string; validTo: string };

// Both bounds are inclusive, as in docs/capi-openapi.yaml.
export function isActive({ validFrom, validTo }: Window, at: Date): boolean {
  const time = at.getTime();
  return Date.parse(validFrom) <= time && time <= Date.parse(validTo);
}
