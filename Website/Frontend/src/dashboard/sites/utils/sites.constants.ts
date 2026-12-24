import type { BaseSelectOptionsType } from "@/core/components/ui/form/BaseSelect";
import { labelled } from "@/core/utils/enumLabels";

export const siteStatusOptions: (BaseSelectOptionsType & { color: string })[] =
  labelled("site_status", [
    { label: "Active", value: "1", color: "green" },
    { label: "Inactive", value: "2", color: "red" },
    { label: "Under Maintenance", value: "3", color: "yellow" },
    { label: "Pending onboarding", value: "4", color: "orange" },
  ]);

export const siteTypeOptions: (BaseSelectOptionsType & { color: string })[] = labelled("site_type", [
  { label: "Mall", value: "1", color: "blue" },
  { label: "Hospital", value: "2", color: "pink" },
  { label: "Residential", value: "3", color: "green" },
  { label: "Commercial", value: "4", color: "yellow" },
  { label: "Industrial", value: "5", color: "orange" },
  { label: "Educational", value: "6", color: "purple" },
  { label: "Office", value: "7", color: "blue" },
]);

// The site's domain: which kind of assets it holds (owner decision, Dec 22).
export const SITE_DOMAIN = { FACILITY: 1, INDUSTRIAL: 2, BOTH: 3 } as const;

export const siteDomainOptions: BaseSelectOptionsType[] = labelled("site_domain", [
  { label: "Facility", value: "1" },
  { label: "Industrial", value: "2" },
  { label: "Facility and Industrial", value: "3" },
]);

// The ids are the server's (ContractTypeEnum): this list used to have its own, and showed the
// wrong contract on the client's page (CLS-12).
export const contractTypeOptions: BaseSelectOptionsType[] = labelled("contract_type", [
  { label: "Standard Support", value: "1" },
  { label: "Premium Support", value: "2" },
  { label: "Basic Support", value: "3" },
  { label: "Custom", value: "4" },
]);

export const workingHoursTypeOptions: BaseSelectOptionsType[] = labelled("working_hours_type", [
  { label: "Hours", value: "1" },
  { label: "Shift Based", value: "2" },
]);

export const slaPriorityOptions: (BaseSelectOptionsType & { color: string })[] =
  labelled("work_order_priority", [
    { label: "Emergency", value: "1", color: "red" },
    { label: "High", value: "2", color: "orange" },
    { label: "Medium", value: "3", color: "yellow" },
    { label: "Low", value: "4", color: "green" },
  ]);

export function generateRandomString(input: string, length = 4) {
  let seed = 0;
  for (let i = 0; i < input.length; i++) {
    seed += input.charCodeAt(i);
  }
  function seededRandom() {
    const x = Math.sin(seed++) * 10000;
    return x - Math.floor(x);
  }

  const chars =
    "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789";
  let result = "";
  for (let i = 0; i < length; i++) {
    const index = Math.floor(seededRandom() * chars.length);
    result += chars[index];
  }

  return result;
}
