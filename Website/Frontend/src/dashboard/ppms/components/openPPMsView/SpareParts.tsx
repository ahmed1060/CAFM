import BaseConfirm from "@/core/components/ui/dialogs/BaseConfirm";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import type { GeneralResponseType } from "@/core/types/types";
import {
  Button,
  Card,
  Grid,
  HStack,
  Icon,
  Input,
  Spinner,
  Text,
  VStack,
} from "@chakra-ui/react";
import { useMemo, useState } from "react";
import { useTranslation } from "react-i18next";
import { LuInfo, LuPackage, LuPlus, LuTrash2 } from "react-icons/lu";
import { RiCheckboxCircleLine } from "react-icons/ri";
import { useParams } from "react-router";
import {
  useCreateWorkOrderSparePart,
  useDeleteWorkOrderSparePart,
  useUpdateWorkOrderSparePart,
} from "../../hooks/ppmsMutations";
import { useGetWorkOrderSpareParts } from "../../hooks/ppmsQueries";
import { listBoxVariant } from "../../utils/ppms.constants";
import type {
  OpenPPMSparePartPayload,
  OpenPPMSparePartType,
} from "../../types/ppms.types";

type LocalSparePartRow = {
  key: string;
  serverId?: number;
  part_name: string;
  quantity: number;
  po_number: string;
};

function mapApiToRows(parts: OpenPPMSparePartType[]): LocalSparePartRow[] {
  return parts.map((p) => ({
    key: `srv-${p.id}`,
    serverId: p.id,
    part_name: p.part_name,
    quantity: p.quantity,
    po_number: p.po_number != null ? String(p.po_number) : "",
  }));
}

function newEmptyRow(): LocalSparePartRow {
  return {
    key: `new-${crypto.randomUUID()}`,
    part_name: "",
    quantity: 1,
    po_number: "",
  };
}

function toPayload(row: LocalSparePartRow): OpenPPMSparePartPayload {
  return {
    part_name: row.part_name.trim(),
    quantity: row.quantity,
    po_number: row.po_number.trim() || null,
  };
}

function isRowValid(row: LocalSparePartRow) {
  return row.part_name.trim().length > 0 && row.quantity >= 1;
}

function rowsEqual(a: LocalSparePartRow, b: LocalSparePartRow) {
  return (
    a.part_name === b.part_name &&
    a.quantity === b.quantity &&
    a.po_number === b.po_number
  );
}

