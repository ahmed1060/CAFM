import { Badge } from "@chakra-ui/react";
import { assetStatusOptions } from "../utils/assets.constants";
import { useTranslation } from "react-i18next";

export default function AssetsStatus({ status }: { status: string | number }) {
  const { t } = useTranslation("assets");
  const statusValue = assetStatusOptions.find(
    (option) => option.value === status,
  );
  return <Badge colorPalette={statusValue?.color}>{statusValue?.label ? t(`status.${statusValue.label.toLowerCase().replace(/ /g, '_')}`) : status}</Badge>;
}
