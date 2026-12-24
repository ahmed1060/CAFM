import { Badge } from "@chakra-ui/react";
import { siteStatusOptions } from "../utils/sites.constants";
import { useEnumOptions } from "@/core/hooks/useEnumLabels";

interface SiteStatusProps {
  status: number;
}

export default function SiteStatus({ status }: SiteStatusProps) {
  const statuses = useEnumOptions(siteStatusOptions);
  const option = statuses.find((opt) => String(opt.value) === String(status));

  if (!option) return null;

  return <Badge colorPalette={option.color}>{option.label}</Badge>;
}
