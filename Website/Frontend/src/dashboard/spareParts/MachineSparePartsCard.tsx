// V7 parts catalog (owner, Dec 23): the spare parts list under an Industrial machine, on the asset
// details page. Everyone who can open the asset sees the list; adding, changing and removing a row
// needs spare_parts.manage (the server sends can_manage). The list holds the machine's units and
// components too. Stock is the machine's site's; an empty value means unknown, never 0.
// The server pages and searches the list (a machine can carry thousands of parts). Each part is a
// stacked row, so stock and suppliers show at the card's width without a sideways scroll.
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BasePagination from "@/core/components/ui/tables/BasePagination";
import { Badge, Box, Button, Checkbox, HStack, Heading, Input, Text, VStack } from "@chakra-ui/react";
import { type ReactNode, useEffect, useMemo, useState } from "react";
import { useTranslation } from "react-i18next";
import { LuPencil, LuPlus, LuTrash2, LuWrench } from "react-icons/lu";
import {
  type MachinePart,
  numberOrNull,
  useAddMachinePart,
  useGetMachineParts,
  useRemoveMachinePart,
  useUpdateMachinePart,
} from "./spareParts.hooks";
import { needsReason } from "./stockChange";

const PER_PAGE = 25;

type Draft = {
  part_number: string;
  maker: string;
  description: string;
  assembly_no: string;
  assembly_group: string;
  position: string;
  quantity: string;
  unit: string;
  is_critical: boolean;
  quantity_on_hand: string;
  min_stock: string;
  stock_reason: string;
  note: string;
};

const emptyDraft: Draft = {
  part_number: "",
  maker: "",
  description: "",
  assembly_no: "",
  assembly_group: "",
  position: "",
  quantity: "",
  unit: "",
  is_critical: false,
  quantity_on_hand: "",
  min_stock: "",
  stock_reason: "",
  note: "",
};

const text = (v: unknown) => (v === null || v === undefined ? "" : String(v));
const orNull = (v: string) => (v.trim() === "" ? null : v.trim());

function draftOf(part: MachinePart): Draft {
  return {
    part_number: part.part_number,
    maker: text(part.maker),
    description: text(part.description),
    assembly_no: text(part.assembly_no),
    assembly_group: text(part.assembly_group),
    position: text(part.position),
    quantity: text(part.quantity),
    unit: text(part.unit),
    is_critical: part.is_critical,
    quantity_on_hand: text(part.stock.quantity_on_hand),
    min_stock: text(part.stock.min_stock),
    stock_reason: "",
    note: text(part.note),
  };
}

export function StockText({ stock }: { stock: MachinePart["stock"] }) {
  const { t } = useTranslation("assets");
  const known = (v: number | null) => (v === null ? t("spare_parts.unknown") : String(v));
  return (
    <HStack gap={1} flexWrap="wrap">
      <Text fontSize="sm" whiteSpace="nowrap">
        {stock.quantity_on_hand === null && stock.min_stock === null
          ? t("spare_parts.unknown")
          : <>{known(stock.quantity_on_hand)} / {known(stock.min_stock)}</>}
      </Text>
      {!!stock.reserved && stock.available !== null && (
        <Text fontSize="xs" color={stock.available < 0 ? "red.600" : "gray.600"} whiteSpace="nowrap">
          {t("warehouse.available_of", { available: Math.max(0, stock.available), reserved: stock.reserved })}
        </Text>
      )}
      {stock.location && <Text fontSize="xs" color="gray.500">{t("warehouse.on_shelf", { location: stock.location })}</Text>}
      {stock.below_min && <Badge colorPalette="red">{t("spare_parts.below_min")}</Badge>}
      {stock.is_test_data && <Badge colorPalette="gray">{t("spare_parts.test_data")}</Badge>}
    </HStack>
  );
}

function Labeled({ label, children }: { label: string; children: ReactNode }) {
  return (
    <HStack gap={1} alignItems="baseline">
      <Text color="gray.500" whiteSpace="nowrap">{label}:</Text>
      <Box>{children}</Box>
    </HStack>
  );
}

