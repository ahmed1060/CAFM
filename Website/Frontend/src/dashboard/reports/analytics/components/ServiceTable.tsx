import { useState } from "react";
import { Text } from "@chakra-ui/react";
import BaseTable, {
  type ColumnProps,
} from "@/core/components/ui/tables/BaseTable";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import type { ServiceTypePerformanceItem } from "../types/analytics.types";
import { useTranslation } from "react-i18next";
import { enumLabel } from "@/core/utils/enumLabels";

interface ServicePerformanceRow {
  id: number;
  serviceType: string;
  total: number;
  avg_time: string;
  completed: number;
  sla: number;
}

function formatMinutes(minutes: number) {
  if (!minutes) return "-";
  if (minutes < 60) return `${minutes}m`;
  const hours = Math.floor(minutes / 60);
  const mins = minutes % 60;
  return mins ? `${hours}h ${mins}m` : `${hours}h`;
}

interface ServiceTableProps {
  serviceTypePerformance?: ServiceTypePerformanceItem[];
}

export default function ServiceTable({
  serviceTypePerformance,
}: ServiceTableProps) {
  const { t } = useTranslation();
  const columns: ColumnProps<ServicePerformanceRow>[] = [
    {
      id: "service_type",
      name: t("reports_analytics.tables.columns.service_type"),
      render: (item) => item.serviceType,
    },
    {
      id: "total",
      name: t("reports_analytics.tables.columns.total"),
      render: (item) => `${item.total}`,
    },
    {
      id: "completed",
      name: t("reports_analytics.tables.columns.completed"),
      render: (item) => (
        <Text fontWeight={"medium"} color={"green"}>
          {item.completed}
        </Text>
      ),
    },
    {
      id: "avg_time",
      name: t("reports_analytics.tables.columns.avg_time"),
      render: (item) => <Text>{item.avg_time}</Text>,
    },
    {
      id: "sla",
      name: t("reports_analytics.tables.columns.sla"),
      render: (item) => (
        <Text fontWeight={"medium"} color={item.sla >= 80 ? "green" : "red"}>
          {item.sla}%
        </Text>
      ),
    },
  ];
  const [page, setPage] = useState(1);
  const [pageSize, setPageSize] = useState(10);
  const [search, setSearch] = useState("");

  const items: ServicePerformanceRow[] =
    serviceTypePerformance?.map((item) => ({
      id: item.service_type,
      serviceType: enumLabel("service_type", item.service_type, item.label),
      total: item.total_requests,
      completed: item.completed_count,
      avg_time: formatMinutes(item.avg_resolution_minutes),
      sla: item.sla_compliance_percent,
    })) ?? [];

  const filtered = items.filter((p) =>
    p.serviceType.toLowerCase().includes(search.toLowerCase()),
  );

  return (
    <BaseCard
      title={t("reports_analytics.tables.service_type_performance")}
      overflow={"auto"}
      w="full"
    >
      <BaseTable<ServicePerformanceRow>
        columns={columns}
        items={filtered}
        length={filtered.length}
        page={page}
        pageSize={pageSize}
        onPageChange={setPage}
        onChangePageSize={(val) => setPageSize(Number(val))}
        onSearch={setSearch}
        tableHeadingSlot={false}
        searchProps={{
          display: "none",
        }}
      />
    </BaseCard>
  );
}
