// V7 parts catalog (owner, Dec 23): the spare parts list under an Industrial machine, on the asset
// details page. Everyone who can open the asset sees the list; adding, changing and removing a row
// needs spare_parts.manage (the server sends can_manage). The list holds the machine's units and
// components too. Stock is the machine's site's; an empty value means unknown, never 0.
import BaseCard from "@/core/components/ui/cards/BaseCard";
import { Badge, Button, Checkbox, HStack, Heading, Input, Table, Text, VStack } from "@chakra-ui/react";
import { useMemo, useState } from "react";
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

const PAGE = 50;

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
    note: text(part.note),
  };
}

export function StockText({ stock }: { stock: MachinePart["stock"] }) {
  const { t } = useTranslation("assets");
  const known = (v: number | null) => (v === null ? t("spare_parts.unknown") : String(v));
  return (
    <HStack gap={1} flexWrap="wrap">
      <Text fontSize="sm" whiteSpace="nowrap">
        {known(stock.quantity_on_hand)} / {known(stock.min_stock)}
      </Text>
      {stock.below_min && <Badge colorPalette="red">{t("spare_parts.below_min")}</Badge>}
      {stock.is_test_data && <Badge colorPalette="gray">{t("spare_parts.test_data")}</Badge>}
    </HStack>
  );
}

export default function MachineSparePartsCard({ assetId, isIndustrial }: { assetId: number | string; isIndustrial: boolean }) {
  const { t, i18n } = useTranslation("assets");
  const lang = (i18n.language || "en") as "en" | "ar";
  const { data, isLoading } = useGetMachineParts(assetId, isIndustrial);
  const parts = useMemo(() => data?.data?.data ?? [], [data]);
  const canManage = !!data?.data?.meta?.can_manage;

  const addPart = useAddMachinePart(assetId);
  const updatePart = useUpdateMachinePart();
  const removePart = useRemoveMachinePart();

  const [search, setSearch] = useState("");
  const [shown, setShown] = useState(PAGE);
  const [editing, setEditing] = useState<number | "new" | null>(null);
  const [draft, setDraft] = useState<Draft>(emptyDraft);

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    if (q === "") return parts;
    return parts.filter((p) =>
      [p.part_number, p.description, p.maker, p.assembly_no, p.assembly_group, p.position, p.electrical_tag]
        .some((v) => v && String(v).toLowerCase().includes(q)),
    );
  }, [parts, search]);

  if (!isIndustrial) return null;

  const set = (key: keyof Draft, value: string | boolean) => setDraft({ ...draft, [key]: value });
  const close = () => {
    setEditing(null);
    setDraft(emptyDraft);
  };
  const startNew = () => {
    setDraft(emptyDraft);
    setEditing("new");
  };
  const startEdit = (part: MachinePart) => {
    setDraft(draftOf(part));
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
    quantity_on_hand: numberOrNull(draft.quantity_on_hand),
    min_stock: numberOrNull(draft.min_stock),
  });

  const valid = editing !== "new" || draft.part_number.trim() !== "";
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
            <HStack gap={2}><LuWrench /> {t("spare_parts.machine_title", { count: parts.length })}</HStack>
          </Heading>
          <HStack gap={2}>
            {parts.length > 0 && (
              <Input size="sm" w="220px" placeholder={t("spare_parts.search")} value={search}
                onChange={(e) => { setSearch(e.target.value); setShown(PAGE); }} />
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
              {field("quantity_on_hand", t("spare_parts.on_hand"), { type: "number" })}
              {field("min_stock", t("spare_parts.min_stock"), { type: "number" })}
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
          <Text color="gray.500" textAlign="center" py={4}>{t("spare_parts.machine_empty")}</Text>
        ) : (
          <>
            <Table.ScrollArea>
              <Table.Root size="sm" variant="outline">
                <Table.Header>
                  <Table.Row>
                    <Table.ColumnHeader>{t("spare_parts.part")}</Table.ColumnHeader>
                    <Table.ColumnHeader>{t("spare_parts.where")}</Table.ColumnHeader>
                    <Table.ColumnHeader>{t("spare_parts.quantity")}</Table.ColumnHeader>
                    <Table.ColumnHeader>{t("spare_parts.stock")}</Table.ColumnHeader>
                    <Table.ColumnHeader>{t("spare_parts.suppliers")}</Table.ColumnHeader>
                    {canManage && <Table.ColumnHeader />}
                  </Table.Row>
                </Table.Header>
                <Table.Body>
                  {filtered.slice(0, shown).map((part) => (
                    <Table.Row key={part.id}>
                      <Table.Cell>
                        <HStack gap={1}>
                          <Text fontWeight="medium">{part.part_number}</Text>
                          {part.is_critical && <Badge colorPalette="orange">{t("spare_parts.critical")}</Badge>}
                        </HStack>
                        <Text fontSize="xs" color="gray.600">{[part.description, part.maker].filter(Boolean).join(" · ")}</Text>
                        {part.note && <Text fontSize="xs" color="gray.500">{part.note}</Text>}
                      </Table.Cell>
                      <Table.Cell fontSize="xs">{where(part)}</Table.Cell>
                      <Table.Cell whiteSpace="nowrap">
                        {part.quantity === null ? t("spare_parts.unknown") : `${part.quantity} ${part.unit ?? ""}`}
                      </Table.Cell>
                      <Table.Cell><StockText stock={part.stock} /></Table.Cell>
                      <Table.Cell fontSize="xs">
                        {part.suppliers.length === 0 ? "—" : part.suppliers.map((s) => s.name).filter(Boolean).join(", ")}
                      </Table.Cell>
                      {canManage && (
                        <Table.Cell>
                          <HStack gap={1} justify="end">
                            <Button size="xs" variant="ghost" aria-label={t("spare_parts.edit")} onClick={() => startEdit(part)}>
                              <LuPencil />
                            </Button>
                            <Button size="xs" variant="ghost" colorPalette="red" aria-label={t("spare_parts.remove")}
                              loading={removePart.isPending && removePart.variables === part.id}
                              onClick={() => { if (window.confirm(t("spare_parts.remove_confirm"))) removePart.mutate(part.id); }}>
                              <LuTrash2 />
                            </Button>
                          </HStack>
                        </Table.Cell>
                      )}
                    </Table.Row>
                  ))}
                </Table.Body>
              </Table.Root>
            </Table.ScrollArea>
            {filtered.length > shown && (
              <Button size="sm" variant="ghost" alignSelf="center" onClick={() => setShown(shown + PAGE)}>
                {t("spare_parts.show_more", { count: filtered.length - shown })}
              </Button>
            )}
          </>
        )}
      </VStack>
    </BaseCard>
  );
}