export default function SpareParts() {
  const { t } = useTranslation("ppms");
  const { id } = useParams();
  const workOrderId = Number(id);

  const { data: sparePartsResponse, isLoading } =
    useGetWorkOrderSpareParts(workOrderId);

  const serverRows = useMemo(() => {
    const response = sparePartsResponse as
      | GeneralResponseType<{ data: OpenPPMSparePartType[] }>
      | undefined;
    return mapApiToRows(response?.data?.data ?? []);
  }, [sparePartsResponse]);

  const { mutate: createSparePart, isPending: isCreating } =
    useCreateWorkOrderSparePart(workOrderId);
  const { mutate: updateSparePart, isPending: isUpdating } =
    useUpdateWorkOrderSparePart(workOrderId);
  const { mutate: deleteSparePart, isPending: isDeleting } =
    useDeleteWorkOrderSparePart(workOrderId);

  const [draftRows, setDraftRows] = useState<LocalSparePartRow[]>([]);
  const [rowEdits, setRowEdits] = useState<Record<string, LocalSparePartRow>>(
    {},
  );
  const [activeKey, setActiveKey] = useState<string | null>(null);

  const rows = [
    ...serverRows.map((row) => rowEdits[row.key] ?? row),
    ...draftRows,
  ];

  const variant = listBoxVariant.find((v) => v.status === "required");
  const isMutating = isCreating || isUpdating || isDeleting;

  const updateRow = (
    key: string,
    patch: Partial<
      Pick<LocalSparePartRow, "part_name" | "quantity" | "po_number">
    >,
  ) => {
    const isDraft = draftRows.some((r) => r.key === key);
    if (isDraft) {
      setDraftRows((prev) =>
        prev.map((r) => (r.key === key ? { ...r, ...patch } : r)),
      );
      return;
    }

    const base = serverRows.find((r) => r.key === key);
    if (!base) return;

    setRowEdits((prev) => ({
      ...prev,
      [key]: { ...(prev[key] ?? base), ...patch },
    }));
  };

  const getRowByKey = (key: string): LocalSparePartRow | undefined => {
    const draft = draftRows.find((r) => r.key === key);
    if (draft) return draft;

    const server = serverRows.find((r) => r.key === key);
    if (!server) return undefined;

    return rowEdits[key] ?? server;
  };

  const saveRowByKey = (key: string, rowOverride?: LocalSparePartRow) => {
    const row = rowOverride ?? getRowByKey(key);
    if (!row || !isRowValid(row)) return;

    const payload = toPayload(row);

    if (!row.serverId) {
      createSparePart(payload, {
        onSuccess: () => {
          setDraftRows((prev) => prev.filter((r) => r.key !== key));
        },
      });
      return;
    }

    const original = serverRows.find((r) => r.key === key);
    if (!original || rowsEqual(row, original)) {
      setRowEdits((prev) => {
        const next = { ...prev };
        delete next[key];
        return next;
      });
      return;
    }

    updateSparePart(
      { id: row.serverId, ...payload },
      {
        onSuccess: () => {
          setRowEdits((prev) => {
            const next = { ...prev };
            delete next[key];
            return next;
          });
        },
      },
    );
  };

  const addRow = () => {
    setDraftRows((prev) => [...prev, newEmptyRow()]);
  };

  const [rowToDelete, setRowToDelete] = useState<LocalSparePartRow | null>(null);
  const removeRow = (row: LocalSparePartRow) => {
    if (row.serverId) {
      deleteSparePart(row.serverId, {
        onSuccess: () => {
          setRowEdits((prev) => {
            const next = { ...prev };
            delete next[row.key];
            return next;
          });
        },
      });
      return;
    }

    setDraftRows((prev) => prev.filter((r) => r.key !== row.key));
  };

  const isRowBusy = (row: LocalSparePartRow) =>
    isMutating && activeKey === row.key;

  return (
    <BaseCard
      rounded="xl"
      w="full"
      title={
        <HStack justify="space-between" w="full" flexWrap="wrap" gap={2}>
          <HStack>
            <Icon size="md" as={LuPackage} />
            <Text>{t("view.spare_parts_title", { count: rows.length })}</Text>
          </HStack>
          <Button
            size="sm"
            variant="outline"
            colorPalette="brand"
            onClick={addRow}
            disabled={isMutating}
          >
            <LuPlus />
            {t("view.spare_parts_add")}
          </Button>
        </HStack>
      }
    >
      {isLoading ? (
        <BaseLoader />
      ) : (
        <VStack gap={4} pt={4} align="stretch">
          <BaseConfirm
            open={!!rowToDelete}
            onOpenChange={() => setRowToDelete(null)}
            title={t("actions.delete")}
            description={t("translation:form.confirm_delete", {
              name: rowToDelete?.part_name,
              interpolation: { escapeValue: false },
            })}
            confirmText={t("actions.delete")}
            onConfirm={() => {
              if (rowToDelete) removeRow(rowToDelete);
              setRowToDelete(null);
            }}
          />
          {rows.length === 0 ? (
            <Text fontSize="sm" color="gray.500">
              {t("view.spare_parts_empty")}
            </Text>
          ) : (
            rows.map((row, index) => {
              const poTrimmed = row.po_number.trim();
              const hasPo = poTrimmed.length > 0;
              const rowBusy = isRowBusy(row);

              return (
                <Card.Root
                  key={row.key}
                  w="full"
                  variant="elevated"
                  bg={`${variant?.bg}.50`}
                  border="1px solid"
                  borderColor={`${variant?.borderColor}.300`}
                  opacity={rowBusy ? 0.7 : 1}
                >
                  <Card.Body p={4}>
                    <HStack justify="space-between" align="start" mb={3}>
                      <HStack>
                        <Text fontWeight="semibold" color="gray.700">
                          {t("view.spare_parts_part_label", {
                            index: index + 1,
                          })}
                        </Text>
                        {rowBusy && <Spinner size="sm" />}
                      </HStack>
                      <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        colorPalette="red"
                        aria-label={t("actions.delete")}
                        disabled={isMutating}
                        onClick={() => {
                          setActiveKey(row.key);
                          // A saved part is asked about first; a new, empty row just goes.
                          if (row.serverId) setRowToDelete(row);
                          else removeRow(row);
                        }}
                      >
                        <LuTrash2 />
                      </Button>
                    </HStack>
                    <Grid
                      templateColumns={{ base: "1fr", md: "1fr 1fr 1fr" }}
                      gap={3}
                    >
                      <VStack align="start" gap={1}>
                        <Text fontSize="sm" fontWeight="medium">
                          {t("view.spare_parts_part_name")}{" "}
                          <Text as="span" color="red.500">
                            *
                          </Text>
                        </Text>
                        <Input
                          value={row.part_name}
                          disabled={rowBusy}
                          onChange={(e) =>
                            updateRow(row.key, { part_name: e.target.value })
                          }
                          onBlur={(e) => {
                            setActiveKey(row.key);
                            const base = getRowByKey(row.key) ?? row;
                            saveRowByKey(row.key, {
                              ...base,
                              part_name: e.target.value,
                            });
                          }}
                          aria-label={t("view.spare_parts_part_name")}
                          placeholder={t("view.spare_parts_part_name")}
                        />
                      </VStack>
                      <VStack align="start" gap={1}>
                        <Text fontSize="sm" fontWeight="medium">
                          {t("view.spare_parts_quantity")}{" "}
                          <Text as="span" color="red.500">
                            *
                          </Text>
                        </Text>
                        <Input
                          type="number"
                          aria-label={t("view.spare_parts_quantity")}
                          min={1}
                          value={row.quantity}
                          disabled={rowBusy}
                          onChange={(e) => {
                            const n = Number(e.target.value);
                            updateRow(row.key, {
                              quantity:
                                Number.isFinite(n) && n >= 1 ? n : 1,
                            });
                          }}
                          onBlur={(e) => {
                            setActiveKey(row.key);
                            const base = getRowByKey(row.key) ?? row;
                            const n = Number(e.target.value);
                            saveRowByKey(row.key, {
                              ...base,
                              quantity:
                                Number.isFinite(n) && n >= 1 ? n : 1,
                            });
                          }}
                        />
                      </VStack>
                      <VStack align="start" gap={1}>
                        <Text
                          fontSize="sm"
                          fontWeight="medium"
                          color="gray.600"
                        >
                          {t("view.spare_parts_po_optional")}
                        </Text>
                        <Input
                          value={row.po_number}
                          disabled={rowBusy}
                          onChange={(e) =>
                            updateRow(row.key, { po_number: e.target.value })
                          }
                          onBlur={(e) => {
                            setActiveKey(row.key);
                            const base = getRowByKey(row.key) ?? row;
                            saveRowByKey(row.key, {
                              ...base,
                              po_number: e.target.value,
                            });
                          }}
                          aria-label={t("view.spare_parts_po_optional")}
                          placeholder={t("view.spare_parts_po_optional")}
                        />
                      </VStack>
                    </Grid>
                    <HStack
                      mt={3}
                      pt={3}
                      borderTopWidth="1px"
                      borderColor="gray.200"
                      fontSize="sm"
                      gap={2}
                      color={hasPo ? "blue.600" : "gray.600"}
                    >
                      {hasPo ? (
                        <>
                          <Icon as={RiCheckboxCircleLine} color="blue.500" />
                          <Text>
                            {t("view.spare_parts_po_assigned", {
                              po: poTrimmed,
                            })}
                          </Text>
                        </>
                      ) : (
                        <>
                          <Icon as={LuInfo} />
                          <Text>{t("view.spare_parts_po_none")}</Text>
                        </>
                      )}
                    </HStack>
                  </Card.Body>
                </Card.Root>
              );
            })
          )}
        </VStack>
      )}
    </BaseCard>
  );
}
