// V7 / CAFM Industrial (S1): the production lines of a site, on the site's Overview tab.
// Everyone with assets.view_list sees them; assets.manage_lines adds, edits and deletes.
import BaseCard from "@/core/components/ui/cards/BaseCard";
import { usePermissions } from "@/core/hooks/usePermissions";
import { Button, HStack, IconButton, Input, Table, Text, VStack } from "@chakra-ui/react";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { Link } from "react-router";
import { LuCheck, LuFactory, LuPencil, LuPlus, LuTrash2, LuX } from "react-icons/lu";
import {
  useAddProductionLine,
  useDeleteProductionLine,
  useGetProductionLines,
  useUpdateProductionLine,
} from "./productionLines.hooks";
import type { ProductionLineType } from "./industrial.types";

type Draft = { en: string; ar: string; code: string; sort_order: string };
const emptyDraft: Draft = { en: "", ar: "", code: "", sort_order: "" };

export default function ProductionLinesCard({ siteId }: { siteId: string | number }) {
  const { t, i18n } = useTranslation("assets");
  const lang = (i18n.language || "en") as "en" | "ar";
  const { checkPermission } = usePermissions();
  const canView = checkPermission("assets.view_list");
  const canEdit = checkPermission("assets.manage_lines");

  const { data, isFetching } = useGetProductionLines(siteId, canView);
  const lines = data?.data?.data ?? [];

  const addLine = useAddProductionLine();
  const updateLine = useUpdateProductionLine();
  const deleteLine = useDeleteProductionLine();

  const [adding, setAdding] = useState(false);
  const [editingId, setEditingId] = useState<number | null>(null);
  const [draft, setDraft] = useState<Draft>(emptyDraft);

  if (!canView) return null;

  const toPayload = (d: Draft) => ({
    name: { en: d.en.trim(), ar: d.ar.trim() },
    code: d.code.trim() || null,
    sort_order: d.sort_order ? Number(d.sort_order) : 0,
  });
  const valid = draft.en.trim() !== "" && draft.ar.trim() !== "";

  const startEdit = (line: ProductionLineType) => {
    setAdding(false);
    setEditingId(line.id);
    setDraft({
      en: line.name?.en ?? "",
      ar: line.name?.ar ?? "",
      code: line.code ?? "",
      sort_order: String(line.sort_order ?? ""),
    });
  };
  const close = () => {
    setAdding(false);
    setEditingId(null);
    setDraft(emptyDraft);
  };
  const save = () => {
    if (!valid) return;
    if (editingId) {
      updateLine.mutate({ id: editingId, ...toPayload(draft) }, { onSuccess: close });
    } else {
      addLine.mutate({ site_id: Number(siteId), ...toPayload(draft) }, { onSuccess: close });
    }
  };

  const draftRow = (key: string) => (
    <Table.Row key={key}>
      <Table.Cell>
        <VStack gap="1" alignItems="stretch">
          <Input size="sm" placeholder={t("industrial.name_en")} value={draft.en}
            onChange={(e) => setDraft({ ...draft, en: e.target.value })} />
          <Input size="sm" placeholder={t("industrial.name_ar")} value={draft.ar} dir="rtl"
            onChange={(e) => setDraft({ ...draft, ar: e.target.value })} />
        </VStack>
      </Table.Cell>
      <Table.Cell>
        <Input size="sm" placeholder="L1" value={draft.code}
          onChange={(e) => setDraft({ ...draft, code: e.target.value })} />
      </Table.Cell>
      <Table.Cell>
        <Input size="sm" type="number" min={0} placeholder="1" value={draft.sort_order}
          onChange={(e) => setDraft({ ...draft, sort_order: e.target.value })} />
      </Table.Cell>
      <Table.Cell />
      <Table.Cell>
        <HStack gap="1" justify="end">
          <IconButton size="xs" variant="ghost" colorPalette="green" aria-label={t("industrial.save")}
            title={t("industrial.save")} disabled={!valid} loading={addLine.isPending || updateLine.isPending}
            onClick={save}>
            <LuCheck />
          </IconButton>
          <IconButton size="xs" variant="ghost" aria-label={t("industrial.cancel")} title={t("industrial.cancel")}
            onClick={close}>
            <LuX />
          </IconButton>
        </HStack>
      </Table.Cell>
    </Table.Row>
  );

  return (
    <BaseCard
      titleProps={{ display: "flex", alignItems: "center", gap: "2" }}
      title={
        <>
          <LuFactory /> {t("industrial.lines_title")}
        </>
      }
      description={t("industrial.lines_desc")}>
      <VStack alignItems="stretch" gap="3" pt="2">
        {lines.length === 0 && !adding && !isFetching ? (
          <Text fontSize="sm" color="gray.500">
            {t("industrial.no_lines")}
          </Text>
        ) : (
          <Table.Root size="sm" variant="outline">
            <Table.Header>
              <Table.Row>
                <Table.ColumnHeader>{t("industrial.line_name")}</Table.ColumnHeader>
                <Table.ColumnHeader w="110px">{t("industrial.code")}</Table.ColumnHeader>
                <Table.ColumnHeader w="90px">{t("industrial.order")}</Table.ColumnHeader>
                <Table.ColumnHeader w="90px">{t("industrial.machines")}</Table.ColumnHeader>
                <Table.ColumnHeader w="90px" />
              </Table.Row>
            </Table.Header>
            <Table.Body>
              {lines.map((line) =>
                editingId === line.id ? (
                  draftRow(`edit-${line.id}`)
                ) : (
                  <Table.Row key={line.id}>
                    <Table.Cell fontWeight="medium">
                      {/* S5: the line dashboard */}
                      <Link to={`/production-lines/${line.id}`}>
                        <Text as="span" color="blue.600">{line.name?.[lang] || line.name?.en}</Text>
                      </Link>
                    </Table.Cell>
                    <Table.Cell>{line.code || "- - -"}</Table.Cell>
                    <Table.Cell>{line.sort_order}</Table.Cell>
                    <Table.Cell>{line.machines_count ?? 0}</Table.Cell>
                    <Table.Cell>
                      {canEdit && (
                        <HStack gap="1" justify="end">
                          <IconButton size="xs" variant="ghost" aria-label={t("industrial.edit")}
                            title={t("industrial.edit")} onClick={() => startEdit(line)}>
                            <LuPencil />
                          </IconButton>
                          <IconButton size="xs" variant="ghost" colorPalette="red" aria-label={t("industrial.delete")}
                            title={(line.machines_count ?? 0) > 0 ? t("industrial.delete_blocked") : t("industrial.delete")}
                            disabled={(line.machines_count ?? 0) > 0 || deleteLine.isPending}
                            onClick={() => {
                              if (window.confirm(t("industrial.delete_confirm"))) deleteLine.mutate(line.id);
                            }}>
                            <LuTrash2 />
                          </IconButton>
                        </HStack>
                      )}
                    </Table.Cell>
                  </Table.Row>
                ),
              )}
              {adding && draftRow("new")}
            </Table.Body>
          </Table.Root>
        )}
        {canEdit && !adding && editingId === null && (
          <Button size="xs" variant="outline" alignSelf="start"
            onClick={() => {
              setDraft({ ...emptyDraft, sort_order: String(lines.length + 1) });
              setAdding(true);
            }}>
            <LuPlus /> {t("industrial.add_line")}
          </Button>
        )}
      </VStack>
    </BaseCard>
  );
}
