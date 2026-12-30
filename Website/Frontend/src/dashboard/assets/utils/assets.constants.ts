import type { BaseSelectOptionsType } from "@/core/components/ui/form/BaseSelect";
import { labelled } from "@/core/utils/enumLabels";

export const assetStatusOptions: (BaseSelectOptionsType & { color: string })[] =
  labelled("asset_status", [
    { label: "Operational", value: 1, color: "green" },
    { label: "Under Maintenance", value: 2, color: "orange" },
    { label: "Offline", value: 3, color: "gray" },
    { label: "Critical", value: 4, color: "red" },
  ]);
