// V7 parts catalog (owner, Dec 23): the company's spare parts, with stock and min stock at one site
// and the part's suppliers. Behind spare_parts.manage, like the server. Stock needs a site; an empty
// value means unknown, never 0. Parts are added under a machine or by the parts file, not here.
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import BasePagination from "@/core/components/ui/tables/BasePagination";
import { usePermissions } from "@/core/hooks/usePermissions";
import { useGetAllSites } from "@/dashboard/sites/hooks/sitesQueries";
import { Badge, Button, Checkbox, Container, HStack, Heading, Input, Table, Text, VStack } from "@chakra-ui/react";
import { useEffect, useState } from "react";
import { useTranslation } from "react-i18next";
import { LuPlus, LuX } from "react-icons/lu";
import { StockText } from "./MachineSparePartsCard";
import ImportPartsModal from "./ImportPartsModal";
import PartStockDialog from "./PartStockDialog";
import { type StockDraft as StockFields, needsReason, stockChange, stockDraftOf } from "./stockChange";
import {
  type CatalogPart,
  useGetPartsCatalog,
  useRemoveSupplier,
  useSaveStock,
  useSaveSupplier,
} from "./spareParts.hooks";

const PER_PAGE = 25;

type StockDraft = (StockFields & { part: CatalogPart }) | null;
type SupplierDraft = { id: number; name: string; supplier_part_number: string; lead_time: string } | null;

