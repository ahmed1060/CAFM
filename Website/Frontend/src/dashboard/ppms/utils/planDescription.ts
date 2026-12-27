type PlanDescription = { en: string; ar: string };

/**
 * An empty description is sent as none: the API refuses {en: "", ar: ""}, which stopped a plan
 * without a description from being saved.
 */
export function planDescription(description?: Partial<PlanDescription> | null): PlanDescription | null {
  const en = description?.en ?? "";
  const ar = description?.ar ?? "";
  return en.trim() || ar.trim() ? { en, ar } : null;
}
