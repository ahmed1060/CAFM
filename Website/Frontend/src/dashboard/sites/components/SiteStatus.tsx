import { Badge } from "@chakra-ui/react";
import { siteStatusOptions } from "../utils/sites.constants";
import { useTranslation } from "react-i18next";

interface SiteStatusProps {
  status: number;
}

export default function SiteStatus({ status }: SiteStatusProps) {
  // Re-renders on a language change; the label itself is already in the current language.
  useTranslation();
  const option = siteStatusOptions.find((opt) => String(opt.value) === String(status));

  if (!option) return null;

  return <Badge colorPalette={option.color}>{option.label}</Badge>;
}