export default function PartsCatalogPage() {
  const { t, i18n } = useTranslation("assets");
  const lang = (i18n.language || "en") as "en" | "ar";
  const { checkPermission } = usePermissions();

  const { data: sitesData, isLoading: loadingSites } = useGetAllSites({}, { enabled: checkPermission("sites.view_list") });
  const siteOptions =
    sitesData?.data?.data?.map((site: any) => ({ label: site.name?.[lang] || site.name?.en || String(site.id), value: String(site.id) })) ?? [];

  const [siteId, setSiteId] = useState<string | null>(null);
  const [searchInput, setSearchInput] = useState("");
  const [search, setSearch] = useState("");
  const [belowMin, setBelowMin] = useState(false);
  const [page, setPage] = useState(1);
  const [stockDraft, setStockDraft] = useState<StockDraft>(null);
  const [supplierDraft, setSupplierDraft] = useState<SupplierDraft>(null);
  const [historyOf, setHistoryOf] = useState<number | null>(null);

  useEffect(() => {
    const id = setTimeout(() => { setSearch(searchInput.trim()); setPage(1); }, 350);
    return () => clearTimeout(id);
  }, [searchInput]);

  const { data, isLoading } = useGetPartsCatalog({ site_id: siteId, search, below_min: !!siteId && belowMin, page, per_page: PER_PAGE });
  const parts = data?.data?.data ?? [];
  const total = data?.data?.meta?.total ?? 0;

  const saveStock = useSaveStock();
  const saveSupplier = useSaveSupplier();
  const removeSupplier = useRemoveSupplier();

  const historyPart = parts.find((p) => p.id === historyOf) ?? null;

  // The part is kept as it was when the form opened: only what differs from it is sent.
  const startStock = (part: CatalogPart) => setStockDraft({ part, ...stockDraftOf(part.stock) });
  const reasonNeeded = !!stockDraft && needsReason(stockDraft.part.stock, stockDraft.on_hand);
  const submitStock = () => {
    if (!stockDraft || !siteId || (reasonNeeded && stockDraft.reason.trim() === "")) return;
    const change = stockChange(stockDraft.part.stock, stockDraft);
    if (Object.keys(change).length === 0) {
      setStockDraft(null);
      return;
    }
    saveStock.mutate({ id: stockDraft.part.id, site_id: siteId, ...change }, { onSuccess: () => setStockDraft(null) });
  };
  const submitSupplier = () => {
    if (!supplierDraft || supplierDraft.name.trim() === "") return;
    saveSupplier.mutate(
      {
        id: supplierDraft.id,
        name: supplierDraft.name.trim(),
        supplier_part_number: supplierDraft.supplier_part_number.trim() || null,
        lead_time: supplierDraft.lead_time.trim() || null,
      },
      { onSuccess: () => setSupplierDraft(null) },
    );
  };

  return (
    <Container py="6">
      <VStack alignItems="stretch" gap="4">
        <HStack justify="space-between" flexWrap="wrap" gap="2">
          <VStack alignItems="start" gap="1">
            <Heading size="lg">{t("spare_parts.catalog_title")}</Heading>
            <Text color="gray.600" fontSize="sm">{t("spare_parts.catalog_description")}</Text>
          </VStack>
          <ImportPartsModal siteOptions={siteOptions} siteId={siteId} />
        </HStack>

        <BaseCard w="full">
          <VStack alignItems="stretch" gap="4">
            <HStack gap="3" flexWrap="wrap" alignItems="end">
              <BaseSelect w="260px" options={siteOptions} label={t("spare_parts.site")} placeholder={t("spare_parts.pick_site")}
                loading={loadingSites} value={siteId ? [siteId] : []}
                onValueChange={(e) => { setSiteId(e.value[0] ? String(e.value[0]) : null); setPage(1); setStockDraft(null); }} />
              <VStack alignItems="stretch" gap="1" flex="1" minW="220px">
                <Text fontSize="sm">{t("spare_parts.search")}</Text>
                <Input size="sm" value={searchInput} placeholder={t("spare_parts.search_hint")} onChange={(e) => setSearchInput(e.target.value)} />
              </VStack>
              <Checkbox.Root size="sm" disabled={!siteId} checked={belowMin}
                onCheckedChange={(e) => { setBelowMin(!!e.checked); setPage(1); }}>
                <Checkbox.HiddenInput />
                <Checkbox.Control />
                <Checkbox.Label>{t("spare_parts.only_below_min")}</Checkbox.Label>
              </Checkbox.Root>
            </HStack>
            {!siteId && <Text fontSize="xs" color="gray.500">{t("spare_parts.stock_needs_site")}</Text>}

            {isLoading ? null : parts.length === 0 ? (
              <Text color="gray.500" textAlign="center" py="6">{t("spare_parts.catalog_empty")}</Text>
            ) : (
              <Table.ScrollArea>
                <Table.Root size="sm" variant="outline">
                  <Table.Header>
                    <Table.Row>
                      <Table.ColumnHeader>{t("spare_parts.part")}</Table.ColumnHeader>
                      <Table.ColumnHeader>{t("spare_parts.machines")}</Table.ColumnHeader>
                      <Table.ColumnHeader>{t("spare_parts.stock")}</Table.ColumnHeader>
                      <Table.ColumnHeader>{t("spare_parts.suppliers")}</Table.ColumnHeader>
                    </Table.Row>
                  </Table.Header>
                  <Table.Body>
                    {parts.map((part) => (
                      <Table.Row key={part.id} verticalAlign="top">
                        <Table.Cell whiteSpace="normal" minW="220px">
                          <Text fontWeight="medium">{part.part_number}</Text>
                          <Text fontSize="xs" color="gray.600">
                            {[part.description, part.maker, part.category].filter(Boolean).join(" · ")}
                          </Text>
                        </Table.Cell>
                        <Table.Cell>{part.machines_count}</Table.Cell>
                        <Table.Cell minW="200px">
                          {!siteId ? (
                            <Text fontSize="xs" color="gray.500">—</Text>
                          ) : stockDraft?.part.id === part.id ? (
                            <HStack gap="1" flexWrap="wrap">
                              <Input size="xs" w="80px" type="number" min={0} step="any" placeholder={t("spare_parts.on_hand")}
                                value={stockDraft.on_hand} onChange={(e) => setStockDraft({ ...stockDraft, on_hand: e.target.value })} />
                              <Input size="xs" w="80px" type="number" min={0} step="any" placeholder={t("spare_parts.min_stock")}
                                value={stockDraft.min} onChange={(e) => setStockDraft({ ...stockDraft, min: e.target.value })} />
                              <Input size="xs" w="90px" maxLength={100} placeholder={t("warehouse.location")}
                                value={stockDraft.location} onChange={(e) => setStockDraft({ ...stockDraft, location: e.target.value })} />
                              {reasonNeeded && (
                                <Input size="xs" w="180px" maxLength={255} placeholder={t("warehouse.why_changed")}
                                  value={stockDraft.reason} onChange={(e) => setStockDraft({ ...stockDraft, reason: e.target.value })} />
                              )}
                              <Button size="xs" colorPalette="brand" loading={saveStock.isPending}
                                disabled={reasonNeeded && stockDraft.reason.trim() === ""} onClick={submitStock}>{t("spare_parts.save")}</Button>
                              <Button size="xs" variant="ghost" onClick={() => setStockDraft(null)}><LuX /></Button>
                            </HStack>
                          ) : (
                            <HStack gap="2">
                              <StockText stock={part.stock} />
                              <Button size="xs" variant="ghost" onClick={() => startStock(part)}>{t("spare_parts.edit")}</Button>
                              <Button size="xs" variant="ghost" onClick={() => setHistoryOf(part.id)}>{t("warehouse.receive_history")}</Button>
                            </HStack>
                          )}
                        </Table.Cell>
                        <Table.Cell whiteSpace="normal" minW="260px">
                          <VStack alignItems="stretch" gap="1">
                            {part.suppliers.map((s) => (
                              <HStack key={s.id} gap="1" flexWrap="wrap">
                                <Text fontSize="sm">{s.name}</Text>
                                {s.supplier_part_number && <Text fontSize="xs" color="gray.500">{s.supplier_part_number}</Text>}
                                {s.lead_time && <Text fontSize="xs" color="gray.500">· {s.lead_time}</Text>}
                                {s.is_test_data && <Badge colorPalette="gray">{t("spare_parts.test_data")}</Badge>}
                                <Button size="2xs" variant="ghost" colorPalette="red" aria-label={t("spare_parts.remove")}
                                  loading={removeSupplier.isPending && removeSupplier.variables?.supplierId === s.id && removeSupplier.variables?.id === part.id}
                                  onClick={() => removeSupplier.mutate({ id: part.id, supplierId: s.id })}>
                                  <LuX />
                                </Button>
                              </HStack>
                            ))}
                            {supplierDraft?.id === part.id ? (
                              <HStack gap="1" flexWrap="wrap">
                                <Input size="xs" w="140px" placeholder={t("spare_parts.supplier_name")} value={supplierDraft.name}
                                  onChange={(e) => setSupplierDraft({ ...supplierDraft, name: e.target.value })} />
                                <Input size="xs" w="110px" placeholder={t("spare_parts.supplier_part_number")} value={supplierDraft.supplier_part_number}
                                  onChange={(e) => setSupplierDraft({ ...supplierDraft, supplier_part_number: e.target.value })} />
                                <Input size="xs" w="90px" placeholder={t("spare_parts.lead_time")} value={supplierDraft.lead_time}
                                  onChange={(e) => setSupplierDraft({ ...supplierDraft, lead_time: e.target.value })} />
                                <Button size="xs" colorPalette="brand" disabled={supplierDraft.name.trim() === ""}
                                  loading={saveSupplier.isPending} onClick={submitSupplier}>{t("spare_parts.save")}</Button>
                                <Button size="xs" variant="ghost" onClick={() => setSupplierDraft(null)}><LuX /></Button>
                              </HStack>
                            ) : (
                              <Button size="xs" variant="ghost" alignSelf="start"
                                onClick={() => setSupplierDraft({ id: part.id, name: "", supplier_part_number: "", lead_time: "" })}>
                                <LuPlus /> {t("spare_parts.add_supplier")}
                              </Button>
                            )}
                          </VStack>
                        </Table.Cell>
                      </Table.Row>
                    ))}
                  </Table.Body>
                </Table.Root>
              </Table.ScrollArea>
            )}
            {total > PER_PAGE && (
              <HStack justify="center">
                <BasePagination length={total} pageSize={PER_PAGE} page={page} onPageChange={setPage} />
              </HStack>
            )}
          </VStack>
        </BaseCard>
        {historyPart && siteId && <PartStockDialog part={historyPart} siteId={siteId} onClose={() => setHistoryOf(null)} />}
      </VStack>
    </Container>
  );
}
