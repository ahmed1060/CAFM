// What the site must order again (warehouse part 3), the emptiest first, with who supplies it. The
// file of the same list is for whoever buys. A part leaves the list when it is received.
import BasePagination from "@/core/components/ui/tables/BasePagination";
import { Badge, Button, HStack, Table, Text, VStack } from "@chakra-ui/react";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { LuDownload } from "react-icons/lu";
import { type CatalogPart, useGetPartsCatalog } from "./spareParts.hooks";
import { useReorderFile } from "./warehouse.hooks";

const PER_PAGE = 25;

function mainSupplier(part: CatalogPart) {
  return part.suppliers.find((s) => s.is_preferred) ?? part.suppliers[0] ?? null;
}

export default function WarehouseReorder({ siteId }: { siteId: string }) {
  const { t } = useTranslation("assets");
  const [page, setPage] = useState(1);
  const { data, isLoading } = useGetPartsCatalog({ site_id: siteId, reorder: true, page, per_page: PER_PAGE });
  const file = useReorderFile();
  const parts = data?.data?.data ?? [];
  const total = data?.data?.meta?.total ?? 0;

  // A refusal shows the server's message by itself (API.ts).
  const download = () => file.mutate(siteId, {
    onSuccess: (response) => {
      const url = window.URL.createObjectURL(new Blob([response.data]));
      const link = document.createElement("a");
      link.href = url;
      link.download = `reorder_list_${new Date().toLocaleDateString("en-CA")}.xlsx`;
      link.click();
      window.URL.revokeObjectURL(url);
    },
  });

  if (isLoading) return null;
  if (total === 0) {
    return <Text color="gray.500" textAlign="center" py="6">{t("warehouse.nothing_to_reorder")}</Text>;
  }
  return (
    <VStack alignItems="stretch" gap="4">
      <HStack justify="space-between" flexWrap="wrap" gap="2">
        <Text fontSize="sm" color="gray.600">{t("warehouse.reorder_hint")}</Text>
        <Button size="sm" variant="outline" loading={file.isPending} onClick={download}>
          <LuDownload /> {t("warehouse.export")}
        </Button>
      </HStack>
      <Table.ScrollArea>
        <Table.Root size="sm" variant="outline">
          <Table.Header>
            <Table.Row>
              <Table.ColumnHeader>{t("spare_parts.part")}</Table.ColumnHeader>
              <Table.ColumnHeader>{t("warehouse.available")}</Table.ColumnHeader>
              <Table.ColumnHeader>{t("spare_parts.min_stock")}</Table.ColumnHeader>
              <Table.ColumnHeader>{t("warehouse.missing")}</Table.ColumnHeader>
              <Table.ColumnHeader>{t("spare_parts.suppliers")}</Table.ColumnHeader>
            </Table.Row>
          </Table.Header>
          <Table.Body>
            {parts.map((part) => {
              const { available, min_stock, reserved, is_test_data } = part.stock;
              const supplier = mainSupplier(part);
              return (
                <Table.Row key={part.id} verticalAlign="top">
                  <Table.Cell whiteSpace="normal" minW="220px">
                    <Text fontWeight="medium">{part.part_number}</Text>
                    <Text fontSize="xs" color="gray.600">{[part.description, part.maker].filter(Boolean).join(" · ")}</Text>
                  </Table.Cell>
                  <Table.Cell whiteSpace="nowrap">
                    <bdi dir="ltr">{available}</bdi> {is_test_data && <Badge>{t("spare_parts.test_data")}</Badge>}
                    {!!reserved && (
                      <Text fontSize="xs" color="gray.500">
                        {t("warehouse.on_hand_kept", { onHand: part.stock.quantity_on_hand, reserved })}
                      </Text>
                    )}
                  </Table.Cell>
                  <Table.Cell>{min_stock ?? "—"}</Table.Cell>
                  <Table.Cell>{Math.max(0, Math.round(((min_stock ?? 0) - (available ?? 0)) * 100) / 100)}</Table.Cell>
                  <Table.Cell whiteSpace="normal" minW="160px">
                    {supplier ? (
                      <>
                        <Text><bdi>{supplier.name}</bdi></Text>
                        {supplier.supplier_part_number && <Text fontSize="xs" color="gray.600"><bdi>{supplier.supplier_part_number}</bdi></Text>}
                        {supplier.lead_time && (
                          <Text fontSize="xs" color="gray.600">{t("spare_parts.lead_time")}: <bdi>{supplier.lead_time}</bdi></Text>
                        )}
                      </>
                    ) : (
                      <Text fontSize="xs" color="gray.500">{t("warehouse.no_supplier")}</Text>
                    )}
                  </Table.Cell>
                </Table.Row>
              );
            })}
          </Table.Body>
        </Table.Root>
      </Table.ScrollArea>
      {total > PER_PAGE && (
        <HStack justify="center"><BasePagination length={total} pageSize={PER_PAGE} page={page} onPageChange={setPage} /></HStack>
      )}
    </VStack>
  );
}
