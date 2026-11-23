import { Badge } from "@chakra-ui/react";
import { siteStatusOptions } from "../utils/sites.constants";
import { useTranslation } from "react-i18next";

interface SiteStatusProps {
  status: number;
}

export default function SiteStatus({ status }: SiteStatusProps) {
  const { t } = useTranslation("sites");
  const option = siteStatusOptions.find((opt) => String(opt.value) === String(status));

  if (!option) return null;

  return (
    <Badge colorPalette={option.color}>
      {t(`status.${option.label.toLowerCase().replace(" ", "_")}`)}
    </Badge>
  );
}
