// V7 warehouse, part 1 (step 5.1): one part's stock at one site: receive new parts, and the history
// of every change (who, when, how many, why). The history is never edited.
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import BasePagination from "@/core/components/ui/tables/BasePagination";
import { useEnumLabel } from "@/core/hooks/useEnumLabels";
import { formatDateTime } from "@/core/utils/dateTime";
import { Button, HStack, Input, Table, Text, VStack } from "@chakra-ui/react";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { LuPackagePlus } from "react-icons/lu";
import { type CatalogPart, numberOrNull, useGetPartMovements, useReceiveParts } from "./spareParts.hooks";

const PER_PAGE = 10;
const emptyReceive = { quantity: "", reference: "", reason: "" };

interface Props {
  part: CatalogPart;
  siteId: string;
  canReceive: boolean;
  onClose: () => void;
}

export default function PartStockDialog({ part, siteId, canReceive, onClose }: Props) {
  const { t } = useTranslation("assets");
  const enumLabel = useEnumLabel();
  const [page, setPage] = useState(1);
  const [draft, setDraft] = useState(emptyReceive);
  const { data, isLoading } = useGetPartMovements(part.id, { site_id: siteId, page, per_page: PER_PAGE });
  const receive = useReceiveParts();
  const rows = data?.data?.data ?? [];
  const total = data?.data?.meta?.total ?? 0;

  const counted = part.stock.quantity_on_hand !== null;
  const quantity = numberOrNull(draft.quantity);
  const save = () => {
    if (!quantity || quantity <= 0) return;
    receive.mutate(
      { id: part.id, site_id: siteId, quantity, reference: draft.reference.trim() || null, reason: draft.reason.trim() || null },
      { onSuccess: () => { setDraft(emptyReceive); setPage(1); } },
    );
  };

  return (
    <BaseDialog title={part.part_number} description={part.description ?? ""} open size="xl"
      onOpenChange={(details) => { if (!details.open) onClose(); }}>
      <VStack alignItems="stretch" gap="4">
        {canReceive && <VStack alignItems="stretch" gap="2" p="3" borderWidth="1px" rounded="md">
          <Text fontWeight="semibold" fontSize="sm">{t("warehouse.receive_title")}</Text>
          {counted ? (
            <HStack gap="2" flexWrap="wrap">
              <Input size="sm" w="110px" type="number" min={0} step="any" placeholder={t("spare_parts.quantity")}
                value={draft.quantity} onChange={(e) => setDraft({ ...draft, quantity: e.target.value })} />
              <Input size="sm" flex="1" minW="160px" maxLength={100} placeholder={t("warehouse.reference")}
                value={draft.reference} onChange={(e) => setDraft({ ...draft, reference: e.target.value })} />
              <Input size="sm" flex="1" minW="160px" maxLength={255} placeholder={t("spare_parts.note")}
                value={draft.reason} onChange={(e) => setDraft({ ...draft, reason: e.target.value })} />
              <Button size="sm" colorPalette="brand" disabled={!quantity || quantity <= 0} loading={receive.isPending} onClick={save}>
                <LuPackagePlus /> {t("warehouse.receive")}
              </Button>
            </HStack>
          ) : (
            <Text fontSize="sm" color="gray.600">{t("warehouse.count_first")}</Text>
          )}
        </VStack>}

        <Text fontWeight="semibold" fontSize="sm">{t("warehouse.history")}</Text>
        {isLoading ? null : rows.length === 0 ? (
          <Text color="gray.500" textAlign="center" py="4">{t("warehouse.history_empty")}</Text>
        ) : (
          <Table.ScrollArea>
            <Table.Root size="sm" variant="outline">
              <Table.Header>
                <Table.Row>
                  <Table.ColumnHeader>{t("warehouse.when")}</Table.ColumnHeader>
                  <Table.ColumnHeader>{t("warehouse.change")}</Table.ColumnHeader>
                  <Table.ColumnHeader>{t("spare_parts.quantity")}</Table.ColumnHeader>
                  <Table.ColumnHeader>{t("warehouse.balance")}</Table.ColumnHeader>
                  <Table.ColumnHeader>{t("warehouse.details")}</Table.ColumnHeader>
                </Table.Row>
              </Table.Header>
              <Table.Body>
                {rows.map((row) => (
                  <Table.Row key={row.id}>
                    <Table.Cell whiteSpace="nowrap"><bdi dir="ltr">{formatDateTime(row.created_at)}</bdi></Table.Cell>
                    <Table.Cell>{enumLabel("stock_movement_type", row.type, row.type_label)}</Table.Cell>
                    <Table.Cell>
                      <Text as="span" dir="ltr" color={row.quantity < 0 ? "red.600" : "green.700"}>
                        {row.quantity > 0 ? `+${row.quantity}` : row.quantity}
                      </Text>
                    </Table.Cell>
                    <Table.Cell>{row.balance_after ?? t("spare_parts.unknown")}</Table.Cell>
                    <Table.Cell whiteSpace="normal" minW="180px" fontSize="xs">
                      {[
                        row.work_order?.wo_number,
                        row.reference,
                        row.reason ? t(`warehouse.reasons.${row.reason}`, { defaultValue: row.reason }) : null,
                        row.created_by?.name,
                      ].filter(Boolean).join(" · ")}
                    </Table.Cell>
                  </Table.Row>
                ))}
              </Table.Body>
            </Table.Root>
          </Table.ScrollArea>
        )}
        {total > PER_PAGE && <BasePagination length={total} pageSize={PER_PAGE} page={page} onPageChange={setPage} />}
      </VStack>
    </BaseDialog>
  );
}