export default function MachineSparePartsCard({ assetId, isIndustrial }: { assetId: number | string; isIndustrial: boolean }) {
  const { t, i18n } = useTranslation("assets");
  const lang = (i18n.language || "en") as "en" | "ar";
  const [searchInput, setSearchInput] = useState("");
  const [search, setSearch] = useState("");
  const [page, setPage] = useState(1);
  useEffect(() => {
    const id = setTimeout(() => { setSearch(searchInput.trim()); setPage(1); }, 350);
    return () => clearTimeout(id);
  }, [searchInput]);

  const { data, isLoading } = useGetMachineParts(assetId, { search, page, per_page: PER_PAGE }, isIndustrial);
  const parts = useMemo(() => data?.data?.data ?? [], [data]);
  const total = data?.data?.meta?.total ?? parts.length;
  const canManage = !!data?.data?.meta?.can_manage;
  const canDelete = !!data?.data?.meta?.can_delete;
  // The number on the shelf is changed only by who counts it (warehouse.count).
  const canCount = !!data?.data?.meta?.can_count;

  const addPart = useAddMachinePart(assetId);
  const updatePart = useUpdateMachinePart();
  const removePart = useRemoveMachinePart();

  const [editing, setEditing] = useState<number | "new" | null>(null);
  const [draft, setDraft] = useState<Draft>(emptyDraft);
  // The stock as it was when the form opened: an unchanged number is not sent, because parts may be
  // issued while the form is open.
  const [shown, setShown] = useState<MachinePart["stock"] | null>(null);

  if (!isIndustrial) return null;

  const set = (key: keyof Draft, value: string | boolean) => setDraft({ ...draft, [key]: value });
  const close = () => {
    setEditing(null);
    setDraft(emptyDraft);
  };
  const startNew = () => {
    setDraft(emptyDraft);
    setShown(null);
    setEditing("new");
  };
  const startEdit = (part: MachinePart) => {
    setDraft(draftOf(part));
    setShown(part.stock);
    setEditing(part.id);
  };

  const payload = () => ({
    description: orNull(draft.description),
    assembly_no: orNull(draft.assembly_no),
    assembly_group: orNull(draft.assembly_group),
    position: orNull(draft.position),
    quantity: numberOrNull(draft.quantity),
    unit: orNull(draft.unit),
    is_critical: draft.is_critical,
    note: orNull(draft.note),
    ...(shown && numberOrNull(draft.quantity_on_hand) === shown.quantity_on_hand
      ? {}
      : { quantity_on_hand: numberOrNull(draft.quantity_on_hand), stock_reason: orNull(draft.stock_reason) }),
    min_stock: numberOrNull(draft.min_stock),
  });

  const reasonNeeded = !!shown && needsReason(shown, draft.quantity_on_hand);
  const valid = (editing !== "new" || draft.part_number.trim() !== "") && (!reasonNeeded || draft.stock_reason.trim() !== "");
  const save = () => {
    if (!valid || editing === null) return;
    if (editing === "new") {
      addPart.mutate({ ...payload(), part_number: draft.part_number.trim(), maker: orNull(draft.maker) }, { onSuccess: close });
    } else {
      updatePart.mutate({ id: editing, data: payload() }, { onSuccess: close });
    }
  };

  const where = (part: MachinePart) => {
    const onUnit = part.asset && String(part.asset.id) !== String(assetId)
      ? part.asset.name?.[lang] || part.asset.name?.en || part.asset.serial_number
      : null;
    return [onUnit, part.assembly_no, part.assembly_group, part.position].filter(Boolean).join(" · ");
  };

  const field = (key: keyof Draft, label: string, props: Record<string, unknown> = {}) => (
    <VStack alignItems="stretch" gap={0} flex="1" minW="140px" {...(props.box as object)}>
      <Text fontSize="xs" color="gray.600">{label}</Text>
      <Input size="sm" value={draft[key] as string} disabled={props.disabled as boolean}
        type={(props.type as string) ?? "text"} min={props.type === "number" ? 0 : undefined} step="any"
        onChange={(e) => set(key, e.target.value)} />
    </VStack>
  );

  return (
    <BaseCard w="full">
      <VStack alignItems="stretch" gap={4}>
        <HStack justify="space-between" flexWrap="wrap" gap={2}>
          <Heading size="md">
            <HStack gap={2}><LuWrench /> {t("spare_parts.machine_title", { count: total })}</HStack>
          </Heading>
          <HStack gap={2} flexWrap="wrap">
            {(total > 0 || search !== "") && (
              <Input size="sm" w="220px" placeholder={t("spare_parts.search_machine_hint")} value={searchInput}
                onChange={(e) => setSearchInput(e.target.value)} />
            )}
            {canManage && editing === null && (
              <Button size="sm" colorPalette="brand" onClick={startNew}>
                <LuPlus /> {t("spare_parts.add")}
              </Button>
            )}
          </HStack>
        </HStack>

        {editing !== null && (
          <VStack alignItems="stretch" gap={2} p={3} borderWidth="1px" rounded="md">
            <Text fontWeight="semibold" fontSize="sm">
              {editing === "new" ? t("spare_parts.add") : t("spare_parts.edit")}
            </Text>
            <HStack gap={2} flexWrap="wrap" alignItems="end">
              {field("part_number", `${t("spare_parts.part_number")} *`, { disabled: editing !== "new" })}
              {field("maker", t("spare_parts.maker"), { disabled: editing !== "new" })}
              {field("description", t("spare_parts.description"), { box: { minW: "240px", flex: "2" } })}
            </HStack>
            <HStack gap={2} flexWrap="wrap" alignItems="end">
              {field("assembly_no", t("spare_parts.assembly_no"))}
              {field("assembly_group", t("spare_parts.assembly_group"))}
              {field("position", t("spare_parts.position"))}
              {field("quantity", t("spare_parts.quantity"), { type: "number" })}
              {field("unit", t("spare_parts.unit"))}
            </HStack>
            <HStack gap={2} flexWrap="wrap" alignItems="end">
              {field("quantity_on_hand", t("spare_parts.on_hand"), { type: "number", disabled: !canCount })}
              {field("min_stock", t("spare_parts.min_stock"), { type: "number" })}
              {reasonNeeded && field("stock_reason", `${t("warehouse.why_changed")} *`, { box: { minW: "200px" } })}
              {field("note", t("spare_parts.note"), { box: { minW: "240px", flex: "2" } })}
            </HStack>
            <Text fontSize="xs" color="gray.500">{t("spare_parts.empty_is_unknown")}</Text>
            <Checkbox.Root size="sm" checked={draft.is_critical} onCheckedChange={(e) => set("is_critical", !!e.checked)}>
              <Checkbox.HiddenInput />
              <Checkbox.Control />
              <Checkbox.Label>{t("spare_parts.critical")}</Checkbox.Label>
            </Checkbox.Root>
            <HStack justify="end" gap={2}>
              <Button size="sm" variant="ghost" onClick={close}>{t("spare_parts.cancel")}</Button>
              <Button size="sm" colorPalette="brand" disabled={!valid}
                loading={addPart.isPending || updatePart.isPending} onClick={save}>
                {t("spare_parts.save")}
              </Button>
            </HStack>
          </VStack>
        )}

        {isLoading ? null : parts.length === 0 ? (
          <Text color="gray.500" textAlign="center" py={4}>
            {search !== "" ? t("spare_parts.catalog_empty") : t("spare_parts.machine_empty")}
          </Text>
        ) : (
          <VStack alignItems="stretch" gap={0} borderWidth="1px" rounded="md">
            {parts.map((part, i) => (
              <Box key={part.id} px={3} py={2} borderTopWidth={i === 0 ? 0 : "1px"}>
                <HStack justify="space-between" alignItems="start" gap={2}>
                  <VStack alignItems="stretch" gap={0} minW={0} flex="1">
                    <HStack gap={1} flexWrap="wrap">
                      <Text fontWeight="medium">{part.part_number}</Text>
                      {part.is_critical && <Badge colorPalette="orange">{t("spare_parts.critical")}</Badge>}
                    </HStack>
                    <Text fontSize="xs" color="gray.600">{[part.description, part.maker].filter(Boolean).join(" · ")}</Text>
                  </VStack>
                  {canManage && (
                    <HStack gap={1}>
                      <Button size="xs" variant="ghost" aria-label={t("spare_parts.edit")} onClick={() => startEdit(part)}>
                        <LuPencil />
                      </Button>
                      {canDelete && (
                        <Button size="xs" variant="ghost" colorPalette="red" aria-label={t("spare_parts.remove")}
                          loading={removePart.isPending && removePart.variables === part.id}
                          onClick={() => { if (window.confirm(t("spare_parts.remove_confirm"))) removePart.mutate(part.id); }}>
                          <LuTrash2 />
                        </Button>
                      )}
                    </HStack>
                  )}
                </HStack>
                <HStack gap={4} rowGap={1} flexWrap="wrap" mt={1} fontSize="xs">
                  {where(part) !== "" && <Labeled label={t("spare_parts.where")}>{where(part)}</Labeled>}
                  <Labeled label={t("spare_parts.quantity")}>
                    {part.quantity === null ? t("spare_parts.unknown") : `${part.quantity} ${part.unit ?? ""}`}
                  </Labeled>
                  <Labeled label={t("spare_parts.stock")}><StockText stock={part.stock} /></Labeled>
                  <Labeled label={t("spare_parts.suppliers")}>
                    {part.suppliers.length === 0 ? "—" : part.suppliers.map((s) => s.name).filter(Boolean).join(", ")}
                  </Labeled>
                </HStack>
                {part.note && <Text fontSize="xs" color="gray.500" mt={1}>{part.note}</Text>}
              </Box>
            ))}
          </VStack>
        )}
        {total > PER_PAGE && <BasePagination length={total} pageSize={PER_PAGE} page={page} onPageChange={setPage} />}
      </VStack>
    </BaseCard>
  );
}
