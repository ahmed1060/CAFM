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

export const contractTypeOptions: BaseSelectOptionsType[] = [
  { label: "Basic Support", value: "1" },
  { label: "Standard Support", value: "2" },
  { label: "Premium Support", value: "3" },
  { label: "Extended Hours Support", value: "4" },
  { label: "24/7 Critical Support", value: "5" },
];

export const serviceTypeOptions: BaseSelectOptionsType[] = labelled("service_type", [
  { label: "Maintenance", value: "1" },
  { label: "Cleaning", value: "2" },
  { label: "Pest Control", value: "3" },
  { label: "Landscape", value: "4" },
  { label: "Security", value: "5" },
  { label: "Transportation", value: "6" },
]);

export const slaPriorityOptions: (BaseSelectOptionsType & { color: string })[] =
  labelled("sla_priority", [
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
