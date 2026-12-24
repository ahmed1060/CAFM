import { Badge } from "@chakra-ui/react";
import { assetStatusOptions } from "../utils/assets.constants";
import { useEnumOptions } from "@/core/hooks/useEnumLabels";

export default function AssetsStatus({ status }: { status: string | number }) {
  const statuses = useEnumOptions(assetStatusOptions);
  const option = statuses.find((item) => String(item.value) === String(status));
  return <Badge colorPalette={option?.color}>{option?.label ?? status}</Badge>;
}
