// The warehouse next to a part still waiting on a work order: is there enough for it, and where it is.
import { Badge, HStack, Text } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import type { WorkOrderPart } from "@/dashboard/workOrderParts/workOrderParts.hooks";

export default function StockBadge({ stock }: { stock: WorkOrderPart["stock"] }) {
  const { t } = useTranslation("assets");
  if (!stock) return null;
  return (
    <HStack gap={1} mt={1}>
      {stock.enough === null ? (
        <Badge colorPalette="gray">{t("warehouse.not_counted")}</Badge>
      ) : (
        <Badge colorPalette={stock.enough ? "green" : "red"}>
          {stock.enough ? t("warehouse.enough") : t("warehouse.not_enough", { count: stock.quantity_on_hand ?? 0 })}
        </Badge>
      )}
      {stock.location && <Text fontSize="xs" color="gray.500">{t("warehouse.on_shelf", { location: stock.location })}</Text>}
    </HStack>
  );
}
