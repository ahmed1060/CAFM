// A site's stock: count the shelf, set the minimum and the shelf (warehouse.count), receive new parts
// (warehouse.move) and read the history. An empty number means never counted, not 0.
import BasePagination from "@/core/components/ui/tables/BasePagination";
import { usePermissions } from "@/core/hooks/usePermissions";
import { Button, Checkbox, HStack, Input, Table, Text, VStack } from "@chakra-ui/react";
import { useEffect, useState } from "react";
import { useTranslation } from "react-i18next";
import { LuX } from "react-icons/lu";
import { StockText } from "./MachineSparePartsCard";
import PartStockDialog from "./PartStockDialog";
import { type StockDraft, needsReason, stockChange, stockDraftOf } from "./stockChange";
import { type CatalogPart, useGetPartsCatalog, useSaveStock } from "./spareParts.hooks";

const PER_PAGE = 25;

export default function WarehouseStock({ siteId }: { siteId: string }) {
  const { t } = useTranslation("assets");
  const { checkPermission } = usePermissions();
  const canCount = !!checkPermission("warehouse.count");
  const canMove = !!checkPermission("warehouse.move");
  const [searchInput, setSearchInput] = useState("");
  const [search, setSearch] = useState("");
  const [belowMin, setBelowMin] = useState(false);
  const [page, setPage] = useState(1);
  // The part is kept as it was when the form opened: only what differs from it is sent.
  const [draft, setDraft] = useState<(StockDraft & { part: CatalogPart }) | null>(null);
  const [historyOf, setHistoryOf] = useState<number | null>(null);
  useEffect(() => {
    const id = setTimeout(() => { setSearch(searchInput.trim()); setPage(1); }, 350);
    return () => clearTimeout(id);
  }, [searchInput]);

  const { data, isLoading } = useGetPartsCatalog({ site_id: siteId, search, below_min: belowMin, page, per_page: PER_PAGE });
  const parts = data?.data?.data ?? [];
  const total = data?.data?.meta?.total ?? 0;
  const historyPart = parts.find((p) => p.id === historyOf) ?? null;
  const saveStock = useSaveStock();

  const reasonMissing = !!draft && needsReason(draft.part.stock, draft.on_hand) && draft.reason.trim() === "";
  const save = () => {
    if (!draft || reasonMissing) return;
    const change = stockChange(draft.part.stock, draft);
    if (Object.keys(change).length === 0) {
      setDraft(null);
      return;
    }
    saveStock.mutate({ id: draft.part.id, site_id: siteId, ...change }, { onSuccess: () => setDraft(null) });
  };

  return (
    <VStack alignItems="stretch" gap="4">
      <HStack gap="3" flexWrap="wrap">
        <Input size="sm" flex="1" minW="220px" aria-label={t("spare_parts.search")} value={searchInput}
          placeholder={t("spare_parts.search_hint")} onChange={(e) => setSearchInput(e.target.value)} />
        <Checkbox.Root size="sm" checked={belowMin} onCheckedChange={(e) => { setBelowMin(!!e.checked); setPage(1); }}>
          <Checkbox.HiddenInput />
          <Checkbox.Control />
          <Checkbox.Label>{t("spare_parts.only_below_min")}</Checkbox.Label>
        </Checkbox.Root>
      </HStack>

      {isLoading ? null : parts.length === 0 ? (
        <Text color="gray.500" textAlign="center" py="6">{t("spare_parts.catalog_empty")}</Text>
      ) : (
        <Table.ScrollArea>
          <Table.Root size="sm" variant="outline">
            <Table.Header>
              <Table.Row>
                <Table.ColumnHeader>{t("spare_parts.part")}</Table.ColumnHeader>
                <Table.ColumnHeader>{t("spare_parts.stock")}</Table.ColumnHeader>
                <Table.ColumnHeader>{t("warehouse.location")}</Table.ColumnHeader>
                <Table.ColumnHeader />
              </Table.Row>
            </Table.Header>
            <Table.Body>
              {parts.map((part) => (
                <Table.Row key={part.id} verticalAlign="top">
                  <Table.Cell whiteSpace="normal" minW="220px">
                    <Text fontWeight="medium">{part.part_number}</Text>
                    <Text fontSize="xs" color="gray.600">{[part.description, part.maker, part.category].filter(Boolean).join(" · ")}</Text>
                  </Table.Cell>
                  {draft?.part.id === part.id ? (
                    <Table.Cell colSpan={3}>
                      <HStack gap="1" flexWrap="wrap">
                        <Input size="xs" w="110px" type="number" min={0} step="any" autoFocus aria-label={t("spare_parts.on_hand")}
                          placeholder={t("spare_parts.on_hand")} value={draft.on_hand}
                          onChange={(e) => setDraft({ ...draft, on_hand: e.target.value })} />
                        <Input size="xs" w="110px" type="number" min={0} step="any" aria-label={t("spare_parts.min_stock")}
                          placeholder={t("spare_parts.min_stock")} value={draft.min}
                          onChange={(e) => setDraft({ ...draft, min: e.target.value })} />
                        <Input size="xs" w="90px" maxLength={100} aria-label={t("warehouse.location")}
                          placeholder={t("warehouse.location")} value={draft.location}
                          onChange={(e) => setDraft({ ...draft, location: e.target.value })} />
                        {needsReason(draft.part.stock, draft.on_hand) && (
                          <Input size="xs" w="200px" maxLength={255} aria-label={t("warehouse.why_changed")}
                            placeholder={t("warehouse.why_changed")} value={draft.reason}
                            onChange={(e) => setDraft({ ...draft, reason: e.target.value })} />
                        )}
                        <Button size="xs" colorPalette="brand" loading={saveStock.isPending} disabled={reasonMissing} onClick={save}>
                          {t("spare_parts.save")}
                        </Button>
                        <Button size="xs" variant="ghost" aria-label={t("spare_parts.cancel")} onClick={() => setDraft(null)}><LuX /></Button>
                      </HStack>
                    </Table.Cell>
                  ) : (
                    <>
                      <Table.Cell><StockText stock={part.stock} /></Table.Cell>
                      <Table.Cell><bdi>{part.stock.location ?? "—"}</bdi></Table.Cell>
                      <Table.Cell>
                        <HStack gap="1" justify="end">
                          {canCount && (
                            <Button size="xs" variant="outline" onClick={() => setDraft({ part, ...stockDraftOf(part.stock) })}>
                              {t("warehouse.count")}
                            </Button>
                          )}
                          <Button size="xs" variant="ghost" onClick={() => setHistoryOf(part.id)}>
                            {t(canMove ? "warehouse.receive_history" : "warehouse.history")}
                          </Button>
                        </HStack>
                      </Table.Cell>
                    </>
                  )}
                </Table.Row>
              ))}
            </Table.Body>
          </Table.Root>
        </Table.ScrollArea>
      )}
      {total > PER_PAGE && (
        <HStack justify="center"><BasePagination length={total} pageSize={PER_PAGE} page={page} onPageChange={setPage} /></HStack>
      )}
      {historyPart && <PartStockDialog part={historyPart} siteId={siteId} canReceive={canMove} onClose={() => setHistoryOf(null)} />}
    </VStack>
  );
}
