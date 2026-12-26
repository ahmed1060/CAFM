// V7 / CAFM Industrial (S3): the spare parts of a work order, on the corrective details and the
// PPM details. Each part goes requested -> approved -> issued -> used (or rejected / cancelled);
// the buttons a user sees come from the backend's `can` on each part. A part fitted without a
// request is recorded straight as used. Success and error messages come from the API client.
// V7 parts catalog (Dec 23): on an Industrial work order the part is picked from its machine's
// parts list only (part-options, searched on the server); a Facility work order keeps the
// free-text form. A picked part brings its own unit, even one that isn't in the list; only a part
// with no unit lets the user choose one.
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { usePermissions } from "@/core/hooks/usePermissions";
import { Badge, Button, HStack, Heading, Input, Table, Text, VStack } from "@chakra-ui/react";
import { useEffect, useState } from "react";
import { useTranslation } from "react-i18next";
import { LuPackage, LuPackageCheck } from "react-icons/lu";
import {
  PART_STATUS,
  type PartAction,
  type WorkOrderPart,
  useAddWorkOrderPart,
  useGetWorkOrderParts,
  useMoveWorkOrderPart,
} from "./workOrderParts.hooks";
import { pickerNotice, unitForPickedPart } from "./partsPicker";
import { type MachinePart, UNITS, partLabel, useGetWorkOrderPartOptions } from "@/dashboard/spareParts/spareParts.hooks";

const CLOSED = 8; // WorkOrderStatusEnum::CLOSED

const STATUS_COLOR: Record<number, string> = {
  [PART_STATUS.REQUESTED]: "orange",
  [PART_STATUS.APPROVED]: "blue",
  [PART_STATUS.ISSUED]: "purple",
  [PART_STATUS.USED]: "green",
  [PART_STATUS.REJECTED]: "red",
  [PART_STATUS.CANCELLED]: "gray",
};

type Mode = "request" | "used" | null;
type Draft = { place_id: string; part_number: string; description: string; quantity: string; unit: string; reason: string; po_number: string };
const emptyDraft: Draft = { place_id: "", part_number: "", description: "", quantity: "1", unit: "pcs", reason: "", po_number: "" };


/** An action that asks for one value first (a note, a PO number, the quantity used). */
type Pending = { id: number; action: PartAction; value: string } | null;
const ASKS: Partial<Record<PartAction, { field: string; required: boolean }>> = {
  reject: { field: "note", required: true },
  issue: { field: "po_number", required: false },
  use: { field: "quantity_used", required: false },
  return: { field: "quantity", required: true },
};
const NUMBERS = ["quantity_used", "quantity"];

interface Props {
  workOrderId: string | number;
  workOrderStatus?: number | null;
}

