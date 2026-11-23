import type { BaseSelectOptionsType } from "@/core/components/ui/form/BaseSelect";

export const siteStatusOptions: (BaseSelectOptionsType & { color: string })[] =
  [
    { label: "Active", value: "1", color: "green" },
    { label: "Inactive", value: "2", color: "red" },
    { label: "Under Maintenance", value: "3", color: "yellow" },
    { label: "Pending onboarding", value: "4", color: "orange" },
  ];

export const siteTypeOptions: (BaseSelectOptionsType & { color: string })[] = [
  { label: "Mall", value: "1", color: "blue" },
  { label: "Hospital", value: "2", color: "pink" },
  { label: "Residential", value: "3", color: "green" },
  { label: "Commercial", value: "4", color: "yellow" },
  { label: "Industrial", value: "5", color: "orange" },
  { label: "Educational", value: "6", color: "purple" },
  { label: "Office", value: "7", color: "blue" },
];

export const hrTypeOptions: BaseSelectOptionsType[] = [
  { label: "Clicx", value: "clicx" },
  { label: "Ministry", value: "ministry" },
];

export const contractTypeOptions: BaseSelectOptionsType[] = [
  { label: "Basic Support", value: "1" },
  { label: "Standard Support", value: "2" },
  { label: "Premium Support", value: "3" },
  { label: "Extended Hours Support", value: "4" },
  { label: "24/7 Critical Support", value: "5" },
];

export const workingHoursTypeOptions: BaseSelectOptionsType[] = [
  { label: "Regular", value: "1" },
  { label: "Shift-based", value: "2" },
  { label: "Flexible", value: "3" },
];

export const serviceTypeOptions: BaseSelectOptionsType[] = [
  { label: "Maintenance", value: "1" },
  { label: "Cleaning", value: "2" },
  { label: "Pest Control", value: "3" },
  { label: "Landscape", value: "4" },
  { label: "Security", value: "5" },
  { label: "Transportation", value: "6" },
];

export const priorityOptions: (BaseSelectOptionsType & { color: string })[] = [
  { label: "1", value: "1", color: "green" },
  { label: "2", value: "2", color: "red" },
  { label: "3", value: "3", color: "yellow" },
];

export const slaPriorityOptions: (BaseSelectOptionsType & { color: string })[] =
  [
    { label: "Emergency", value: "1", color: "red" },
    { label: "High", value: "2", color: "orange" },
    { label: "Medium", value: "3", color: "yellow" },
    { label: "Low", value: "4", color: "green" },
  ];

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
