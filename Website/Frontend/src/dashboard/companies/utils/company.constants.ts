import type { BaseSelectOptionsType } from "@/core/components/ui/form/BaseSelect";
import { labelled } from "@/core/utils/enumLabels";

export const companyTypeOptions: BaseSelectOptionsType[] = labelled("company_type", [
  { label: "Corporation", value: "1" },
  { label: "LLC", value: "2" },
  { label: "Partnership", value: "3" },
  { label: "Sole Proprietorship", value: "4" },
  { label: "Non Profit", value: "5" },
  { label: "Government", value: "6" },
]);

export const companyIndustryOptions: BaseSelectOptionsType[] = labelled("company_industry", [
  { label: "Manufacturing & Logistics", value: "1" },
  { label: "Supply Chain & Warehousing", value: "2" },
  { label: "Commercial Real Estate", value: "3" },
  { label: "Manufacturing", value: "4" },
  { label: "International Trade & Logistics", value: "5" },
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
