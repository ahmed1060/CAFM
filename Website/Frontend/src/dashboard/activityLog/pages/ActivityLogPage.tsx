import { useState } from "react";
import { Button, Container, HStack, Text, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useSearchParams } from "react-router";
import TopBar from "@/core/components/layout/pages/Topbar";
import ExportButton from "@/core/components/ui/buttons/ExportButton";
import BaseTable, { type ColumnProps } from "@/core/components/ui/tables/BaseTable";
import { formatDateTime } from "@/core/utils/dateTime";
import ActivityLineDialog from "../components/ActivityLineDialog";
import ActivityLogFilters from "../components/ActivityLogFilters";
import { useExportActivityLog, useGetActivityLog } from "../hooks/activityLogQueries";
import { NO_FILTERS, type ActivityFilters, type ActivityLine } from "../types";
import { performer, permissionsInWords, siteName, summary } from "../utils";

/** Who did what, when, and what it was before (step 5.3). For the super admin only. */
export default function ActivityLogPage() {
  const { t, i18n } = useTranslation("activity_log");
  const { t: tRoles } = useTranslation("roles");
  const [filters, setFilters] = useState<ActivityFilters>(NO_FILTERS);
  const [page, setPage] = useState({ page: 1, per_page: 20 });
  const [opened, setOpened] = useState<ActivityLine | null>(null);

  // "All changes" on a record's page opens the log of that record alone.
  const [address, setAddress] = useSearchParams();
  const record = address.get("record");
  const recordId = address.get("record_id");
  const oneRecord = record && recordId ? { record, record_id: recordId } : {};

  const asked = {
    ...Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== "")),
    ...oneRecord,
  };
  const { data, isLoading, isError, refetch } = useGetActivityLog({ ...page, ...asked });
  const { mutate: exportFile, isPending: isExporting } = useExportActivityLog();

  const lines = (data?.data?.data ?? []).map((line) => permissionsInWords(line, tRoles));
  const total = data?.data?.meta?.total ?? 0;

  const columns: ColumnProps<ActivityLine>[] = [
    {
      id: "date",
      name: t("table.date"),
      render: (line) => (
        <Text whiteSpace="nowrap" fontSize="sm">
          <bdi dir="ltr">{formatDateTime(line.created_at)}</bdi>
        </Text>
      ),
    },
    {
      id: "person",
      name: t("table.person"),
      render: (line) => (
        <Text dir="auto" fontWeight="medium">
          {performer(line, t)}
        </Text>
      ),
    },
    {
      id: "action",
      name: t("table.action"),
      render: (line) => (
        <Button
          variant="plain"
          h="auto"
          px={0}
          colorPalette="blue"
          color="blue.fg"
          whiteSpace="normal"
          textAlign="start"
          onClick={() => setOpened(line)}>
          {line.title}
        </Button>
      ),
    },
    {
      id: "record",
      name: t("table.record"),
      render: (line) => (
        <VStack align="start" gap={0} maxW="260px">
          <Text lineClamp={2} wordBreak="break-word">
            <bdi>{line.subject.name ?? (line.subject.id ? `#${line.subject.id}` : "—")}</bdi>
          </Text>
          <Text fontSize="xs" color="fg.muted">
            {line.subject.type_label}
          </Text>
        </VStack>
      ),
    },
    {
      id: "changes",
      name: t("table.changes"),
      render: (line) => (
        <Text dir="auto" maxW="360px" lineClamp={2} wordBreak="break-word" fontSize="sm">
          {summary(line, (count) => t("table.more", { count })) || "—"}
        </Text>
      ),
    },
    {
      id: "place",
      name: t("filters.site"),
      render: (line) => (
        <Text fontSize="sm">
          <bdi>{siteName(line, i18n.language) ?? line.company_name ?? "—"}</bdi>
        </Text>
      ),
    },
  ];

  return (
    <Container fluid>
      <VStack align="stretch" gap={6}>
        <TopBar
          title={t("header.title")}
          description={t("header.description")}
          props={{ flexDirection: { base: "column", md: "row" } }}
        />
        {record && recordId && (
          <HStack>
            <Text dir="auto" fontWeight="medium">
              {t("history.only", {
                record: [lines[0]?.subject.type_label ?? record, lines[0]?.subject.name ?? `#${recordId}`].join(": "),
              })}
            </Text>
            <Button size="xs" variant="outline" onClick={() => setAddress({})}>
              {t("history.show_all")}
            </Button>
          </HStack>
        )}
        <ActivityLogFilters
          filters={filters}
          count={lines.length}
          total={total}
          onChange={(next) => {
            setFilters(next);
            setPage((current) => ({ ...current, page: 1 }));
          }}
        />
        <BaseTable<ActivityLine>
          columns={columns}
          items={lines}
          isLoading={isLoading}
          isError={isError}
          onRetry={() => refetch()}
          hideSearch
          length={total}
          page={page.page}
          pageSize={page.per_page}
          onPageChange={(next) => setPage((current) => ({ ...current, page: next }))}
          onChangePageSize={(size) => setPage({ page: 1, per_page: Number(size) })}
          tableHeadingSlot={
            <ExportButton loading={isExporting} label={t("export")} onExport={() => exportFile(asked)} />
          }
        />
      </VStack>
      <ActivityLineDialog line={opened} onClose={() => setOpened(null)} />
    </Container>
  );
}
