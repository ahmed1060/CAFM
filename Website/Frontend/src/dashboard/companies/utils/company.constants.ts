import type { BaseSelectOptionsType } from "@/core/components/ui/form/BaseSelect";

export const companyTypeOptions: BaseSelectOptionsType[] = [
  { label: "corporation", value: "1" },
  { label: "llc", value: "2" },
  { label: "partnership", value: "3" },
  { label: "sole_proprietorship", value: "4" },
  { label: "non_profit", value: "5" },
  { label: "government", value: "6" },
];

export const companyIndustryOptions: BaseSelectOptionsType[] = [
  { label: "manufacturing_logistics", value: "1" },
  { label: "supply_chain_warehousing", value: "2" },
  { label: "commercial_real_estate", value: "3" },
  { label: "manufacturing", value: "4" },
  { label: "international_trade_logistics", value: "5" },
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
