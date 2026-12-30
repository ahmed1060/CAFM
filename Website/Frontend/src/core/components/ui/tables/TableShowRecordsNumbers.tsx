import { HStack, Text } from "@chakra-ui/react";
import BaseSelect from "../form/BaseSelect";
import { useTranslation } from "react-i18next";

export default function TableShowRecordsNumbers({
  onValueChange,
  value,
}: {
  onValueChange: (value: string) => void;
  value: string[];
}) {
  const { t } = useTranslation();
  return (
    <HStack w={{ base: "full", lg: "auto" }}>
      <Text>{t("pagination.showing")}</Text>
      <BaseSelect
        minW="70px"
        inputLabel={t("pagination.rows")}
        options={[
          { label: "10", value: "10" },
          { label: "20", value: "20" },
          { label: "30", value: "30" },
          { label: "40", value: "40" },
          { label: "50", value: "50" },
        ]}
        value={value}
        onValueChange={(e) => onValueChange(e.value[0])}
      />
      <Text whiteSpace={"nowrap"} fontSize={"sm"}>{t("pagination.per_page")}</Text>
    </HStack>
  );
}
