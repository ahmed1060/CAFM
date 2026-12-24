import { Badge, Text } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useEnumLabel } from "@/core/hooks/useEnumLabels";
import type { WorkPermitType } from "../types/safety.types";

/** CLS-07: the permit's type. One saved before the field existed may have none. */
export default function PermitTypeBadge({
  permit,
}: {
  permit?: Pick<WorkPermitType, "work_type" | "work_type_label"> | null;
}) {
  const { t } = useTranslation("safety");
  const enumLabel = useEnumLabel();

  if (!permit?.work_type) {
    return <Text color="fg.muted">{t("work_permit.permit_type.not_set")}</Text>;
  }

  return (
    <Badge variant="outline" colorPalette="orange">
      {enumLabel("work_permit_work_type", permit.work_type, permit.work_type_label ?? undefined)}
    </Badge>
  );
}