export default function WorkOrderPartsPanel({ workOrderId, workOrderStatus }: Props) {
  const { t, i18n } = useTranslation("assets");
  const lang = (i18n.language || "en") as "en" | "ar";
  const { checkPermission } = usePermissions();
  // Merge #16: adding, using and cancelling parts needs work_orders.execute (as the server).
  const canAdd = checkPermission("work_orders.execute") && workOrderStatus !== CLOSED;

  const { data, isLoading } = useGetWorkOrderParts(workOrderId);
  const parts = data?.data?.data ?? [];
  const addPart = useAddWorkOrderPart(workOrderId);
  const movePart = useMoveWorkOrderPart(workOrderId);
  const [partSearchInput, setPartSearchInput] = useState("");
  const [partSearch, setPartSearch] = useState("");
  useEffect(() => {
    const id = setTimeout(() => setPartSearch(partSearchInput.trim()), 350);
    return () => clearTimeout(id);
  }, [partSearchInput]);
  const { data: optionsData } = useGetWorkOrderPartOptions(workOrderId, { search: partSearch });
  const industrial = !!optionsData?.data?.meta?.industrial;
  const hasMachine = !!optionsData?.data?.meta?.has_machine;
  const matches = optionsData?.data?.data ?? [];
  const moreMatches = Math.max(0, (optionsData?.data?.meta?.total ?? matches.length) - matches.length);

  const [mode, setMode] = useState<Mode>(null);
  const [draft, setDraft] = useState<Draft>(emptyDraft);
  const [picked, setPicked] = useState<MachinePart | null>(null);
  const [pending, setPending] = useState<Pending>(null);
  // The picked part stays in the list while the user searches for something else.
  const machineParts = picked && !matches.some((p) => p.id === picked.id) ? [picked, ...matches] : matches;
  const unitFixed = industrial && !!picked?.unit;
  // A search counts only its own matches (the picked part stays in the list but is not a match).
  const notice = pickerNotice(partSearch, partSearch === "" ? machineParts.length : matches.length, hasMachine);
  const unitOptions = draft.unit && !UNITS.includes(draft.unit) ? [draft.unit, ...UNITS] : UNITS;

  const quantity = Number(draft.quantity);
  const valid = quantity > 0 && (industrial ? draft.place_id !== "" : draft.description.trim() !== "");

  const closeForm = () => {
    setMode(null);
    setDraft(emptyDraft);
    setPicked(null);
    setPartSearchInput("");
  };
  const save = () => {
    if (!valid || !mode) return;
    addPart.mutate(
      {
        used: mode === "used",
        ...(industrial
          ? { asset_spare_part_id: Number(draft.place_id) }
          : { part_number: draft.part_number.trim() || null, description: draft.description.trim() }),
        quantity,
        unit: draft.unit,
        reason: mode === "request" ? draft.reason.trim() || null : null,
        po_number: mode === "used" ? draft.po_number.trim() || null : null,
      },
      { onSuccess: closeForm },
    );
  };

  const press = (part: WorkOrderPart, action: PartAction) => {
    if (ASKS[action]) {
      const start = action === "use" ? String(part.quantity)
        : action === "return" ? String(part.returnable)
        : action === "issue" ? part.po_number ?? "" : "";
      setPending({ id: part.id, action, value: start });
      return;
    }
    movePart.mutate({ id: part.id, action });
  };
  const confirmPending = () => {
    if (!pending) return;
    const ask = ASKS[pending.action]!;
    const value = pending.value.trim();
    if (ask.required && value === "") return;
    const payload: Record<string, unknown> = {};
    if (value !== "") payload[ask.field] = NUMBERS.includes(ask.field) ? Number(value) : value;
    movePart.mutate({ id: pending.id, action: pending.action, data: payload }, { onSuccess: () => setPending(null) });
  };

  const who = (part: WorkOrderPart) => {
    const step =
      part.status === PART_STATUS.USED ? [part.used_by, part.used_at]
      : part.status === PART_STATUS.ISSUED ? [part.issued_by, part.issued_at]
      : part.status === PART_STATUS.APPROVED || part.status === PART_STATUS.REJECTED ? [part.approved_by, part.approved_at]
      : [part.requested_by, part.requested_at ?? part.created_at];
    const [person, at] = step as [WorkOrderPart["used_by"], string | null];
    return [person?.name, at ? new Date(at).toLocaleDateString() : null].filter(Boolean).join(" · ");
  };

  const actions: PartAction[] = ["approve", "reject", "issue", "use", "cancel", "return"];

  return (
    <BaseCard w="full">
      <VStack alignItems="stretch" gap={4}>
        <HStack justify="space-between" flexWrap="wrap" gap={2}>
          <Heading size="md">{t("industrial.parts.title", { count: parts.length })}</Heading>
          {canAdd && !mode && (!industrial || machineParts.length > 0) && (
            <HStack gap={2}>
              <Button size="sm" colorPalette="brand" onClick={() => setMode("request")}>
                <LuPackage /> {t("industrial.parts.request")}
              </Button>
              <Button size="sm" variant="outline" onClick={() => setMode("used")}>
                <LuPackageCheck /> {t("industrial.parts.record_used")}
              </Button>
            </HStack>
          )}
        </HStack>

        {canAdd && industrial && notice !== null && notice !== "no_match" && (
          <Text fontSize="sm" color="gray.600">
            {notice === "no_list" ? t("spare_parts.machine_has_no_list") : t("spare_parts.pick_machine_first")}
          </Text>
        )}

        {mode && (
          <VStack alignItems="stretch" gap={2} p={3} borderWidth="1px" rounded="md">
            <Text fontWeight="semibold" fontSize="sm">
              {mode === "request" ? t("industrial.parts.request") : t("industrial.parts.record_used")}
            </Text>
            <HStack gap={2} flexWrap="wrap">
              {industrial ? (
                <VStack alignItems="stretch" gap={1} flex="1" minW="280px">
                  <Input size="sm" placeholder={t("spare_parts.search_machine_hint")} value={partSearchInput}
                    onChange={(e) => setPartSearchInput(e.target.value)} />
                  <BaseSelect size="sm" placeholder={t("spare_parts.pick_from_machine")}
                    options={machineParts.map((p) => ({ label: partLabel(p), value: String(p.id) }))}
                    value={draft.place_id ? [draft.place_id] : []}
                    onValueChange={(e) => {
                      const id = String(e.value[0] ?? "");
                      const part = machineParts.find((p) => String(p.id) === id) ?? null;
                      setPicked(part);
                      // A part with no unit starts at the default, not at the last part's unit.
                      setDraft({ ...draft, place_id: id, unit: unitForPickedPart(part) });
                    }} />
                  {notice === "no_match" && (
                    <Text fontSize="xs" color="gray.500">{t("spare_parts.no_match", { search: partSearch })}</Text>
                  )}
                  {moreMatches > 0 && (
                    <Text fontSize="xs" color="gray.500">{t("spare_parts.more_matches", { count: moreMatches })}</Text>
                  )}
                </VStack>
              ) : (
                <>
                  <Input size="sm" maxW="180px" placeholder={t("industrial.parts.part_number")} value={draft.part_number}
                    onChange={(e) => setDraft({ ...draft, part_number: e.target.value })} />
                  <Input size="sm" flex="1" minW="200px" placeholder={t("industrial.parts.description")} value={draft.description}
                    onChange={(e) => setDraft({ ...draft, description: e.target.value })} />
                </>
              )}
              <Input size="sm" maxW="90px" type="number" min={0} step="any" placeholder={t("industrial.parts.quantity")}
                value={draft.quantity} onChange={(e) => setDraft({ ...draft, quantity: e.target.value })} />
              <BaseSelect size="sm" w="110px" disabled={unitFixed}
                options={unitOptions.map((u) => ({ label: t(`industrial.parts.units.${u}`, { defaultValue: u }), value: u }))}
                value={[draft.unit]} onValueChange={(e) => setDraft({ ...draft, unit: String(e.value[0] ?? draft.unit) })} />
            </HStack>
            {mode === "request" ? (
              <Input size="sm" placeholder={t("industrial.parts.reason")} value={draft.reason}
                onChange={(e) => setDraft({ ...draft, reason: e.target.value })} />
            ) : (
              <Input size="sm" placeholder={t("industrial.parts.po_number")} value={draft.po_number}
                onChange={(e) => setDraft({ ...draft, po_number: e.target.value })} />
            )}
            <HStack justify="end" gap={2}>
              <Button size="sm" variant="ghost" onClick={closeForm}>{t("industrial.parts.cancel_form")}</Button>
              <Button size="sm" colorPalette="brand" disabled={!valid} loading={addPart.isPending} onClick={save}>
                {t("industrial.parts.save")}
              </Button>
            </HStack>
          </VStack>
        )}

        {isLoading ? null : parts.length === 0 ? (
          <Text color="gray.500" textAlign="center" py={4}>{t("industrial.parts.empty")}</Text>
        ) : (
          <Table.ScrollArea>
            <Table.Root size="sm" variant="outline">
              <Table.Header>
                <Table.Row>
                  <Table.ColumnHeader>{t("industrial.parts.part")}</Table.ColumnHeader>
                  <Table.ColumnHeader>{t("industrial.parts.quantity")}</Table.ColumnHeader>
                  <Table.ColumnHeader>{t("industrial.parts.status")}</Table.ColumnHeader>
                  <Table.ColumnHeader>{t("industrial.parts.last_step")}</Table.ColumnHeader>
                  <Table.ColumnHeader />
                </Table.Row>
              </Table.Header>
              <Table.Body>
                {parts.map((part) => (
                  <Table.Row key={part.id}>
                    <Table.Cell>
                      <Text fontWeight="medium">{part.description}</Text>
                      <Text fontSize="xs" color="gray.500">
                        {[part.part_number, part.asset ? `${part.asset.name?.[lang] || part.asset.name?.en || ""} ⟶ ${part.asset.serial_number}` : null]
                          .filter(Boolean).join(" · ")}
                      </Text>
                      {(part.reason || part.decision_note || part.po_number) && (
                        <Text fontSize="xs" color="gray.600">
                          {[part.reason, part.po_number ? `${t("industrial.parts.po_short")}: ${part.po_number}` : null, part.decision_note].filter(Boolean).join(" · ")}
                        </Text>
                      )}
                    </Table.Cell>
                    <Table.Cell whiteSpace="nowrap">
                      {part.quantity} {t(`industrial.parts.units.${part.unit}`, { defaultValue: part.unit })}
                      {part.quantity_used !== null && part.quantity_used !== part.quantity && (
                        <Text fontSize="xs" color="gray.500">{t("industrial.parts.used_qty", { value: part.quantity_used })}</Text>
                      )}
                      {part.quantity_returned !== null && (
                        <Text fontSize="xs" color="gray.500">{t("warehouse.returned_qty", { value: part.quantity_returned })}</Text>
                      )}
                      {part.stock && (
                        <HStack gap={1} mt={1}>
                          {part.stock.enough === null ? (
                            <Badge colorPalette="gray">{t("warehouse.not_counted")}</Badge>
                          ) : (
                            <Badge colorPalette={part.stock.enough ? "green" : "red"}>
                              {part.stock.enough ? t("warehouse.enough") : t("warehouse.not_enough", { count: part.stock.quantity_on_hand ?? 0 })}
                            </Badge>
                          )}
                          {part.stock.location && <Text fontSize="xs" color="gray.500">{t("warehouse.on_shelf", { location: part.stock.location })}</Text>}
                        </HStack>
                      )}
                    </Table.Cell>
                    <Table.Cell>
                      <Badge colorPalette={STATUS_COLOR[part.status] ?? "gray"}>
                        {t(`industrial.parts.statuses.${part.status}`, { defaultValue: part.status_label })}
                      </Badge>
                    </Table.Cell>
                    <Table.Cell fontSize="xs" color="gray.600">{who(part)}</Table.Cell>
                    <Table.Cell>
                      {pending?.id === part.id ? (
                        <HStack gap={1}>
                          <Input size="xs" minW="120px" autoFocus
                            type={NUMBERS.includes(ASKS[pending.action]!.field) ? "number" : "text"}
                            placeholder={t(`industrial.parts.ask.${pending.action}`)}
                            value={pending.value} onChange={(e) => setPending({ ...pending, value: e.target.value })} />
                          <Button size="xs" colorPalette="brand" loading={movePart.isPending}
                            disabled={ASKS[pending.action]!.required && pending.value.trim() === ""} onClick={confirmPending}>
                            {t("industrial.parts.ok")}
                          </Button>
                          <Button size="xs" variant="ghost" onClick={() => setPending(null)}>✕</Button>
                        </HStack>
                      ) : (
                        <HStack gap={1} justify="end" flexWrap="wrap">
                          {actions.filter((a) => part.can?.[a]).map((a) => (
                            <Button key={a} size="xs" variant={a === "reject" || a === "cancel" || a === "return" ? "outline" : "solid"}
                              colorPalette={a === "reject" ? "red" : a === "cancel" ? "gray" : "brand"}
                              loading={movePart.isPending && movePart.variables?.id === part.id && movePart.variables?.action === a}
                              onClick={() => press(part, a)}>
                              {t(`industrial.parts.actions.${a}`)}
                            </Button>
                          ))}
                        </HStack>
                      )}
                    </Table.Cell>
                  </Table.Row>
                ))}
              </Table.Body>
            </Table.Root>
          </Table.ScrollArea>
        )}
      </VStack>
    </BaseCard>
  );
}
