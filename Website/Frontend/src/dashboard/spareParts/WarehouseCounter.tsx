// The warehouse's counter: approved parts to hand out (first approved first), or parts handed out that
// may come back. Nothing came back is an answer too: 0 closes the row.
import BasePagination from "@/core/components/ui/tables/BasePagination";
import { formatDateTime } from "@/core/utils/dateTime";
import { Badge, Button, HStack, Input, Table, Text, VStack } from "@chakra-ui/react";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import StockBadge from "./StockBadge";
import { numberOrNull } from "./spareParts.hooks";
import { type CounterPart, type CounterState, useGetWarehouseRequests, useHandOut } from "./warehouse.hooks";

const PER_PAGE = 25;

export default function WarehouseCounter({ siteId, state }: { siteId: string; state: CounterState }) {
  const { t } = useTranslation("assets");
  const [page, setPage] = useState(1);
  const [back, setBack] = useState<{ id: number; value: string } | null>(null);
  const { data, isLoading } = useGetWarehouseRequests({ site_id: siteId, state, page, per_page: PER_PAGE });
  const handOut = useHandOut();
  const parts = data?.data?.data ?? [];
  const total = data?.data?.meta?.total ?? 0;
  const issuing = state === "to_issue";

  const busy = (part: CounterPart) => handOut.isPending && handOut.variables?.id === part.id;
  const quantity = back ? numberOrNull(back.value) : null;
  const backValid = (part: CounterPart) => quantity !== null && quantity >= 0 && quantity <= part.returnable;
  const run = (id: number, action: "issue" | "return", amount?: number) =>
    handOut.mutate({ id, action, quantity: amount }, {
      onSuccess: () => {
        setBack(null);
        // The last row of a page left it: go to the one before.
        if (parts.length === 1 && page > 1) setPage(page - 1);
      },
    });

  if (isLoading) return null;
  if (parts.length === 0) {
    return <Text color="gray.500" textAlign="center" py="6">{t(issuing ? "warehouse.nothing_to_issue" : "warehouse.nothing_to_return")}</Text>;
  }
  return (
    <VStack alignItems="stretch" gap="4">
      <Table.ScrollArea>
        <Table.Root size="sm" variant="outline">
          <Table.Header>
            <Table.Row>
              <Table.ColumnHeader>{t("spare_parts.part")}</Table.ColumnHeader>
              <Table.ColumnHeader>{t("spare_parts.quantity")}</Table.ColumnHeader>
              <Table.ColumnHeader>{t("warehouse.for_work_order")}</Table.ColumnHeader>
              <Table.ColumnHeader>{t(issuing ? "warehouse.approved" : "warehouse.issued")}</Table.ColumnHeader>
              <Table.ColumnHeader />
            </Table.Row>
          </Table.Header>
          <Table.Body>
            {parts.map((part) => {
              const [person, at] = issuing ? [part.approved_by, part.approved_at] : [part.issued_by, part.issued_at];
              const unit = t(`industrial.parts.units.${part.unit}`, { defaultValue: part.unit });
              return (
                <Table.Row key={part.id} verticalAlign="top">
                  <Table.Cell whiteSpace="normal" minW="200px">
                    <Text fontWeight="medium">{part.part_number}</Text>
                    <Text fontSize="xs" color="gray.600">{[part.description, part.maker].filter(Boolean).join(" · ")}</Text>
                    {part.reason && <Text fontSize="xs" color="gray.500">{part.reason}</Text>}
                  </Table.Cell>
                  <Table.Cell whiteSpace="nowrap">
                    {part.quantity} {unit}
                    {issuing ? <StockBadge stock={part.stock} /> : (
                      <Text fontSize="xs" color="gray.500">
                        {part.quantity_used === null
                          ? t("warehouse.not_used_yet")
                          : t("industrial.parts.used_qty", { value: part.quantity_used })}
                      </Text>
                    )}
                  </Table.Cell>
                  <Table.Cell whiteSpace="normal" minW="160px">
                    <Text fontWeight="medium"><bdi>{part.work_order.wo_number}</bdi></Text>
                    <Text fontSize="xs" color="gray.600">{part.work_order.assigned_to?.name ?? t("warehouse.nobody_assigned")}</Text>
                    {part.asset && <Text fontSize="xs" color="gray.500"><bdi>{part.asset.serial_number}</bdi></Text>}
                  </Table.Cell>
                  <Table.Cell fontSize="xs" color="gray.600">
                    <Text>{person?.name}</Text>
                    <Text whiteSpace="nowrap">{at ? formatDateTime(at) : null}</Text>
                  </Table.Cell>
                  <Table.Cell textAlign="end">
                    {issuing && part.can.issue && (
                      <Button size="xs" colorPalette="brand" loading={busy(part)} disabled={part.stock?.enough === false}
                        onClick={() => run(part.id, "issue")}>
                        {t("industrial.parts.actions.issue")}
                      </Button>
                    )}
                    {!issuing && part.can.return && (back?.id === part.id ? (
                      <HStack gap="1" justify="end">
                        <Input size="xs" w="80px" type="number" min={0} max={part.returnable} step="any" autoFocus
                          aria-label={t("industrial.parts.ask.return")} value={back.value}
                          onChange={(e) => setBack({ id: part.id, value: e.target.value })} />
                        <Button size="xs" colorPalette="brand" loading={busy(part)} disabled={!backValid(part)}
                          onClick={() => run(part.id, "return", quantity ?? undefined)}>
                          {t("industrial.parts.ok")}
                        </Button>
                        <Button size="xs" variant="ghost" aria-label={t("spare_parts.cancel")} onClick={() => setBack(null)}>✕</Button>
                      </HStack>
                    ) : (
                      <Button size="xs" variant="outline" colorPalette="brand"
                        onClick={() => setBack({ id: part.id, value: String(part.returnable) })}>
                        {t("industrial.parts.actions.return")}
                      </Button>
                    ))}
                    {!issuing && !part.can.return && <Badge>{t("warehouse.may_return", { value: part.returnable })}</Badge>}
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
