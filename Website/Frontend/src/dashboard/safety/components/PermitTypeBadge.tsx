import { Badge, Text } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import type { WorkPermitType } from "../types/safety.types";
import { permitTypeOptions } from "../utils/saftey.constants";

/** CLS-07: the permit's type. One saved before the field existed may have none. */
export default function PermitTypeBadge({
  permit,
}: {
  permit?: Pick<WorkPermitType, "work_type" | "work_type_label"> | null;
}) {
  const { t } = useTranslation("safety");

  if (!permit?.work_type) {
    return <Text color="fg.muted">{t("work_permit.permit_type.not_set")}</Text>;
  }

  const option = permitTypeOptions.find((o) => o.value === permit.work_type);
  return (
    <Badge variant="outline" colorPalette="orange">
      {option
        ? t(`work_permit.permit_type.types.${option.label}`)
        : permit.work_type_label}
    </Badge>
  );
}
